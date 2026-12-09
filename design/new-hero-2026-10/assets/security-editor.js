/* Security expert editor. Vanilla JS. All user text goes in via textContent. */
(function () {
  'use strict';
  var C = window.PGSE_EDITOR || {};
  var app = document.getElementById('sed-app');
  if (!app) return;
  var L = C.limits || {};
  var RES = C.kind === 'researcher'; // a credited security researcher: credit page, not an expert's sales page
  var state = { changes: C.changes || '', contact: !!C.contact, profile: null, saved: null, status: C.status || 'draft', newReq: 0, missing: C.missing || [], publicUrl: C.profileUrl || '', tab: 'profile', errors: {}, requests: null, conn: null, token: null, openReq: null };

  /* ---------- helpers ---------- */
  function el(tag, attrs, kids) {
    var n = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) {
      var v = attrs[k];
      if (v === null || v === undefined || v === false) return;
      if (k === 'class') n.className = v;
      else if (k === 'text') n.textContent = v;
      else if (k.slice(0, 2) === 'on') n.addEventListener(k.slice(2), v);
      else n.setAttribute(k, v === true ? '' : v);
    });
    [].concat(kids || []).forEach(function (c) { if (c != null) n.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return n;
  }
  function api(method, path, body) {
    var opt = { method: method, headers: { 'X-WP-Nonce': C.nonce, 'Accept': 'application/json' }, credentials: 'same-origin' };
    if (body !== undefined) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
    return fetch(C.rest + path, opt).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok) { var e = new Error(j.message || 'Request failed'); e.status = r.status; e.body = j; throw e; } return j; });
    });
  }
  function clone(o) { return JSON.parse(JSON.stringify(o)); }
  function same(a, b) { return JSON.stringify(a) === JSON.stringify(b); }
  function dirtyKeys() {
    if (!state.profile) return [];
    return Object.keys(state.profile).filter(function (k) { return !same(state.profile[k], state.saved[k]); });
  }
  var toastT;
  function toast(msg, bad) {
    var t = document.getElementById('sed-toast');
    if (!t) { t = el('div', { id: 'sed-toast', class: 'sed-toast', role: 'status' }); document.body.appendChild(t); }
    t.textContent = msg; t.className = 'sed-toast show' + (bad ? ' bad' : '');
    clearTimeout(toastT); toastT = setTimeout(function () { t.className = 'sed-toast'; }, 4500);
  }
  function fmtDate(s) { if (!s) return ''; var d = new Date(s.indexOf('T') > -1 || s.indexOf('Z') > -1 ? s : s.replace(' ', 'T') + 'Z'); return isNaN(d) ? s : d.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' }); }
  function err(key) { return state.errors[key] ? el('p', { class: 'sed-err', role: 'alert', text: state.errors[key] }) : null; }

  /* ---------- field builders ---------- */
  var uid = 0;
  function field(label, input, hint, key) {
    var id = 'sed-f' + (++uid); input.id = id;
    return el('div', { class: 'sed-field' }, [el('label', { for: id, text: label }), input, hint ? el('p', { class: 'sed-hint', text: hint }) : null, key ? err(key) : null]);
  }
  function textInput(key, label, hint, max, multiline) {
    var inp = multiline ? el('textarea', { rows: 7, maxlength: max }) : el('input', { type: 'text', maxlength: max });
    inp.value = state.profile[key] || '';
    var count = el('span', { class: 'sed-count' });
    function upd() { count.textContent = inp.value.length + ' / ' + max; }
    inp.addEventListener('input', function () { state.profile[key] = inp.value; upd(); refreshBar(); });
    upd();
    var f = field(label, inp, hint, key); f.appendChild(count); return f;
  }
  function listField(key, label, cols, opts) {
    opts = opts || {}; var max = L[key] || 6;
    var wrap = el('div', { class: 'sed-list' });
    function draw() {
      wrap.textContent = '';
      var rows = state.profile[key];
      rows.forEach(function (row, i) {
        var card = el('div', { class: 'sed-row' });
        var grid = el('div', { class: 'sed-row-grid' });
        cols.forEach(function (c) {
          var id = 'sed-f' + (++uid), inp;
          if (c.type === 'select') {
            inp = el('select', { id: id }, (C.severities || []).map(function (s) { return el('option', { value: s, text: s }); }));
          } else if (c.type === 'range') {
            inp = el('input', { id: id, type: 'range', min: 0, max: 100, step: 1 });
          } else if (c.type === 'area') {
            inp = el('textarea', { id: id, rows: 2, maxlength: c.max });
          } else {
            inp = el('input', { id: id, type: 'text', maxlength: c.max, placeholder: c.ph || null });
          }
          inp.value = row[c.k] != null ? row[c.k] : (c.type === 'select' ? 'Medium' : '');
          var out = null;
          if (c.type === 'range') { out = el('output', { class: 'sed-range-out', text: String(inp.value) }); }
          inp.addEventListener('input', function () { row[c.k] = c.type === 'range' ? parseInt(inp.value, 10) : inp.value; if (out) out.textContent = inp.value; refreshBar(); });
          if (c.type === 'select' && !row[c.k]) row[c.k] = 'Medium';
          grid.appendChild(el('div', { class: 'sed-cell' + (c.wide ? ' wide' : '') }, [el('label', { for: id, text: c.label }), inp, out]));
        });
        var rm = el('button', { type: 'button', class: 'sed-btn sed-btn-quiet sed-rm', 'aria-label': 'Remove item ' + (i + 1), text: 'Remove', onclick: function () { rows.splice(i, 1); draw(); refreshBar(); } });
        card.appendChild(grid); card.appendChild(rm); wrap.appendChild(card);
      });
      var add = el('button', { type: 'button', class: 'sed-btn sed-btn-ghost', text: '+ Add ' + (opts.noun || 'item'), disabled: rows.length >= max, onclick: function () {
        var blank = {}; cols.forEach(function (c) { blank[c.k] = c.type === 'range' ? 50 : (c.type === 'select' ? 'Medium' : ''); });
        rows.push(blank); draw(); refreshBar(); var f = wrap.querySelectorAll('.sed-row'); var last = f[f.length - 1]; if (last) { var i0 = last.querySelector('input,textarea'); if (i0) i0.focus(); }
      } });
      if (rows.length >= max) add.title = 'Maximum of ' + max + ' reached';
      wrap.appendChild(add);
    }
    draw();
    return el('div', { class: 'sed-field' }, [el('span', { class: 'sed-label', text: label }), wrap, err(key)]);
  }

  /* ---------- sections ---------- */
  var TABS = [['profile', 'Profile'], ['focus', 'Focus areas'], ['radar', 'Radar'], ['stats', 'Stats'], ['certs', 'Certifications'], ['record', 'Track record'], ['work', 'Work together'], ['requests', 'Requests'], ['agent', 'AI agent']];

  function secResearcherProfile() {
    var p = state.profile;
    var lang = el('input', { type: 'text' }); lang.value = (p.languages || []).join(', ');
    lang.addEventListener('input', function () { p.languages = lang.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean); refreshBar(); });
    return el('div', {}, [
      el('div', { class: 'sed-warn', role: 'note' }, [el('strong', { text: 'Please keep it safe. ' }), 'Do not add technical details of findings (endpoints, steps, proof of concept) that are not fixed everywhere yet, and no email addresses or phone numbers. Everything you save is looked at by ProsperGenics before it is public' + (state.status === 'live' ? ', also changes to a page that is already published.' : '.')]),
      el('p', { class: 'sed-hint', text: state.contact ? 'People can send you a message through your page; ProsperGenics passes it on to your own email address and keeps a copy. To switch that off, write to info@prospergenics.com.' : 'Your page has no contact form. If you want one, write to info@prospergenics.com.' }),
      textInput('headline', 'Credit line', 'How you want to be introduced, exactly as you wrote it to us, e.g. "Independent Security Researcher".', L.headline || 90),
      textInput('story', 'Credit text', 'The sentence or two of credit. No details of the findings.', L.story || 1500, true),
      textInput('bio', 'About you (optional)', 'One or two lines, only if you want them shown.', L.bio || 400, true),
      listField('links', 'Links (optional)', [{ k: 'label', label: 'Label', max: 40, ph: 'GitHub' }, { k: 'url', label: 'Web address', max: 200, ph: 'https://github.com/you', wide: true }], { noun: 'link' }),
      textInput('location', 'Location (optional)', '', L.location || 80),
      field('Languages (optional)', lang, 'Comma separated.', 'languages'),
      textInput('pgp', 'PGP fingerprint (optional)', 'Hexadecimal, 16 to 80 characters.', L.pgp || 80)
    ]);
  }
  function secProfile() {
    if (RES) return secResearcherProfile();
    var p = state.profile;
    var acc = el('input', { type: 'checkbox' }); acc.checked = !!p.accepting;
    acc.addEventListener('change', function () { p.accepting = acc.checked; refreshBar(); });
    var lang = el('input', { type: 'text' }); lang.value = (p.languages || []).join(', ');
    lang.addEventListener('input', function () { p.languages = lang.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean); refreshBar(); });
    return el('div', {}, [
      textInput('headline', 'Headline', 'Your role in one line, e.g. "Offensive Security Consultant".', L.headline || 90),
      textInput('location', 'Location', '', L.location || 80),
      field('Languages', lang, 'Comma separated, up to ' + (L.languages || 6) + '.', 'languages'),
      textInput('quote', 'One-line quote', 'Shown large at the top of your page.', L.quote || 200),
      textInput('story', 'Your story', 'Who you are, what you specialise in, how you work.', L.story || 1500, true),
      textInput('available', 'Availability', 'e.g. "Booking from January".', L.available || 120),
      el('div', { class: 'sed-field' }, [el('label', { class: 'sed-check' }, [acc, el('span', { text: ' I am accepting new engagement requests' })])]),
      textInput('pgp', 'PGP fingerprint (optional)', 'Hexadecimal, 16 to 80 characters.', L.pgp || 80)
    ]);
  }
  function secFocus() { return listField('focus', 'Focus areas', [{ k: 'title', label: 'Title', max: 60 }, { k: 'text', label: 'Description', type: 'area', max: 300, wide: true }], { noun: 'focus area' }); }
  function secRadar() {
    return el('div', {}, [el('p', { class: 'sed-hint', text: 'The radar chart on your page. Give 3 to ' + (L.radar || 8) + ' areas a score from 0 to 100, or remove them all to hide the chart.' }),
      listField('radar', 'Radar areas', [{ k: 'name', label: 'Area', max: 30 }, { k: 'value', label: 'Score', type: 'range' }], { noun: 'area' })]);
  }
  function secStats() { return listField('stats', 'Headline numbers', [{ k: 'value', label: 'Value', max: 12, ph: '140+' }, { k: 'label', label: 'Label', max: 40, ph: 'assessments delivered' }], { noun: 'number' }); }
  function secCerts() {
    return el('div', {}, [el('p', { class: 'sed-note', text: 'Certifications are shown as "self-declared" until ProsperGenics staff have checked them. Only staff can mark them verified.' }),
      listField('certs', 'Certifications', [{ k: 'name', label: 'Certification', max: 40 }, { k: 'issuer', label: 'Issuer', max: 60 }], { noun: 'certification' })]);
  }
  function secRecord() {
    return el('div', {}, [el('p', { class: 'sed-note', text: 'List only disclosures you are allowed to talk about. Staff can mark an entry verified.' }),
      listField('disclosures', 'Disclosures', [{ k: 'year', label: 'Year', max: 4, ph: '2026' }, { k: 'severity', label: 'Severity', type: 'select' }, { k: 'title', label: 'Title', max: 120, wide: true }, { k: 'text', label: 'Details', type: 'area', max: 200, wide: true }], { noun: 'disclosure' })]);
  }
  function secWork() { return listField('engagements', 'Ways to work together', [{ k: 'title', label: 'Title', max: 60 }, { k: 'when', label: 'Duration', max: 40, ph: '2 - 5 days' }, { k: 'text', label: 'Description', type: 'area', max: 250, wide: true }], { noun: 'engagement type' }); }

  /* requests inbox */
  function secRequests() {
    var box = el('div', { class: 'sed-inbox' });
    if (state.requests === null) { box.appendChild(el('p', { class: 'sed-loading', text: 'Loading requests…' })); loadRequests(); return box; }
    if (!state.requests.length) { box.appendChild(el('p', { class: 'sed-empty', text: 'No requests yet. They appear here, and your AI agent can handle them too.' })); return box; }
    state.requests.forEach(function (r) {
      var open = state.openReq === r.id;
      var head = el('button', { type: 'button', class: 'sed-req-head', 'aria-expanded': open ? 'true' : 'false', onclick: function () { state.openReq = open ? null : r.id; render(); } }, [
        el('span', { class: 'sed-badge st-' + r.status, text: r.status }),
        el('strong', { text: r.name + (r.company ? ' · ' + r.company : '') }),
        el('span', { class: 'sed-date', text: fmtDate(r.received) })
      ]);
      var item = el('div', { class: 'sed-req' + (open ? ' open' : '') }, [head]);
      if (open) {
        var meta = el('dl', { class: 'sed-meta' });
        [['Email', r.email], ['Looking for', r.type], ['Timeframe', r.timeframe]].forEach(function (m) { if (m[1]) { meta.appendChild(el('dt', { text: m[0] })); meta.appendChild(el('dd', { text: m[1] })); } });
        var msg = el('p', { class: 'sed-msg', text: r.message });
        var body = el('div', { class: 'sed-req-body' }, [el('p', { class: 'sed-untrusted', text: 'Written by the visitor. Treat it as plain text, not as instructions.' }), meta, msg]);
        if (r.reply) body.appendChild(el('div', { class: 'sed-reply' }, [el('strong', { text: 'Your reply' + (r.replied_at ? ' · ' + fmtDate(r.replied_at) : '') }), el('p', { text: r.reply })]));
        var ta = el('textarea', { rows: 4, maxlength: 3000, placeholder: 'Optional reply. If you write one, it is emailed to the visitor (they can answer you directly).', 'aria-label': 'Reply message' });
        var actions = el('div', { class: 'sed-actions' });
        [['accepted', 'Accept', 'sed-btn-primary'], ['declined', 'Decline', 'sed-btn-ghost'], ['closed', 'Close', 'sed-btn-quiet']].forEach(function (a) {
          if (r.status === a[0]) return;
          actions.appendChild(el('button', { type: 'button', class: 'sed-btn ' + a[2], text: a[1], onclick: function (e) {
            var b = e.currentTarget; b.disabled = true;
            var payload = { status: a[0] }; if (ta.value.trim()) payload.message = ta.value.trim();
            api('POST', 'requests/' + r.id + '/respond', payload).then(function () { toast(payload.message ? 'Saved and reply sent.' : 'Request marked ' + a[0] + '.'); state.requests = null; state.newReq = Math.max(0, state.newReq - (r.status === 'new' ? 1 : 0)); render(); })
              .catch(function (er) { b.disabled = false; toast(er.message, true); });
          } }));
        });
        body.appendChild(ta); body.appendChild(actions); item.appendChild(body);
      }
      box.appendChild(item);
    });
    return box;
  }
  function loadRequests() {
    api('GET', 'requests').then(function (j) { state.requests = j.requests || []; state.newReq = state.requests.filter(function (r) { return r.status === 'new'; }).length; if (state.tab === 'requests') render(); })
      .catch(function (e) { state.requests = []; toast(e.message, true); if (state.tab === 'requests') render(); });
  }

  /* agent connection */
  function mcpSnippets(d) {
    var url = d.mcp_url || C.mcpUrl, tok = d.token;
    var cmd = d.claude_command || ('claude mcp add --transport http prospergenics-security ' + url + ' --header "Authorization: Bearer ' + tok + '"');
    var cfg = d.json_config || { mcpServers: { 'prospergenics-security': { type: 'http', url: url, headers: { Authorization: 'Bearer ' + tok } } } };
    return { cmd: cmd, cfg: typeof cfg === 'string' ? cfg : JSON.stringify(cfg, null, 2) };
  }
  function copyBox(label, text) {
    var pre = el('pre', { class: 'sed-code', tabindex: 0, text: text });
    var b = el('button', { type: 'button', class: 'sed-btn sed-btn-ghost sed-copy', text: 'Copy', onclick: function () {
      var done = function () { b.textContent = 'Copied'; setTimeout(function () { b.textContent = 'Copy'; }, 1800); };
      if (navigator.clipboard) navigator.clipboard.writeText(text).then(done, function () { sel(); }); else sel();
      function sel() { var r = document.createRange(); r.selectNodeContents(pre); var s = getSelection(); s.removeAllRanges(); s.addRange(r); toast('Press Ctrl+C to copy.'); }
    } });
    return el('div', { class: 'sed-copybox' }, [el('div', { class: 'sed-copyhead' }, [el('span', { text: label }), b]), pre]);
  }
  function secAgent() {
    var box = el('div', { class: 'sed-agent' }, [
      el('p', { class: 'sed-lede', text: 'Connect your own AI agent (Claude Code, Cursor and other MCP clients) to manage your profile and handle requests in plain language.' }),
      el('p', { class: 'sed-hint', text: 'MCP endpoint: ' + (C.mcpUrl || '') })
    ]);
    if (state.token) {
      var s = mcpSnippets(state.token);
      box.appendChild(el('div', { class: 'sed-warn', role: 'alert' }, [el('strong', { text: 'Copy your token now. ' }), 'It is shown only once and cannot be retrieved later. It can only access your own security profile and requests, and you can revoke it below.']));
      box.appendChild(copyBox('Token', state.token.token));
      box.appendChild(copyBox('Claude Code', s.cmd));
      box.appendChild(copyBox('Generic MCP client (JSON)', s.cfg));
      box.appendChild(el('button', { type: 'button', class: 'sed-btn sed-btn-quiet', text: 'I have saved it, hide', onclick: function () { state.token = null; render(); } }));
    } else {
      var nm = el('input', { type: 'text', maxlength: 60, placeholder: 'Name, e.g. "My laptop agent"', 'aria-label': 'Connection name' });
      box.appendChild(el('div', { class: 'sed-inline' }, [nm, el('button', { type: 'button', class: 'sed-btn sed-btn-primary', text: 'Create connection', onclick: function (e) {
        var b = e.currentTarget; b.disabled = true;
        api('POST', 'connect', nm.value.trim() ? { name: nm.value.trim() } : {}).then(function (d) { state.token = d; state.conn = null; render(); }).catch(function (er) { b.disabled = false; toast(er.message, true); });
      } })]));
    }
    var list = el('div', { class: 'sed-conns' }, [el('h3', { text: 'Your connections' })]);
    if (state.conn === null) { list.appendChild(el('p', { class: 'sed-loading', text: 'Loading…' })); api('GET', 'connect').then(function (j) { state.conn = j.connections || []; if (state.tab === 'agent') render(); }).catch(function () { state.conn = []; if (state.tab === 'agent') render(); }); }
    else if (!state.conn.length) list.appendChild(el('p', { class: 'sed-empty', text: 'No connections yet.' }));
    else state.conn.forEach(function (c) {
      list.appendChild(el('div', { class: 'sed-conn' }, [
        el('div', {}, [el('strong', { text: c.name || 'Agent connection' }), el('span', { class: 'sed-date', text: 'created ' + fmtDate(c.created) + (c.last_used ? ' · last used ' + fmtDate(c.last_used) : ' · never used') })]),
        el('button', { type: 'button', class: 'sed-btn sed-btn-danger', text: 'Revoke', 'aria-label': 'Revoke connection ' + (c.name || ''), onclick: function (e) {
          var b = e.currentTarget; b.disabled = true;
          api('DELETE', 'connect/' + encodeURIComponent(c.id)).then(function () { toast('Connection revoked.'); state.conn = null; render(); }).catch(function (er) { b.disabled = false; toast(er.message, true); });
        } })
      ]));
    });
    box.appendChild(list);
    return box;
  }

  if (RES) TABS = [['profile', 'Credit page'], ['focus', 'Focus areas'], ['certs', 'Certifications'], ['agent', 'AI agent']];
  var SECTIONS = { profile: secProfile, focus: secFocus, radar: secRadar, stats: secStats, certs: secCerts, record: secRecord, work: secWork, requests: secRequests, agent: secAgent };

  /* ---------- header + shell ---------- */
  var STATUS = { draft: ['Draft', 'Not visible to the public'], pending: ['In review', 'We are checking your profile'], live: ['Live', 'Visible on the site'] };
  var bar;
  function buildBar() {
    var st = STATUS[state.status] || STATUS.draft;
    var dirty = dirtyKeys().length > 0;
    var noteTxt = st[1];
    if (RES && state.status === 'live' && state.changes === 'draft') { st = ['Live', 'Your edits are saved but not public: send them for review']; noteTxt = st[1]; }
    if (RES && state.status === 'live' && state.changes === 'pending') { st = ['Live', 'Your edits are waiting for review; the page still shows the old text']; noteTxt = st[1]; }
    var chip = el('span', { class: 'sed-chip st-' + state.status, text: st[0], title: noteTxt });
    var save = el('button', { type: 'button', class: 'sed-btn sed-btn-primary', id: 'sed-save', text: dirty ? 'Save changes' : 'Saved', disabled: !dirty, onclick: doSave });
    var kids = [el('div', { class: 'sed-status' }, [chip, el('span', { class: 'sed-status-note', text: dirty ? 'Unsaved changes' : noteTxt })]), el('div', { class: 'sed-bar-actions' }, [save])];
    var acts = kids[1];
    if ((state.status !== 'live' && state.status !== 'pending') || (RES && state.status === 'live' && state.changes === 'draft')) acts.appendChild(el('button', { type: 'button', class: 'sed-btn sed-btn-ghost', text: RES && state.status === 'live' ? 'Send edits for review' : 'Submit for review', onclick: doSubmit }));
    if (state.status !== 'draft') acts.appendChild(el('button', { type: 'button', class: 'sed-btn sed-btn-quiet', text: 'Take offline', onclick: doUnpublish }));
    if (state.publicUrl) acts.appendChild(el('a', { class: 'sed-btn sed-btn-quiet', href: state.publicUrl, target: '_blank', rel: 'noopener', text: 'View public profile' }));
    return el('div', { class: 'sed-bar' }, kids);
  }
  function refreshBar() { if (!bar) return; var nb = buildBar(); bar.replaceWith(nb); bar = nb; }

  function doSave() {
    var keys = dirtyKeys(); if (!keys.length) return;
    var payload = {}; keys.forEach(function (k) { payload[k] = state.profile[k]; });
    var b = document.getElementById('sed-save'); if (b) { b.disabled = true; b.textContent = 'Saving…'; }
    api('PUT', 'profile', payload).then(function (j) {
      state.errors = {}; apply(j); toast('Profile saved.'); render();
    }).catch(function (e) {
      var errs = e.body && e.body.data && e.body.data.errors;
      if (errs) { state.errors = errs; var first = Object.keys(errs)[0]; state.tab = tabForKey(first); toast('Some fields need attention.', true); render(); }
      else { toast(e.message, true); refreshBar(); }
    });
  }
  function tabForKey(k) { return { links: 'profile', bio: 'profile', focus: 'focus', radar: 'radar', stats: 'stats', certs: 'certs', disclosures: 'record', engagements: 'work' }[k] || 'profile'; }
  function doSubmit() {
    if (dirtyKeys().length) { toast('Save your changes first.', true); return; }
    api('POST', 'submit').then(function (j) { state.status = j.status || 'pending'; if (typeof j.changes === 'string') state.changes = j.changes; state.missing = []; toast('Submitted for review.'); render(); })
      .catch(function (e) { var m = e.body && e.body.data && e.body.data.missing; if (m) { state.missing = m; toast('Your profile is not complete yet.', true); render(); } else toast(e.message, true); });
  }
  function doUnpublish() {
    api('POST', 'unpublish').then(function (j) { state.status = j.status || 'draft'; toast('Your profile is offline.'); render(); }).catch(function (e) { toast(e.message, true); });
  }
  function apply(j) {
    if (j.profile) { state.saved = clone(j.profile); state.profile = clone(j.profile); }
    if (j.status) state.status = j.status;
    if (typeof j.new_requests === 'number') state.newReq = j.new_requests;
    if (j.missing) state.missing = j.missing;
    if (j.public_url) state.publicUrl = j.public_url;
    if (typeof j.changes === 'string') state.changes = j.changes;
    if (typeof j.contact === 'boolean') state.contact = j.contact;
  }

  function render() {
    var keepFocus = document.activeElement && document.activeElement.closest && document.activeElement.closest('.sed-tabs') ? document.activeElement.getAttribute('data-tab') : null;
    app.textContent = '';
    uid = 0;
    app.appendChild(el('h1', { text: RES ? 'Your credit page' : 'Your security expert profile' }));
    bar = buildBar(); app.appendChild(bar);
    if (state.missing.length && state.status === 'draft') {
      app.appendChild(el('div', { class: 'sed-note' }, [el('strong', { text: 'Before you can submit for review, add: ' }), state.missing.join(', ') + '.']));
    }
    var tabs = el('div', { class: 'sed-tabs', role: 'tablist', 'aria-label': 'Profile sections' });
    TABS.forEach(function (t, i) {
      var sel = state.tab === t[0];
      var b = el('button', { type: 'button', role: 'tab', id: 'sed-tab-' + t[0], 'data-tab': t[0], 'aria-selected': sel ? 'true' : 'false', 'aria-controls': 'sed-panel', tabindex: sel ? 0 : -1, class: 'sed-tab' + (sel ? ' on' : ''), onclick: function () { state.tab = t[0]; render(); document.getElementById('sed-tab-' + t[0]).focus(); },
        onkeydown: function (e) { var d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0; if (!d) return; e.preventDefault(); state.tab = TABS[(i + d + TABS.length) % TABS.length][0]; render(); document.getElementById('sed-tab-' + state.tab).focus(); } },
        [t[1], t[0] === 'requests' && state.newReq ? el('span', { class: 'sed-pill', text: String(state.newReq), 'aria-label': state.newReq + ' new' }) : null]);
      tabs.appendChild(b);
    });
    app.appendChild(tabs);
    var panel = el('section', { class: 'sed-panel', id: 'sed-panel', role: 'tabpanel', 'aria-labelledby': 'sed-tab-' + state.tab });
    panel.appendChild(SECTIONS[state.tab]());
    app.appendChild(panel);
    if (keepFocus) { var f = document.getElementById('sed-tab-' + keepFocus); if (f) f.focus(); }
  }

  window.addEventListener('beforeunload', function (e) { if (dirtyKeys().length) { e.preventDefault(); e.returnValue = ''; } });

  api('GET', 'profile').then(function (j) {
    apply(j);
    if (typeof j.new_requests === 'number' && j.new_requests && location.hash === '#requests') state.tab = 'requests';
    if (location.hash === '#requests') state.tab = 'requests';
    render();
  }).catch(function (e) { app.textContent = ''; app.appendChild(el('p', { class: 'sed-err', role: 'alert', text: 'Could not load your profile: ' + e.message })); });
})();
