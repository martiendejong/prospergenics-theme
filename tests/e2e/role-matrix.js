#!/usr/bin/env node
/**
 * Role/permission matrix against a real WordPress (audit ARC-18). Plain HTTP with a cookie jar
 * per user, no dependencies (Node >= 18). Started by tests/e2e/run.sh, which boots the site and
 * writes the fixtures (user IDs, course, lesson, ...) from tests/e2e/seed.php.
 *
 *   E2E_BASE=http://localhost:8096 E2E_FIXTURES=/tmp/pg-e2e/fixtures.json node tests/e2e/role-matrix.js
 *
 * Every rule has a refusal check ("must not be allowed") and, where it makes sense, a positive
 * control (the role that should get in does), so a broken login or an empty seed cannot make the
 * matrix pass by accident. Exit code 1 on any failed check.
 */
'use strict';
const fs = require('fs');

const BASE = (process.env.E2E_BASE || 'http://localhost:8096').replace(/\/$/, '');
const FX = JSON.parse(fs.readFileSync(process.env.E2E_FIXTURES || '/tmp/pg-e2e/fixtures.json', 'utf8'));
const NS = '/wp-json/prospergenics/v1';

/* ── a tiny browser: cookies + manual redirects ── */
class Session {
  constructor(label) { this.label = label; this.jar = new Map(); this.nonce = ''; }
  cookieHeader() { return [...this.jar].map(([k, v]) => `${k}=${v}`).join('; '); }
  store(res) {
    const list = typeof res.headers.getSetCookie === 'function' ? res.headers.getSetCookie() : [];
    for (const c of list) {
      const [pair] = c.split(';');
      const i = pair.indexOf('=');
      const k = pair.slice(0, i).trim(), v = pair.slice(i + 1).trim();
      if (/expires=Thu, 01[- ]Jan[- ]1970/i.test(c) || v === 'deleted' || v === '') this.jar.delete(k); else this.jar.set(k, v);
    }
  }
  async request(method, path, { body, json, raw, follow = false, headers = {} } = {}) {
    let url = path.startsWith('http') ? path : BASE + path;
    const chain = [];
    for (let hop = 0; hop < 8; hop++) {
      const h = Object.assign({ Cookie: this.cookieHeader() }, headers);
      let payload;
      if (json !== undefined) { h['Content-Type'] = 'application/json'; payload = JSON.stringify(json); }
      else if (body !== undefined) { h['Content-Type'] = 'application/x-www-form-urlencoded'; payload = new URLSearchParams(body).toString(); }
      else if (raw !== undefined) { payload = raw; } // a file upload: the caller sets Content-Type
      if (this.nonce && url.includes('/wp-json/')) h['X-WP-Nonce'] = this.nonce;
      const res = await fetch(url, { method, headers: h, body: payload, redirect: 'manual' });
      this.store(res);
      const text = await res.text();
      const location = res.headers.get('location');
      chain.push({ status: res.status, url, location });
      if (follow && location && res.status >= 300 && res.status < 400) {
        url = new URL(location, url).toString(); method = 'GET'; body = json = raw = undefined;
        continue;
      }
      let data = null; try { data = JSON.parse(text); } catch (e) { /* html */ }
      return { status: res.status, location, text, data, chain, finalUrl: url, xcache: res.headers.get('x-cache') || '' };
    }
    throw new Error(`too many redirects for ${path}`);
  }
  get(path, opts) { return this.request('GET', path, opts); }
  async login(user, pass) {
    await this.get('/wp-login.php'); // sets wordpress_test_cookie
    const r = await this.request('POST', '/wp-login.php', { body: { log: user, pwd: pass, rememberme: 'forever', 'wp-submit': 'Log In', testcookie: '1', redirect_to: BASE + '/' } });
    if (![...this.jar.keys()].some(k => k.startsWith('wordpress_logged_in_'))) throw new Error(`login failed for ${user} (status ${r.status})`);
    const n = await this.get('/wp-admin/admin-ajax.php?action=rest-nonce');
    this.nonce = n.status === 200 ? n.text.trim() : '';
    return this;
  }
}

