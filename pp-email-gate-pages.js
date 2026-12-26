/* pp-email-gate-pages.js v1 — owner order 2026-12-26.
 * The email pop-up for every NON-article reading page (home, blog list,
 * Breaking News Headlines, Victims Real Stories, America's Next Big
 * Events, Elections): a reader who stays 1 minute 30 seconds gets the
 * same design-1 pop-up as the article gate, unless we already have the
 * email (pp_gate_subscribed in localStorage or the .profilopolitics.com
 * cookie — shared with the article gate and the app, so a person who
 * gave their email anywhere is never asked again). Same endpoint, same
 * saved list (backend/storage/app/pp-subscribers/subscribers.jsonl).
 * Article pages are excluded: the article gate (pp-email-gate.js) rules
 * there. Admins (pp_admin=1) never see it. Client-side overlay only.
 * ASK ONCE ONLY (owner order 2026-12-26): the first time the pop-up
 * shows anywhere on the website, the browser is marked pp_gate_asked
 * (localStorage + .profilopolitics.com cookie, same healing pattern as
 * the subscribed mark, shared with the article gate). It never shows
 * again for that browser — not on another page, not on a later visit —
 * whether or not the person submitted. Submitting still sets the
 * subscribed mark as before.
 */
(function () {
  'use strict';
  var FREE = 1, ENDPOINT = '/backend/public/pp-subscribe.php';
  var K_SEEN = 'pp_gate_seen', K_SUB = 'pp_gate_subscribed';
  function ls(k, v) { try { return v === undefined ? localStorage.getItem(k) : localStorage.setItem(k, v); } catch (e) { return null; } }
  /* FIX 2026-12-21 (owner: "I put my email before but it came again"):
   * the subscribed flag lived ONLY in this origin's localStorage. In the
   * app the article runs in a cross-origin iframe (app.profilopolitics.com
   * framing profilopolitics.com), where iOS can clear/partition that
   * storage between sessions, and the gate could never see the app
   * member's email either (different origin). The flag now also lives in
   * a long-lived cookie on .profilopolitics.com, which the blog, the app
   * and the framed article all share; the app sets it for signed-in
   * members, the server sets it on subscribe, and either copy heals the
   * other. New readers keep the same 1-free-then-pop-up rule. */
  function cookieSub() { return /(?:^|;\s*)pp_gate_subscribed=1(?:;|$)/.test(document.cookie || ''); }
  function markSub() {
    ls(K_SUB, '1');
    try { document.cookie = 'pp_gate_subscribed=1; Domain=.profilopolitics.com; Path=/; Max-Age=157680000; SameSite=Lax; Secure'; } catch (e) {}
  }
  function isSub() {
    if (ls(K_SUB) === '1') { if (!cookieSub()) markSub(); return true; }
    if (cookieSub()) { ls(K_SUB, '1'); return true; }
    return false;
  }
  var K_ASKED = 'pp_gate_asked';
  function cookieAsked() { return /(?:^|;\s*)pp_gate_asked=1(?:;|$)/.test(document.cookie || ''); }
  function markAsked() {
    ls(K_ASKED, '1');
    try { document.cookie = 'pp_gate_asked=1; Domain=.profilopolitics.com; Path=/; Max-Age=157680000; SameSite=Lax; Secure'; } catch (e) {}
  }
  function isAsked() {
    if (ls(K_ASKED) === '1') { if (!cookieAsked()) markAsked(); return true; }
    if (cookieAsked()) { ls(K_ASKED, '1'); return true; }
    return false;
  }
  if (ls('pp_admin') === '1') return;
  function slug() { var p = location.pathname.replace(/^\/+|\/+$/g, ''); return p ? ('page:' + p) : 'page:home'; }
  function seen() { try { return JSON.parse(ls(K_SEEN) || '[]'); } catch (e) { return []; } }
  var current = null, armedFor = null, shown = false, timer = null;
  /* CARD-SHOWN COUNTER 2026-12-21 (owner: "Add the card-shown counter"):
   * one silent impression each time the card actually appears, so we can
   * tell "nobody reaches it" from "people reach it and refuse". No email,
   * no personal data: timestamp (server), article slug, surface, width,
   * and a random ID this script invents and keeps in localStorage, which
   * only tells a repeat showing to the same browser from a new reader.
   * show() is already guarded by `shown`, so the 1-second tick can never
   * log a standing card twice. Failure is silent by design. */
  function rid() {
    var r = ls('pp_gate_rid');
    if (!r || !/^[a-z0-9]{8,32}$/.test(r)) {
      r = '';
      try { var a = new Uint8Array(8); crypto.getRandomValues(a); for (var i = 0; i < a.length; i++) r += ('0' + a[i].toString(16)).slice(-2); } catch (e) {}
      if (!r) r = (Date.now().toString(36) + Math.random().toString(36).slice(2, 10)).replace(/[^a-z0-9]/g, '');
      ls('pp_gate_rid', r);
    }
    return r;
  }
  function countShown() {
    try {
      fetch(ENDPOINT, { method: 'POST', keepalive: true, headers: { 'Content-Type': 'text/plain;charset=utf-8' },
        body: JSON.stringify({ action: 'shown', article: slug() || '',
          surface: (window.top !== window.self) ? 'app' : 'blog',
          w: window.innerWidth || 0, rid: rid() }) }).catch(function () {});
    } catch (e) {}
  }

  function show() {
    if (shown || isSub() || isAsked()) return; shown = true; markAsked();
    var css = document.createElement('style');
    css.textContent =
      '.ppg-shade{position:fixed;inset:0;z-index:2147483000;background:rgba(5,10,25,.62);display:flex;align-items:center;justify-content:center;padding:18px;box-sizing:border-box;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}' +
      '.ppg-card{background:#fff;border-radius:18px;padding:28px 24px;text-align:center;width:100%;max-width:400px;box-shadow:0 16px 40px rgba(0,0,0,.35);box-sizing:border-box}' +
      '.ppg-kick{color:#c8102e;font-size:11px;font-weight:800;letter-spacing:1.2px}' +
      '.ppg-card h2{font-family:Georgia,serif;font-size:24px;line-height:1.15;margin:8px 0 9px;color:#0b1e3a;font-weight:700}' +
      '.ppg-card p{font-size:14px;line-height:1.5;color:#4b5563;margin:0 0 16px}' +
      '.ppg-input{width:100%;border:1.5px solid #cbd5e1;border-radius:10px;padding:13px;font-size:16px;box-sizing:border-box;color:#111827;background:#fff;outline:none}' +
      '.ppg-input:focus{border-color:#0b1e3a}.ppg-input.ppg-bad{border-color:#c8102e}' +
      '.ppg-btn{background:#c8102e;color:#fff;font-weight:800;border:0;border-radius:10px;padding:14px;font-size:15px;width:100%;margin-top:10px;cursor:pointer}' +
      '.ppg-btn:disabled{opacity:.6;cursor:wait}' +
      '.ppg-err{display:none;color:#c8102e;font-size:13px;margin-top:9px;line-height:1.4}' +
      '.ppg-small{font-size:11px;color:#64748b;margin-top:11px}' +
      '.ppg-hp{position:absolute;left:-9999px;width:1px;height:1px;opacity:0}';
    document.head.appendChild(css);
    var shade = document.createElement('div');
    shade.className = 'ppg-shade'; shade.setAttribute('role', 'dialog'); shade.setAttribute('aria-modal', 'true');
    shade.innerHTML =
      '<div class="ppg-card"><div class="ppg-kick">FREE TO READ</div>' +
      '<h2>You\'re reading ProfiloPolitics.</h2>' +
      '<p>Enter your email to keep reading.</p>' +
      '<input class="ppg-input" type="email" inputmode="email" autocomplete="email" placeholder="Your email address" aria-label="Your email address">' +
      '<input class="ppg-hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">' +
      '<div class="ppg-err" role="alert"></div>' +
      '<button class="ppg-btn" type="button">Keep Reading Free</button>' +
      '<div class="ppg-small">No spam. Unsubscribe anytime.</div></div>';
    document.body.appendChild(shade);
    countShown();
    var prevOverflow = document.documentElement.style.overflow;
    document.documentElement.style.overflow = 'hidden';
    var input = shade.querySelector('.ppg-input'), hp = shade.querySelector('.ppg-hp'),
        btn = shade.querySelector('.ppg-btn'), err = shade.querySelector('.ppg-err');
    function fail(msg) { err.textContent = msg; err.style.display = 'block'; input.classList.add('ppg-bad'); btn.disabled = false; btn.textContent = 'Keep Reading Free'; input.focus(); }
    function submit() {
      var email = (input.value || '').trim();
      err.style.display = 'none'; input.classList.remove('ppg-bad');
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) return fail('Please enter a valid email address.');
      btn.disabled = true; btn.textContent = 'One moment…';
      fetch(ENDPOINT, { method: 'POST', headers: { 'Content-Type': 'text/plain;charset=utf-8' },
        body: JSON.stringify({ email: email, website: hp.value, article: slug() || '' }) })
        .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (res) {
          if (!res.ok || !res.j || res.j.ok !== true) return fail((res.j && res.j.error) || 'Something went wrong. Please try again.');
          markSub();
          shade.remove(); document.documentElement.style.overflow = prevOverflow; shown = false;
        })
        .catch(function () { fail('We could not reach the server. Please check your connection and try again.'); });
    }
    btn.addEventListener('click', submit);
    input.addEventListener('keydown', function (e) { if (e.key === 'Enter') submit(); });
    setTimeout(function () { try { input.focus(); } catch (e) {} }, 50);
  }

  /* PAGES ARM — owner order 2026-12-26: after 1:30 on the page, the
   * email is demanded of anyone whose email we do not already have. */
  if (/^\/article\//i.test(location.pathname)) return; /* article gate rules there */
  if (isSub() || isAsked() || ls('pp_admin') === '1') return;
  setTimeout(function () { if (!isSub() && !isAsked()) show(); }, 90000);
})();
