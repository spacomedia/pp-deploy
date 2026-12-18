/* ProfiloPolitics — Elections: Next Election / Upcoming / Who Won. V1 (2026-12-18).
   Owner approved the v4 design Dec 18, 2026 ("Good" / "Deploy this design").
   ADDITION ONLY: this script injects the new sections BEFORE the existing
   Election Watch container on /elections and touches nothing inside it.
   The existing hero, the three cards and the live Election Reporting grid
   keep rendering exactly as the SPA bundle makes them. Every other route
   gets nothing, and SPA navigation away removes the sections.
   Owner's rules, enforced here in the page itself:
   - "We start from today old ones are not invited even day old": Who Won
     accepts only elections dated on or after who_won_start_date
     (2026-12-18). Nothing older can ever appear, however the data looks.
   - "Who won will already go out after 7 days": a result shows on election
     day and for the 7 days after it (Toronto time), then the page drops it
     on its own. When nothing qualifies the whole Who Won section stays out.
   - Verified data only, no polls, no projections. The update job adds a
     winner to /assets/elections.json only after the state election office
     plus a major race call verify it; uncalled races carry
     status "results_coming" and render as "Results coming in".
   - The page moves forward on its own between job runs: past elections
     leave Upcoming, and if the hero election has passed, the soonest
     remaining upcoming election takes the top spot.
*/
(function () {
  'use strict';
  if (window.__ppElections) return;
  window.__ppElections = true;

  var DATA_URL = '/assets/elections.json';
  var ROOT_ID = 'pp-elections-new';
  var NOTE_ID = 'pp-elections-note';
  var data = null, dataPromise = null, timer = null, renderedKey = '';

  function isRoute() { return /^\/elections\/?$/.test(window.location.pathname); }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function torontoToday() {
    return new Intl.DateTimeFormat('en-CA', { timeZone: 'America/Toronto', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
  }
  function dayNum(d) { var p = String(d).split('-').map(Number); return Date.UTC(p[0], p[1] - 1, p[2]) / 864e5; }
  function fmt(d) { return new Date(d + 'T12:00').toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' }); }
  function awayTxt(d) { var n = dayNum(d) - dayNum(torontoToday()); return n === 0 ? 'TODAY' : n === 1 ? 'TOMORROW' : n + ' days away'; }
  function badgeCls(t) { return t && t.indexOf('SPECIAL') === 0 ? ' ppe-sp' : t === 'PRIMARY' ? ' ppe-pr' : t === 'CITY' ? ' ppe-ci' : ''; }

  var CSS = [
    '.ppe{font-family:Inter,Arial,Helvetica,sans-serif;background:#f1f4f8;color:#102038;text-align:left}',
    '.ppe *{box-sizing:border-box}',
    '.ppe h1,.ppe h2,.ppe h3,.ppe p,.ppe b,.ppe span,.ppe small,.ppe div{font-family:Inter,Arial,Helvetica,sans-serif}',
    '.ppe .ppe-wrap{max-width:1200px;margin:auto;padding:0 20px}',
    '.ppe-hero{background:linear-gradient(120deg,#071120,#0d1c34 65%,#142a4d);color:#fff;padding:44px 0 40px}',
    '.ppe-kicker{color:#f87171;font-weight:800;letter-spacing:2px;font-size:12px}',
    '.ppe-hero h1{font-size:46px;line-height:1.05;margin:12px 0;letter-spacing:-.5px;color:#fff;font-weight:800}',
    '.ppe-herogrid{display:grid;grid-template-columns:1.5fr 1fr;gap:36px;align-items:center}',
    '.ppe-hero p{color:#dbe4f0;line-height:1.65;font-size:16px;margin:0}',
    '.ppe-date{font-size:20px;font-weight:800;color:#fff;margin:14px 0 6px}.ppe-date span{color:#f59e0b}',
    '.ppe-count{display:grid;grid-template-columns:repeat(4,1fr);gap:10px}',
    '.ppe-count div{background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.16);border-top:3px solid #d0122c;border-radius:8px;padding:18px 6px;text-align:center}',
    '.ppe-count b{font-size:36px;display:block;color:#fff}.ppe-count small{color:#aebdd2;letter-spacing:1.5px;font-size:10px;font-weight:700}',
    '.ppe-cand{margin-top:16px;background:rgba(255,255,255,.06);border-left:3px solid #f59e0b;padding:12px 14px;font-size:14px;color:#dbe4f0;line-height:1.6}',
    '.ppe section{padding:38px 0 6px}.ppe h2{font-size:28px;letter-spacing:-.3px;margin:0;color:#102038;font-weight:800}',
    '.ppe h2 i{display:inline-block;width:5px;height:24px;background:#d0122c;margin-right:10px;vertical-align:-3px}',
    '.ppe-sub{color:#5b6b82;margin:6px 0 20px;line-height:1.6}',
    '.ppe-row{background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:18px 20px;margin-bottom:12px;display:grid;grid-template-columns:150px 1fr;gap:22px}',
    '.ppe-row.ppe-big{border-left:5px solid #d0122c}.ppe-d b{font-size:19px;display:block;color:#102038}',
    '.ppe-d small{color:#d0122c;font-weight:800;letter-spacing:1px;font-size:11px;text-transform:uppercase}',
    '.ppe-row h3{font-size:18px;margin:0 0 4px;color:#102038}.ppe-place{color:#5b6b82;font-size:13px;font-weight:700;margin-bottom:6px}',
    '.ppe-row p{color:#40506a;line-height:1.55;font-size:14.5px;margin:0}',
    '.ppe-cards{display:grid;grid-template-columns:1fr 1fr;gap:12px;padding-bottom:44px}.ppe-cards.ppe-solo{grid-template-columns:minmax(0,760px)}',
    '.ppe-card{background:#fff;border:1px solid #e2e8f0;border-top:3px solid #0d1c34;border-radius:10px;padding:18px}',
    '.ppe-card small{color:#d0122c;font-weight:800;letter-spacing:1px;font-size:11px}.ppe-card h3{margin:6px 0;font-size:17px;color:#102038}',
    '.ppe-win{font-weight:800;color:#071120}.ppe-card p{color:#40506a;font-size:14px;line-height:1.55;margin:6px 0 0}',
    '.ppe-badge{display:inline-block;background:#d0122c;color:#fff;font-size:10.5px;font-weight:800;letter-spacing:1px;padding:4px 8px;border-radius:3px;vertical-align:2px;margin-left:8px}',
    '.ppe-badge.ppe-sp{background:#f59e0b;color:#071120}.ppe-badge.ppe-pr{background:#33507e}.ppe-badge.ppe-ci{background:#5b6b82}',
    '.ppe-away{display:inline-block;margin-top:8px;background:#eef2f8;color:#0d1c34;font-weight:800;font-size:12px;padding:4px 9px;border-radius:999px}',
    '.ppe-facts{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-top:18px}',
    '.ppe-facts div{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.14);border-radius:8px;padding:12px}',
    '.ppe-facts b{display:block;font-size:19px;color:#fff}.ppe-facts small{color:#aebdd2;font-size:11.5px;line-height:1.35;display:block;margin-top:3px}',
    '.ppe-balance{margin-top:14px}.ppe-balance small{color:#aebdd2;font-weight:800;letter-spacing:1px;font-size:10.5px}',
    '.ppe-bbar{display:flex;height:14px;border-radius:4px;overflow:hidden;margin:7px 0 5px}.ppe-bbar i{display:block}',
    '.ppe-br{background:#d0122c}.ppe-bd{background:#2f6fd0}.ppe-bv{background:#8fa0b8}',
    '.ppe-balance p{font-size:12.5px;color:#aebdd2;margin:0}',
    '.ppe-bigstrip{background:#fff;border-bottom:1px solid #e2e8f0}',
    '.ppe-bigstrip .ppe-wrap{display:flex;gap:16px;align-items:center;padding-top:16px;padding-bottom:16px;flex-wrap:wrap}',
    '.ppe-bigstrip .ppe-k{color:#d0122c;font-weight:800;letter-spacing:1.5px;font-size:11px}',
    '.ppe-bigstrip b{font-size:17px;color:#071120}.ppe-bigstrip span{color:#40506a;font-size:14px;line-height:1.55}',
    '.ppe-race{margin-top:12px}.ppe-candrow{display:grid;grid-template-columns:1fr auto;gap:10px;font-size:14px;margin-top:8px;color:#102038}',
    '.ppe-pct{font-weight:800}.ppe-vbar{height:9px;background:#e8edf4;border-radius:3px;overflow:hidden;margin-top:4px}',
    '.ppe-vbar i{display:block;height:100%}',
    '.ppe-tag{font-size:10.5px;font-weight:800;letter-spacing:1px;padding:3px 7px;border-radius:3px;background:#071120;color:#fff;display:inline-block;margin-bottom:6px}',
    '.ppe-tail{padding-bottom:44px}',
    '.ppe-note{background:#0d1c34;color:#dbe4f0;padding:20px 0;font-size:14px;line-height:1.6;font-family:Inter,Arial,Helvetica,sans-serif}',
    '.ppe-note .ppe-wrap{max-width:1200px;margin:auto;padding:0 20px}',
    '@media(max-width:700px){.ppe-hero h1{font-size:32px}.ppe-herogrid{grid-template-columns:1fr;gap:22px}.ppe-cards{grid-template-columns:1fr}.ppe-row{grid-template-columns:1fr;gap:8px}.ppe-count b{font-size:28px}.ppe-facts{grid-template-columns:1fr 1fr}.ppe h2{font-size:24px}}'
  ].join('\n');

  function ensureStyle() {
    if (document.getElementById('pp-elections-style')) return;
    var s = document.createElement('style');
    s.id = 'pp-elections-style'; s.textContent = CSS;
    document.head.appendChild(s);
  }

  function freshWhoWon(D) {
    var t = dayNum(torontoToday());
    var start = dayNum(D.who_won_start_date || '2026-12-18');
    var days = typeof D.who_won_show_days === 'number' ? D.who_won_show_days : 7;
    return (D.who_won || []).filter(function (e) {
      var d = dayNum(e.date), age = t - d;
      return d >= start && age >= 0 && age <= days;
    }).sort(function (a, b) { return dayNum(b.date) - dayNum(a.date); });
  }

  function heroElection(D) {
    var t = dayNum(torontoToday());
    var n = D.next_election;
    if (n && dayNum(n.date) >= t) return n;
    var up = (D.upcoming || []).filter(function (e) { return dayNum(e.date) >= t; });
    if (!up.length) return null;
    var e = up[0];
    return { title: e.title, date: e.date, weekday: e.weekday, place: e.place, type: e.type || '', why: e.detail || '', facts: e.facts, candidates: e.candidates, balance: e.balance };
  }

  function balanceHtml(b) {
    if (!b) return '';
    var total = (b.r || 0) + (b.d || 0) + (b.vacant || 0) || 1;
    return '<div class="ppe-balance"><small>' + esc(String(b.label || '').toUpperCase()) + ' — ' + esc(b.r) + ' REPUBLICANS · ' + esc(b.d) + ' DEMOCRATS · ' + esc(b.vacant) + ' VACANT</small>' +
      '<div class="ppe-bbar"><i class="ppe-br" style="width:' + (b.r / total * 100) + '%"></i><i class="ppe-bd" style="width:' + (b.d / total * 100) + '%"></i><i class="ppe-bv" style="flex:1"></i></div><p>' + esc(b.note) + '</p></div>';
  }

  function whoWonCard(e) {
    var head = '<div class="ppe-card"><small>' + esc(fmt(e.date).toUpperCase()) + '</small><h3>' + esc(e.title) + '</h3>';
    if (e.status === 'results_coming' || !e.winner) {
      return head + '<span class="ppe-tag">RESULTS COMING IN</span><p>' + esc(e.detail || 'Voting has finished and results are coming in. A winner shows here only after it is verified.') + '</p></div>';
    }
    var race = '';
    if (e.candidates && e.candidates.length) {
      race = '<div class="ppe-race">' + e.candidates.map(function (c) {
        var col = c.party === 'R' ? '#d0122c' : c.party === 'D' ? '#2f6fd0' : '#8fa0b8';
        var votes = typeof c.votes === 'number' ? ' · ' + c.votes.toLocaleString() : '';
        return '<div class="ppe-candrow"><span>' + (c.won ? '✓ ' : '') + '<b>' + esc(c.name) + '</b>' + (c.party ? ' (' + esc(c.party) + ')' : '') + '</span><span class="ppe-pct">' + esc(c.pct) + '%' + votes + '</span></div>' +
          '<div class="ppe-vbar"><i style="width:' + Math.max(0, Math.min(100, Number(c.pct) || 0)) + '%;background:' + col + '"></i></div>';
      }).join('') + '</div>';
    }
    return head + (e.tag ? '<span class="ppe-tag">' + esc(e.tag) + '</span>' : '') +
      '<div class="ppe-win">✓ ' + esc(e.winner) + '</div>' + race + '<p>' + esc(e.detail) + '</p></div>';
  }

  function build(D) {
    var t = dayNum(torontoToday());
    var n = heroElection(D);
    var g = D.next_big && dayNum(D.next_big.date) >= t ? D.next_big : null;
    var won = freshWhoWon(D);
    var upcoming = (D.upcoming || []).filter(function (e) { return dayNum(e.date) >= t; })
      .sort(function (a, b) { return dayNum(a.date) - dayNum(b.date); });
    if (!n) return '';
    var html = '<div class="ppe-hero"><div class="ppe-wrap ppe-herogrid"><div>' +
      '<div class="ppe-kicker">NEXT ELECTION IN AMERICA' + (n.type ? ' <span class="ppe-badge' + badgeCls(n.type) + '">' + esc(n.type) + '</span>' : '') + '</div>' +
      '<h1>' + esc(n.title) + '</h1>' +
      '<div class="ppe-date"><span>' + esc(n.weekday) + ', ' + esc(fmt(n.date)) + '</span> · ' + esc(n.place) + '</div>' +
      '<p>' + esc(n.why) + '</p>' +
      (n.facts && n.facts.length ? '<div class="ppe-facts">' + n.facts.map(function (f) { return '<div><b>' + esc(f[0]) + '</b><small>' + esc(f[1]) + '</small></div>'; }).join('') + '</div>' : '') +
      (n.candidates ? '<div class="ppe-cand"><b>Who\'s running:</b> ' + esc(n.candidates) + '</div>' : '') +
      balanceHtml(n.balance) + '</div>' +
      '<div><div class="ppe-count" id="ppe-count"></div><p style="text-align:center;margin-top:10px;font-size:13px">Live countdown to Election Day</p></div>' +
      '</div></div>';
    if (g && g.date !== n.date) {
      html += '<div class="ppe-bigstrip"><div class="ppe-wrap"><span class="ppe-k">NEXT BIG ONE</span><b>' + esc(g.title) + '</b><span>' +
        esc(g.weekday) + ', ' + esc(fmt(g.date)) + ' · ' + esc(g.place) + ' · ' + esc(awayTxt(g.date)) + '. ' + esc(g.why) + '</span></div></div>';
    }
    html += '<div class="ppe-wrap"><section><h2><i></i>Upcoming Elections</h2>' +
      '<p class="ppe-sub">Special elections included, in order, with the days left on every one. Candidates show only when they\'re really known.</p>' +
      upcoming.map(function (e) {
        return '<div class="ppe-row' + (e.big ? ' ppe-big' : '') + '"><div class="ppe-d"><small>' + esc(e.weekday) + '</small><b>' + esc(fmt(e.date)) + '</b><span class="ppe-away">' + esc(awayTxt(e.date)) + '</span></div>' +
          '<div><h3>' + esc(e.title) + (e.type ? '<span class="ppe-badge' + badgeCls(e.type) + '">' + esc(e.type) + '</span>' : '') + '</h3><div class="ppe-place">' + esc(e.place) + '</div><p>' + esc(e.detail) + '</p></div></div>';
      }).join('') + '</section>';
    if (won.length) {
      html += '<section><h2><i></i>Who Won</h2><p class="ppe-sub">One race per card, with the votes, the margin and whether the seat flipped or held. A winner shows only after it\'s verified, and it goes out on its own after 7 days.</p>' +
        '<div class="ppe-cards' + (won.length === 1 ? ' ppe-solo' : '') + '">' + won.map(whoWonCard).join('') + '</div></section>';
    } else {
      html += '<div class="ppe-tail"></div>';
    }
    html += '</div>';
    return html;
  }

  function startCountdown(dateStr) {
    if (timer) clearInterval(timer);
    function tick() {
      var el = document.getElementById('ppe-count');
      if (!el) return;
      var t = new Date(dateStr + 'T07:00') - new Date();
      if (t < 0) t = 0;
      var v = [Math.floor(t / 864e5), Math.floor(t / 36e5) % 24, Math.floor(t / 6e4) % 60, Math.floor(t / 1e3) % 60];
      var l = ['DAYS', 'HOURS', 'MINUTES', 'SECONDS'];
      el.innerHTML = v.map(function (x, i) { return '<div><b>' + x + '</b><small>' + l[i] + '</small></div>'; }).join('');
    }
    tick();
    timer = setInterval(tick, 1000);
  }

  function existingContainer() {
    var heads = document.querySelectorAll('h1');
    for (var i = 0; i < heads.length; i++) {
      if ((heads[i].textContent || '').trim() === 'Election Watch & Ballot Integrity') {
        var el = heads[i];
        while (el && el !== document.body) {
          if (el.classList && el.classList.contains('container')) return el;
          el = el.parentElement;
        }
        return null;
      }
    }
    return null;
  }

  function removeAll() {
    [ROOT_ID, NOTE_ID].forEach(function (id) { var e = document.getElementById(id); if (e) e.remove(); });
    if (timer) { clearInterval(timer); timer = null; }
    renderedKey = '';
  }

  function render() {
    if (!isRoute()) { if (document.getElementById(ROOT_ID)) removeAll(); return; }
    if (!data) { load(); return; }
    var box = existingContainer();
    if (!box || !box.parentNode) return;
    var key = (data.updated || '') + '|' + torontoToday();
    var current = document.getElementById(ROOT_ID);
    if (current && renderedKey === key && current.nextElementSibling === box) return;
    var html = build(data);
    if (!html) { removeAll(); return; }
    ensureStyle();
    if (current) current.remove();
    var oldNote = document.getElementById(NOTE_ID);
    if (oldNote) oldNote.remove();
    var root = document.createElement('div');
    root.id = ROOT_ID; root.className = 'ppe'; root.innerHTML = html;
    box.parentNode.insertBefore(root, box);
    var note = document.createElement('div');
    note.id = NOTE_ID; note.className = 'ppe-note';
    note.innerHTML = '<div class="ppe-wrap">This page updates itself from one data file. Who Won starts December 18, 2026 — nothing from before that day enters it. When an election passes and the winner is verified, it shows there for 7 days, then it goes out on its own, and the next election takes the top spot.' +
      (data.updated ? ' Last updated ' + esc(fmt(data.updated)) + '.' : '') + '</div>';
    if (box.nextSibling) box.parentNode.insertBefore(note, box.nextSibling); else box.parentNode.appendChild(note);
    renderedKey = key;
    var n = heroElection(data);
    if (n) startCountdown(n.date);
  }

  function load() {
    if (dataPromise) return;
    dataPromise = fetch(DATA_URL + '?d=' + torontoToday(), { cache: 'no-cache' })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (d) { data = d; render(); })
      .catch(function () { dataPromise = null; /* data file missing: leave the page exactly as it was */ });
  }

  var queued = false;
  function schedule() {
    if (queued) return; queued = true;
    setTimeout(function () { queued = false; render(); }, 60);
  }
  new MutationObserver(schedule).observe(document.documentElement, { childList: true, subtree: true });
  window.addEventListener('popstate', schedule);
  if (isRoute()) load();
  schedule();
})();
