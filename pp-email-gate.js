/* pp-email-gate.js v1 — approved 2026-12-17.
 * 3 distinct articles free; on the 4th, after the reader starts reading
 * (6 seconds or 300px scroll, whichever first), show the design-1 pop-up.
 * Client-side overlay only: the served HTML always keeps the full article,
 * so Google/Search/Discover are untouched. Articles only (/article/<slug>).
 * Admins (pp_admin=1) never see it. Subscribed readers never see it again.
 */
(function () {
  'use strict';
  var FREE = 3, ENDPOINT = '/backend/public/pp-subscribe.php';
  var K_SEEN = 'pp_gate_seen', K_SUB = 'pp_gate_subscribed';
  function ls(k, v) { try { return v === undefined ? localStorage.getItem(k) : localStorage.setItem(k, v); } catch (e) { return null; } }
  if (ls('pp_admin') === '1') return;
  function slug() { var m = location.pathname.match(/^\/article\/([a-z0-9][a-z0-9\-]*)/i); return m ? m[1].toLowerCase() : null; }
  function seen() { try { return JSON.parse(ls(K_SEEN) || '[]'); } catch (e) { return []; } }
  var current = null, armedFor = null, shown = false, timer = null;

  function show() {
    if (shown || ls(K_SUB) === '1') return; shown = true;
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
      '<p>Enter your email to keep reading free. We ask for your email so we can filter out spam — only real readers get in.</p>' +
      '<input class="ppg-input" type="email" inputmode="email" autocomplete="email" placeholder="Your email address" aria-label="Your email address">' +
      '<input class="ppg-hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">' +
      '<div class="ppg-err" role="alert"></div>' +
      '<button class="ppg-btn" type="button">Keep Reading Free</button>' +
      '<div class="ppg-small">No spam. Unsubscribe anytime.</div></div>';
    document.body.appendChild(shade);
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
          ls(K_SUB, '1');
          shade.remove(); document.documentElement.style.overflow = prevOverflow; shown = false;
        })
        .catch(function () { fail('We could not reach the server. Please check your connection and try again.'); });
    }
    btn.addEventListener('click', submit);
    input.addEventListener('keydown', function (e) { if (e.key === 'Enter') submit(); });
    setTimeout(function () { try { input.focus(); } catch (e) {} }, 50);
  }

  function arm(s) {
    armedFor = s;
    clearTimeout(timer);
    timer = setTimeout(function () { if (slug() === s) show(); }, 6000);
    function onScroll() {
      if (slug() !== s) { window.removeEventListener('scroll', onScroll); return; }
      if (window.scrollY > 300) { window.removeEventListener('scroll', onScroll); show(); }
    }
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  function tick() {
    var s = slug();
    if (!s || s === current) return;
    current = s; clearTimeout(timer);
    if (ls(K_SUB) === '1' || ls('pp_admin') === '1') return;
    var list = seen();
    if (list.indexOf(s) === -1) { list.push(s); ls(K_SEEN, JSON.stringify(list.slice(-200))); }
    if (list.length > FREE && armedFor !== s) arm(s);
  }
  tick();
  setInterval(tick, 1000); /* SPA route changes, same pattern as pp-readtrack.js */
})();