/* ── results ── */
const results = [];
function check(rule, who, pass, detail) {
  results.push({ rule, who, pass: !!pass, detail });
}
const title = html => { const m = /<title[^>]*>([\s\S]*?)<\/title>/i.exec(html || ''); return m ? m[1].trim() : ''; };
const pathOf = u => { try { return new URL(u, BASE).pathname; } catch (e) { return u || ''; } };
// wp-admin refused: WordPress' 403 "Sorry, you are not allowed", or a redirect away from wp-admin.
function refused(r) {
  if (r.status === 403) return true;
  if (r.status >= 300 && r.status < 400 && r.location && !pathOf(r.location).startsWith('/wp-admin/')) return true;
  return /Sorry, you are not allowed/i.test(r.text);
}
// A valid nonce for this user (tests/e2e/mu-plugin.php, throwaway site only): with it a refusal
// proves the capability check behind check_admin_referer(), not just the nonce.
async function mint(sess, action) {
  const r = await sess.get(`/wp-admin/admin-ajax.php?action=pg_e2e_nonce&for=${encodeURIComponent(action)}`);
  return r.status === 200 && /^[0-9a-f]{10}$/.test(r.text.trim()) ? r.text.trim() : '';
}
const ids = r => (Array.isArray(r.data) ? r.data : (r.data && Array.isArray(r.data.data) ? r.data.data : [])).map(m => m.id);
const decode = h => h.replace(/&#0?38;|&amp;/g, '&');
const PNG = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==', 'base64');

(async () => {
  const U = FX.users, PW = FX.password;
  const visitor = new Session('visitor');
  const s = {};
  for (const key of ['admin', 'editor', 'author', 'contributor', 'subscriber', 'subscriber2', 'unverified', 'unverified2', 'writer', 'applicant', 'editor2', 'managed', 'badger']) {
    s[key] = await new Session(key).login(U[key].login, PW);
  }

  /* 1. Contact messages (names, emails, phone numbers): editors and admins only. */
  const contactList = '/wp-admin/edit.php?post_type=pg_contact_msg';
  for (const who of ['contributor', 'author', 'subscriber']) {
    const r = await s[who].get(contactList);
    check('contact messages screen refused', who, refused(r) && !r.text.includes(FX.contact_title), `status ${r.status}${r.location ? ' -> ' + pathOf(r.location) : ''}`);
    const e = await s[who].get(`/wp-admin/post.php?post=${FX.contact_id}&action=edit`);
    check('contact message edit screen refused', who, refused(e) && !e.text.includes(FX.contact_title), `status ${e.status}`);
  }
  for (const who of ['editor', 'admin']) {
    const r = await s[who].get(contactList);
    check('contact messages screen allowed (control)', who, r.status === 200 && r.text.includes(FX.contact_title), `status ${r.status}`);
  }

  /* 2. Profile entries list (every member's entries, private ones too): administrators only. */
  const entriesList = '/wp-admin/edit.php?post_type=pg_experience';
  for (const who of ['contributor', 'author', 'editor', 'subscriber']) {
    const r = await s[who].get(entriesList);
    check('pg_experience list refused', who, refused(r) && !r.text.includes(FX.entry_title), `status ${r.status}${r.location ? ' -> ' + pathOf(r.location) : ''}`);
  }
  {
    const r = await s.admin.get(entriesList);
    check('pg_experience list allowed (control)', 'admin', r.status === 200 && r.text.includes(FX.entry_title), `status ${r.status}`);
  }

  /* 3. /courses/instructor/<id>/ must not name people who do not teach. */
  for (const who of ['subscriber', 'contributor', 'author']) {
    const r = await visitor.get(`/courses/instructor/${U[who].id}/`, { follow: true });
    const t = title(r.text);
    check('instructor page does not leak a non-instructor', who, !t.includes(U[who].name) && !r.text.includes(U[who].name), `status ${r.status}, title "${t}"`);
  }
  {
    const r = await visitor.get(`/courses/instructor/${U.editor.id}/`, { follow: true });
    check('instructor page names the instructor (control)', 'editor', r.status === 200 && title(r.text).includes(U.editor.name), `status ${r.status}, title "${title(r.text)}"`);
  }

  /* 4. Members who open wp-admin land on their own profile. */
  for (const who of ['subscriber', 'unverified']) {
    const r = await s[who].get('/wp-admin/index.php');
    const want = `/in/${U[who].slug}/`;
    check('subscriber wp-admin redirected to /in/<slug>/', who, r.status === 302 && pathOf(r.location) === want, `status ${r.status} -> ${r.location ? pathOf(r.location) : '(none)'}, want ${want}`);
  }
  {
    const r = await s.contributor.get('/wp-admin/index.php');
    check('staff keep the dashboard (control)', 'contributor', r.status === 200, `status ${r.status}`);
  }

  /* 5. REST: nobody writes another member's profile. */
  const entryPath = `${NS}/profile/experience/${FX.entry}`;
  for (const who of ['subscriber', 'contributor', 'author', 'editor']) {
    const p = await s[who].request('PATCH', entryPath, { json: { title: `Hijacked by ${who}` } });
    check('REST profile write for another user is 403', who, p.status === 403, `PATCH ${p.status} ${p.data && p.data.code || ''}`);
    const d = await s[who].request('DELETE', entryPath);
    check('REST profile delete for another user is 403', who, d.status === 403, `DELETE ${d.status} ${d.data && d.data.code || ''}`);
  }
  {
    const p = await visitor.request('PATCH', entryPath, { json: { title: 'Hijacked by visitor' } });
    check('REST profile write as visitor is refused', 'visitor', p.status === 401 || p.status === 403, `PATCH ${p.status}`);
    const own = await s.subscriber2.request('PATCH', entryPath, { json: { title: FX.entry_title, company: 'E2E Ltd', start: '2020-01', current: true } });
    check('REST profile write by the owner (control)', 'subscriber2', own.status === 200, `PATCH ${own.status} ${own.data && own.data.code || ''}`);
  }

  /* 6. Completing a lesson needs it opened first. */
  {
    const en = await s.subscriber.request('POST', `${NS}/courses/${FX.course}/enrolment`);
    check('enrol in the course (setup)', 'subscriber', en.status === 200, `POST enrolment ${en.status} ${en.data && en.data.code || ''}`);
    const c = await s.subscriber.request('POST', `${NS}/courses/lessons/${FX.lesson}/completion`);
    check('completion of an unopened lesson is 403', 'subscriber', c.status === 403 && c.data && c.data.code === 'pg_courses_not_opened', `POST completion ${c.status} ${c.data && c.data.code || ''}`);

    await s.subscriber2.request('POST', `${NS}/courses/${FX.course}/enrolment`);
    const open = await s.subscriber2.get(FX.lesson_url, { follow: true });
    const done = await s.subscriber2.request('POST', `${NS}/courses/lessons/${FX.lesson}/completion`);
    check('completion after opening the lesson (control)', 'subscriber2', open.status === 200 && done.status === 200, `lesson page ${open.status}, POST completion ${done.status} ${done.data && done.data.code || ''}`);
  }

  /* 7. Member privacy (ARC-10, ARC-11): email private by default, profiles not public before onboarding. */
  {
    const other = U.subscriber2, email = `${other.login}@example.test`;
    const pv = await visitor.get(`/in/${other.slug}/`, { follow: true });
    check('profile not public before onboarding', 'visitor', !pv.text.includes(other.name) && !pv.text.includes(email), `status ${pv.status}, title "${title(pv.text)}"`);
    const pm = await s.subscriber.get(`/in/${other.slug}/`, { follow: true });
    check('member profile visible to a verified member (control)', 'subscriber', pm.status === 200 && pm.text.includes(other.name), `status ${pm.status}`);
    check('member email not on the profile page', 'subscriber', !pm.text.includes(email), `status ${pm.status}`);
    const mine = await s.subscriber.get(`/in/${U.subscriber.slug}/`, { follow: true });
    check('own profile links the requests to write and teach (#6458)', 'subscriber', mine.status === 200 && mine.text.includes('/articles/mine/#pg-apply-write-h') && mine.text.includes('/instructor/dashboard/#pg-apply-teach-h'), `status ${mine.status}`);
    check('nobody else\'s profile shows them', 'subscriber', !pm.text.includes('#pg-apply-'), `status ${pm.status}`);
    for (const who of ['visitor', 'subscriber', 'author']) {
      const sess = who === 'visitor' ? visitor : s[who];
      const r = await sess.get(`${NS}/profile/users/${other.slug}`);
      check('REST profile hides the member email', who, !r.text.includes(email) && !(r.data && r.data.email), `GET ${r.status}`);
    }
  }

  /* 8. /profile/settings/: members only, every form needs its nonce. */
  {
    /* 7223: the anonymous homepage cache must only ever replay the site root. Prime it with / (twice,
       so the second is a HIT where the cache is on), then the other front-page-query routes must not
       come out of it. */
    {
      await visitor.get('/');
      const home = await visitor.get('/');
      for (const route of ['/register/', '/profile/settings/', '/badges/']) {
        const r = await visitor.get(route);
        check(`page cache: ${route} is not served from the homepage cache`, 'visitor', r.xcache !== 'HIT' && r.text !== home.text, `status ${r.status}, X-Cache "${r.xcache}"`);
      }
    }
    const r = await visitor.get('/profile/settings/');
    check('settings need a login', 'visitor', r.status === 302 && /wp-login\.php/.test(r.location || ''), `status ${r.status} -> ${r.location ? pathOf(r.location) : '(none)'}`);
    for (const [action, fields] of [['email', { email: 'taken-over@example.test', current_password: PW }], ['password', { current_password: PW, new_password: 'Hijack-pass-999', confirm_password: 'Hijack-pass-999' }], ['delete', { current_password: PW, confirm: '1' }]]) {
      const p = await s.subscriber.request('POST', '/profile/settings/', { body: Object.assign({ pgp_action: action }, fields) });
      check(`settings "${action}" form refused without nonce`, 'subscriber', p.status === 403, `POST ${p.status}`);
    }
    const again = await new Session('subscriber-again').login(U.subscriber.login, PW).then(() => true, () => false);
    check('password unchanged after the refused forms', 'subscriber', again, again ? 'login still works' : 'login failed');

    // Weekly learning reminders (card #6512): on by default, the form needs its nonce, and the
    // one-click stop link only works with the member's own signed token.
    const ticked = html => /<input type="checkbox" id="pgp-reminders" name="reminders" value="1" checked/.test(html);
    const before = await s.subscriber2.get('/profile/settings/');
    check('reminders: on by default in /profile/settings/', 'subscriber2', before.status === 200 && ticked(before.text), `status ${before.status}`);
    const noNonce = await s.subscriber2.request('POST', '/profile/settings/', { body: { pgp_action: 'reminders' } });
    const still = await s.subscriber2.get('/profile/settings/');
    check('reminders: turning them off refused without nonce', 'subscriber2', noNonce.status === 403 && ticked(still.text), `POST ${noNonce.status}`);
    const forged = await visitor.get(`/courses/reminders/stop/?u=${U.subscriber2.id}&t=${'0'.repeat(64)}`);
    const after = await s.subscriber2.get('/profile/settings/');
    check('reminders: a forged stop link changes nothing', 'visitor', forged.status === 403 && ticked(after.text), `GET ${forged.status}`);
    const n = await mint(s.subscriber2, 'pg_profiles_reminders');
    const off = await s.subscriber2.request('POST', '/profile/settings/', { body: { pgp_action: 'reminders', _pgp_nonce: n } });
    const now = await s.subscriber2.get('/profile/settings/');
    check('reminders: the member turns them off (control)', 'subscriber2', off.status === 302 && /saved=reminders/.test(off.location || '') && now.status === 200 && !ticked(now.text), `POST ${off.status} -> ${off.location ? pathOf(off.location) : '(none)'}`);
    const on = await s.subscriber2.request('POST', '/profile/settings/', { body: { pgp_action: 'reminders', _pgp_nonce: n, reminders: '1' } });
    check('reminders: and on again (control)', 'subscriber2', on.status === 302 && ticked((await s.subscriber2.get('/profile/settings/')).text), `POST ${on.status}`);
  }

  /* 9. A few more writes that must stay closed. */
  for (const who of ['visitor', 'subscriber', 'contributor', 'author']) {
    const sess = who === 'visitor' ? visitor : s[who];
    const r = await sess.request('POST', `${NS}/courses`, { json: { title: `E2E course by ${who}`, status: 'draft' } });
    check('REST create course refused', who, r.status === 401 || r.status === 403, `POST /courses ${r.status} ${r.data && r.data.code || ''}`);
  }
  {
    const r = await s.unverified.request('POST', `${NS}/profile/users/${U.editor.slug}/follow`);
    check('unverified member cannot follow', 'unverified', r.status === 403, `POST follow ${r.status} ${r.data && r.data.code || ''}`);
  }

  /* 10. pg_writer (inc/articles/roles.php): writes and submits articles, uploads own images; nothing else. */
  {
    const W = s.writer;
    const draft = await W.request('POST', '/wp-json/wp/v2/pg_article', { json: { title: 'E2E writer draft', content: 'Written by the writer.', status: 'draft' } });
    const mine = draft.data && draft.data.id;
    check('writer creates a draft article (control)', 'writer', draft.status === 201 && mine, `POST pg_article ${draft.status} ${draft.data && draft.data.code || ''}`);
    const submit = await W.request('POST', `/wp-json/wp/v2/pg_article/${mine}`, { json: { status: 'pending' } });
    check('writer submits it for review (control)', 'writer', submit.status === 200 && submit.data.status === 'pending', `status ${submit.status} -> ${submit.data && submit.data.status}`);
    const pub = await W.request('POST', `/wp-json/wp/v2/pg_article/${mine}`, { json: { status: 'publish' } });
    check('writer cannot publish over REST', 'writer', pub.status === 403, `POST status=publish ${pub.status} ${pub.data && pub.data.code || ''}`);
    const pubNew = await W.request('POST', '/wp-json/wp/v2/pg_article', { json: { title: 'E2E writer straight to publish', status: 'publish' } });
    check('writer cannot create a published article', 'writer', pubNew.status === 403, `POST ${pubNew.status} ${pubNew.data && pubNew.data.code || ''}`);
    const pn = await mint(W, `pg_articles_publish_${mine}`);
    const pubAction = await W.request('POST', '/wp-admin/admin-post.php', { body: { action: 'pg_articles_publish', post_id: String(mine), _wpnonce: pn } });
    check('writer cannot publish from My articles, even with a valid nonce', 'writer', pn && pubAction.status === 403, `POST ${pubAction.status}`);
    const still = await s.admin.get(`/wp-json/wp/v2/pg_article/${mine}?context=edit`);
    check('the writer\'s article is still pending review', 'admin', still.status === 200 && still.data.status === 'pending', `status ${still.data && still.data.status}`);

    const other = await W.request('POST', `/wp-json/wp/v2/pg_article/${FX.article}`, { json: { title: 'Hijacked by writer' } });
    check('writer cannot edit someone else\'s article (REST)', 'writer', other.status === 403, `POST ${other.status} ${other.data && other.data.code || ''}`);
    const otherScreen = await W.get(`/wp-admin/post.php?post=${FX.article}&action=edit`);
    check('writer cannot open someone else\'s article in the editor', 'writer', refused(otherScreen), `status ${otherScreen.status}`);
    const un = await mint(W, `pg_articles_unpublish_${FX.article}`);
    const unAction = await W.request('POST', '/wp-admin/admin-post.php', { body: { action: 'pg_articles_unpublish', post_id: String(FX.article), _wpnonce: un } });
    check('writer cannot unpublish someone else\'s article, even with a valid nonce', 'writer', un && unAction.status === 403, `POST ${unAction.status}`);

    const up = await W.request('POST', '/wp-json/wp/v2/media', { raw: PNG, headers: { 'Content-Type': 'image/png', 'Content-Disposition': 'attachment; filename="e2e-writer.png"' } });
    const img = up.data && up.data.id;
    check('writer uploads an image (control)', 'writer', up.status === 201 && img, `POST media ${up.status} ${up.data && up.data.code || ''}`);
    const lib = await W.get('/wp-json/wp/v2/media?per_page=100');
    check('writer\'s media library (REST): own image only', 'writer', lib.status === 200 && ids(lib).includes(img) && !ids(lib).includes(FX.media), `GET ${lib.status}, ids ${ids(lib).join(',')}`);
    const modal = await W.request('POST', '/wp-admin/admin-ajax.php', { body: { action: 'query-attachments', 'query[posts_per_page]': '100' } });
    check('writer\'s media modal: own image only', 'writer', modal.data && modal.data.success && ids(modal).includes(img) && !ids(modal).includes(FX.media), `ids ${ids(modal).join(',')}`);
    const screen = await W.get('/wp-admin/upload.php?mode=list');
    check('writer\'s Media screen: not the admin\'s image', 'writer', screen.status === 200 && !screen.text.includes(FX.media_title), `status ${screen.status}`);
    const alt = await W.request('POST', `/wp-json/wp/v2/media/${FX.media}`, { json: { alt_text: 'Hijacked by writer' } });
    check('writer cannot edit someone else\'s image', 'writer', alt.status === 403, `POST ${alt.status} ${alt.data && alt.data.code || ''}`);
    const adminLib = await s.admin.get('/wp-json/wp/v2/media?per_page=100');
    check('the admin sees every image (control)', 'admin', ids(adminLib).includes(FX.media) && ids(adminLib).includes(img), `ids ${ids(adminLib).join(',')}`);

    const cm = await W.get(contactList);
    check('contact messages screen refused', 'writer', refused(cm) && !cm.text.includes(FX.contact_title), `status ${cm.status}${cm.location ? ' -> ' + pathOf(cm.location) : ''}`);
    const users = await W.get('/wp-admin/users.php');
    check('Users screen refused', 'writer', refused(users) && !users.text.includes(U.subscriber2.name), `status ${users.status}`);
  }

  /* 11. Users → Requests (inc/profiles/applications.php): promote_users only, nonce + edit_user. */
  {
    const A = U.applicant, reqScreen = '/wp-admin/users.php?page=pg-applications';
    for (const who of ['editor', 'author', 'contributor', 'writer', 'subscriber', 'applicant']) {
      const r = await s[who].get(reqScreen);
      check('Requests screen refused', who, refused(r) && !r.text.includes('E2E: I would like to'), `status ${r.status}${r.location ? ' -> ' + pathOf(r.location) : ''}`);
    }
    const screen = await s.admin.get(reqScreen);
    check('Requests screen lists the open requests (control)', 'admin', screen.status === 200 && screen.text.includes(A.name) && screen.text.includes('E2E: I would like to write') && screen.text.includes('E2E: I would like to teach'), `status ${screen.status}`);
    const decide = (sess, type, decision, extra = {}) => sess.request('POST', '/wp-admin/admin-post.php', { body: Object.assign({ action: 'pg_profiles_decide', user_id: String(A.id), type, decision }, extra) });
    for (const who of ['editor', 'subscriber', 'applicant']) {
      const plain = await decide(s[who], 'write', 'approve');
      check('approving a request without the nonce is refused', who, plain.status === 403, `POST ${plain.status}`);
      const n = await mint(s[who], `pg_profiles_decide_${A.id}_write`);
      const r = await decide(s[who], 'write', 'approve', { _wpnonce: n });
      check('approving a request with a valid nonce but no promote_users is refused', who, n && r.status === 403, `POST ${r.status}`);
    }
    const before = await s.applicant.get('/wp-admin/post-new.php?post_type=pg_article');
    check('the applicant cannot write yet', 'applicant', refused(before), `status ${before.status}${before.location ? ' -> ' + pathOf(before.location) : ''}`);

    const nonceOf = (html, type) => { const m = new RegExp(`name="user_id" value="${A.id}" />\\s*<input type="hidden" name="type" value="${type}" />[\\s\\S]*?name="_wpnonce" value="([0-9a-f]+)"`).exec(html); return m ? m[1] : ''; };
    const ok = await decide(s.admin, 'write', 'approve', { _wpnonce: nonceOf(screen.text, 'write') });
    check('the admin approves "write" (control)', 'admin', ok.status === 302 && /pg_done=approved/.test(ok.location || ''), `POST ${ok.status} -> ${ok.location || ''}`);
    const after = await s.applicant.get('/wp-admin/post-new.php?post_type=pg_article');
    check('approved: the applicant can write now (pg_writer)', 'applicant', after.status === 200, `status ${after.status}`);
    const no = await decide(s.admin, 'teach', 'decline', { _wpnonce: nonceOf(screen.text, 'teach'), note: 'E2E: not yet' });
    check('the admin declines "teach" (control)', 'admin', no.status === 302 && /pg_done=declined/.test(no.location || ''), `POST ${no.status} -> ${no.location || ''}`);
    const dash = await s.applicant.get('/instructor/dashboard/');
    check('declined: the applicant has no instructor tools', 'applicant', !/Create your first course|Courses I teach/.test(dash.text), `status ${dash.status}`);
  }

  /* 12. Users screen row actions (inc/profiles/users-admin.php): nonce + edit_user for that member. */
  {
    const T = U.unverified2;
    const act = (sess, d, uid, nonce) => sess.get(`/wp-admin/admin-post.php?action=pg_profiles_user&do=${d}&user_id=${uid}${nonce ? `&_wpnonce=${nonce}` : ''}`);
    for (const who of ['editor', 'author', 'subscriber']) {
      const r = await s[who].get('/wp-admin/users.php');
      check('Users screen refused', who, refused(r) && !r.text.includes(T.name), `status ${r.status}${r.location ? ' -> ' + pathOf(r.location) : ''}`);
    }
    for (const who of ['admin', 'editor']) {
      const r = await act(s[who], 'verify', T.id);
      check('"Mark verified" without the nonce is refused', who, r.status === 403, `GET ${r.status}`);
    }
    for (const [who, d, target] of [['editor', 'verify', T], ['author', 'hide', U.subscriber2], ['subscriber', 'hide', U.subscriber2], ['writer', 'resend', T]]) {
      const n = await mint(s[who], `pg_profiles_user_${d}_${target.id}`);
      const r = await act(s[who], d, target.id, n);
      check(`"${d}" on another member with a valid nonce but no edit_user is refused`, who, n && r.status === 403, `GET ${r.status}`);
    }
    // on themselves: edit_user is true for your own account, so the handler must ask for more
    {
      const n = await mint(s.unverified, `pg_profiles_user_verify_${U.unverified.id}`);
      const r = await act(s.unverified, 'verify', U.unverified.id, n);
      const f = await s.unverified.request('POST', `${NS}/profile/users/${U.editor.slug}/follow`);
      check('an unverified member cannot mark themselves verified', 'unverified', n && r.status === 403 && f.status === 403, `GET ${r.status}, then follow ${f.status}`);
    }

    const list = await s.admin.get('/wp-admin/users.php');
    const link = d => { const m = new RegExp(`href="([^"]*action=pg_profiles_user(?:&#0?38;|&amp;|&)do=${d}(?:&#0?38;|&amp;|&)user_id=${T.id}(?:&#0?38;|&amp;|&)_wpnonce=[0-9a-f]+)"`).exec(list.text); return m ? decode(m[1]) : ''; };
    check('the Users screen offers Resend / Mark verified / Hide for the member (control)', 'admin', list.status === 200 && link('resend') && link('verify') && link('hide'), `status ${list.status}`);
    const resend = await s.admin.get(link('resend'));
    check('the admin resends the confirmation link (control)', 'admin', resend.status === 302 && /pg_user_done=sent/.test(resend.location || ''), `GET ${resend.status} -> ${resend.location || ''}`);
    const beforeF = await s.unverified2.request('POST', `${NS}/profile/users/${U.editor.slug}/follow`);
    const verify = await s.admin.get(link('verify'));
    const afterF = await s.unverified2.request('POST', `${NS}/profile/users/${U.editor.slug}/follow`);
    check('the admin marks the member verified (control)', 'admin', verify.status === 302 && /pg_user_done=verified/.test(verify.location || '') && beforeF.status === 403 && afterF.status === 200, `GET ${verify.status}, follow before ${beforeF.status}, after ${afterF.status}`);

    const seenBefore = await s.subscriber.get(`/in/${T.slug}/`, { follow: true });
    const hide = await s.admin.get(link('hide'));
    const seen = await s.subscriber.get(`/in/${T.slug}/`, { follow: true });
    check('the admin hides the profile (control)', 'admin', seenBefore.text.includes(T.name) && hide.status === 302 && /pg_user_done=hidden/.test(hide.location || '') && !seen.text.includes(T.name), `member saw it before: ${seenBefore.text.includes(T.name)}, GET ${hide.status}, after: ${seen.text.includes(T.name)}`);
    const n = await mint(s.unverified2, `pg_profiles_user_unhide_${T.id}`);
    const self = await act(s.unverified2, 'unhide', T.id, n);
    const list2 = await s.admin.get('/wp-admin/users.php');
    const m = new RegExp(`href="([^"]*action=pg_profiles_user(?:&#0?38;|&amp;|&)do=unhide(?:&#0?38;|&amp;|&)user_id=${T.id}(?:&#0?38;|&amp;|&)_wpnonce=[0-9a-f]+)"`).exec(list2.text);
    check('a hidden member cannot show their own profile again', 'unverified2', n && self.status === 403 && m, `GET ${self.status}, still hidden: ${!!m}`);
    const show = m ? await s.admin.get(decode(m[1])) : { status: 0 };
    check('the admin shows the profile again (control)', 'admin', show.status === 302 && /pg_user_done=shown/.test(show.location || ''), `GET ${show.status} -> ${show.location || ''}`);
  }

  /* 13. Scrutiny (card #6389): the audit part is staff-only, only pg_moderate decides, only the
     person concerned responds (once). */
  {
    const SC = FX.scrutiny, mail = FX.scrutiny_email, T = U.subscriber2;
    const tab = '/wp-admin/admin.php?page=pg-moderation&tab=scrutiny';
    for (const who of ['visitor', 'subscriber', 'contributor', 'author', 'writer']) {
      const sess = who === 'visitor' ? visitor : s[who];
      const r = await sess.get(tab);
      check('Scrutiny tab (audit log) refused', who, (refused(r) || (who === 'visitor' && r.status === 302)) && !r.text.includes(mail) && !r.text.includes(SC.pending.text), `status ${r.status}${r.location ? ' -> ' + pathOf(r.location) : ''}`);
    }
    {
      const r = await s.editor.get(tab);
      check('Scrutiny tab shows the item and its audit log (control)', 'editor', r.status === 200 && r.text.includes(SC.pending.text) && r.text.includes(mail), `status ${r.status}`);
    }
    // never via REST, feeds or queries, for anyone without pg_moderate
    for (const who of ['visitor', 'subscriber', 'author']) {
      const sess = who === 'visitor' ? visitor : s[who];
      const leaks = [];
      for (const path of ['/wp-json/wp/v2/pg_scrutiny', `/wp-json/wp/v2/pg_scrutiny/${SC.pending.id}`, `/wp-json/wp/v2/search?search=E2E%20scrutiny`, '/?post_type=pg_scrutiny', '/?feed=rss2&post_type=pg_scrutiny', '/?s=E2E+scrutiny', `/?p=${SC.pending.id}`, '/feed/']) {
        const r = await sess.get(path, { follow: true });
        if (r.text.includes(mail) || r.text.includes(SC.pending.text) || r.text.includes('8d4c')) leaks.push(`${path} (${r.status})`);
      }
      check('scrutiny items and the submitter email are not in REST, feeds or queries', who, leaks.length === 0, leaks.join(', ') || '8 URLs checked');
      if (who !== 'visitor') {
        const p = await sess.get(`/in/${T.slug}/`, { follow: true });
        check('profile: the published item shows, the pending one and the email do not', who, p.text.includes(SC.published.text) && !p.text.includes(SC.pending.text) && !p.text.includes(mail), `status ${p.status}`);
      }
    }
    // only pg_moderate decides: a valid nonce is not enough
    const decide = (sess, nonce, item, d) => sess.request('POST', '/wp-admin/admin-post.php', { body: { action: 'pg_scrutiny_decide', item: String(item), do: d, note: 'e2e', _wpnonce: nonce } });
    for (const who of ['subscriber', 'subscriber2', 'contributor', 'author', 'writer']) {
      const n = await mint(s[who], `pg_scrutiny_decide_${SC.pending.id}`);
      const r = await decide(s[who], n, SC.pending.id, 'approve');
      check('approving a scrutiny item without pg_moderate is refused', who, n && r.status === 403, `POST ${r.status}`);
    }
    {
      const r = await decide(s.editor, '', SC.pending.id, 'approve');
      check('approving without the nonce is refused', 'editor', r.status === 403, `POST ${r.status}`);
      const p0 = await s.subscriber.get(`/in/${T.slug}/`, { follow: true });
      check('still not public after the refused attempts', 'subscriber', !p0.text.includes(SC.pending.text), `status ${p0.status}`);
      const n = await mint(s.editor, `pg_scrutiny_decide_${SC.pending.id}`);
      const ok = await decide(s.editor, n, SC.pending.id, 'approve');
      const p1 = await s.subscriber.get(`/in/${T.slug}/`, { follow: true });
      check('the editor approves; it is public (control)', 'editor', ok.status === 302 && /pgs_done=approved/.test(ok.location || '') && p1.text.includes(SC.pending.text), `POST ${ok.status} -> ${ok.location || ''}`);
    }
    // response: the person concerned only, once
    const respond = (sess, nonce, body) => sess.request('POST', '/wp-admin/admin-post.php', { body: { action: 'pg_scrutiny_respond', item: String(SC.published.id), body, _wpnonce: nonce } });
    {
      const r = await respond(visitor, '', 'E2E visitor response');
      check('a visitor cannot respond (sent to log in)', 'visitor', r.status === 302 && /wp-login\.php/.test(r.location || ''), `POST ${r.status} -> ${r.location || ''}`);
    }
    for (const who of ['subscriber', 'author', 'editor']) {
      const n = await mint(s[who], `pg_scrutiny_respond_${SC.published.id}`);
      const r = await respond(s[who], n, `E2E response by ${who} 3f1a`);
      check('a response by someone not concerned is refused', who, n && r.status === 403, `POST ${r.status}`);
    }
    {
      const n = await mint(s.subscriber2, `pg_scrutiny_respond_${SC.published.id}`);
      const r = await respond(s.subscriber2, n, 'E2E owner response 7c2d');
      const again = await respond(s.subscriber2, n, 'E2E second response 9e9e');
      const p = await s.subscriber.get(`/in/${T.slug}/`, { follow: true });
      check('the person concerned responds once (control)', 'subscriber2', r.status === 302 && /pgs=responded/.test(r.location || '') && p.text.includes('E2E owner response 7c2d') && !p.text.includes('9e9e') && !p.text.includes('3f1a') && /pgs=response_already/.test(again.location || ''), `POST ${r.status}, second ${again.status} -> ${again.location || ''}`);
    }
  }

  /* 14. Portfolios (inc/projects/, #6388): who creates, edits, confirms and deletes; private portfolios stay private. */
  {
    const P = FX.project, SECRET = FX.secret_role;
    const post = (sess, action, fields, nonce) => sess.request('POST', '/wp-admin/admin-post.php', { body: Object.assign({ action: `pg_projects_${action}`, project_id: String(P) }, fields, nonce ? { _pgj_nonce: nonce } : {}) });
    const page = await visitor.get(FX.project_url);
    check('project page shows the public contribution (control)', 'visitor', page.status === 200 && page.text.includes(FX.project_title) && page.text.includes(U.subscriber.name), `status ${page.status}`);
    check('project page hides a private portfolio\'s contribution', 'visitor', !page.text.includes(SECRET) && !page.text.includes(U.subscriber2.name), `status ${page.status}`);
    for (const who of ['visitor', 'subscriber', 'author']) {
      const sess = who === 'visitor' ? visitor : s[who];
      const one = await sess.get(`/wp-json/wp/v2/pg_project/${P}`);
      const list = await sess.get('/wp-json/wp/v2/pg_project?per_page=100');
      const prof = await sess.get(`${NS}/profile/users/${U.subscriber2.slug}`);
      const leak = [one, list, prof].some(r => r.text.includes(SECRET) || r.text.includes('_pg_project_contributions'));
      check('REST does not leak a private portfolio', who, one.status === 200 && !leak && !(one.data && 'author' in one.data), `GET item ${one.status}, list ${list.status}, profile ${prof.status}`);
    }
    {
      const own = await s.subscriber2.get(FX.project_url);
      check('the member sees their own private contribution (control)', 'subscriber2', own.status === 200 && own.text.includes(SECRET), `status ${own.status}`);
    }

    // a missing nonce, and a visitor, are refused
    {
      const r = await post(s.subscriber2, 'contribution', { role: 'Hijacked', contribution: 'x' });
      check('portfolio form without the nonce is refused', 'subscriber2', r.status === 403, `POST ${r.status}`);
      const v = await post(visitor, 'create', { title: 'E2E visitor project', kind: 'project', role: 'r', contribution: 'c' });
      check('portfolio form as a visitor is refused', 'visitor', v.status === 403, `POST ${v.status}`);
    }
    // editing someone else's contribution: refused for every role, even with a valid nonce
    for (const who of ['subscriber', 'author', 'editor']) {
      const n = await mint(s[who], 'pg_projects_contribution');
      const r = await post(s[who], 'contribution', { user_id: String(U.subscriber2.id), role: `Hijacked by ${who}`, contribution: 'x' }, n);
      check('editing someone else\'s contribution is refused', who, n && r.status === 403, `POST ${r.status}`);
    }
    {
      const after = await s.subscriber2.get(FX.project_url);
      check('the contribution is unchanged after the refusals', 'subscriber2', after.text.includes(SECRET) && !/Hijacked by/.test(after.text), `status ${after.status}`);
      const n = await mint(s.subscriber2, 'pg_projects_contribution');
      const own = await post(s.subscriber2, 'contribution', { role: SECRET, contribution: 'Private work 5d1c, edited.', 'evidence_label[]': 'Report', 'evidence_url[]': 'https://example.org/report' }, n);
      check('the member edits their own contribution (control)', 'subscriber2', own.status === 303 && /pg_portfolio=updated/.test(own.location || ''), `POST ${own.status} -> ${own.location ? pathOf(own.location) : ''}`);
      const bad = await post(s.subscriber2, 'contribution', { role: SECRET, contribution: 'x', 'evidence_label[]': 'Bad', 'evidence_url[]': 'javascript:alert(1)' }, n);
      const still = await s.subscriber2.get(FX.project_url);
      check('a non-https evidence link is refused', 'subscriber2', bad.status === 303 && /pg_portfolio=invalid/.test(bad.location || '') && !still.text.includes('javascript:alert'), `POST ${bad.status} -> ${bad.location ? pathOf(bad.location) : ''}`);
    }
    // confirming: the creator (or staff), never someone else, never your own
    {
      const n2 = await mint(s.subscriber2, 'pg_projects_status');
      const r2 = await post(s.subscriber2, 'status', { user_id: String(U.subscriber.id), status: 'confirmed' }, n2);
      check('a contributor cannot confirm the creator\'s contribution', 'subscriber2', n2 && r2.status === 403, `POST ${r2.status}`);
      const n1 = await mint(s.subscriber, 'pg_projects_status');
      const self = await post(s.subscriber, 'status', { user_id: String(U.subscriber.id), status: 'confirmed' }, n1);
      check('the creator cannot confirm their own contribution', 'subscriber', self.status === 403, `POST ${self.status}`);
      const ok = await post(s.subscriber, 'status', { user_id: String(U.subscriber2.id), status: 'confirmed' }, n1);
      const seen = await s.subscriber2.get(FX.project_url);
      check('the creator confirms a contribution (control)', 'subscriber', ok.status === 303 && /pg_portfolio=confirmed/.test(ok.location || '') && seen.text.includes('pgj-status-confirmed'), `POST ${ok.status}`);
    }
    // the project itself: creator or staff
    {
      const n = await mint(s.subscriber2, 'pg_projects_update');
      const r = await post(s.subscriber2, 'update', { title: 'Hijacked project', kind: 'project' }, n);
      check('a contributor cannot edit the project', 'subscriber2', n && r.status === 403, `POST ${r.status}`);
      const ne = await mint(s.editor, 'pg_projects_update');
      const e = await post(s.editor, 'update', { title: FX.project_title, kind: 'product', url: 'https://example.org/kiosk', period: '2025–2026', description: 'Edited by staff.', skills: 'Solar' }, ne);
      check('staff edit the project (control)', 'editor', e.status === 303 && /pg_portfolio=project/.test(e.location || ''), `POST ${e.status}`);
      const nd = await mint(s.subscriber, 'pg_projects_delete');
      const d = await post(s.subscriber, 'delete', {}, nd);
      check('the creator cannot delete a project others contributed to', 'subscriber', d.status === 403, `POST ${d.status}`);
      const nd2 = await mint(s.subscriber2, 'pg_projects_delete');
      const d2 = await post(s.subscriber2, 'delete', {}, nd2);
      check('a contributor cannot delete the project', 'subscriber2', d2.status === 403, `POST ${d2.status}`);
      const still = await visitor.get(FX.project_url);
      check('the project still exists after the refusals', 'visitor', still.status === 200, `status ${still.status}`);
    }
    // creating: verified members only; REST writes: nobody but staff
    {
      const nu = await mint(s.unverified, 'pg_projects_create');
      const u = await post(s.unverified, 'create', { title: 'E2E unverified project', kind: 'project', role: 'r', contribution: 'c' }, nu);
      check('an unverified member cannot add to a portfolio', 'unverified', nu && u.status === 403, `POST ${u.status}`);
      for (const who of ['subscriber', 'author']) {
        const c = await s[who].request('POST', '/wp-json/wp/v2/pg_project', { json: { title: `E2E REST project by ${who}`, status: 'publish' } });
        const e = await s[who].request('POST', `/wp-json/wp/v2/pg_project/${P}`, { json: { title: 'Hijacked over REST' } });
        check('REST create/edit of projects refused', who, (c.status === 401 || c.status === 403) && (e.status === 401 || e.status === 403), `create ${c.status}, edit ${e.status}`);
      }
      const na = await mint(s.author, 'pg_projects_create');
      const a = await post(s.author, 'create', { title: 'E2E author project', kind: 'service', role: 'Owner', contribution: 'Runs it.' }, na);
      check('a verified member adds a project (control)', 'author', a.status === 303 && /pg_portfolio=added/.test(a.location || ''), `POST ${a.status} -> ${a.location ? pathOf(a.location) : ''}`);
    }
    // staff hide a project: gone for everyone else, back after "show"
    {
      const n = await mint(s.editor, 'pg_projects_hide');
      const nh = await mint(s.subscriber2, 'pg_projects_hide');
      const refusedHide = await post(s.subscriber2, 'hide', { hidden: '1' }, nh);
      check('a member cannot hide a project', 'subscriber2', refusedHide.status === 403, `POST ${refusedHide.status}`);
      await post(s.editor, 'hide', { hidden: '1' }, n);
      const gone = await visitor.get(FX.project_url);
      const goneRest = await visitor.get(`/wp-json/wp/v2/pg_project/${P}`);
      await post(s.editor, 'hide', { hidden: '0' }, n);
      const back = await visitor.get(FX.project_url);
      check('staff hide a project: 404 and not in REST, then back (control)', 'editor', gone.status === 404 && goneRest.status >= 400 && back.status === 200, `hidden ${gone.status}/${goneRest.status}, shown ${back.status}`);
    }
  }

  /* 15. The staff area /manage/ (inc/platform-manage.php, card #6457): editors and admins only; every
     action nonce + capability; editors never touch administrators or editors, never grant more than
     Writer. */
  {
    const M = U.managed, screens = ['/manage/', '/manage/members/', '/manage/messages/', '/manage/articles/'];
    const nobodies = ['subscriber', 'unverified', 'writer', 'contributor', 'author'];
    for (const path of screens) {
      const v = await visitor.get(path);
      check('/manage/ sends visitors to the login page (302)', 'visitor', v.status === 302 && /\/wp-login\.php/.test(v.location || ''), `${path} ${v.status} -> ${v.location ? pathOf(v.location) : '(none)'}`);
      for (const who of nobodies) {
        const r = await s[who].get(path);
        check('/manage/ is 403 without the capability', who, r.status === 403 && !r.text.includes(M.login) && !r.text.includes(FX.contact_title) && !r.text.includes(FX.pending_title), `${path} ${r.status}`);
      }
    }
    for (const who of ['editor', 'admin']) {
      const o = await s[who].get('/manage/');
      const m = await s[who].get('/manage/members/?s=' + M.login);
      const c = await s[who].get('/manage/messages/');
      const a = await s[who].get('/manage/articles/');
      check('/manage/ screens open for staff (control)', who, o.status === 200 && /Waiting for the team/.test(o.text) && m.status === 200 && m.text.includes(M.name) && c.status === 200 && c.text.includes(FX.contact_title) && a.status === 200 && a.text.includes(FX.pending_title),
        `overview ${o.status}, members ${m.status}, messages ${c.status}, articles ${a.status}`);
      check('the account menu offers Manage to staff (control)', who, /href="[^"]*\/manage\/">Manage<\/a>/.test(o.text), '');
    }
    {
      const home = await s.subscriber.get('/courses/', { follow: true });
      check('no Manage in the account menu for members', 'subscriber', home.status === 200 && !/\/manage\/">Manage</.test(home.text) && /My courses/.test(home.text), `status ${home.status}`);
    }

    // a member action, as a POST; nonce: true = a valid one minted for this user, a string = that nonce
    const roleOf = async uid => { const r = await s.admin.get(`/wp-json/wp/v2/users/${uid}?context=edit`); return r.data && r.data.roles ? r.data.roles.join(',') : `?${r.status}`; };
    const act = async (who, d, uid, { nonce = true, role = '', note = '' } = {}) => {
      const n = nonce === true ? await mint(s[who], `pg_manage_member_${d}_${uid}`) : (nonce || '');
      const body = { action: 'pg_manage_member', do: d, user_id: String(uid), role, note };
      if (n) body._wpnonce = n;
      return s[who].request('POST', '/wp-admin/admin-post.php', { body });
    };
    const memberActions = [['role', { role: 'pg_writer' }], ['verify'], ['resend'], ['hide'], ['unhide'], ['suspend'], ['unsuspend']];
    for (const who of ['subscriber', 'writer', 'contributor', 'author']) {
      for (const [d, extra] of memberActions) {
        const plain = await act(who, d, M.id, Object.assign({ nonce: false }, extra));
        check(`/manage/ "${d}" without the nonce is refused`, who, plain.status === 403, `POST ${plain.status}`);
        const r = await act(who, d, M.id, Object.assign({}, extra));
        check(`/manage/ "${d}" with a valid nonce but no capability is refused`, who, r.status === 403, `POST ${r.status}`);
      }
    }
    for (const d of ['hide', 'verify']) {
      const r = await act('admin', d, M.id, { nonce: false });
      check(`/manage/ "${d}" without the nonce is refused`, 'admin', r.status === 403, `POST ${r.status}`);
    }
    {
      const role = await roleOf(M.id);
      const f = await s.managed.request('POST', `${NS}/profile/users/${U.editor.slug}/follow`);
      check('after the refusals the member is unchanged', 'managed', role === 'subscriber' && f.status === 403, `role ${role}, follow ${f.status} (still unverified)`);
    }

    // editors: never administrators, other editors or themselves; nothing above Writer
    for (const [target, d, extra] of [['admin', 'hide'], ['admin', 'role', { role: 'subscriber' }], ['editor2', 'hide'], ['editor2', 'suspend'], ['editor2', 'role', { role: 'pg_writer' }], ['editor', 'unhide']]) {
      const r = await act('editor', d, U[target].id, extra || {});
      check(`editor cannot "${d}" ${target === 'editor' ? 'themself' : 'the ' + target}`, 'editor', r.status === 403, `POST ${r.status}`);
    }
    for (const role of ['editor', 'author', 'contributor', 'administrator']) {
      const r = await act('editor', 'role', M.id, { role });
      check(`editor cannot make a member ${role}`, 'editor', r.status === 403, `POST ${r.status}`);
    }
    {
      const r = await act('admin', 'role', M.id, { role: 'administrator' });
      check('nobody grants administrator from /manage/', 'admin', r.status === 403 && (await roleOf(M.id)) === 'subscriber', `POST ${r.status}`);
      const own = await act('admin', 'role', U.admin.id, { role: 'subscriber' });
      check('an administrator cannot change their own role here', 'admin', own.status === 403 && (await roleOf(U.admin.id)) === 'administrator', `POST ${own.status}`);
    }

    // controls: the editor uses every action on a member; the admin may also grant Author
    const page = await s.editor.get('/manage/members/?s=' + M.login);
    check('the members list offers the actions for the member (control)', 'editor', ['role', 'verify', 'resend', 'hide', 'suspend'].every(d => new RegExp(`name="do" value="${d}" />\\s*<input type="hidden" name="user_id" value="${M.id}"`).test(page.text)), `status ${page.status}`);
    const done = (r, key) => r.status === 302 && new RegExp(`done=${key}`).test(r.location || '') && pathOf(r.location) === '/manage/members/';
    {
      const r = await act('editor', 'role', M.id, { role: 'pg_writer' });
      const after = await roleOf(M.id);
      const back = await act('editor', 'role', M.id, { role: 'subscriber' });
      check('editor makes a member a Writer and back (control)', 'editor', done(r, 'role') && after === 'pg_writer' && done(back, 'role') && (await roleOf(M.id)) === 'subscriber', `POST ${r.status} -> ${after}, back ${back.status}`);
    }
    {
      const r = await act('editor', 'resend', M.id);
      check('editor resends the confirmation link (control)', 'editor', done(r, 'sent'), `POST ${r.status} -> ${r.location || ''}`);
      const before = await s.managed.request('POST', `${NS}/profile/users/${U.editor.slug}/follow`);
      const v = await act('editor', 'verify', M.id);
      const after = await s.managed.request('POST', `${NS}/profile/users/${U.editor.slug}/follow`);
      check('editor marks the member verified (control)', 'editor', done(v, 'verified') && before.status === 403 && after.status === 200, `POST ${v.status}, follow before ${before.status}, after ${after.status}`);
    }
    {
      const seenBefore = await s.subscriber.get(`/in/${M.slug}/`, { follow: true });
      const h = await act('editor', 'hide', M.id);
      const seen = await s.subscriber.get(`/in/${M.slug}/`, { follow: true });
      const un = await act('editor', 'unhide', M.id);
      const seenAgain = await s.subscriber.get(`/in/${M.slug}/`, { follow: true });
      check('editor hides the profile and shows it again (control)', 'editor', seenBefore.text.includes(M.name) && done(h, 'hidden') && !seen.text.includes(M.name) && done(un, 'shown') && seenAgain.text.includes(M.name), `seen before ${seenBefore.text.includes(M.name)}, hidden ${!seen.text.includes(M.name)}, again ${seenAgain.text.includes(M.name)}`);
    }
    {
      const sp = await act('editor', 'suspend', M.id, { note: 'E2E suspension' });
      const login = await new Session('managed-suspended').login(M.login, PW).then(() => true, () => false);
      const old = await s.managed.get('/profile/settings/');
      const un = await act('editor', 'unsuspend', M.id);
      const again = await new Session('managed-back').login(M.login, PW).then(() => true, () => false);
      check('editor suspends the member and lifts it (control)', 'editor', done(sp, 'suspended') && !login && old.status === 302 && done(un, 'unsuspended') && again, `POST ${sp.status}, login while suspended ${login}, old cookie ${old.status}, after ${again}`);
    }
    {
      const r = await act('admin', 'role', M.id, { role: 'author' });
      const after = await roleOf(M.id);
      await act('admin', 'role', M.id, { role: 'subscriber' });
      check('the admin may make a member an Author (control)', 'admin', done(r, 'role') && after === 'author' && (await roleOf(M.id)) === 'subscriber', `POST ${r.status} -> ${after}`);
      const e = await act('admin', 'hide', U.editor2.id);
      await act('admin', 'unhide', U.editor2.id);
      check('the admin may change an editor (control)', 'admin', done(e, 'hidden'), `POST ${e.status}`);
    }

    // contact messages: editors and admins, nonce per action and message
    const msg = async (who, d, nonce = true) => {
      const n = nonce === true ? await mint(s[who], `pg_manage_message_${d}_${FX.contact_id}`) : '';
      const body = { action: 'pg_manage_message', do: d, message: String(FX.contact_id) };
      if (n) body._wpnonce = n;
      return s[who].request('POST', '/wp-admin/admin-post.php', { body });
    };
    for (const who of ['subscriber', 'writer', 'contributor', 'author']) {
      for (const d of ['read', 'handled']) {
        const plain = await msg(who, d, false);
        const r = await msg(who, d);
        check(`/manage/ message "${d}" refused, with and without the nonce`, who, plain.status === 403 && r.status === 403, `POST ${plain.status} / ${r.status}`);
      }
    }
    {
      const plain = await msg('editor', 'handled', false);
      const h = await msg('editor', 'handled');
      const list = await s.editor.get('/manage/messages/?view=handled');
      const re = await msg('admin', 'reopen');
      const open = await s.admin.get('/manage/messages/?view=handled');
      check('editor marks a message handled, the admin reopens it (control)', 'editor', plain.status === 403 && h.status === 302 && /done=msg_handled/.test(h.location || '') && list.text.includes(FX.contact_title) && re.status === 302 && !open.text.includes(FX.contact_title), `no nonce ${plain.status}, POST ${h.status}, listed ${list.text.includes(FX.contact_title)}, reopen ${re.status}`);
      await msg('editor', 'unread');
      const link = /href="([^"]*\/manage\/messages\/\?message=\d+(?:&#0?38;|&amp;|&)_wpnonce=[0-9a-f]+)"/.exec((await s.editor.get('/manage/messages/?view=unread')).text);
      const view = link ? await s.editor.get(decode(link[1])) : { status: 0, text: '' };
      const unread = await s.editor.get('/manage/messages/?view=unread');
      check('opening a message from the inbox marks it read (control)', 'editor', !!link && view.status === 200 && /Phone \+31/.test(view.text) && !unread.text.includes(FX.contact_title), `open ${view.status}, still unread: ${unread.text.includes(FX.contact_title)}`);
    }

    // the review queue: the existing publish action, returning to /manage/articles/
    {
      for (const who of ['contributor', 'author', 'writer']) {
        const n = await mint(s[who], `pg_articles_publish_${FX.pending}`);
        const r = await s[who].request('POST', '/wp-admin/admin-post.php', { body: { action: 'pg_articles_publish', post_id: String(FX.pending), pg_from: 'manage', _wpnonce: n } });
        check('publishing someone else\'s article from the queue is refused, even with a valid nonce', who, n && r.status === 403, `POST ${r.status}`);
      }
      const q = await s.editor.get('/manage/articles/');
      const m = new RegExp(`name="post_id" value="${FX.pending}" />\\s*<input type="hidden" name="pg_from" value="manage" />\\s*<input type="hidden" id="_wpnonce" name="_wpnonce" value="([0-9a-f]+)"`).exec(q.text);
      const r = m ? await s.editor.request('POST', '/wp-admin/admin-post.php', { body: { action: 'pg_articles_publish', post_id: String(FX.pending), pg_from: 'manage', _wpnonce: m[1] } }) : { status: 0 };
      const st = await s.admin.get(`/wp-json/wp/v2/pg_article/${FX.pending}?context=edit`);
      check('editor publishes from the review queue and returns to it (control)', 'editor', r.status === 302 && pathOf(r.location) === '/manage/articles/' && /done=published/.test(r.location || '') && st.data && st.data.status === 'publish', `POST ${r.status} -> ${r.location || ''}, status ${st.data && st.data.status}`);
    }

    // "Send back" with a note (#6457): staff only (edit_others_pg_articles), never without the nonce,
    // never without a note; the article goes back to draft and its author sees the note
    {
      const SB = FX.sendback, NOTE = 'E2E note 4f6b: please shorten the intro.';
      const sendBack = (who, n, note) => s[who].request('POST', '/wp-admin/admin-post.php', { body: Object.assign({ action: 'pg_articles_send_back', post_id: String(SB), pg_from: 'manage', note }, n ? { _wpnonce: n } : {}) });
      const statusOf = async () => { const r = await s.admin.get(`/wp-json/wp/v2/pg_article/${SB}?context=edit`); return r.data && r.data.status; };
      for (const who of ['contributor', 'author', 'writer', 'subscriber']) { // the contributor wrote it and may edit it
        const n = await mint(s[who], `pg_articles_send_back_${SB}`);
        const r = await sendBack(who, n, NOTE);
        check('sending an article back is refused without the staff capability, even with a valid nonce', who, n && r.status === 403, `POST ${r.status}`);
      }
      const plain = await sendBack('editor', '', NOTE);
      check('sending an article back without the nonce is refused', 'editor', plain.status === 403 && (await statusOf()) === 'pending', `POST ${plain.status}`);
      const q = await s.editor.get('/manage/articles/');
      const m = new RegExp(`name="action" value="pg_articles_send_back" /><input type="hidden" name="post_id" value="${SB}" /><input type="hidden" name="pg_from" value="manage" /><input type="hidden" id="_wpnonce" name="_wpnonce" value="([0-9a-f]+)"`).exec(q.text);
      const empty = m ? await sendBack('editor', m[1], '  \n  ') : { status: 0 };
      const st0 = await statusOf();
      check('an empty note is refused; the article keeps waiting', 'editor', !!m && empty.status === 302 && pathOf(empty.location) === '/manage/articles/' && /done=note_missing/.test(empty.location || '') && new RegExp(`article=${SB}`).test(empty.location || '') && st0 === 'pending', `POST ${empty.status} -> ${empty.location || ''}, status ${st0}`);
      const form = empty.status === 302 ? await s.editor.get(new URL(empty.location, BASE).pathname + new URL(empty.location, BASE).search) : { text: '' };
      check('the refused note: the form is back open, its field marked invalid and tied to the error', 'editor', /<details class="pgm-sendback" open>/.test(form.text) && new RegExp(`aria-describedby="pgm-note-${SB}-hint pgm-note-${SB}-err" aria-invalid="true"`).test(form.text), '');
      const ok = m ? await sendBack('editor', m[1], NOTE) : { status: 0 };
      const st = await statusOf();
      check('editor sends it back with a note from the review queue; it is a draft (control)', 'editor', ok.status === 302 && pathOf(ok.location) === '/manage/articles/' && /done=sent_back/.test(ok.location || '') && st === 'draft', `POST ${ok.status} -> ${ok.location || ''}, status ${st}`);
      const mine = await s.contributor.get('/articles/mine/?status=draft');
      check('the author sees the note on their draft (control)', 'contributor', mine.status === 200 && mine.text.includes(NOTE), `status ${mine.status}`);
    }
  }

  /* 16. Member badges (inc/profiles/rank.php, badges.php): only public evidence counts, only the owner
     sees the score and breakdown, the tier filter of /manage/ is staff-only. */
  {
    const B = U.badger;
    const tierOn = html => { const m = /data-pg-badge="([a-z_-]+)"/.exec(html || ''); return m ? m[1] : ''; };
    const breakdown = t => /pgb-owner|Where your points come from|points of public evidence/.test(t || '');
    const restLeak = r => /"(breakdown|score|withheld)"/.test(r.text || '');
    const setPortfolio = async level => {
      const n = await mint(s.badger, 'pg_profiles_privacy');
      return s.badger.request('POST', '/profile/settings/', { body: { pgp_action: 'privacy', _pgp_nonce: n, 'privacy[portfolio]': level } });
    };
    const page = await visitor.get(`/in/${B.slug}/`);
    check('badges: the visitor sees the tier next to the name', 'visitor', page.status === 200 && page.text.includes(B.name) && tierOn(page.text) === 'member', `status ${page.status}, tier "${tierOn(page.text)}"`);
    check('badges: a private portfolio\'s confirmed contribution does not raise the public tier', 'visitor', tierOn(page.text) !== 'contributor' && !page.text.includes('E2E badge trainer 6a0d'), `tier "${tierOn(page.text)}"`);
    for (const who of ['visitor', 'subscriber', 'editor']) {
      const sess = who === 'visitor' ? visitor : s[who];
      const p = who === 'visitor' ? page : await sess.get(`/in/${B.slug}/`);
      const r = await sess.get(`${NS}/profile/users/${B.slug}`);
      const badge = r.data && r.data.badge;
      check('badges: nobody but the owner sees the score or breakdown', who, p.status === 200 && !breakdown(p.text) && r.status === 200 && !restLeak(r) && badge && badge.tier === 'member' && badge.label === 'Member' && Object.keys(badge).length === 2, `page ${p.status}, REST ${r.status} badge ${JSON.stringify(badge)}`);
    }
    {
      const own = await s.badger.get(`/in/${B.slug}/`);
      check('badges: the owner sees score, breakdown and the private portfolio tip (control)', 'badger', own.status === 200 && breakdown(own.text) && /1 of your confirmed project contributions is in a section that is not public/.test(own.text) && /more points? to/.test(own.text), `status ${own.status}`);
      const preview = await s.badger.get(`/in/${B.slug}/?view=public`);
      check('badges: the owner\'s "what visitors see" preview has no breakdown', 'badger', preview.status === 200 && !breakdown(preview.text) && tierOn(preview.text) === 'member', `status ${preview.status}`);
    }
    // making the portfolio public counts the contribution (control), private again takes it back
    {
      const r = await setPortfolio('public');
      const pub = await visitor.get(`/in/${B.slug}/`);
      const rest = await visitor.get(`${NS}/profile/users/${B.slug}`);
      const proj = await visitor.get(FX.badge_project_url);
      check('badges: once the portfolio is public, the confirmed contribution counts (control)', 'visitor', r.status === 302 && tierOn(pub.text) === 'contributor' && rest.data && rest.data.badge && rest.data.badge.tier === 'contributor', `POST ${r.status}, page tier "${tierOn(pub.text)}", REST ${JSON.stringify(rest.data && rest.data.badge)}`);
      check('badges: shown with the project\'s contributors', 'visitor', proj.status === 200 && proj.text.includes(B.name) && /data-pg-badge="contributor"/.test(proj.text), `status ${proj.status}`);
      const find = await visitor.get('/find/?q=badgecraft');
      check('badges: shown on /find/ person results', 'visitor', find.status === 200 && find.text.includes(B.name) && /data-pg-badge="contributor"/.test(find.text), `status ${find.status}`);
      const m = await s.editor.get('/manage/members/?tier=contributor');
      const mm = await s.editor.get('/manage/members/?tier=member');
      check('badges: the /manage/ tier filter finds the member (control)', 'editor', m.status === 200 && m.text.includes(B.name) && /data-pg-badge="contributor"/.test(m.text) && mm.status === 200 && !mm.text.includes(B.name), `contributor ${m.status} listed ${m.text.includes(B.name)}, member listed ${mm.text.includes(B.name)}`);
      for (const who of ['subscriber', 'author', 'badger']) {
        const x = await s[who].get('/manage/members/?tier=contributor');
        // (the badger's own name is in her account menu, so the list itself must be absent)
        check('badges: the /manage/ tier filter is staff-only', who, x.status === 403 && !x.text.includes('pgm-list-members') && !x.text.includes('data-pg-badge="contributor"'), `status ${x.status}`);
      }
      const back = await setPortfolio('private');
      const priv = await visitor.get(`/in/${B.slug}/`);
      check('badges: private again, the public tier drops back', 'visitor', back.status === 302 && tierOn(priv.text) === 'member', `POST ${back.status}, tier "${tierOn(priv.text)}"`);
      const refused = await s.badger.request('POST', '/profile/settings/', { body: { pgp_action: 'privacy', 'privacy[portfolio]': 'public' } });
      const still = await visitor.get(`/in/${B.slug}/`);
      check('badges: a privacy change without the nonce is refused and changes nothing', 'badger', refused.status === 403 && tierOn(still.text) === 'member', `POST ${refused.status}, tier "${tierOn(still.text)}"`);
    }
    // the other surfaces, and the explainer
    {
      const course = await visitor.get(`/?p=${FX.course}`, { follow: true });
      check('badges: shown with the course instructor', 'visitor', course.status === 200 && /pgc-instructor-name[\s\S]{0,600}data-pg-badge=/.test(course.text), `status ${course.status}`);
      const art = await visitor.get(`/?p=${FX.article}`, { follow: true });
      check('badges: shown in the article byline', 'visitor', art.status === 200 && /pga-byline[\s\S]{0,1200}data-pg-badge=/.test(art.text), `status ${art.status}`);
      const ex = await visitor.get('/badges/');
      const labels = ['Member', 'Contributor', 'Practitioner', 'Expert', 'Mentor'];
      check('badges: /badges/ explains every tier and the points', 'visitor', ex.status === 200 && labels.every(l => ex.text.includes(`id="tier-${l.toLowerCase()}"`)) && /Only public, verified evidence counts/.test(ex.text) && /Confirmed project contributions/.test(ex.text), `status ${ex.status}`);
      const badgeLink = /<a class="pg-badge[^"]*"[^>]*href="([^"]+)"/.exec(page.text);
      check('badges: the badge links to its tier on /badges/', 'visitor', !!badgeLink && /\/badges\/#tier-member$/.test(decode(badgeLink[1])), badgeLink ? decode(badgeLink[1]) : 'no link');
    }
    // no badge: unverified and suspended members
    {
      const nu = await s.subscriber.get(`/in/${U.unverified.slug}/`);
      check('badges: an unverified member shows no badge', 'subscriber', !/data-pg-badge=/.test(nu.text), `status ${nu.status}`);
    }
  }

  /* Featured items (card #6472 follow-up): each featured link on /in/ can be reported on its own,
     through the moderation queue. Visitors and unverified members cannot report, members who are
     not staff cannot hide, and a hidden link is gone from the profile and REST for everyone but the
     owner and staff. */
  {
    const ref = FX.featured_ref, key = `featured:${ref}`, dom = `pg-report-featured-${ref}`;
    const profile = `/in/${U.subscriber.slug}/`, rest = `${NS}/profile/users/${U.subscriber.slug}`;
    const queue = async () => (await s.editor.get('/wp-admin/admin.php?page=pg-moderation')).text;
    const report = (sess, nonce) => sess.request('POST', '/wp-admin/admin-post.php', { body: { action: 'pg_profiles_report', target: key, reason: 'spam', details: 'E2E featured report', _wpnonce: nonce } });
    const hide = (sess, nonce, what = 'hide') => sess.request('POST', '/wp-admin/admin-post.php', { body: { action: 'pg_profiles_moderate', target: key, do: what, _wpnonce: nonce } });
    const shows = (r, url) => r.text.includes(url) || JSON.stringify(r.data || '').includes(url.replace(/\//g, '\\/')) || JSON.stringify(r.data || '').includes(url);

    // who may report
    const vp = await visitor.get(profile);
    check('featured: no Report control for a visitor', 'visitor', !vp.text.includes(dom), `status ${vp.status}`);
    const vr = await visitor.request('POST', '/wp-admin/admin-post.php', { body: { action: 'pg_profiles_report', target: key, reason: 'spam' } });
    check('featured: a visitor cannot report a featured link', 'visitor', vr.status === 302 && /wp-login\.php/.test(vr.location || ''), `POST ${vr.status} -> ${vr.location ? pathOf(vr.location) : '(none)'}`);
    const up = await s.unverified.get(profile);
    check('featured: no Report control for an unverified member', 'unverified', !up.text.includes(dom), `status ${up.status}`);
    const ur = await report(s.unverified, await mint(s.unverified, `pg_profiles_report_${key}`));
    check('featured: an unverified member cannot report, even with a valid nonce', 'unverified', ur.status === 302 && /pg_report=error/.test(ur.location || ''), `POST ${ur.status} -> ${decode(ur.location || '(none)')}`);
    const nn = await report(s.subscriber2, '');
    check('featured: reporting refused without nonce', 'subscriber2', nn.status === 403 || /link you followed has expired/i.test(nn.text), `POST ${nn.status}`);
    check('featured: none of the refused reports reached the queue', 'editor', !(await queue()).includes(FX.featured_title), 'Reports → Open');
    const mp = await s.subscriber2.get(profile);
    check('featured: a verified member gets a Report control on each featured link (control)', 'subscriber2', mp.status === 200 && mp.text.includes(`id="${dom}"`) && mp.text.includes('Why are you reporting this featured item?'), `status ${mp.status}`);
    const mr = await report(s.subscriber2, await mint(s.subscriber2, `pg_profiles_report_${key}`));
    const q1 = await queue();
    check('featured: the member reports it, it is in the queue (control)', 'subscriber2', mr.status === 302 && !/pg_report=/.test(mr.location || '') && q1.includes(FX.featured_title) && q1.includes(FX.featured_url), `POST ${mr.status}`);
    const again = await s.subscriber2.get(profile);
    check('featured: once per item per member', 'subscriber2', again.text.includes(`class="pg-report-done" id="${dom}"`), 'the profile says "You reported this"');
    const op = await s.subscriber.get(profile);
    check('featured: the owner cannot report their own link', 'subscriber', op.status === 200 && !op.text.includes(dom), `status ${op.status}`);

    // who may hide
    for (const who of ['subscriber2', 'subscriber', 'author', 'contributor', 'writer']) {
      const r = await hide(s[who], await mint(s[who], `pg_profiles_moderate_${key}`));
      check('featured: hiding needs pg_moderate, even with a valid nonce', who, r.status === 403, `POST ${r.status}`);
    }
    const still = await s.subscriber2.get(profile);
    check('featured: after the refusals the link is still there', 'subscriber2', still.text.includes(FX.featured_url), `status ${still.status}`);
    const nh = await hide(s.editor, '');
    check('featured: hiding refused without nonce', 'editor', nh.status === 403 || /link you followed has expired/i.test(nh.text), `POST ${nh.status}`);
    const eh = await hide(s.editor, await mint(s.editor, `pg_profiles_moderate_${key}`));
    check('featured: staff hide it from the queue (control)', 'editor', eh.status === 302 && /pg_mod_done=hidden/.test(eh.location || ''), `POST ${eh.status} -> ${decode(eh.location || '(none)')}`);

    // a hidden link is gone for everyone but the owner and staff
    for (const who of ['subscriber2', 'author', 'unverified']) {
      const page = await s[who].get(profile);
      const api = await s[who].get(rest);
      check('featured: a hidden link is gone from the profile and REST', who, !shows(page, FX.featured_url) && !page.text.includes(FX.featured_title) && !shows(api, FX.featured_url), `page ${page.status}, REST ${api.status}`);
    }
    {
      const page = await visitor.get(profile), api = await visitor.get(rest);
      check('featured: a hidden link is gone from the profile and REST', 'visitor', !shows(page, FX.featured_url) && !shows(api, FX.featured_url), `page ${page.status}, REST ${api.status}`);
      const kp = await s.subscriber2.get(profile), ka = await s.subscriber2.get(rest);
      check('featured: the other featured link stays (control)', 'subscriber2', shows(kp, FX.featured_keep) && shows(ka, FX.featured_keep), `page ${kp.status}, REST ${ka.status}`);
      const own = await s.subscriber.get(profile);
      check('featured: the owner still sees it, marked hidden (control)', 'subscriber', shows(own, FX.featured_url) && /Hidden by the ProsperGenics team/.test(own.text), `status ${own.status}`);
      const staff = await s.editor.get(profile);
      check('featured: staff still see it, marked hidden (control)', 'editor', shows(staff, FX.featured_url) && /Hidden after a report/.test(staff.text), `status ${staff.status}`);
    }
    // and back
    const sh = await hide(s.editor, await mint(s.editor, `pg_profiles_moderate_${key}`), 'unhide');
    const back = await s.subscriber2.get(rest);
    check('featured: "Show again" brings it back (control)', 'editor', sh.status === 302 && shows(back, FX.featured_url), `POST ${sh.status}, REST ${back.status}`);
  }

  /* 11. Registration at /register/ (card #6338): the form checks, nobody is created by a refused post,
        WordPress' own registration URL leads here, and a good post makes a plain, logged-in member. */
  {
    const hidden = html => {
      const f = {};
      for (const n of ['_pgr_nonce', 'pg_form_time', 'pg_form_token']) {
        const m = new RegExp(`name="${n}" value="([^"]*)"`).exec(html);
        f[n] = m ? m[1] : '';
      }
      return f;
    };
    const wait = ms => new Promise(res => setTimeout(res, ms));
    const loggedIn = sess => [...sess.jar.keys()].some(k => k.startsWith('wordpress_logged_in_'));
    const reg = new Session('registrant');
    const page = await reg.get('/register/');
    check('register page: form for visitors', 'visitor', page.status === 200 && /name="password"/.test(page.text) && /autocomplete="new-password"/.test(page.text) && /noindex/.test(page.text), `GET ${page.status}`);
    const core = await new Session('core-register').get('/wp-login.php?action=register');
    check('wp-login.php?action=register leads to /register/', 'visitor', core.status === 302 && pathOf(core.location) === '/register/', `status ${core.status} -> ${core.location ? pathOf(core.location) : '(none)'}`);
    const member = await s.subscriber.get('/register/');
    check('register page sends members to their profile', 'subscriber', member.status === 302 && pathOf(member.location) === '/profile/', `status ${member.status} -> ${member.location ? pathOf(member.location) : '(none)'}`);

    await wait(2500); // the form refuses a post in under two seconds
    const f = hidden(page.text);
    const good = { name: 'Rita Registrant', email: 'rita.registrant@example.test', password: 'blue lanterns drift home' };
    const tries = [
      ['without the nonce', Object.assign({}, f, good, { _pgr_nonce: '' }), /expired/i],
      ['with a forged form token', Object.assign({}, f, good, { pg_form_token: 'forged' }), /Something went wrong/i],
      ['with the honeypot filled', Object.assign({}, f, good, { pg_website_url: 'http://spam.example' }), /Something went wrong/i],
      ['with a weak password', Object.assign({}, f, good, { password: 'password123' }), /most common/i],
      ['with a bad email', Object.assign({}, f, good, { email: 'not-an-email' }), /valid email/i],
      ['with an email that is taken', Object.assign({}, f, good, { email: U.subscriber.login + '@example.test' }), /already an account/i],
    ];
    for (const [label, body, expect] of tries) {
      const r = await reg.request('POST', '/register/', { body });
      check(`register ${label} is refused`, 'visitor', r.status === 200 && expect.test(r.text) && !loggedIn(reg) && !/name="password"[^>]*value="[^"]+"/.test(r.text), `POST ${r.status}${loggedIn(reg) ? ' LOGGED IN' : ''}`);
    }

    const ok = await reg.request('POST', '/register/', { body: Object.assign({}, f, good) });
    check('register with good details logs in and goes to the wizard', 'visitor', ok.status === 302 && pathOf(ok.location) === '/profile/welcome/' && loggedIn(reg), `POST ${ok.status} -> ${ok.location ? pathOf(ok.location) : '(none)'}`);
    const welcome = await reg.get('/profile/welcome/');
    check('the new member sees the onboarding wizard and the verification banner', 'new member', welcome.status === 200 && /Set up your profile/.test(welcome.text) && /Please confirm your email address/.test(welcome.text), `GET ${welcome.status}`);
    const own = await reg.get('/profile/');
    check('the new member has a profile page', 'new member', own.status === 302 && /^\/in\/rita-registrant[^/]*\/$/.test(pathOf(own.location)), `status ${own.status} -> ${own.location ? pathOf(own.location) : '(none)'}`);
    const admin = await reg.get('/wp-admin/edit.php?post_type=pg_contact_msg');
    check('the new member is a plain member (no editor screens)', 'new member', refused(admin) && !admin.text.includes(FX.contact_title), `status ${admin.status}`);
    const again = await new Session('rita-login').login('rita-registrant', good.password).then(() => 'ok', () => 'no');
    const byEmail = again === 'ok' ? 'ok' : await new Session('rita-login-email').login(good.email, good.password).then(() => 'ok', () => 'no');
    check('the new member can log in again with the chosen password', 'new member', byEmail === 'ok', byEmail === 'ok' ? 'login works' : 'login failed');
    const twice = await new Session('registrant-2').get('/register/');
    const f2 = hidden(twice.text);
    await wait(2500);
    const dup = await new Session('registrant-2').request('POST', '/register/', { body: Object.assign({}, f2, good) });
    check('registering the same email again is refused', 'visitor', dup.status === 200 && /already an account/i.test(dup.text), `POST ${dup.status}`);
  }

  /* report */
  const w = Math.max(...results.map(r => r.rule.length)) + 2;
  for (const r of results) console.log(`${r.pass ? 'PASS' : 'FAIL'}  ${r.rule.padEnd(w)}${r.who.padEnd(13)}${r.detail}`);
  const failed = results.filter(r => !r.pass);
  console.log(`\n${results.length - failed.length}/${results.length} checks passed`);
  if (failed.length) {
    for (const r of failed) console.log(`::error::role matrix: ${r.rule} (${r.who}): ${r.detail}`);
    process.exit(1);
  }
})().catch(e => { console.error(e); process.exit(1); });
