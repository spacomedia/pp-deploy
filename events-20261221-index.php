<?php
/* ============================================================
 * America's Next Big Events — ProfiloPolitics
 * ------------------------------------------------------------
 * Standalone page served at https://profilopolitics.com/events/
 * It is framed inside the Profilo Community app in the bottom
 * bar's EVENTS slot (replacing the old Questions section), the
 * same way the Receipts and Questions pages are framed: it
 * reports its full height to the app shell with the
 * {pp:"frameHeight"} postMessage so the app scrolls natively.
 *
 * TO EDIT THE EVENTS: change the $EVENTS array below — name,
 * start (America/New_York), the date/place lines, the photo
 * (in assets/), and the badge: a logo file in assets/ or, when
 * logo is null, the initials badge is drawn from 'initials'.
 * Events drop off the page by themselves once they are over.
 *
 * PROMINENT MEMBERS: fill $PROMINENT_MEMBERS with
 * ['name'=>..., 'photo'=>'assets/...', 'note'=>...] rows and
 * they appear in the Prominent Members section. It is empty at
 * launch on purpose — no names are invented here.
 * ============================================================ */

$EVENTS = [
  [
    'name'     => 'Eisenkot Meets President Trump at Mar-a-Lago',
    'start'    => '2026-12-22 17:00:00',
    'end'      => '2026-12-22 23:59:59',
    'when'     => 'Tue, Dec 22, 2026',
    'place'    => 'Palm Beach, Florida',
    'photo'    => 'assets/ev-maralago.jpg',
    'logo'     => null,
    'initials' => 'US·IL',
  ],
  [
    'name'     => 'Times Square Ball Drop',
    'start'    => '2026-12-31 23:59:00',
    'end'      => '2027-01-01 00:30:00',
    'when'     => 'Thu, Dec 31, 2026',
    'place'    => 'New York City, New York',
    'photo'    => 'assets/ev-nye.jpg',
    'logo'     => null,
    'initials' => 'NYE',
  ],
  [
    'name'     => 'Rose Parade',
    'start'    => '2027-01-01 11:00:00',
    'end'      => '2027-01-01 13:00:00',
    'when'     => 'Fri, Jan 1, 2027',
    'place'    => 'Pasadena, California',
    'photo'    => 'assets/ev-roseparade.jpg',
    'logo'     => null,
    'initials' => 'RP',
  ],
  [
    'name'     => 'Rose Bowl',
    'start'    => '2027-01-01 17:00:00',
    'end'      => '2027-01-01 23:59:59',
    'when'     => 'Fri, Jan 1, 2027',
    'place'    => 'Pasadena, California',
    'photo'    => 'assets/ev-rose.jpg',
    'logo'     => 'assets/logo-rose.png',
    'initials' => 'RB',
  ],
  [
    'name'     => 'The Golden Globes',
    'start'    => '2027-01-10 19:30:00',
    'end'      => '2027-01-10 23:59:59',
    'when'     => 'Sun, Jan 10, 2027',
    'place'    => 'Beverly Hills, California',
    'photo'    => 'assets/ev-goldenglobes.jpg',
    'logo'     => null,
    'initials' => 'GG',
  ],
  [
    'name'     => 'College Football National Championship',
    'start'    => '2027-01-25 19:30:00',
    'end'      => '2027-01-25 23:59:59',
    'when'     => 'Mon, Jan 25, 2027',
    'place'    => 'Las Vegas, Nevada',
    'photo'    => 'assets/ev-cfnc.jpg',
    'logo'     => 'assets/logo-cfp.png',
    'initials' => 'CFP',
  ],
  [
    'name'     => 'The Grammys',
    'start'    => '2027-02-07 19:00:00',
    'end'      => '2027-02-07 23:59:59',
    'when'     => 'Sun, Feb 7, 2027',
    'place'    => 'Los Angeles, California',
    'photo'    => 'assets/ev-grammys.jpg',
    'logo'     => null,
    'initials' => 'GRM',
  ],
  [
    'name'     => 'Super Bowl LXI',
    'start'    => '2027-02-14 18:30:00',
    'end'      => '2027-02-14 23:59:59',
    'when'     => 'Sun, Feb 14, 2027',
    'place'    => 'Los Angeles, California',
    'photo'    => 'assets/ev-superbowl.jpg',
    'logo'     => 'assets/logo-sb.png',
    'initials' => 'SB',
  ],
  [
    'name'     => 'Daytona 500',
    'start'    => '2027-02-21 14:30:00',
    'end'      => '2027-02-21 23:59:59',
    'when'     => 'Sun, Feb 21, 2027',
    'place'    => 'Daytona Beach, Florida',
    'photo'    => 'assets/ev-daytona.jpg',
    'logo'     => null,
    'initials' => '500',
  ],
  [
    'name'     => 'NBA All-Star Game',
    'start'    => '2027-02-21 20:00:00',
    'end'      => '2027-02-21 23:59:59',
    'when'     => 'Sun, Feb 21, 2027',
    'place'    => 'Phoenix, Arizona',
    'photo'    => 'assets/ev-nbaallstar.jpg',
    'logo'     => null,
    'initials' => 'NBA',
  ],
  [
    'name'     => 'The Oscars — 99th Academy Awards',
    'start'    => '2027-03-14 19:00:00',
    'end'      => '2027-03-14 23:59:59',
    'when'     => 'Sun, Mar 14, 2027',
    'place'    => 'Los Angeles, California',
    'photo'    => 'assets/ev-oscars.jpg',
    'logo'     => null,
    'initials' => 'OSC',
  ],
  [
    'name'     => 'NCAA Men\'s Basketball National Championship',
    'start'    => '2027-04-05 20:50:00',
    'end'      => '2027-04-05 23:59:59',
    'when'     => 'Mon, Apr 5, 2027',
    'place'    => 'Detroit, Michigan',
    'photo'    => 'assets/ev-ncaa.jpg',
    'logo'     => null,
    'initials' => 'NCAA',
  ],
  [
    'name'     => 'Kentucky Derby',
    'start'    => '2027-05-01 18:57:00',
    'end'      => '2027-05-01 23:59:59',
    'when'     => 'Sat, May 1, 2027',
    'place'    => 'Louisville, Kentucky',
    'photo'    => 'assets/ev-derby.jpg',
    'logo'     => null,
    'initials' => 'KD',
  ],
  [
    'name'     => '9/11 Remembrance',
    'start'    => '2027-09-11 08:46:00',
    'end'      => '2027-09-11 23:59:59',
    'when'     => 'Sat, Sep 11, 2027',
    'place'    => 'New York City, New York',
    'photo'    => 'assets/ev-911.jpg',
    'logo'     => null,
    'initials' => '9/11',
  ],
];

