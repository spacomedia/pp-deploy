/* ProfiloPolitics — "AMERICA'S NEXT BIG EVENTS" teaser box. V2 (2026-12-13).
   Owner's spec (confirmed 2026-12-13): a box in the DESKTOP sidebar
   whose whole job is to direct readers to the America's Next Big
   Events page (https://profilopolitics.com/events/) so they see
   the page exists.
   - PLACEMENT (owner's FINAL rule, 2026-12-13): this box shows ONLY
     on the HOME PAGE. It must never appear on blog article pages (or
     anywhere else): this script injects only on the home route and
     actively removes the box on every other route (SPA-safe). The
     ON THIS DAY box no longer shares the article rail with it — it
     lives on article pages only, gated by its own script.
   - Content: the 3 next upcoming events FROM the America's Next Big
     Events list — the leading one (soonest start) first and most
     prominent (name, "dates · place" line, and the same small live
     countdown pill the events page uses), then the next two (name +
     "dates · place"). Past events never show; the three are always
     the soonest three upcoming, computed at render time from the
     event start times.
   - Heading is the full name "AMERICA'S NEXT BIG EVENTS"; the heading
     and every item link to https://profilopolitics.com/events/.
   - DATA ROUTE (no drift by construction): the box fetches the events
     page itself (/events/) and reads the SAME `var EVENTS = [...]`
     list the page renders from. There is no second copy of the list
     anywhere — when the morning-update job rebuilds the page, the
     box follows automatically. No endpoint, no feed file, no cron
     change. Any fetch/parse failure = no box (fail silent).
   - PLACEMENT vs the ON THIS DAY script (pp-on-this-day.js): that
     script asserts its box is MOST READ's next sibling and re-inserts
     it there whenever it is not — so in the DOM this box settles
     directly AFTER the ON THIS DAY box (or directly after MOST READ
     while ON THIS DAY has not rendered), which never fights that
     assertion and never duplicates either box. The required VISIBLE
     order (MOST READ -> events -> ON THIS DAY) is then produced by a
     small flex `order` rule this script injects, scoped with :has()
     to rails that actually contain this box. If :has() is ever
     unsupported the box still shows, just below ON THIS DAY.
   - CLASS COLLISION (found in local validation, Dec 13): the ON
     THIS DAY script finds its anchors with
     querySelectorAll('.pp-most-read:not(.pp-on-this-day)') — it
     treats EVERY element carrying the pp-most-read class as a MOST
     READ box and inserts a copy of itself after any whose next
     sibling is not its own box. This box's <aside> therefore must
     NOT carry the pp-most-read class, or the two scripts chase each
     other forever, minting ON THIS DAY copies. The aside uses only
     .pp-events-box and this script copies the .pp-most-read shell /
     h3 / ol declarations into its own stylesheet; the inner item and
     title elements DO keep the bundle's .pp-most-read-item /
     .pp-most-read-title classes (distinct class tokens — the
     sibling's selector does not match them), so the rows are styled
     by the site's own CSS exactly like MOST READ's rows.
   - Desktop only: below 769px the script exits and injects nothing
     (same gate as pp-more.js / pp-on-this-day.js). MOST READ and
     ON THIS DAY are not modified in any way.
*/
(function () {
  'use strict';

  var EVENTS_PAGE_URL = '/events/';
  var EVENTS_LINK = 'https://profilopolitics.com/events/';
  var HEADING = "AMERICA'S NEXT BIG EVENTS"; // the full name — the only place it lives
  var BOX_CLASS = 'pp-events-box';
  var OTD_CLASS = 'pp-on-this-day';

  // --- pure logic (also exercised by the local validation) ---
  function parseEvents(html) {
    if (typeof html !== 'string') return null;
    var m = /var\s+EVENTS\s*=\s*(\[[\s\S]*?\])\s*;/.exec(html);
    if (!m) return null;
    var arr;
    try { arr = (new Function('return (' + m[1] + ');'))(); } catch (e) { return null; }
    if (!Array.isArray(arr)) return null;
    var out = [];
    for (var i = 0; i < arr.length; i++) {
      var e = arr[i];
      if (!e || typeof e.name !== 'string' || typeof e.start !== 'string') continue;
      var t = new Date(e.start).getTime();
      if (!isFinite(t)) continue;
      out.push({
        name: e.name,
        dates: typeof e.dates === 'string' ? e.dates : '',
        place: typeof e.place === 'string' ? e.place : '',
        start: e.start,
        t: t
      });
    }
    return out.length ? out : null;
  }
  function pickThree(events, nowMs) {
    if (!events) return [];
    return events.filter(function (e) { return e.t > nowMs; })
      .sort(function (a, b) { return a.t - b.t; })
      .slice(0, 3);
  }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  // Same countdown maths and text as the events page itself.
  function countdownText(startMs, nowMs) {
    var diff = startMs - nowMs;
    if (diff <= 0) return 'Happening now';
    var s = Math.floor(diff / 1000);
    var d = Math.floor(s / 86400);
    var h = Math.floor((s % 86400) / 3600);
    var mi = Math.floor((s % 3600) / 60);
    var sec = s % 60;
    return pad(d) + 'd ' + pad(h) + 'h ' + pad(mi) + 'm ' + pad(sec) + 's';
  }
  // --- route gate: the home page only ---
  function isHomeRoute() {
    var p = window.location.pathname;
    return p === '/' || p === '' || p === '/index.html';
  }
  // Test hook for the local validation harness; harmless in production.
  window.__ppEventsBox = {
    parseEvents: parseEvents, pickThree: pickThree, countdownText: countdownText,
    isHomeRoute: isHomeRoute
  };

  var mq = window.matchMedia('(min-width: 769px)');
  if (!mq.matches) return; // phone / small tablet: do nothing at all

  /* ---------- styles (desktop only; this block only exists >=769px) ---------- */
  var css = [
    '@media (min-width:769px){',
    /* Visible order inside a rail that holds this box:
       MOST READ (order 0) -> events box (1) -> ON THIS DAY (2).
       The DOM order stays MOST READ -> ON THIS DAY -> events box,
       which is the only arrangement the ON THIS DAY script's own
       placement rule accepts without duplicating itself. */
    '.pp-home-rail-col:has(> .pp-events-box),',
    '.pp-latest-rail:has(> .pp-events-box){display:flex;flex-direction:column;}',
    '.pp-home-rail-col > .pp-events-box,.pp-latest-rail > .pp-events-box{order:1;}',
    '.pp-home-rail-col:has(> .pp-events-box) > .pp-on-this-day,',
    '.pp-latest-rail:has(> .pp-events-box) > .pp-on-this-day{order:2;}',
    /* the article rail's trailing "More in ..." block stays last */
    '.pp-latest-rail:has(> .pp-events-box) > div:not(.pp-adsense-slot){order:3;}',
    /* box shell — the .pp-most-read declarations, copied under this
       box's own class (see CLASS COLLISION in the header: the aside
       itself must not carry the pp-most-read class) */
    '.pp-events-box{box-sizing:border-box;background:#fff;border:1px solid #d7dde5;',
    ' max-width:100%;margin:0 0 24px;padding:16px 16px 8px;overflow:hidden;}',
    '.pp-events-box h3{color:#0d2138;border-bottom:3px solid #a02c1e;margin:0 0 12px;',
    ' padding-bottom:8px;font-family:Georgia,Times New Roman,serif;font-size:18px;}',
    '.pp-events-box ol{margin:0;padding:0;list-style:none;}',
    '.pp-events-box h3 a{color:inherit;text-decoration:none;}',
    '.pp-events-box h3 a:hover{text-decoration:underline;}',
    '.pp-events-meta{display:block;color:#5d636c;font-size:12.5px;line-height:1.35;margin-top:2px;}',
    '.pp-events-lead .pp-most-read-title{font-size:15.5px;font-weight:700;}',
    '.pp-events-pill{display:inline-block;margin-top:6px;background:#fbe9ea;color:#b31921;',
    ' font-weight:700;font-size:13px;font-variant-numeric:tabular-nums;padding:4px 11px;',
    ' border-radius:999px;white-space:nowrap;}',
    '}'
  ].join('');
  var styleEl = document.createElement('style');
  styleEl.id = 'pp-events-box-css';
  styleEl.textContent = css;
  document.head.appendChild(styleEl);

  // --- rendering: mirror the React MOST READ markup; the item and
  // title elements keep the bundle's own classes, the aside does not
  // (see CLASS COLLISION in the header) ---
  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }
  function buildBox(picks) {
    if (!picks.length) return null;
    var html = '<h3><a href="' + EVENTS_LINK + '">' + esc(HEADING) + '</a></h3><ol>';
    picks.forEach(function (e, i) {
      var meta = (e.dates ? esc(e.dates) : '') +
        (e.dates && e.place ? ' &middot; ' : '') + (e.place ? esc(e.place) : '');
      html += '<li class="pp-most-read-item' + (i === 0 ? ' pp-events-lead' : '') + '">' +
        '<span class="pp-most-read-title"><a href="' + EVENTS_LINK + '">' + esc(e.name) + '</a>' +
        (meta ? '<span class="pp-events-meta">' + meta + '</span>' : '') +
        (i === 0 ? '<span class="pp-events-pill" data-start="' + esc(e.start) + '">&nbsp;</span>' : '') +
        '</span></li>';
    });
    html += '</ol>';
    var aside = document.createElement('aside');
    aside.className = BOX_CLASS; // NOT pp-most-read — see CLASS COLLISION above
    aside.setAttribute('aria-label', "America's Next Big Events");
    aside.innerHTML = html;
    return aside;
  }

  var events = null;

  function tick() {
    var now = Date.now();
    document.querySelectorAll('.' + BOX_CLASS + ' .pp-events-pill').forEach(function (p) {
      var t = new Date(p.getAttribute('data-start')).getTime();
      if (isFinite(t)) p.textContent = countdownText(t, now) + ' to go';
    });
  }

  function removeBoxes() {
    document.querySelectorAll('.' + BOX_CLASS).forEach(function (b) {
      if (b.parentNode) b.parentNode.removeChild(b);
    });
  }

  function ensure() {
    if (!isHomeRoute()) { removeBoxes(); return; } // home page only
    if (!events) return;
    var picks = pickThree(events, Date.now());
    var sig = picks.map(function (e) { return e.start; }).join('|');
    var reads = document.querySelectorAll(
      '.pp-most-read:not(.' + OTD_CLASS + '):not(.' + BOX_CLASS + ')');
    reads.forEach(function (mr) {
      var rail = mr.parentNode;
      if (!rail) return;
      var mine = null, n;
      for (n = rail.firstElementChild; n; n = n.nextElementSibling) {
        if (n.classList && n.classList.contains(BOX_CLASS)) { mine = n; break; }
      }
      // The ON THIS DAY box that matters is the one sitting directly
      // after MOST READ (that is the only position its own script
      // defends); fall back to the rail's first ON THIS DAY box.
      var otd = null;
      if (mr.nextElementSibling && mr.nextElementSibling.classList &&
          mr.nextElementSibling.classList.contains(OTD_CLASS)) {
        otd = mr.nextElementSibling;
      } else {
        for (n = rail.firstElementChild; n; n = n.nextElementSibling) {
          if (n.classList && n.classList.contains(OTD_CLASS)) { otd = n; break; }
        }
      }
      if (!picks.length) { // nothing upcoming: the box shows nowhere
        if (mine) mine.parentNode.removeChild(mine);
        return;
      }
      // Settle directly after ON THIS DAY when it is in this rail,
      // otherwise directly after MOST READ. Never before ON THIS DAY:
      // its script would re-insert a second copy of itself there.
      var anchor = otd || mr;
      if (mine) {
        if (mine.previousElementSibling !== anchor) {
          rail.insertBefore(mine, anchor.nextSibling);
        }
        if (mine.getAttribute('data-pp-sig') !== sig) {
          var fresh = buildBox(picks);
          if (fresh) {
            fresh.setAttribute('data-pp-sig', sig);
            rail.replaceChild(fresh, mine);
            tick();
          }
        }
        return;
      }
      var box = buildBox(picks);
      if (!box) return;
      box.setAttribute('data-pp-sig', sig);
      rail.insertBefore(box, anchor.nextSibling);
      tick();
    });
  }

  function load() {
    fetch(EVENTS_PAGE_URL, { credentials: 'same-origin' })
      .then(function (r) { return r.text(); })
      .then(function (html) {
        var parsed = parseEvents(html);
        if (parsed) { events = parsed; ensure(); }
      })
      .catch(function () { /* no box on failure — the sidebar is unaffected */ });
  }

  load();
  // The React shell renders MOST READ after its own fetch, and SPA route
  // changes re-render the rail: keep checking and (re)place the box.
  var mo = new MutationObserver(function () { ensure(); });
  mo.observe(document.documentElement, { childList: true, subtree: true });
  setInterval(ensure, 10000);
  setInterval(load, 600000); // re-read the page's list every 10 min
  setInterval(tick, 1000);    // the leading event's countdown pill
})();
