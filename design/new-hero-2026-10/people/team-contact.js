/* Team contact form (jw-9501). Inlined into every /people/<slug>/ page by build-profiles.py.
   The page asks the site whether the form is ON for this person; if not, nothing is shown.
   The person's address is never in this page or in the answer: messages go through the
   ProsperGenics relay (REST /wp-json/pg/v1/team-contact/<slug>). */
(function () {
  var box = document.getElementById('pgt-contact');
  if (!box || !window.fetch) { return; }
  var slug = box.getAttribute('data-slug');
  var api = '/wp-json/pg/v1/team-contact/' + encodeURIComponent(slug);

  function el(tag, attrs, text) {
    var n = document.createElement(tag), k;
    for (k in (attrs || {})) { if (Object.prototype.hasOwnProperty.call(attrs, k)) { n.setAttribute(k, attrs[k]); } }
    if (text) { n.textContent = text; }
    return n;
  }
  function field(id, label, type, required, max) {
    var d = el('div', { 'class': 'pgt-f' });
    d.appendChild(el('label', { 'for': id }, label));
    var i = type === 'textarea' ? el('textarea', { id: id, name: id, maxlength: max || 2000 }) : el('input', { id: id, name: id, type: type, maxlength: max || 120 });
    if (required) { i.required = true; }
    d.appendChild(i);
    return d;
  }

  function build(state) {
    var name = state.name;
    box.textContent = '';
    var h = el('h2'); h.appendChild(document.createTextNode('Get in ')); h.appendChild(el('span', { 'class': 'accent' }, 'touch'));
    box.appendChild(h);
    box.appendChild(el('p', { 'class': 'pgt-hint' }, 'Write to ' + name + ' through ProsperGenics. We send your message from info@prospergenics.com to the email address of ' + name + ', and nobody else receives it. Your email address is shared with ' + name + ' so they can reply to you. Nothing is published, and your details are never sold.'));
    var det = el('details', { 'class': 'pgt-keep' });
    det.appendChild(el('summary', {}, 'What we keep'));
    var ul = el('ul');
    ['Once the mail server has accepted your message, we delete the message and your address from our records. We keep only the time, the delivery status and a technical message id, for 12 months.',
     'If delivery fails, we keep your message and address for up to 30 days, so the ProsperGenics team can try again or forward it. After that it is deleted.',
     'To stop abuse we keep a one-way fingerprint of your email address for one day and of your network address for one hour. We do not keep the addresses themselves for this.',
     'If something on the form is wrong, what you typed is held for 10 minutes to fill the form in again.'].forEach(function (t) { ul.appendChild(el('li', {}, t)); });
    det.appendChild(ul); box.appendChild(det);

    var status = el('div', { 'class': 'pgt-status', role: 'status', 'aria-live': 'polite' });
    box.appendChild(status);
    var form = el('form', { 'class': 'pgt-form', novalidate: '' });
    var hp = el('p', { 'aria-hidden': 'true', style: 'position:absolute;left:-9999px;top:-9999px;height:0;overflow:hidden' });
    var hpl = el('label', {}, 'Leave this field empty');
    var hpi = el('input', { type: 'text', name: state.hp, tabindex: '-1', autocomplete: 'off', value: '' });
    hpl.appendChild(hpi); hp.appendChild(hpl); form.appendChild(hp);
    form.appendChild(field('pgt-name', 'Your name', 'text', true, 80));
    form.appendChild(field('pgt-email', 'Your email', 'email', true, 120));
    var co = field('pgt-company', 'Company (optional)', 'text', false, 100); co.className += ' pgt-full'; form.appendChild(co);
    var msg = field('pgt-message', 'Your message', 'textarea', true, 2000); msg.className += ' pgt-full'; form.appendChild(msg);
    var cons = el('div', { 'class': 'pgt-f pgt-full pgt-consent' });
    var cl = el('label'); var ci = el('input', { type: 'checkbox', id: 'pgt-consent', name: 'consent', value: '1' }); ci.required = true;
    cl.appendChild(ci); cl.appendChild(document.createTextNode(' I agree that my message and email address are shared with ' + name + '.'));
    cons.appendChild(cl); form.appendChild(cons);
    var confirm = el('div', { 'class': 'pgt-f pgt-full pgt-confirm', hidden: '' });
    var cfl = el('label'); var cfi = el('input', { type: 'checkbox', id: 'pgt-confirm', value: '1' });
    cfl.appendChild(cfi); cfl.appendChild(document.createTextNode(' This is not spam, send it anyway.')); confirm.appendChild(cfl); form.appendChild(confirm);
    var btn = el('button', { type: 'submit', 'class': 'pgt-btn' }, 'Send message');
    var bw = el('div', { 'class': 'pgt-f pgt-full' }); bw.appendChild(btn); form.appendChild(bw);
    box.appendChild(form);

    function say(cls, lines) {
      status.className = 'pgt-status ' + cls; status.textContent = '';
      (Array.isArray(lines) ? lines : [lines]).forEach(function (l) { status.appendChild(el('p', {}, l)); });
    }
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var body = { name: form['pgt-name'].value, email: form['pgt-email'].value, company: form['pgt-company'].value, message: form['pgt-message'].value, consent: ci.checked ? '1' : '', pg_form_time: state.time, pg_form_token: state.token };
      body[state.hp] = hpi.value;
      if (cfi.checked) { body.pgr_confirm_send = '1'; }
      var extra = state.fields || {}; Object.keys(extra).forEach(function (k) { body[k] = extra[k]; });
      btn.disabled = true;
      fetch(api, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
        .then(function (r) { return r.json().then(function (j) { return { code: r.status, body: j }; }); })
        .then(function (x) {
          btn.disabled = false;
          if (x.code === 200 && x.body.ok) {
            if (x.body.status === 'failed') { say('pgt-err', 'We could not hand your message to the mail server just now. It was saved for the ProsperGenics team, who will try again or pass it on (kept for at most 30 days). You can also try again later.'); }
            else { form.hidden = true; say('pgt-ok', 'Your message was handed to the mail server and is on its way to ' + name + '. "Sent" here means the mail server accepted it; it does not mean it was delivered or read. ' + name + ' decides whether and how to answer.'); }
          } else if (x.code === 409 && x.body.flagged) { confirm.hidden = false; say('pgt-err', x.body.flagged); }
          else if (x.code === 422 && x.body.errors) { say('pgt-err', x.body.errors); }
          else { say('pgt-err', 'Something went wrong. Please try again later.'); }
        })
        .catch(function () { btn.disabled = false; say('pgt-err', 'We could not reach the server. Please try again later.'); });
    });
    box.hidden = false;
  }

  fetch(api, { headers: { Accept: 'application/json' }, cache: 'no-store' })
    .then(function (r) { return r.ok ? r.json() : null; })
    .then(function (s) { if (s && s.enabled === true) { build(s); } })
    .catch(function () {});
})();