$PROMINENT_MEMBERS = [
  // ['name' => 'Member Name', 'photo' => 'assets/member.jpg', 'note' => 'Short line'],
];

$tz = new DateTimeZone('America/New_York');
$now = new DateTime('now', $tz);
foreach ($EVENTS as &$ev) {
  $ev['_start'] = new DateTime($ev['start'], $tz);
  $ev['_end']   = new DateTime($ev['end'], $tz);
}
unset($ev);

/* The hero is the soonest event that has not ended; the cards
   are the rest of the events that have not ended. */
$upcoming = array_values(array_filter($EVENTS, function ($ev) use ($now) {
  return $ev['_end'] >= $now;
}));
$hero  = $upcoming ? $upcoming[0] : null;
$cards = $upcoming ? array_slice($upcoming, 1) : [];

function ev_badge($ev, $cls) {
  if (!empty($ev['logo'])) {
    return '<span class="' . $cls . ' haslogo"><img src="' . htmlspecialchars($ev['logo'], ENT_QUOTES) . '" alt=""></span>';
  }
  return '<span class="' . $cls . ' initials">' . htmlspecialchars($ev['initials'], ENT_QUOTES) . '</span>';
}
function ev_pill($ev, $cls) {
  return '<span class="' . $cls . '" data-start="' . $ev['_start']->getTimestamp() . '" data-end="' . $ev['_end']->getTimestamp() . '">…</span>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>(function(){var framed=false;try{framed=(window.self!==window.top)}catch(e){framed=true}if(framed||/[?&]app=1\b/.test(location.search)){document.documentElement.classList.add("pp-appmode");var H=0;var send=function(){var h=0;try{var b=document.body;if(b){var ch=b.children;for(var k=0;k<ch.length;k++){var el=ch[k];var st=getComputedStyle(el);if(st.position==="fixed"||st.display==="none")continue;var r=el.getBoundingClientRect();if(r.height>0){var bot=r.bottom+(window.pageYOffset||0);if(bot>h)h=bot;}}}h=Math.max(h,document.documentElement.scrollHeight||0);if(document.body)h=Math.max(h,document.body.scrollHeight||0);}catch(e){h=document.documentElement.scrollHeight}if(h&&h!==H){H=h;try{parent.postMessage({pp:"frameHeight",h:Math.ceil(h)},"https://app.profilopolitics.com")}catch(e){}}};window.addEventListener("load",send);window.addEventListener("resize",send);setInterval(send,700);}})();</script>
<title>America's Next Big Events — ProfiloPolitics</title>
<meta name="description" content="The next big events coming to America — the biggest games, summits and national days, with live countdowns. From ProfiloPolitics.">
<link rel="canonical" href="https://profilopolitics.com/events/">
<meta property="og:type" content="article">
<meta property="og:site_name" content="ProfiloPolitics">
<meta property="og:title" content="America's Next Big Events — ProfiloPolitics">
<meta property="og:description" content="Know what is coming — before it happens. The next big events in America, with live countdowns.">
<meta property="og:url" content="https://profilopolitics.com/events/">
<meta name="twitter:card" content="summary_large_image">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo:wght@600;700;800&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:'Public Sans',-apple-system,'Segoe UI',Roboto,sans-serif; background:#f2f3f5; color:#14213d; }
  .evwrap { max-width:860px; margin:0 auto; padding:0 14px 30px; }

  /* ---- site header (2026-12-14: page must carry the top headline + a way back; hidden inside the app, whose shell has its own bar) ---- */
  .pp-sitehead { background:#0b1c3a; }
  .pp-sitehead .in { max-width:860px; margin:0 auto; padding:12px 14px; display:flex; align-items:center; justify-content:space-between; gap:12px; }
  .pp-brand { color:#fff; text-decoration:none; font-family:'Archivo',sans-serif; font-weight:800; font-size:21px; letter-spacing:.2px; }
  .pp-brand span { color:#e6394f; }
  .pp-back { color:#cfd8ea; text-decoration:none; font-size:13.5px; font-weight:600; white-space:nowrap; }
  .pp-sitenavi { background:#111; }
  .pp-sitenavi .in { max-width:860px; margin:0 auto; padding:0 14px; display:flex; gap:4px; overflow-x:auto; -webkit-overflow-scrolling:touch; }
  .pp-sitenavi a { color:#e8ecf4; text-decoration:none; font-size:13.5px; font-weight:600; padding:10px 9px; white-space:nowrap; }
  .pp-sitenavi a.cur { color:#fff; box-shadow:inset 0 -3px 0 #c8102e; }
  .pp-appmode .pp-sitehead, .pp-appmode .pp-sitenavi { display:none; }
  .evhead { background:#c8102e; color:#fff; margin:0 -14px; padding:20px 18px 16px; }
  .evhead h1 { font-family:'Archivo',sans-serif; font-weight:800; font-size:27px; line-height:1.12; letter-spacing:.2px; }
  .evhead p { margin-top:5px; font-size:13.5px; color:#ffd9de; font-weight:500; }

  /* ---- hero ---- */
  .evhero { position:relative; margin-top:16px; border-radius:16px; overflow:hidden; background:#0b1c3a; box-shadow:0 8px 24px rgba(11,28,58,.22); }
  .evhero img.ph { display:block; width:100%; height:300px; object-fit:cover; }
  .evhero .shade { position:absolute; inset:0; background:linear-gradient(180deg,rgba(5,12,28,.18) 0%,rgba(5,12,28,.42) 52%,rgba(5,12,28,.86) 100%); }
  .evhero .inner { position:absolute; left:0; right:0; bottom:0; padding:16px; }
  .evhero .nextup { display:inline-block; color:#f5c542; font-family:'Archivo',sans-serif; font-weight:700; font-size:12px; letter-spacing:2.2px; margin-bottom:5px; }
  .evhero h2 { color:#fff; font-family:'Archivo',sans-serif; font-weight:800; font-size:33px; line-height:1.08; }
  .evhero .meta { color:#e8ecf4; font-size:14.5px; font-weight:600; margin-top:5px; }
  .evhero .row { display:flex; align-items:center; gap:10px; margin-top:11px; flex-wrap:wrap; }
  .pill { display:inline-block; font-weight:700; font-variant-numeric:tabular-nums; white-space:nowrap; }
  .pill.hero { background:#a50d27; color:#fff; font-size:13.5px; padding:6px 13px; border-radius:999px; box-shadow:0 2px 8px rgba(0,0,0,.35); }
  .badge { display:inline-flex; align-items:center; justify-content:center; background:#fff; box-shadow:0 2px 8px rgba(0,0,0,.28); flex:none; }
  .badge.hero { height:40px; min-width:40px; border-radius:10px; padding:5px 9px; }
  .badge.hero img { max-height:30px; max-width:86px; object-fit:contain; display:block; }
  .badge.initials { font-family:'Archivo',sans-serif; font-weight:800; color:#0b2a5b; }
  .badge.hero.initials { font-size:14px; }

  /* ---- cards ---- */
  .evh2 { font-family:'Archivo',sans-serif; font-weight:800; font-size:20px; color:#0b2a5b; margin:24px 2px 12px; }
  .evcard { background:#fff; border-radius:16px; overflow:hidden; box-shadow:0 3px 12px rgba(11,28,58,.10); margin-bottom:16px; }
  .evcard .phw { position:relative; }
  .evcard img.ph { display:block; width:100%; height:190px; object-fit:cover; }
  .badge.card { position:absolute; left:12px; bottom:-20px; width:52px; height:52px; border-radius:50%; border:2px solid #fff; }
  .badge.card img { max-width:40px; max-height:40px; object-fit:contain; display:block; }
  .badge.card.initials { font-size:13px; background:#0b2a5b; color:#fff; }
  .evcard .body { padding:26px 14px 13px; }
  .evcard h3 { font-family:'Archivo',sans-serif; font-weight:800; font-size:19.5px; line-height:1.2; color:#0b2a5b; }
  .evcard .meta { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-top:6px; }
  .evcard .when { font-size:13.5px; color:#5a6478; font-weight:500; }
  .pill.card { background:#fdecec; color:#c8102e; font-size:12.5px; padding:4px 10px; border-radius:999px; }
  .pill.now { background:#0b7a3e; color:#fff; }

  /* ---- prominent members ---- */
  .evmembers { display:flex; gap:14px; overflow-x:auto; padding:4px 2px 8px; -webkit-overflow-scrolling:touch; }
  .evmember { flex:none; width:104px; text-align:center; }
  .evmember img { width:76px; height:76px; border-radius:50%; object-fit:cover; display:block; margin:0 auto; border:3px solid #c8102e; }
  .evmember .nm { font-weight:700; font-size:13.5px; color:#0b2a5b; margin-top:7px; line-height:1.25; }
  .evmember .nt { font-size:12px; color:#5a6478; margin-top:2px; line-height:1.3; }
  .evempty { font-size:13.5px; color:#5a6478; padding:2px 2px 6px; }
  .evfoot { text-align:center; font-size:12.5px; color:#8a93a5; margin-top:26px; }
  @media (max-width:520px) {
    .evhero img.ph { height:250px; }
    .evhero h2 { font-size:27px; }
    .evhead h1 { font-size:23px; }
    .evcard img.ph { height:168px; }
  }
</style>
</head>
<body>
<header class="pp-sitehead">
  <div class="in">
    <a class="pp-brand" href="https://profilopolitics.com/">Profilo<span>Politics</span></a>
    <a class="pp-back" href="https://profilopolitics.com/">&larr; Back to Home</a>
  </div>
</header>
<nav class="pp-sitenavi">
  <div class="in">
    <a href="https://profilopolitics.com/">Home</a>
    <a href="https://profilopolitics.com/blog">Blog</a>
    <a href="https://profilopolitics.com/2nd-amendment-chat">2nd Amendment Chat Room</a>
    <a href="https://profilopolitics.com/the-receipts">Victims Real Stories</a>
    <a class="cur" href="https://profilopolitics.com/events/">America's Next Big Events</a>
    <a href="https://profilopolitics.com/questions/">Breaking News Headlines</a>
    <a href="https://app.profilopolitics.com">App</a>
  </div>
</nav>
<div class="evwrap">
  <div class="evhead">
    <h1>America's Next Big Events</h1>
    <p>Know what is coming — before it happens.</p>
  </div>

  <?php if ($hero): ?>
  <div class="evhero">
    <img class="ph" src="<?php echo htmlspecialchars($hero['photo'], ENT_QUOTES); ?>" alt="">
    <div class="shade"></div>
    <div class="inner">
      <span class="nextup">NEXT UP</span>
      <h2><?php echo htmlspecialchars($hero['name'], ENT_QUOTES); ?></h2>
      <div class="meta"><?php echo htmlspecialchars($hero['when'], ENT_QUOTES); ?> · <?php echo htmlspecialchars($hero['place'], ENT_QUOTES); ?></div>
      <div class="row">
        <?php echo ev_badge($hero, 'badge hero'); ?>
        <?php echo ev_pill($hero, 'pill hero'); ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($cards): ?>
  <div class="evh2">Upcoming Events</div>
  <?php foreach ($cards as $ev): ?>
  <div class="evcard">
    <div class="phw">
      <img class="ph" src="<?php echo htmlspecialchars($ev['photo'], ENT_QUOTES); ?>" alt="">
      <?php echo ev_badge($ev, 'badge card'); ?>
    </div>
    <div class="body">
      <h3><?php echo htmlspecialchars($ev['name'], ENT_QUOTES); ?></h3>
      <div class="meta">
        <span class="when"><?php echo htmlspecialchars($ev['when'], ENT_QUOTES); ?> · <?php echo htmlspecialchars($ev['place'], ENT_QUOTES); ?></span>
        <?php echo ev_pill($ev, 'pill card'); ?>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>

  <div class="evh2">Prominent Members</div>
  <?php if ($PROMINENT_MEMBERS): ?>
  <div class="evmembers">
    <?php foreach ($PROMINENT_MEMBERS as $m): ?>
    <div class="evmember">
      <img src="<?php echo htmlspecialchars($m['photo'], ENT_QUOTES); ?>" alt="">
      <div class="nm"><?php echo htmlspecialchars($m['name'], ENT_QUOTES); ?></div>
      <?php if (!empty($m['note'])): ?><div class="nt"><?php echo htmlspecialchars($m['note'], ENT_QUOTES); ?></div><?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
  <div class="evempty">Prominent members will be featured here.</div>
  <?php endif; ?>

  <div class="evfoot">America's Next Big Events · ProfiloPolitics</div>
</div>

<script>
(function () {
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function fmt(diff) {
    var d = Math.floor(diff / 86400), h = Math.floor(diff % 86400 / 3600),
        m = Math.floor(diff % 3600 / 60), s = Math.floor(diff % 60);
    return d + 'd ' + pad(h) + 'h ' + pad(m) + 'm ' + pad(s) + 's';
  }
  var pills = document.querySelectorAll('.pill[data-start]');
  function tick() {
    var now = Math.floor(Date.now() / 1000);
    for (var i = 0; i < pills.length; i++) {
      var el = pills[i], st = +el.getAttribute('data-start'), en = +el.getAttribute('data-end');
      var hero = el.className.indexOf('hero') !== -1;
      if (now < st) {
        el.textContent = fmt(st - now) + (hero ? ' to go' : '');
        el.classList.remove('now');
      } else if (now <= en) {
        el.textContent = 'Happening now';
        el.classList.add('now');
      } else {
        el.textContent = 'Completed';
        el.classList.remove('now');
      }
    }
  }
  tick();
  setInterval(tick, 1000);
})();
</script>
<script>
var EVENTS = <?php echo json_encode(array_map(function ($ev) { return ['name' => $ev['name'], 'dates' => $ev['when'], 'place' => $ev['place'], 'start' => $ev['_start']->format('c')]; }, $EVENTS), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
</script>
</body>
</html>
