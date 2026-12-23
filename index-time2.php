<?php
/* Profilo Community — member app page.
   Ported from the Apps Script-served Index.html: identical markup, styles
   and client logic; the only changes are the page title/viewport (which
   doGet used to supply) and the run() transport (fetch instead of the
   Apps Script RPC). All data comes from api.php. */
header('Content-Type: text/html; charset=UTF-8');
/* The app page must never come from a browser/webview cache: a fix must
   reach members' phones the moment it is deployed (2026-11-16 — stale
   cached pages hid a whole morning of fixes behind the old copy). */
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
<title>Profilo Community</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo:wght@500;600;700;800&family=Libre+Franklin:wght@700;800&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<meta name="description" content="Breaking news first, events and event centers near you, 2nd Amendment cases.">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Profilo Community">
<meta property="og:title" content="Profilo Community">
<meta property="og:description" content="Breaking news first, events and event centers near you, 2nd Amendment cases.">
<meta property="og:url" content="https://white-curlew-963569.hostingersite.com/">
<meta property="og:image" content="https://profilopolitics.com/images/logo.png">
<meta name="twitter:card" content="summary">
<meta name="twitter:title" content="Profilo Community">
<meta name="twitter:description" content="Breaking news first, events and event centers near you, 2nd Amendment cases.">
<meta name="twitter:image" content="https://profilopolitics.com/images/logo.png">
<style>
  * { box-sizing: border-box; }
  body { margin:0; font-family: Arial, Helvetica, sans-serif; background:#1A2842; color:#eef2f8; }
  html, body { overflow-x:hidden; }
  img { max-width:100%; }
  .wrap { max-width:640px; margin:0 auto; padding:16px; padding-bottom:76px; }
  #navPills { position:fixed; left:50%; transform:translateX(-50%); bottom:14px; z-index:60; display:flex; gap:10px; }
  #navPills.off { display:none; }
  #navPills button { color:#fff; border:0; border-radius:999px; padding:8px 18px; font-size:14px; font-weight:bold; cursor:pointer; }
  #backPill { background:#3a4f7d; }
  #homePill { background:#d92323; }
  h1 { font-size:22px; margin:6px 0 2px; }
  h1 .red { color:#ff4d5e; }
  .sub { color:#b9c6dc; font-size:13px; margin-bottom:14px; }
  .card { background:#22335a; border-radius:12px; padding:14px; margin-bottom:14px; }
  .card h2 { font-size:16px; margin:0 0 10px; }
  input[type=text], input[type=email], input[type=password], input[type=number], input[type=tel], select, textarea {
    width:100%; padding:11px; border-radius:8px; border:1px solid #3a4f7d; background:#16233d; color:#fff; margin-bottom:10px; font-size:15px; }
  button { background:#d92323; color:#fff; border:0; border-radius:8px; padding:11px 16px; font-size:15px; font-weight:bold; cursor:pointer; }
  button.ghost { background:#3a4f7d; }
  button:disabled { opacity:.5; }
  .row { display:flex; gap:8px; flex-wrap:wrap; }
  .tabs { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:12px; }
  .tabs button { background:#3a4f7d; min-width:0; }
  .tabs button.on { background:#d92323; }
  .tabs.navrow button { flex:1 1 30%; }
  .chips { display:flex; flex-wrap:wrap; gap:6px; margin-bottom:10px; }
  .chips button { background:#3a4f7d; padding:7px 12px; font-size:13px; }
  .chips button.on { background:#d92323; }
  .msg { min-height:18px; font-size:13px; color:#ffd166; margin:6px 0; }
  .creditbar { display:flex; justify-content:space-between; align-items:center; background:#0f1a30; border:1px solid #3a4f7d; border-radius:12px; padding:12px 14px; margin-bottom:14px; }
  .creditbar .big { font-size:20px; font-weight:bold; }
  .pill { background:#d92323; border-radius:999px; padding:3px 10px; font-size:12px; font-weight:bold; }
  .pill.green { background:#1e9e5a; }
  .art { display:flex; gap:10px; padding:10px 0; border-bottom:1px solid #31497a; }
  .art:last-child { border-bottom:0; }
  .art img { width:84px; height:64px; object-fit:cover; border-radius:8px; background:#16233d; }
  .art a { color:#fff; text-decoration:none; font-weight:bold; font-size:14px; line-height:1.35; display:block; }
  .art a.lockedlink { color:#ffd166; cursor:pointer; }
  .lockbadge { display:inline-block; background:#a86f1c; color:#fff; border-radius:999px; padding:2px 9px; font-size:11px; font-weight:bold; margin-left:6px; vertical-align:middle; }
  #lockPanel { border:2px solid #d92323; }
  #shareGate { position:fixed; inset:0; z-index:2000; background:#0f1c33; color:#fff; overflow:auto; padding:26px 18px; }
  #shareGate .gateCard { max-width:520px; margin:4vh auto; background:#16294a; border-radius:18px; padding:22px 18px; box-shadow:0 12px 40px rgba(0,0,0,.45); }
  #shareGate h2 { margin:0 0 8px; font-size:21px; }
  #shareGate .gateTrend { font-size:17px; font-weight:800; line-height:1.4; margin:12px 0 4px; }
  #shareGate .gateMsg { font-size:13.5px; color:#c7d3e8; margin-top:12px; min-height:18px; }
  #shareGate .sharegrid button { background:#1e9e5a; color:#fff; }
  .meta { color:#9fb2d0; font-size:12px; margin-top:3px; overflow-wrap:anywhere; }
  .sharegrid { display:grid; grid-template-columns:1fr 1fr 1fr; gap:8px; }
  .sharegrid button { background:#3a4f7d; font-size:13px; padding:10px 4px; }
  .sharegrid button.done { background:#1e9e5a; }
  .chk { display:block; padding:7px 0; font-size:15px; }
  .chk input { margin-right:8px; transform:scale(1.2); }
  .banner { background:#5a3a12; border:1px solid #a86f1c; color:#ffd9a0; border-radius:10px; padding:11px 13px; font-size:14px; margin-bottom:14px; }
  .muted { color:#9fb2d0; font-size:13px; }
  .case { padding:9px 0; border-bottom:1px solid #31497a; }
  .case:last-child { border-bottom:0; }
  .new { background:#d92323; color:#fff; font-size:10px; border-radius:4px; padding:2px 5px; margin-left:6px; vertical-align:middle; }
  table { width:100%; border-collapse:collapse; font-size:12px; }
  td, th { border-bottom:1px solid #31497a; padding:6px 4px; text-align:left; word-break:break-all; }
  .hidden { display:none; }
  .ev { padding:12px 0; border-bottom:1px solid #31497a; }
  .ev:last-child { border-bottom:0; }
  .ev .ttl { font-weight:bold; font-size:16px; }
  .ev img.flyer { width:100%; max-height:220px; object-fit:cover; border-radius:8px; margin:8px 0; background:#16233d; }
  .badge { display:inline-block; border-radius:999px; padding:2px 9px; font-size:11px; font-weight:bold; margin-right:6px; }
  .badge.free { background:#1e9e5a; color:#fff; }
  .badge.paid { background:#a86f1c; color:#fff; }
  .badge.src { background:#3a4f7d; color:#cfe0ff; }
  .badge.ver { background:#1e9e5a; color:#fff; }
  .badge.you { background:#6d28d9; color:#fff; }
  .evsec { font-weight:bold; font-size:15px; color:#ffd166; margin:12px 0 0; }
  .chip { background:#3a4f7d; color:#e8efff; border-radius:999px; padding:6px 12px; font-size:13px; margin:0 6px 6px 0; }
  .chip.boost { background:#d92323; color:#fff; }
  .chip.mute { background:#22335a; color:#7e8fb3; text-decoration:line-through; border:1px solid #3a4f7d; }
  button.evint { padding:8px 14px; font-size:13px; }
  button.evint.on { background:#1e9e5a; }
  .dist { color:#ffd166; font-weight:bold; }
  .ev iframe.vid { width:100%; aspect-ratio:16/9; border:0; border-radius:8px; margin:8px 0; background:#000; }
  a.watchvid { display:inline-block; background:#d92323; color:#fff; border-radius:8px; padding:9px 14px; font-size:14px; font-weight:bold; text-decoration:none; margin:8px 0; }
  .orglink { color:#8fc1ff; text-decoration:none; font-weight:bold; overflow-wrap:anywhere; }
  /* EVENTS — MARKETPLACE LAYOUT (added 2026-10-30, the user's order: copy how
     Facebook Marketplace makes space — Explore is a clean photo grid, and all
     filtering lives on a Categories page as list rows + dropdown picks, never
     as clusters of buttons eating the screen). */
  .evtabs { display:flex; gap:8px; margin:12px 0 14px; align-items:center; }
  .evtabs button { background:transparent; color:#dbe5f5; font-size:15.5px; font-weight:700; padding:7px 15px; border-radius:999px; border:0; cursor:pointer; }
  .evtabs button.on { background:#2f6bd8; color:#fff; }
  .evgrid { display:grid; grid-template-columns:1fr 1fr; gap:16px 10px; }
  @media (min-width:760px) { .evgrid { grid-template-columns:1fr 1fr 1fr; } }
  .evtile { min-width:0; cursor:pointer; }
  .evposter { position:relative; aspect-ratio:1/1.02; border-radius:12px; overflow:hidden; display:flex; flex-direction:column; justify-content:flex-end; padding:10px; }
  .evposter img { position:absolute; inset:0; width:100%; height:100%; object-fit:cover; }
  .evposter .bdg { position:absolute; top:8px; left:8px; background:#fff; color:#111; font-size:12px; font-weight:800; padding:3px 8px; border-radius:6px; z-index:2; }
  .evposter .emo { position:absolute; top:22px; right:10px; font-size:42px; opacity:.92; }
  .evposter .pt { position:relative; color:#fff; font-size:17.5px; font-weight:900; line-height:1.16; text-transform:uppercase; text-shadow:0 2px 8px rgba(0,0,0,.55); display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical; overflow:hidden; }
  .evposter .ps { position:relative; color:#eaf0fb; font-size:12px; font-weight:700; margin-top:3px; text-shadow:0 1px 5px rgba(0,0,0,.6); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .evg-house { background:#5b2a86; }
  .evg-club { background:#274b8f; }
  .evg-party { background:#a4136e; }
  .evg-concert { background:#8f6a1d; }
  .evg-outdoor { background:#0e7d74; }
  .evg-sports { background:#1e7a34; }
  .evg-community { background:#b34a1f; }
  .evg-other { background:#54677f; }
  .evtile .l1 { color:#fff; font-size:15px; font-weight:800; margin-top:7px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .evtile .l2 { color:#9fb2d0; font-size:12.5px; font-weight:600; margin-top:2px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .evcatrow { display:flex; align-items:center; gap:13px; padding:10px 2px; border-bottom:1px solid #22314f; cursor:pointer; }
  .evcatrow .evcic { width:44px; height:44px; border-radius:50%; background:#22335a; display:flex; align-items:center; justify-content:center; font-size:21px; flex:none; }
  .evcatrow .evcnm { color:#fff; font-size:17px; font-weight:800; }
  .evcatrow .evcct { margin-left:auto; color:#9fb2d0; font-size:14.5px; font-weight:700; }
  .evcatrow .evcar { color:#5f7499; font-size:19px; font-weight:900; margin-left:6px; }
  .evcatrow.on .evcnm { color:#8fc1ff; }
  .evrefine { display:flex; align-items:center; gap:13px; padding:10px 2px; border-bottom:1px solid #22314f; }
  .evrefine .evcic { width:44px; height:44px; border-radius:50%; background:#22335a; display:flex; align-items:center; justify-content:center; font-size:21px; flex:none; }
  .evrefine .evcnm { color:#fff; font-size:17px; font-weight:800; }
  .evrefine select { margin-left:auto; max-width:52%; background:transparent; color:#9fb2d0; border:0; font-size:15px; font-weight:700; text-align:right; text-align-last:right; cursor:pointer; }
  .evrefine select option { color:#111; }
  .evback { display:inline-block; background:#22335a; color:#dbe5f5; border-radius:999px; padding:7px 14px; font-size:14px; font-weight:700; cursor:pointer; margin-bottom:6px; }
  /* Party Buddy (event page) */
  .buddywrap { margin-top:18px; border-top:2px solid #31497a; padding-top:12px; }
  .buddyhead { font-weight:bold; font-size:16.5px; color:#fff; }
  .buddysub { color:#9fb2d0; font-size:13.5px; margin-top:3px; }
  .boffer { padding:12px 0; border-bottom:1px solid #31497a; }
  .bwho { display:flex; align-items:center; gap:9px; }
  .bav { width:36px; height:36px; border-radius:50%; background:#2f6bd8; color:#fff; display:flex; align-items:center; justify-content:center; font-weight:900; font-size:16px; flex:none; }
  .bav.me { background:#b3242e; }
  .bname { font-weight:bold; font-size:15.5px; color:#fff; }
  .bwants { margin-left:auto; color:#ffd166; font-size:12px; font-weight:800; white-space:nowrap; }
  .bnote { color:#dbe5f5; font-size:14.5px; margin-top:5px; }
  .bbtn { background:#2f6bd8; padding:9px 14px; font-size:14px; margin-top:9px; }
  .bbtn2 { background:#3a4f7d; padding:9px 14px; font-size:14px; margin-top:9px; }
  .baccept { background:#1e9e5a; padding:9px 14px; font-size:14px; }
  .brow { display:flex; gap:8px; flex-wrap:wrap; align-items:center; }
  .bmatch { background:#12351f; border:1px solid #1e9e5a; border-radius:10px; padding:10px 12px; margin-top:9px; font-size:14.5px; color:#d9f5e3; }
  .bmatch b { color:#7de2a8; }
  .bchat { margin-top:8px; display:flex; flex-direction:column; gap:7px; }
  .bcmsg { max-width:82%; padding:8px 11px; border-radius:14px; font-size:14.5px; line-height:1.35; background:#22355e; align-self:flex-start; border-bottom-left-radius:4px; overflow-wrap:anywhere; }
  .bcmsg.me { background:#1e7a46; align-self:flex-end; border-bottom-left-radius:14px; border-bottom-right-radius:4px; }
  .bctime { display:block; font-size:11px; opacity:.7; margin-top:3px; }
  .bchatrow { display:flex; gap:8px; margin-top:10px; }
  .bchatrow .bin { flex:1; margin:0; }
  .bchatrow button { width:auto; margin:0; padding:0 18px; }
  .bend { width:auto !important; margin:0 !important; background:#5a1f24 !important; color:#ffb3ba !important; border:1px solid #8c323c; padding:8px 12px !important; font-size:13px; }
  .bslots { background:#1d2c4e; border:1px solid #3a548c; border-radius:10px; padding:9px 11px; font-size:13.5px; color:#c9d6f2; margin-top:12px; }
  .breq { padding:10px 0; border-bottom:1px solid #22335a; }
  .bin { width:100%; box-sizing:border-box; background:#0d1830; color:#fff; border:1px solid #31497a; border-radius:8px; padding:10px 12px; font-size:15px; margin-top:8px; }
  .bform { background:#16264a; border-radius:10px; padding:12px; margin-top:10px; }
  .block-note { color:#9fb2d0; font-size:12.5px; margin-top:10px; }
  .bmsg { color:#ffb3b3; font-size:13.5px; margin-top:8px; }
  /* EVENT CENTERS (added 2026-10-30) */
  label.fld { display:block; font-size:13px; color:#b9c6dc; margin:2px 0 5px; }
  .req { color:#ff4d5e; font-weight:bold; }
  .chkgrid { display:grid; grid-template-columns:1fr 1fr; gap:0 8px; }
  .chkgrid .chk { display:flex; align-items:center; padding:7px 0; font-size:14px; }
  .step { display:inline-block; background:#d92323; color:#fff; border-radius:999px; padding:2px 9px; font-size:11px; font-weight:bold; margin-right:7px; vertical-align:middle; }
  .warn { background:#5a3a12; border:1px solid #a86f1c; color:#ffd9a0; border-radius:10px; padding:11px 13px; font-size:14px; margin-bottom:12px; }
  .ctcard { padding:12px 0; border-bottom:1px solid #31497a; cursor:pointer; }
  .ctcard:last-child { border-bottom:0; }
  .ctcard img.main { width:100%; height:170px; object-fit:cover; border-radius:8px; background:#16233d; margin-bottom:8px; }
  .ctcard .nm { font-weight:bold; font-size:17px; }
  .ctprice { display:inline-block; background:#1e9e5a; color:#fff; border-radius:999px; padding:3px 11px; font-size:13px; font-weight:bold; }
  .ctgal { position:relative; margin:8px 0; }
  .ctslides { display:flex; overflow-x:auto; scroll-snap-type:x mandatory; -webkit-overflow-scrolling:touch; scrollbar-width:none; border-radius:10px; }
  .ctslides::-webkit-scrollbar { display:none; }
  .ctslides img { flex:0 0 100%; width:100%; height:260px; object-fit:cover; scroll-snap-align:start; background:#16233d; }
  .ctnav { position:absolute; top:50%; transform:translateY(-50%); background:rgba(10,18,35,.65); color:#fff; border:none; width:36px; height:36px; border-radius:50%; font-size:22px; line-height:1; cursor:pointer; z-index:2; }
  .ctprev { left:8px; }
  .ctnext { right:8px; }
  .ctcount { position:absolute; right:10px; bottom:10px; background:rgba(10,18,35,.7); color:#fff; font-size:12px; padding:2px 8px; border-radius:999px; z-index:2; }
  .ctnums { display:grid; grid-template-columns:1fr 1fr; gap:4px 14px; font-size:14px; margin:6px 0; }
  .counter { display:flex; justify-content:space-between; align-items:center; background:#0f1a30; border:1px solid #3a4f7d; border-radius:10px; padding:10px 12px; margin-bottom:10px; }
  .counter .n { font-size:16px; font-weight:bold; }
  .photorow { display:flex; align-items:center; gap:8px; margin-bottom:8px; }
  .photorow img { width:52px; height:40px; object-fit:cover; border-radius:6px; background:#16233d; }
  .extraIn { width:110px !important; display:inline-block; padding:6px !important; margin:0 0 0 6px !important; font-size:13px !important; }
  a.ctbtn { display:inline-block; background:#1e9e5a; color:#fff; border-radius:8px; padding:9px 14px; font-size:14px; font-weight:bold; text-decoration:none; margin:4px 6px 4px 0; }
  a.ctbtn.blue { background:#3a4f7d; }
  /* SECTION BUTTONS (v4 front — user-approved design, 2026-10-30): four buttons
     in the top position, one per section. Colour: bright fills removed on the
     user's order, then refined the same day — navy base with just a little
     dark colour per section (deep dark green / teal / maroon / purple),
     then reduced a further 40% toward the navy at the user's word, and a
     further 20% again the same day; sub-line also made smaller and softer
     so it does not compete with the section name. */
  .secbtns { margin-bottom:14px; }
  .secbtn { display:flex; align-items:center; gap:12px; width:100%; text-align:left;
    background:#22335a; border:1px solid #31497a; border-radius:12px; padding:13px 14px;
    margin-bottom:10px; color:#eef2f8; cursor:pointer; }
  .secbtn:last-child { margin-bottom:0; }
  .secbtn .ic { flex:0 0 auto; width:42px; height:42px; border-radius:10px; background:#3a4f7d;
    display:flex; align-items:center; justify-content:center; font-size:21px; }
  .secbtn .tx { flex:1 1 auto; min-width:0; }
  .secbtn .t { display:block; font-size:18px; font-weight:800; letter-spacing:.2px; color:#fff; line-height:1.3; }
  .secbtn .s { font-size:11px; color:#9fb0c9; margin-top:2px; line-height:1.45;
    display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
  .secbtn .chev { flex:0 0 auto; color:rgba(255,255,255,.85); font-size:22px; font-weight:bold; }
  .secbtn.c1 { background:#203845; border-color:#2b4958; }
  .secbtn.c2 { background:#1c364d; border-color:#264964; }
  .secbtn.c3 { background:#2f2a46; border-color:#403558; }
  .secbtn.c4 { background:#262a50; border-color:#343868; }
  .secbtn.c1 .ic, .secbtn.c2 .ic, .secbtn.c3 .ic, .secbtn.c4 .ic { background:rgba(0,0,0,.25); }
  /* FUNCTION DOORS — START + PROFILE (app redesign phase 1, 2026-11-07):
     the start screen is the app's hub; only activated functions appear as
     doors, the rest wait in the profile. Door buttons reuse .secbtn. */
  .dooract { flex:0 0 auto; background:#d92323; color:#fff; border-radius:999px; padding:6px 13px; font-size:12.5px; font-weight:800; letter-spacing:.4px; }
  .secbtn.pp-hideask { flex-wrap:wrap; cursor:default; }
  .secbtn.pp-hideask .s { -webkit-line-clamp:unset; }
  .secbtn.pp-hideask .pp-haskbtns { flex:0 0 100%; display:flex; gap:10px; justify-content:flex-end; margin-top:10px; }
  .secbtn.pp-hideask .pp-haskbtns button { border:0; cursor:pointer; font-family:inherit; }
  .fnrow { display:flex; justify-content:space-between; align-items:center; gap:8px; padding:10px 0; border-bottom:1px solid #31497a; }
  .fnrow:last-child { border-bottom:0; }
  .fnrow .fnn { font-weight:bold; font-size:15.5px; }
  .areabox { background:#16233d; border:1px solid #3a4f7d; border-radius:12px; padding:13px 14px; margin:10px 0; }

  .pphead { border-radius:12px; overflow:hidden; margin:6px 0 14px; }
  .ppstrip { background:#081120; padding:2% 4%; display:flex; align-items:center; gap:4%; flex-wrap:nowrap; overflow:hidden; }
  .ppstrip .nm { color:#f0a11f; font-weight:800; font-size:.92em; white-space:nowrap; letter-spacing:.02em; }
  .ppstrip .cd { color:#aebbd2; font-size:.7em; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .pppanel { background:#0d1f3c; padding:3.5% 4%; display:flex; align-items:center; gap:4%; }
  .pppanel .tile { background:#ffffff; border-radius:8px; width:21%; aspect-ratio:1.32; display:flex; align-items:center; justify-content:center; flex:0 0 auto; }
  .pppanel .tile img { width:80%; height:auto; max-height:88%; object-fit:contain; display:block; }
  .pppanel .bio { flex:1; color:#d7e2f2; font-size:.8em; line-height:1.5; }
  .subbar { display:flex; align-items:center; justify-content:space-between; gap:6px; flex-wrap:nowrap; background:#0f1a30; border:1px solid #3a4f7d; border-radius:12px; padding:12px 14px; margin-bottom:14px; }
  .subbar .tx { color:#ffffff; font-size:11.5px; font-weight:700; white-space:nowrap; }
  .subbar .bts { display:flex; gap:5px; white-space:nowrap; }
  .subbtn { border:1px solid #aebfd4; background:transparent; color:#ffffff; border-radius:999px; padding:4px 9px; font-size:11.5px; cursor:pointer; }
  .subbtn.paid { border-color:#8a6642; background:#eadfc8; color:#5f3d1e; }
</style>
<style>
@keyframes ppIn { from { opacity:0; transform:translateY(10px); } to { opacity:1; transform:translateY(0); } }
.ppin { animation: ppIn .22s ease-out; }
@media (prefers-reduced-motion: reduce) { .ppin { animation:none; } }
</style>
<style>
/* ================= 2026 MODERN (app redesign phase 3, 2026-11-07) ========
   The user's order: "Use 2026 type of looks — Modern." Same app, same
   phase-2 structure and behaviour, dressed in the current flagship-app
   design language: large bold display type, glassy translucent bars with
   backdrop blur, deep soft layered shadows, generously rounded cards
   (20–28px), and the brand gradient navy #1a2842 → red #d0122c used
   sparingly (badges, the LIVE strip, primary buttons, active states).
   These rules come LAST so they dress the shared shell primitives — the
   auth screens, START, PROFILE, NEWS and TICKS wear them in full; the
   other sections inherit the same clothing through the shared classes.
   Skin only: no id, handler or layout contract changed. */

* { -webkit-tap-highlight-color: transparent; }
::selection { background:#d0122c; color:#ffffff; }

/* ---- shell primitives ---- */
body { background:#ffffff; color:#14181f; font-family:-apple-system,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;
  -webkit-font-smoothing:antialiased; text-rendering:optimizeLegibility; }
.wrap { padding:16px 16px 88px; }
h1 { color:#0d0d10; font-size:29px; font-weight:850; letter-spacing:-.02em; line-height:1.15; }
h1 .red { color:#d0122c; }
.sub, .muted { color:#6d6d72; }
.sub { font-size:14px; line-height:1.5; }
.card { background:#ffffff; border:1px solid #ececf1; border-radius:24px;
  box-shadow:0 1px 2px rgba(16,24,40,.05), 0 16px 36px -16px rgba(16,24,40,.14);
  color:#14181f; padding:18px; margin-bottom:16px; }
.card h2 { color:#0d0d10; font-size:19px; font-weight:800; letter-spacing:-.01em; }
input[type=text], input[type=email], input[type=password], input[type=number], input[type=tel], select, textarea {
  background:#ffffff; border:1.5px solid #d9d9e0; color:#14181f; border-radius:14px;
  padding:13px 14px; font-size:16px; }
input:focus, select:focus, textarea:focus { outline:none; border-color:#1a2842;
  box-shadow:0 0 0 4px rgba(26,40,66,.10); }
button { background:#d0122c; border-radius:999px; }
button.ghost { background:#ffffff; color:#1a2842; border:1.5px solid #1a2842; }
button:disabled { box-shadow:none; }
.tabs button { background:#eff2f7; color:#1a2842; box-shadow:none; }
.tabs button.on { background:#1a2842; color:#ffffff; }
.chips button { background:#ffffff; border:1.5px solid #d9d9e0; color:#333333; box-shadow:none; }
.chips button.on { background:#1a2842; color:#ffffff; border-color:#1a2842; }
.msg { color:#9a6a00; }
.creditbar { background:#f7f9fc; border:1px solid #ececf1; border-radius:20px; color:#14181f;
  box-shadow:0 10px 26px -14px rgba(16,24,40,.18); padding:14px 16px; }
.pill { background:#d0122c; }
.pill.green { background:#1e9e5a; }
.meta { color:#9a9aa0; }
.banner, .warn { background:#fff9ec; border:1px solid #ecd9ac; color:#7a5410; border-radius:16px; }
table td, table th { border-bottom:1px solid #ececf0; }
a.orglink { color:#2f6bd8; }
label.fld { color:#6d6d72; }
.req { color:#d0122c; }
.step { background:#d0122c; }
.sharegrid button { background:#eff2f7; color:#1a2842; border-radius:16px; box-shadow:none; }
.sharegrid button.done { background:#1e9e5a; color:#ffffff; }
#navPills { gap:8px; }
#navPills button { padding:10px 20px; }
#backPill { background:rgba(26,40,66,.88); }
#homePill { background:#d0122c; }

/* ---- brand head (logo panel at the top of every screen) ---- */
.pphead { border:0; border-radius:0; background:#1a2842; overflow:hidden; margin:6px 0 14px; }
.ppstrip { background:#1a2842; padding:9px 16px; }
.ppstrip .nm { color:#ffffff; letter-spacing:.14em; font-size:.95em; }
.ppstrip .cd { color:#c9d4e6; }
.pppanel { background:#ffffff; padding:14px 16px; }
.pppanel .tile { border:1px solid #ececf1; border-radius:12px; }
.pppanel .bio { color:#55565c; }
.subbar { background:#f7f9fc; border:1px solid #ececf1; border-radius:18px; box-shadow:0 8px 22px -14px rgba(16,24,40,.16); }
.subbar .tx { color:#14181f; }
.subbtn { border-color:#1a2842; color:#1a2842; }
.subbtn.paid { background:#1a2842; color:#ffffff; border-color:#1a2842; }

/* ---- feed rows + cases (the legacy news page, dressed) ---- */
.art { border-bottom:1px solid #f0f0f3; padding:12px 0; }
.art img { width:118px; height:88px; border-radius:14px; background:#e9ebef; box-shadow:0 3px 10px rgba(16,24,40,.10); }
.art a { color:#14181f; font-size:16.5px; letter-spacing:-.01em; }
.case { border-bottom:1px solid #f0f0f3; }
.new { background:#d0122c; border-radius:6px; }

/* ---- section buttons become the design's door cards (screen 0) ---- */
.secbtn { background:#ffffff; border:1px solid #ececf1; border-radius:24px; padding:19px 18px; color:#14181f;
  box-shadow:0 1px 2px rgba(16,24,40,.05), 0 16px 34px -16px rgba(16,24,40,.16); margin-bottom:12px; }
.secbtn.c1, .secbtn.c2, .secbtn.c3, .secbtn.c4 { background:#ffffff; border-color:#ececf1; }
.secbtn .ic { width:56px; height:56px; border-radius:17px; font-size:26px; }
.secbtn.c1 .ic { background:#1a2842; }
.secbtn.c2 .ic { background:#1a2842; }
.secbtn.c3 .ic { background:#1a2842; }
.secbtn.c4 .ic { background:#1a2842; }
.secbtn .t { color:#0d0d10; font-size:20px; font-weight:800; letter-spacing:-.01em; }
.secbtn .s { color:#8a8a8e; font-size:13.5px; -webkit-line-clamp:3; margin-top:3px; }
.secbtn .chev { color:#d0122c; font-size:27px; }
.dooract { background:#d0122c; padding:10px 16px; font-size:13px; letter-spacing:.05em; }
.door-news .ic { background:#1a2842 !important; }
.door-party .ic { background:#1a2842 !important; }
.door-centers .ic { background:#1a2842 !important; }

/* ---- START + PROFILE: no card box — the design sits on the white ---- */
#startView .card, #profileView .card { border:0; box-shadow:none; padding:2px 0 0; border-radius:0; background:transparent; }
#startView h2, #profileView h2 { font-size:30px; font-weight:850; letter-spacing:-.02em; line-height:1.15; }
.fnrow { border-bottom:1px solid #f0f0f3; padding:15px 2px; }
.fnrow .fnn { color:#14181f; font-size:16.5px; }
.fnrow .fnic { width:46px; height:46px; border-radius:14px; display:inline-flex; align-items:center; justify-content:center; flex:none; margin-right:12px; vertical-align:middle; }

.fnrow .fnsub { display:block; font-size:12.5px; color:#8a8a8e; font-weight:500; margin-top:1px; }
.fnrow .fnopen { color:#1a2842; font-weight:800; font-size:13.5px; background:none; border:0; padding:6px 2px; box-shadow:none; }
.fnrow .fndeact { color:#6e6e73; font-weight:600; font-size:12.5px; background:none; border:0; padding:6px 2px; box-shadow:none; }
.fnrow .fndeact.armed { color:#d0122c; font-weight:800; }
.fnrow .fnkeep { color:#1a2842; font-weight:800; font-size:12.5px; background:none; border:0; padding:6px 2px; box-shadow:none; }
.fnrow .fnact { flex:none; font-size:13px; font-weight:800; padding:10px 15px; }
.fnic.door-news { background:#1b2a4a; }
.fnic.door-party { background:#101014; }
.fnic.door-centers { background:#23395d; }
#profileView .fnic .ic { background:transparent !important; }
#centersView #ctListCard { padding:0; overflow:hidden; }
#ctList { display:grid; grid-template-columns:repeat(3,1fr); gap:3px; background:#fff; }
#ctList > .muted { grid-column:1 / -1; padding:18px 16px; }
.cttile { position:relative; aspect-ratio:1; background:#23395d; overflow:hidden; cursor:pointer; }
.cttile img { position:absolute; inset:0; width:100%; height:100%; object-fit:cover; display:block; }
.cttile .bar { position:absolute; left:0; right:0; bottom:0; padding:16px 7px 6px; background:linear-gradient(to top, rgba(6,10,20,.8), rgba(6,10,20,0)); }
.cttile .nm { color:#fff; font-size:11.5px; font-weight:700; line-height:1.3; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
.cttile .meta { color:rgba(255,255,255,.85); font-size:10px; margin-top:1px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.cttile.noph { display:flex; align-items:center; justify-content:center; }
.cttile.noph .nm { font-size:13px; text-align:center; padding:10px; -webkit-line-clamp:3; }
.cttile:active { filter:brightness(1.18); }
#ctCats { display:flex; gap:8px; overflow-x:auto; padding:12px 2px 2px; -webkit-overflow-scrolling:touch; scrollbar-width:none; }
#ctCats::-webkit-scrollbar { display:none; }
#ctCats.hidden { display:none; }
.ctchip { flex:0 0 auto; border:1.6px solid #23395d; color:#23395d; background:#fff; border-radius:999px; padding:7px 14px; font-size:13.5px; font-weight:700; cursor:pointer; }
.ctchip.on { background:#23395d; color:#fff; }
#ctMode { display:flex; gap:22px; padding:12px 2px 0; }
#ctMode.hidden { display:none !important; }
#ctMode button { background:none; border:0; border-bottom:2.5px solid transparent; border-radius:0; box-shadow:none; font-size:14.5px; font-weight:700; color:#8a8a8e; padding:5px 2px; cursor:pointer; }
#ctMode button.on { color:#23395d; border-bottom-color:#23395d; }
#ctList.deck { display:block; position:relative; background:#0d0d10; }
.ctdeck { display:flex; overflow-x:auto; scroll-snap-type:x mandatory; height:62vh; height:62dvh; min-height:360px; scrollbar-width:none; -webkit-overflow-scrolling:touch; overscroll-behavior:contain; }
.ctdeck::-webkit-scrollbar { display:none; }
.ctcenter { position:relative; flex:0 0 100%; height:100%; scroll-snap-align:start; background:#0d0d10; }
.ctphotos { height:100%; overflow-y:auto; scroll-snap-type:y mandatory; scrollbar-width:none; overscroll-behavior:contain; -webkit-overflow-scrolling:touch; }
.ctphotos::-webkit-scrollbar { display:none; }
.ctphoto { height:100%; scroll-snap-align:start; }
.ctphoto img { width:100%; height:100%; object-fit:cover; display:block; }
.ctphoto.noph { background:#23395d; color:#fff; display:flex; align-items:center; justify-content:center; font-size:20px; font-weight:800; text-align:center; padding:24px; }
.ctdeckbar { position:absolute; left:0; right:0; bottom:0; padding:30px 14px 12px; background:linear-gradient(to top, rgba(6,10,20,.88), rgba(6,10,20,0)); color:#fff; cursor:pointer; }
.ctdeckbar .nm { font-size:17.5px; font-weight:800; line-height:1.3; }
.ctdeckbar .meta { font-size:12.5px; color:rgba(255,255,255,.88); margin-top:2px; }
.ctdeckcount { position:absolute; top:10px; right:12px; z-index:3; background:rgba(6,10,20,.55); color:#fff; font-size:11.5px; font-weight:700; padding:4px 10px; border-radius:999px; }
.ctphotocount { position:absolute; top:10px; left:12px; z-index:3; background:rgba(6,10,20,.55); color:#fff; font-size:11.5px; font-weight:700; padding:4px 10px; border-radius:999px; }
.ctdeck { user-select:none; -webkit-user-select:none; cursor:grab; }
.ctphoto img { -webkit-user-drag:none; }
.ctdetails { background:#fff; color:#14181f; padding:16px 14px 30px; scroll-snap-align:start; min-height:101%; box-sizing:border-box; }
.ctdname { font-weight:800; font-size:18px; color:#14181f; margin-bottom:2px; }
.ctdeckstrip { display:flex; align-items:baseline; gap:8px; background:#fff; color:#14181f; padding:11px 14px; border-top:1px solid #ececf1; cursor:pointer; font-size:13px; }
.ctdeckstrip b { font-size:15px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; min-width:0; }
.ctdeckstrip span { color:#55565c; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.ctdeckstrip .ctdsgo { margin-left:auto; color:#23395d; font-weight:800; overflow:visible; }
.profhd { display:flex; gap:13px; align-items:center; background:linear-gradient(135deg,#f8fafc 0%,#edf1f7 100%);
  border:1px solid #ececf1; border-radius:22px; padding:16px; margin-top:6px;
  box-shadow:0 12px 28px -16px rgba(16,24,40,.18); }
.profhd .av { width:54px; height:54px; border-radius:50%; background:linear-gradient(135deg,#2b4066 0%,#131f38 100%); color:#ffffff; display:flex; align-items:center; justify-content:center; font-weight:800; font-size:21px; flex:none;
  box-shadow:0 8px 18px -6px rgba(26,40,66,.55), inset 0 1px 0 rgba(255,255,255,.25); }
.profhd b { font-size:17.5px; color:#0d0d10; display:block; letter-spacing:-.01em; }
.profhd span { font-size:13px; color:#8a8a8e; display:block; margin-top:2px; }
.profnote { background:linear-gradient(180deg,#fdf1f2,#fde7ea); border-radius:16px; padding:13px 15px; color:#7a1220; font-size:13.5px; line-height:1.5; margin-top:18px; }
.profh { font-size:13.5px; font-weight:800; letter-spacing:.09em; color:#8a8a8e; text-transform:uppercase; margin:28px 0 4px; }
.areabox { background:#f7f9fc; border:1px solid #ececf1; border-radius:18px; box-shadow:0 10px 24px -16px rgba(16,24,40,.16); }

/* ---- inherited clothing for Events / Buddy / Centers (shared classes) ---- */
.ev { border-bottom:1px solid #f0f0f3; }
.ev .ttl { color:#14181f; }
.dist { color:#b97f10; }
.evsec { color:#1a2842; }
.chip { background:#eff2f7; color:#1a2842; }
.chip.boost { background:#d0122c; color:#ffffff; }
.chip.mute { background:#ffffff; color:#9a9aa0; border-color:#d9d9e0; }
.evtabs button { color:#55565c; box-shadow:none; }
.evtabs button.on { background:none; color:#d0122c; }
.evtile .l1 { color:#14181f; font-size:15.5px; }
.evtile .l2 { color:#8a8a8e; }
.evposter { border-radius:8px; }
.evcatrow, .evrefine { border-bottom:1px solid #f0f0f3; }
.evcatrow .evcnm, .evrefine .evcnm { color:#14181f; }
.evcatrow .evcic, .evrefine .evcic { background:#eff2f7; }
.evcatrow .evcct { color:#8a8a8e; }
.evcatrow.on .evcnm { color:#d0122c; }
.evrefine select { color:#55565c; box-shadow:none; }
.evback { background:#eff2f7; color:#1a2842; }
.buddyhead { color:#14181f; }
.buddysub { color:#8a8a8e; }
.boffer, .breq { border-bottom:1px solid #f0f0f3; }
.bname { color:#14181f; }
.bnote { color:#333333; }
.bav { background:#1a2842; }
.bcmsg { background:#eff2f7; color:#14181f; border-radius:18px; }
.bcmsg.me { background:#1a2842; color:#ffffff; }
.bslots { background:#f7f9fc; border:1px solid #ececf1; border-radius:14px; color:#333333; }
.bin { background:#ffffff; border-color:#d9d9e0; color:#14181f; border-radius:12px; }
.bform { background:#f7f9fc; border-radius:16px; }
.bend { background:#fdf1f2 !important; color:#a3121f !important; border-color:#e5b6bb; box-shadow:none; }
.ctcard { border-bottom:1px solid #f0f0f3; }
.counter { background:#f7f9fc; border:1px solid #ececf1; border-radius:18px; }
.ctcard img.main, .ev img.flyer { background:#e9ebef; border-radius:8px; }
.ctprice { background:none; }
a.ctbtn { border-radius:12px; }
a.watchvid { border-radius:12px; }

/* ================= NEWS SHELL (screen 1) ================= */
#newsView { padding-bottom:8px; }
.nwstart { color:#d0122c; font-weight:700; font-size:15px; background:none; border:0; padding:4px 0; margin-bottom:2px; box-shadow:none; }
.nwbar { display:flex; align-items:center; gap:10px; padding:8px 0 10px; }
.nwavatar { width:38px; height:38px; border-radius:50%; background:#1a2842; color:#ffffff; display:flex; align-items:center; justify-content:center; font-weight:800; font-size:15px; flex:none;
  box-shadow:0 6px 14px -5px rgba(26,40,66,.55), inset 0 1px 0 rgba(255,255,255,.25); }
.nwname { font-size:26px; font-weight:850; letter-spacing:-.02em; color:#0d0d10; flex:1; }
.nwname span { color:#d0122c; }
.nwicon { width:38px; height:38px; border-radius:50%; background:#f1f3f7; display:flex; align-items:center; justify-content:center; color:#111111; border:0; padding:0; position:relative; flex:none; box-shadow:none; }
.nwbadge { position:absolute; top:-3px; right:-3px; background:#d0122c; color:#ffffff; font-size:9.5px; font-weight:800; border-radius:999px; padding:1.5px 5px; border:1.5px solid #ffffff; }
.nwsearch { padding:2px 0 10px; }
.nwsearch input { margin-bottom:0; }
.nwtabs { display:flex; gap:22px; padding:10px 16px 0; overflow-x:auto; scrollbar-width:none;
  -webkit-overflow-scrolling:touch; overscroll-behavior-x:contain; touch-action:pan-x pan-y;
  border-bottom:1px solid rgba(230,230,236,.8); position:sticky; top:0; z-index:60; margin:0 -16px;
  background:rgba(255,255,255,.85); backdrop-filter:blur(16px) saturate(1.5); -webkit-backdrop-filter:blur(16px) saturate(1.5); }
.nwtabs::-webkit-scrollbar { display:none; }
.nwtab { font-size:16.5px; font-weight:600; color:#222222; padding:0 0 10px; white-space:nowrap; background:none; border:0; border-radius:0; cursor:pointer; box-shadow:none; }
.nwtab.on { color:#d0122c; border-bottom:3px solid #d0122c; font-weight:800; }
.nwlive { display:flex; gap:10px; align-items:flex-start; cursor:pointer; border:0; border-radius:18px;
  padding:14px; margin:12px 0 2px; color:#ffffff;
  background:#1a2842;
  box-shadow:0 16px 32px -14px rgba(120,16,44,.55); }
.nwlivechip { background:#ffffff; color:#c00f27; font-size:11px; font-weight:850; padding:3.5px 9px; border-radius:6px; letter-spacing:.06em; margin-top:2px; flex:none;
  box-shadow:0 3px 8px rgba(0,0,0,.25); }
.nwlive p { font-size:14.5px; line-height:1.38; color:#ffffff; font-weight:650; margin:0; }
.nwlive small { display:block; color:#f0c4cc; font-weight:500; margin-top:3px; }
.nwsecthead { display:flex; align-items:baseline; gap:8px; padding:18px 0 4px; }
.nwsecthead .flame { font-size:20px; }
.nwsecthead h2 { font-size:21px; font-weight:850; letter-spacing:-.015em; color:#0d0d10; margin:0; }
.nwsecthead span { color:#8a8a8e; font-size:14px; }
.nwlead { padding:6px 0 14px; border-bottom:1px solid #f0f0f3; }
.nwlead img { width:100%; height:auto; aspect-ratio:16/9; object-fit:cover; border-radius:14px; display:block; background:#e9ebef; }
.nwlead h3 { font-size:20px; line-height:1.28; font-weight:800; letter-spacing:-.01em; color:#14181f; margin:10px 0 0; }
.nwlead h3 a { color:#14181f; text-decoration:none; }
.nwlead .meta { margin-top:8px; display:flex; justify-content:space-between; align-items:center; }
.nwlead .meta .time { color:#9a9aa0; font-size:12.5px; }
.nwlead .meta .views { display:flex; align-items:center; gap:5px; color:#8a8a8e; font-size:13.5px; }
.nwduo { display:grid; grid-template-columns:1fr 1fr; gap:12px; padding:6px 0 14px; border-bottom:1px solid #f0f0f3; }
.nwduo .nwcell img { width:100%; height:auto; aspect-ratio:4/3; object-fit:cover; border-radius:14px; display:block; background:#e9ebef; }
.nwduo .nwcell h4 { font-size:15px; line-height:1.3; font-weight:750; color:#14181f; margin:8px 0 0; }
.nwduo .nwcell h4 a { color:#14181f; text-decoration:none; }
.nwduo .nwcell .meta { margin-top:6px; }
.nwduo .nwcell .meta .time { color:#9a9aa0; font-size:12px; }
.nwvidrail { display:flex; gap:12px; overflow-x:auto; padding:6px 0 14px; border-bottom:1px solid #f0f0f3; -webkit-overflow-scrolling:touch; scrollbar-width:none; }
.nwvidrail::-webkit-scrollbar { display:none; }
.nwvidcard { flex:0 0 238px; }
.nwvidcard .th { position:relative; }
.nwvidcard .th img { width:238px; height:134px; object-fit:cover; border-radius:14px; display:block; background:#e9ebef; }
.nwvidcard .play { position:absolute; left:10px; bottom:10px; width:34px; height:34px; border-radius:50%; background:rgba(10,12,16,.78); display:flex; align-items:center; justify-content:center; }
.nwvidcard h4 { font-size:15px; line-height:1.3; font-weight:750; color:#14181f; margin:8px 0 0; }
.nwvidcard h4 a { color:#14181f; text-decoration:none; }
.nwlead h3 { display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical; overflow:hidden; }
.nwcell h4 { display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical; overflow:hidden; }
.nwvidcard h4 { display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
#newsView .nwlead { border-bottom:1px solid #ececec; }
#newsView .nwlead img, #newsView .nwduo .nwcell img, #newsView .nwvidcard .th img { border-radius:8px; }
#newsView .nwlead.read h3, #newsView .nwlead.read h3 a, #newsView .nwduo .nwcell.read h4, #newsView .nwduo .nwcell.read h4 a, #newsView .nwvidcard.read h4, #newsView .nwvidcard.read h4 a { color:#9a9aa0; }
.nwrow { display:flex; gap:12px; padding:14px 0; border-bottom:1px solid #f0f0f3; position:relative; }
.nwrow img { width:118px; height:88px; object-fit:cover; border-radius:14px; flex:none; background:#e9ebef; box-shadow:0 3px 10px rgba(16,24,40,.10); }
.nwrow .txt { flex:1; min-height:88px; display:flex; flex-direction:column; min-width:0; }
.nwrow h3 { font-size:17px; line-height:1.3; font-weight:750; letter-spacing:-.01em; color:#14181f; margin:0; }
.nwrow h3 a { color:#14181f; text-decoration:none; }
.nwrow .meta { margin-top:auto; display:flex; justify-content:space-between; align-items:center; }
.nwrow .time { color:#9a9aa0; font-size:12.5px; }
.nwrow .views { display:flex; align-items:center; gap:5px; color:#8a8a8e; font-size:13.5px; }
.nwbrk { padding:14px 0; border-bottom:1px solid #f0f0f3; cursor:pointer; }
.nwbrk img { width:100%; aspect-ratio:16/9; object-fit:cover; border-radius:14px; display:block; background:#e9ebef; box-shadow:0 3px 10px rgba(16,24,40,.10); margin-bottom:10px; }
.nwbrkChip { display:inline-block; background:#d92323; color:#fff; font-size:11px; font-weight:800; letter-spacing:.08em; padding:3px 8px; border-radius:6px; margin-bottom:7px; }
.nwbrkTime { display:inline-block; color:#8a8a8e; font-size:12px; font-weight:600; margin-left:8px; margin-bottom:7px; }
.nwbrk h3 { font-size:18px; line-height:1.32; font-weight:750; letter-spacing:-.01em; color:#14181f; margin:0 0 6px; }
.nwbrk p { font-size:14.5px; line-height:1.45; color:#5a6270; margin:0; }
.nwall { text-align:center; padding:15px; color:#d0122c; font-weight:750; font-size:16px; border-bottom:8px solid #f4f5f7; cursor:pointer; background:none; border-top:0; border-left:0; border-right:0; width:100%; box-shadow:none; }
.nwbar5 { position:fixed; left:50%; transform:translateX(-50%); bottom:0; width:100%; max-width:640px; height:66px;
  background:rgba(255,255,255,.84); backdrop-filter:blur(20px) saturate(1.6); -webkit-backdrop-filter:blur(20px) saturate(1.6);
  border-top:1px solid rgba(228,228,233,.75); display:flex; z-index:70; box-shadow:0 -10px 32px rgba(16,24,40,.10); }
.nwbnav { flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:3px; color:#3a3a3c; font-size:11px; font-weight:700; letter-spacing:.04em; background:none; border:0; border-radius:0; padding:0; cursor:pointer; position:relative; box-shadow:none; }
.nwbnav.on { color:#d0122c; }
.nwbnav.on::before { content:''; position:absolute; top:5px; left:50%; transform:translateX(-50%); width:20px; height:3.5px; border-radius:99px;
  background:#d0122c; }
.nwembedhead { display:flex; align-items:center; gap:10px; padding:2px 0 10px; }
.nwembedhead .t { font-size:20px; font-weight:850; letter-spacing:-.015em; color:#0d0d10; }
.nwback { color:#d0122c; font-weight:700; font-size:15px; background:none; border:0; padding:4px 0; box-shadow:none; }
#nwFrame { width:100%; height:calc(100dvh - 235px); min-height:320px; border:1px solid #ececf1; border-radius:18px; background:#f7f8fa; display:block; }
.nwmehead { display:flex; gap:13px; align-items:center; background:#edf1f7; border:1px solid #ececf1; border-radius:22px; padding:16px;
  box-shadow:0 12px 28px -16px rgba(16,24,40,.18); }
.nwmehead .av { width:54px; height:54px; border-radius:50%; background:#1a2842; color:#ffffff; display:flex; align-items:center; justify-content:center; font-weight:800; font-size:21px; flex:none;
  box-shadow:0 8px 18px -6px rgba(26,40,66,.55), inset 0 1px 0 rgba(255,255,255,.25); }
.nwmehead b { font-size:17.5px; color:#0d0d10; display:block; letter-spacing:-.01em; }
.nwmehead span { font-size:13px; color:#8a8a8e; display:block; margin-top:2px; }
.nwalert { padding:13px 0; border-bottom:1px solid #f0f0f3; }
.nwalert .tt { font-weight:700; font-size:15px; color:#14181f; line-height:1.35; }
.nwalert .tt a { color:#14181f; text-decoration:none; }
.nwalert .mm { color:#9a9aa0; font-size:12.5px; margin-top:3px; }
.nwmenulist .fnrow { cursor:pointer; }
/* ME PAGE SEGMENTS (owner, 2026-11-17: his alerts in segments, a lot about the reader) */
.nwsegh { font-family:'Libre Franklin',sans-serif; font-size:13px; font-weight:800; letter-spacing:.06em; text-transform:uppercase; color:#14181f; margin:20px 0 0; }
.nwcase .upd { font-size:13px; color:#6e6e73; margin-top:3px; line-height:1.45; }
.nwadd { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:11px 0; border-bottom:1px solid #f0f0f3; }
.nwadd b { font-size:14.5px; color:#14181f; }
.nwadd button { background:#141416; color:#fff; border:none; border-radius:999px; padding:7px 15px; font-weight:700; flex:none; }
.nwshare { display:flex; flex-wrap:wrap; gap:8px; margin-top:9px; }
.nwshare button { border:1px solid #e0d9c6; background:#fff; color:#141416; border-radius:999px; padding:8px 13px; font-weight:700; }
.nwshare button.done { background:#141416; color:#fff; border-color:#141416; }
.nwacc .r { display:flex; justify-content:space-between; gap:12px; padding:9px 0; border-bottom:1px solid #f0f0f3; font-size:14px; }
.nwacc .r span { color:#6e6e73; }
.nwacc .r b { font-weight:700; color:#14181f; text-align:right; }

/* ---- feed skeleton (shown until the first real render replaces it) ---- */
.nwskel { display:flex; gap:12px; padding:14px 0; border-bottom:1px solid #f0f0f3; }
.nwskel .ph { width:118px; height:88px; border-radius:14px; flex:none; }
.nwskel .tx { flex:1; padding-top:5px; min-width:0; }
.nwskel .ln { height:14px; border-radius:7px; margin-bottom:11px; }
.shimmer { background:linear-gradient(100deg,#e9ecf1 40%,#f7f8fa 50%,#e9ecf1 60%); background-size:200% 100%; animation:ppShimmer 1.15s linear infinite; }
@keyframes ppShimmer { from { background-position:180% 0; } to { background-position:-20% 0; } }

/* ================= TICK QUESTIONS (screen 2) ================= */
.tkback { color:#d0122c; font-weight:700; font-size:15px; background:none; border:0; padding:4px 0; box-shadow:none; }
.tkh1 { font-size:30px; font-weight:850; letter-spacing:-.02em; color:#0d0d10; margin:10px 0 0; line-height:1.15; }
.tksub { color:#6d6d72; font-size:15px; line-height:1.5; margin-top:9px; }
.tkq { display:flex; gap:13px; align-items:flex-start; padding:16px 2px; border-bottom:1px solid #f0f0f3; cursor:pointer; }
.tkbox { width:28px; height:28px; flex:none; border-radius:9px; border:2px solid #c9c9d1; margin-top:1px; display:flex; align-items:center; justify-content:center; color:#ffffff; font-size:16px; font-weight:900; background:#ffffff;
  transition:background-color .22s ease, border-color .22s ease, box-shadow .22s ease; }
.tkbox.on { background:#1a2842; border-color:#1a2842; }
.tkq p { font-size:16px; line-height:1.42; color:#14181f; font-weight:600; margin:0; }
.tkq p span { display:block; font-size:13px; color:#8a8a8e; font-weight:500; margin-top:2px; }
.tknote { background:#fdf1f2; border-radius:16px; padding:13px 15px; color:#7a1220; font-size:13.5px; line-height:1.5; margin-top:18px; }
.tkbar { position:fixed; left:50%; transform:translateX(-50%); bottom:0; width:100%; max-width:640px;
  background:rgba(255,255,255,.84); backdrop-filter:blur(20px) saturate(1.6); -webkit-backdrop-filter:blur(20px) saturate(1.6);
  border-top:1px solid rgba(228,228,233,.75); padding:12px 16px 16px; z-index:70; box-shadow:0 -10px 32px rgba(16,24,40,.10); }
.tkbar button { width:100%; font-size:17px; font-weight:800; padding:17px; border-radius:16px; }

/* ================= SMART CLICKS: FLARE + SLICK =================
   Flare: cards and rows rise in with a soft fade and one light sheen
   sweep as they scroll into view — the sheen is part of the modern
   finish. Slick: presses and view changes ease (~200–300ms), never
   jump. Reduced motion turns both off. */
button, .secbtn, .nwtab, .nwbnav, .tkq, .chip, .tabs button, .chips button {
  transition:background-color .22s ease, color .22s ease, border-color .22s ease, transform .12s ease, opacity .22s ease, box-shadow .22s ease; }
button:active, .secbtn:active, .nwbnav:active, .fnrow:active { transform:scale(.98); }
.viewenter { animation:ppViewIn .3s cubic-bezier(.22,.68,.32,1) both; }
@keyframes ppViewIn { from { opacity:0; transform:translateY(10px); } to { opacity:1; transform:none; } }
.flare { opacity:0; transform:translateY(16px); }
.flare.in { opacity:1; transform:none; transition:opacity .5s cubic-bezier(.22,.68,.32,1), transform .5s cubic-bezier(.22,.68,.32,1); position:relative; }
.flare.in::after { content:''; position:absolute; inset:0; border-radius:inherit; pointer-events:none;
  background:linear-gradient(105deg, rgba(255,255,255,0) 32%, rgba(255,255,255,.5) 50%, rgba(255,255,255,0) 68%);
  transform:translateX(-130%); animation:ppSheen .9s ease .05s forwards; }
@keyframes ppSheen { to { transform:translateX(130%); } }
@media (prefers-reduced-motion: reduce) {
  .flare { opacity:1; transform:none; }
  .flare.in { transition:none; }
  .flare.in::after { display:none; }
  .viewenter { animation:none; }
  .shimmer { animation:none; }
  button, .secbtn, .nwtab, .nwbnav, .tkq, .chip, .tabs button, .chips button { transition:none; }
  button:active, .secbtn:active, .nwbnav:active, .fnrow:active { transform:none; }
}
</style>
<style>
/* ================= FLAT NEWS — the All Football model (2026-11-07) ====
   The user's correction, the model's home screen in hand: "Why is this
   design and the footer not like this." Inside NEWS ONLY, the modern
   glass/gradient layer comes off and the feed takes the model's flat
   form: flat white, hairline dividers, plain text tabs with a short
   thick red underline under the active one, a flat LIVE band, flat
   story rows (photo left, bold headline, count bottom-right), and a
   flat footer — outline icons, the active one filled solid red with a
   red label, thin top border. START, PROFILE and the tick questions
   keep the 2026-modern clothing. Skin only: no id, handler or action
   changed. */

/* ---- space management (the user's order, 2026-11-07 — "I like the
        way they manage their space"): the model's proportions —
        compact app bar (~52px), slim tab row (~38px), story rows at
        the model's height, footer 56px + safe area, no wasted height
        anywhere. A lot on one screen, never squeezed. ---- */

/* ---- app bar: flat white, bold black name, plain dark icons ---- */
#newsView { padding-bottom:14px; }
/* NEWS TOP CLEANUP (2026-11-07): the Start control is no longer a line
   of its own above the bar — it is a compact ‹ inside the bar row, at
   the left of the avatar, adding no height (bar stays ~52px). */
#newsView .nwstart { font-size:25px; font-weight:700; line-height:1; padding:0 1px 2px 0; margin:0 0 0 -3px; flex:none; align-self:center; }
#newsView .nwbar { padding:6px 0 8px; }
#newsView .nwavatar { background:#e8e9ee; color:#1a2842; box-shadow:none; width:36px; height:36px; }
#newsView .nwname { color:#111111; font-size:25px; }
#newsView .nwname span { color:inherit; }
#newsView .nwicon { background:transparent; border-radius:0; width:36px; height:36px; }
#newsView .nwbadge { background:#d0122c; box-shadow:none; }
#newsView .nwsearch { padding:0 0 8px; }

/* ---- tabs: plain text on white; active = red, bold, short thick bar ---- */
#newsView .nwtabs { background:#ffffff; backdrop-filter:none; -webkit-backdrop-filter:none;
  border-bottom:1px solid #ececec; padding-top:6px; overflow-x:auto; -webkit-overflow-scrolling:touch; }
#newsView .nwtab { color:#333333; font-weight:600; position:relative; padding-bottom:8px; flex:none; } /* flex:none (2026-11-13): a tab can never be squeezed mid-word — overflow scrolls, it does not compress */
#newsView .nwtab.on { color:#d0122c; font-weight:800; border-bottom:0; }
#newsView .nwtab.on::after { content:''; position:absolute; left:50%; transform:translateX(-50%);
  bottom:0; width:26px; height:3.5px; border-radius:2px; background:#d0122c; }

/* ---- LIVE: a flat tinted band with a red label, not a hero card ---- */
/* ALL FOOTBALL ARRANGEMENT (the user's order, 2026-11-08 — "I want it
   to look like all football", with his side-by-side screenshots): their
   strip under the tabs is FLAT WHITE and SLIM — so the LIVE band loses
   the pink card, its headline caps at 2 lines, and the meta line is
   just category · time. */
#newsView .nwlive { background:#ffffff; box-shadow:none; border-radius:0; padding:10px 0 12px; margin:0; border-bottom:1px solid #ececec; }
#newsView .nwlivechip { background:#d0122c; color:#ffffff; box-shadow:none; border-radius:5px; }
#newsView .nwlive p { color:#14181f; font-weight:700; font-size:15.5px; line-height:1.32;
  font-family:Georgia,'Times New Roman',Times,serif;
  display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
/* The meta line sits in its own block under the clamped headline —
   inside the <p> the 2-line clamp clipped it away (live test, 2026-11-08). */
#newsView .nwlive .nwlTx { flex:1; min-width:0; }
#newsView .nwlive small { color:#8a8a8e; }
/* LIVE band picture (2026-11-13): the band's markup never emitted the
   story's image at all — the rows below it did. Same rule as nwRow:
   the picture shows when the story has one, nothing when it has not. */
#newsView .nwlive img { width:86px; height:66px; object-fit:cover; border-radius:8px; flex:none; background:#e9ebef; }

/* ---- Trending head + story rows: flat list, hairlines, no shadows ---- */
#newsView .nwsecthead { padding:12px 0 2px; }
#newsView .nwsecthead .flame { display:inline-flex; align-items:center; }
#newsView .nwsecthead h2 { font-size:20px; }
#newsView .nwrow { border-bottom:1px solid #ececec; padding:12px 0; }
#newsView .nwrow img { border-radius:8px; box-shadow:none; }
#newsView .nwbrk { border-bottom:1px solid #ececec; padding:12px 0; }
#newsView .nwbrk img { border-radius:8px; box-shadow:none; }
/* Their rows are UNIFORM: the headline caps at 3 lines and ends with
   an ellipsis, so no story balloons the list — one screen carries
   ~5 stories where our uncapped 10-line headlines carried 2. */
#newsView .nwrow h3 { font-size:17px; line-height:1.3; font-weight:700;
  font-family:Georgia,'Times New Roman',Times,serif; letter-spacing:0;
  display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical; overflow:hidden; }
#newsView .nwrow .views { font-size:14px; }
#newsView .nwall { padding:12px; }
#newsView .nwskel { border-bottom:1px solid #ececec; padding:12px 0; }
#newsView .nwskel .ph { border-radius:8px; }
#newsView .nwalert { border-bottom:1px solid #ececec; padding:11px 0; }

/* ---- endless-feed seam (feed pagination, 2026-11-07): while the next
        page is being fetched, the sentinel carries a small grey
        "Loading more…" line in the model's manner — centred, quiet,
        no spinner. The empty sentinel takes no room at all. ---- */
#newsView #nwMore.loading { text-align:center; color:#9a9aa0; font-size:13px; padding:14px 0 84px; }

/* ---- ME head inside News: flat, no card ---- */
#newsView .nwmehead { background:#ffffff; border:0; border-bottom:1px solid #ececec;
  border-radius:0; box-shadow:none; padding:12px 0; }
#newsView .nwmehead .av { background:#1a2842; box-shadow:none; width:48px; height:48px; }

/* ---- ME RICH LAYER (owner, 2026-11-17: "the graphics hasn't been upto
   standard you need to make it rich") — scoped to #newsMe only: navy
   profile head, red-bar section heads, navy segment bands, photo alert
   rows, tinted understand band, navy share pills. ---- */
#newsView #newsMe .nwmehead { background:linear-gradient(135deg,#22355a 0%,#101623 100%); border:0; border-radius:18px; padding:16px; margin-top:4px; }
#newsView #newsMe .nwmehead .av { background:#d0122c; width:52px; height:52px; }
#newsView #newsMe .nwmehead b { color:#ffffff; }
#newsView #newsMe .nwmehead span { color:#aeb9cc; }
#newsMe .profh { font-family:'Libre Franklin',sans-serif; font-size:16.5px; font-weight:800; letter-spacing:.01em; text-transform:none; color:#101623; margin:30px 0 10px; padding-left:10px; border-left:4px solid #d0122c; }
#newsMe .nwsegh { background:#1a2842; color:#ffffff; border-radius:10px; padding:9px 12px; margin:18px 0 2px; font-size:12.5px; }
#newsMe .nwalert.hasimg { display:flex; gap:12px; align-items:flex-start; }
#newsMe .nwathumb { width:86px; height:86px; object-fit:cover; border-radius:12px; flex:none; background:#e8ebf0; }
#newsMe .nwabody { flex:1; min-width:0; }
#newsMe .nwalert .tt { font-size:15.5px; }
#newsMe .nwuband { background:#eef2f8; border:1px solid #dbe4f2; border-radius:14px; padding:13px 14px; }
#newsMe .nwshare button { background:#1a2842; color:#ffffff; border-color:#1a2842; padding:10px 15px; }
#newsMe .nwshare button.done { background:#d0122c; border-color:#d0122c; color:#ffffff; }

/* ---- embedded sections (2nd Amdt / Receipts / Questions): flat frame ---- */
#newsView .nwembedhead { padding:0 0 8px; }
#newsView #nwFrame { border:0; border-radius:0; background:#ffffff; }
/* the framed section breaks out of the .wrap side padding — edge to edge,
   like a native screen; its head keeps the padding so the title lines up */
#newsView #newsEmbed { margin:0 -16px; padding-bottom:128px; } /* 2026-11-13: scroll room inside the embed view so the framed page's last line (e.g. the Receipts Proof-checked box) can always clear the fixed 66px News bar */
#newsView #newsEmbed .nwembedhead { padding:0 16px 8px; }

/* ---- STORY VIEW (in-app story, 2026-11-07 — the user's decision):
        a story tap opens the WEBSITE'S OWN article page in a frame
        inside this shell — the real page loads, so the website keeps
        the view (Analytics/ads fire as a normal website read) — with
        the News footer staying fixed under it. Slim bar above the
        frame: Back to where he was, the story's title, and an
        "Open on the website" way out if a page ever refuses the
        frame. Same flat clothing as the section embeds. ---- */
#newsView #nwStoryFrame { width:100%; height:calc(100dvh - 235px); min-height:320px;
  border:0; border-radius:0; background:#ffffff; display:block; }
/* STORY FULL-BLEED (2026-11-08, the sweep): the story pane breaks out
   of the shell's side padding like the section embeds do, so the
   article page sits edge to edge in the app; its head row keeps the
   padding (it is the shell's own chrome). */
#newsView #newsStory { margin:0 -16px; padding-bottom:128px; } /* 2026-11-13: scroll room inside the story view so the article's last lines can always clear the fixed 66px News bar */
#newsView #newsStory .nwstoryhead { padding-left:16px; padding-right:16px; }
#newsView .nwstoryhead .t { flex:1; min-width:0; font-size:16px; white-space:nowrap;
  overflow:hidden; text-overflow:ellipsis; }
#newsView .nwstoryweb { margin-left:auto; font-size:13.5px; font-weight:700;
  color:#d0122c; text-decoration:none; white-space:nowrap; }

/* ---- READ STATE (the All Football study, verified behaviour,
        2026-11-07): a story the member has opened shows its headline
        GREY in the feed and in his alerts; unread stays black. The
        set is kept per device in localStorage (see nwMarkRead). ---- */
#newsView .nwrow.read h3, #newsView .nwrow.read h3 a { color:#9a9aa0; }
#newsView .nwalert.read .tt, #newsView .nwalert.read .tt a { color:#9a9aa0; }

/* ---- footer: flat white, thin top border, no glass, no pill ----
   Slim like the model's: 56px of bar + the phone's safe area. */
.nwbar5 { background:#ffffff; backdrop-filter:none; -webkit-backdrop-filter:none;
  border-top:1px solid #e3e3e6; box-shadow:none; height:56px;
  padding-bottom:env(safe-area-inset-bottom, 0px); }
/* The bar must truly hide outside News: .nwbar5 declares display:flex
   LATER in this sheet than .hidden declares display:none, at equal
   specificity, so "nwbar5 hidden" still rendered — the bar leaked onto
   the Start screen (the user's report, 2026-11-08: it was there before
   he opened News). This two-class rule wins outright. */
.nwbar5.hidden { display:none; }
.nwbnav { color:#3c3c3e; gap:2px; }
.nwbnav.on { color:#d0122c; }
.nwbnav.on::before { content:none; display:none; }
/* Bar icons are drawn as outlines (.fz = the shape that fills when its
   item is active, .lz = inner detail lines, .lzf = inner filled dot):
   inactive they stay stroke-only; the active item's shape fills solid
   in the button's colour (red) and its inner lines turn white. */
.nwbnav svg .fz { fill:none; }
.nwbnav.on svg .fz { fill:currentColor; }
.nwbnav.on svg .lz { stroke:#ffffff; }
.nwbnav.on svg .lzf { fill:#ffffff; stroke:#ffffff; }

/* ---- smart clicks in the flat register: the flare's fade + rise
        stays inside News; the bright sheen sweep goes ---- */
#newsView .flare.in::after { display:none; }

/* ---- footer persistence ("The footers up and down the profile"):
        the News bar never leaves inside News — feed, embeds, ME, and
        My ticks reached from inside News. There the ticks CTA bar
        rides directly above the News bar, and the ticks screen gets
        the extra scroll room the two stacked bars take. ---- */
.tkbar.aboveBar { bottom:calc(56px + env(safe-area-inset-bottom, 0px)); }
#ticksView.aboveBar { padding-bottom:156px; } /* 2026-11-13: was 84px — less than the stacked bars themselves (the ticks bar is ~82px tall and rides 56px above the bottom, over the 66px News bar), so the fixed Save button sat on the note box; 156px clears both bars with room to spare */

/* ---- APP OWN-SCREENS SWEEP (2026-11-08): the same tightening pass the
        room, Questions and Receipts already got, applied to the app's own
        screens after a full inspection — no card boxes, no shadows,
        hairline rows, controls sharing one line, no wasted height.
        START doors: flat hairline rows on the white (icon tile kept). ---- */
#startView .secbtns { margin-bottom:0; }
#startView .secbtn { background:#ffffff; border:0; border-bottom:1px solid #f0f0f3; border-radius:0;
  box-shadow:none; padding:13px 2px; margin-bottom:0; color:#14181f; }
#startView .secbtn .t { color:#14181f; }
#startView .secbtn .s { color:#8a8a8e; }
#startView .secbtn .chev { color:#d0122c; }
/* START DOORS — SAMPLE 3 BANNERS (owner pick, 2026-11-16: "3 will have a
   slick behavior"): each door a wide banner in its own deep colour; the
   banners glide in one after another when the start screen opens, and a
   press sinks the banner a touch and lifts its light — smooth, quick. */
#startView #doorList .secbtns { margin:0 0 12px; animation:ppDoorIn .45s cubic-bezier(.22,.9,.3,1) both; }
#startView #doorList .secbtns:nth-child(2) { animation-delay:.06s; }
#startView #doorList .secbtns:nth-child(3) { animation-delay:.12s; }
#startView #doorList .secbtns:nth-child(4) { animation-delay:.18s; }
@keyframes ppDoorIn { from { opacity:0; transform:translateY(16px); } to { opacity:1; transform:translateY(0); } }
#startView .secbtn { border:0; border-radius:20px; padding:20px; margin:0; gap:14px;
  transition:transform .18s ease, filter .18s ease; }
#startView .secbtn:active { transform:scale(.98); filter:brightness(1.13); }
#startView .door-news { background:#1b2a4a; }
#startView .door-party { background:#101014; }
#startView .door-centers { background:#23395d; }
#startView .secbtn .ic { background:transparent !important; width:34px; height:34px; border-radius:0; }
#startView .secbtn .t { color:#ffffff; font-size:22px; }
#startView .secbtn .s { color:rgba(255,255,255,.82); font-size:13px; }
#startView .secbtn .chev { color:rgba(255,255,255,.85); }
#startView .dooract { background:#ffffff; color:#14181f; }
#startView .row { gap:12px; }
#startView .row .ghost { flex:1; border:1.6px solid #1b2a4a; border-radius:999px; padding:13px 0;
  font-weight:700; color:#1b2a4a; background:#ffffff; text-align:center; }
/* PROFILE: identity block and the pink notice sit flat on the white. */
#profileView .profhd { background:transparent; border:0; box-shadow:none; border-radius:0; padding:10px 2px; }
#profileView .profnote { background:transparent; color:#55565c; border-top:1px solid #f0f0f3;
  border-radius:0; padding:12px 2px 0; }
/* PARTY + CENTERS + EVENT PAGE: the section is the screen — no outer card. */
#eventsView .card, #centersView .card, #eventPageView .card { border:0; box-shadow:none;
  background:transparent; border-radius:0; padding:2px 0 0; }
/* Party "Show events within" + the Categories refine rows: label and
   control share ONE line, select right-aligned, never full-width stacked. */
#eventsView #ev_locSet label.meta { display:inline-block; margin:0 10px 8px 0; }
#eventsView #ev_locSet select { display:inline-block; width:auto; max-width:55%; }
#eventsView .evrefine { flex-wrap:nowrap; }
#eventsView .evrefine select { flex:0 1 auto; width:auto; max-width:52%; }
</style>
<style>
/* ================= PACKAGE 3 — FLAT SHELL · PARTY · CENTERS (2026-11-13) ====
   The All Football standard applied past News: flat and clean, white
   ground, NO gradients, NO glass, NO shadows, NO rounded cards —
   hairline dividers, text tabs with a red underline, photo-left rows,
   flat fixed bars. Most of this package is done IN PLACE in the
   layers above (every gradient in the shell / Party / Centers
   clothing was replaced with its flat colour where it stood, and
   the named shadows removed). This final layer carries only what a
   value swap cannot do: scoped card flattening, the ticks bar's
   glass, the door glyphs' re-stroke, and the Party/Centers list
   restructure (grid/poster cards -> photo-left rows). No id,
   handler, layout contract or behaviour changes anywhere. The Room is a framed external page, not styled here. */

/* ---- 2 · NAV: #newsBar (.nwbar5) already IS the flat fixed footer
        the audit asks for — five text tabs (NEWS · 2ND AMDT ·
        RECEIPTS · QUESTIONS · ME), News only, red active state,
        content clearance already handled by the FLAT NEWS layer —
        so it is left exactly as it stands. The floating Back/Home
        pill pair keeps its buttons and handlers; its glass is gone
        in place above, and Back takes the solid brand navy here. */
#backPill { background:#1a2842; }

/* ---- 3 · AUTH / VERIFY / MANAGER cards: white, hairline, square,
        no shadow (the gradient buttons were flattened in place). ---- */
#authView .card, #verifyView .card, #managerView .card { background:#ffffff; border:1px solid #ececf1; border-radius:0; box-shadow:none; }

/* ---- 4 · TICKS: the CTA bar is flat white — no glass, no shadow.
        (.pppanel, the audit's named anchor, carries no blur in the
        current bytes — it is already flat white; the glass on the
        tick screens was this bar.) ---- */
.tkbar { background:#ffffff; backdrop-filter:none; -webkit-backdrop-filter:none; box-shadow:none; border-top:1px solid #e3e3e6; }
.tknote { border-radius:0; }

/* ---- 5 · DOORS: the party/centers glyphs are stroked navy/purple
        for light tiles; on the new flat navy tiles they are
        re-stroked white (CSS overrides the SVG presentation
        attribute) so the same glyphs stay fully visible. ---- */
.door-party svg { stroke:#ffffff; }
.door-centers svg { stroke:#ffffff; }

/* ---- 6 · LEGACY HOME (My News dashboard — a live screen, reached
        from News -> ME and by refresh-restore): the Start treatment
        extended to it — doors as flat hairline rows, cards flat. ---- */
#homeView .secbtn { background:#ffffff; border:0; border-bottom:1px solid #f0f0f3; border-radius:0;
  box-shadow:none; padding:13px 2px; margin-bottom:0; color:#14181f; }
#homeView .card { border-radius:0; box-shadow:none; }
.subbar { box-shadow:none; border-radius:0; }
.areabox { box-shadow:none; border-radius:0; }

/* ---- 7 · PARTY: text tabs with a red underline; the Explore grid
        becomes photo-left rows in the News story-row shape (poster
        118x88 at the left, price + title and date lines at its
        right, hairline under each row). The chunked painting and
        every control keep their behaviour — this is styling only.
        A poster with no photo keeps its flat group colour with the
        group emoji centred; its overlay title lines are dropped
        because the title already stands in the row's .l1. ---- */
.evtabs button { border-radius:0; border-bottom:3px solid transparent; padding:7px 10px; }
.evtabs button.on { border-bottom:3px solid #d0122c; }
.evgrid { display:block; }
.evtile { position:relative; min-height:88px; padding:12px 0 12px 130px; border-bottom:1px solid #ececec; }
.evposter { position:absolute; left:0; top:12px; width:118px; height:88px; aspect-ratio:auto;
  border-radius:8px; box-shadow:none; padding:0; }
.evposter .emo { top:50%; right:auto; left:50%; transform:translate(-50%,-50%); font-size:34px; }
.evposter .pt, .evposter .ps { display:none; }
.evtile .l1 { margin-top:0; white-space:normal; font-size:15.5px; line-height:1.3;
  display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical; overflow:hidden; }
.evtile .l2 { white-space:normal; }
/* The match box: white with a hairline (chosen over a flat navy
   band — a band would still read as a hero box; white + hairline
   is the flatter of the two and matches the app-wide standard). */
.bmatch { background:#ffffff; border:1px solid #e3e3e6; border-radius:0; color:#14181f; }
.bmatch b { color:#d0122c; }

/* ---- 8 · CENTERS: photo-left rows like News; price as plain text.
        The indent applies only when the row actually has a photo
        (:has), so a photo-less center keeps its text at the edge. ---- */
.ctcard { position:relative; }
.ctcard:has(> img.main) { padding-left:130px; min-height:88px; }
.ctcard img.main { position:absolute; left:0; top:12px; width:118px; height:88px; margin-bottom:0; }
.ctprice { background:none; color:#178a4c; padding:0; border-radius:0; }

/* ---- 7b · PARTY (package 3b): the Explore list renders through
        evCard (.ev cards painted into #evList), NOT through the
        evTile/evposter markup §7 restyled — that renderer has no
        live caller, so §7 never reached the list; and the events
        themselves carry flyer_url only rarely (0 of 264 in the
        full app snapshot), so the cards showed no photo at all.
        evCard now always emits a poster slot (.evph): the flat
        group-colour tile with the centred emoji, the real photo
        laid over it when the event has one. In the list the slot
        sits photo-left at 118x88 and the text indents past it,
        exactly like the News/Centers rows; if a photo fails to
        load it hides itself and the tile stands — never an empty
        gap. Outside the list (the event page) the slot is plain
        wrapping: tile face hidden, no colour of its own, and
        img.flyer keeps its full-width style there. ---- */
.evph { background:transparent; }
.evph .emo { display:none; }
#evList .ev { position:relative; padding:12px 0 12px 130px; min-height:112px; }
#evList .evph { position:absolute; left:0; top:12px; width:118px; height:88px; border-radius:8px; overflow:hidden; }
#evList .evph .emo { display:block; position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); font-size:34px; }
#evList .evph img.flyer { position:absolute; inset:0; width:100%; height:100%; max-height:none; margin:0; border-radius:0; object-fit:cover; }
#evList .evph.evg-house { background:#5b2a86; }
#evList .evph.evg-club { background:#274b8f; }
#evList .evph.evg-party { background:#a4136e; }
#evList .evph.evg-concert { background:#8f6a1d; }
#evList .evph.evg-outdoor { background:#0e7d74; }
#evList .evph.evg-sports { background:#1e7a34; }
#evList .evph.evg-community { background:#b34a1f; }
#evList .evph.evg-other { background:#54677f; }

/* ---- Profile avatar (package 3b): the last drop shadow the live
        test caught — off. The avatar's navy is already flat where
        it renders; only the shadow goes. ---- */
.profhd .av { box-shadow:none; }
</style>
<style>
  /* Per-function credit gate (2026-11-14): flat, in the app's current look. */
  .fng-card { background:#fff; border:1px solid #ececf1; border-radius:24px; padding:18px; margin-bottom:14px; }
  .fng-card h2 { margin:0 0 6px; color:#1a2842; }
  .fng-desc { font-size:14px; line-height:1.5; color:#44506a; margin:6px 0 12px; }
  .fng-paybtn { background:#d0122c; color:#fff; margin-top:10px; }
</style>


<style>
/* ===== FULL-SCREEN SWEEP (fix3, 2026-11-15) ========================
   The owner's order, with his phone screenshot of the wizard's name
   step: "Check the pages one by one and make all of them full
   screen." The fault class: a screen's ground wrapped only its
   content — a card floating mid-screen, white at the sides, a white
   void below, its action stranded mid-page. Rules:
   (1) the entrance animation fills BACKWARDS in every view (fix2's
       lesson generalised: .viewenter's forwards fill held an
       identity transform on whichever view was open, and any
       transform makes that view the containing block for its
       position:fixed bars — they pinned to the view, not the
       screen). The entrance still plays exactly as before.
   (2) the wrap is a full-height column and the visible view
       stretches, so its ground fills the visible screen; views
       bleed over the wrap's side padding with exact compensation,
       so grounds reach the column edges and no content moves.
*/
/* (1) */
.viewenter { animation-fill-mode:backwards; }
/* (2) */
.wrap { display:flex; flex-direction:column; min-height:100dvh; box-sizing:border-box; }
.wrap > [id$="View"] { flex:1 0 auto; margin-left:-16px; margin-right:-16px; padding-left:16px; padding-right:16px; }
/* fix4 (2026-11-15): on the opening stage the fixed head's Back pill (y 23-57) sat over the brand word "Profilo" (y 22-58) — only "ilo" showed. The brand block starts below the pill instead: padding-top 74px = 17px clear under the pill's bottom. Opening stage only; the pill, the photo and the bottom block do not move. */
</style>
<style>
/* ===== APP UPGRADE PKG 2 — NEWS, happn model (2026-11-15) ========
   Cream ground on the view itself,
   big plain black titles, stories as big white rounded cards, one
   solid black footer bar (icon over label, current lit white).
   Headlines keep Georgia — News's own headline font. Colour only
   in small touches (the LIVE chip, the badge). The framed pages
   (story, room, Receipts, Questions) keep their own look; only the
   News shell around them takes the new clothing. nw2- notes inline. */
#newsView { background:#f4efe6; padding-bottom:96px; }
/* app bar on cream */
#newsView .nwbar { padding:10px 0 8px; }
#newsView .nwavatar { background:#e9e2d2; color:#141416; }
#newsView .nwname { color:#141416; }
/* search: one big white rounded bar */
#newsView .nwsearch { padding:0 0 10px; }
#newsView .nwsearch input { background:#fff; border:1px solid #e0d9c6; border-radius:999px; padding:12px 18px; font-size:16px; color:#141416; width:100%; box-sizing:border-box; }
/* tabs: plain text on cream; the picked one is black with a black bar */
#newsView .nwtabs { background:transparent; border-bottom:1px solid #e0d9c6; padding-top:8px; }
#newsView .nwtab { color:#7a7466; }
#newsView .nwtab.on { color:#141416; }
#newsView .nwtab.on::after { background:#141416; }
/* LIVE band, story rows, alert rows: white rounded cards on the cream */
#newsView .nwlive, #newsView .nwrow, #newsView .nwalert { background:#fff; border:1px solid #e0d9c6; border-radius:16px; padding:14px 16px; margin:0 0 12px; box-shadow:none; }
#newsView .nwlive img, #newsView .nwrow img { border-radius:10px; }
/* ===== NEWS MODERN — FLAT WHITE (owner pick, 2026-11-16) =====
   No big photo: the top story is a flat row like every other —
   LIVE chip, headline, small photo at the right. All stories
   flat photo rows on white, hairline between rows. No cards,
   no shadows. (Replaced the big-hero form the same day.) */
#newsView { background:#ffffff; }
#newsView .nwtabs { border-bottom-color:#ececec; }
#newsView .nwsearch input { border-color:#e3e3e3; }
#newsView .nwlive { display:flex; gap:12px; align-items:flex-start; background:#fff; border:0; border-bottom:1px solid #ececec; border-radius:0; padding:12px 0 14px; margin:0; }
#newsView .nwlive img { width:86px; height:66px; object-fit:cover; border-radius:8px; flex:none; background:#e9ebef; }
#newsView .nwlive .nwlTx { flex:1; min-width:0; }
#newsView .nwlive .nwlivechip { display:inline-block; margin:0 0 5px; }
#newsView .nwlive p { font-family:inherit; font-size:16px; font-weight:750; line-height:1.32; color:#14181f; -webkit-line-clamp:3; }
#newsView .nwrow, #newsView .nwalert { background:#fff; border:0; border-bottom:1px solid #ececec; border-radius:0; padding:12px 0; margin:0; }
#newsView .nwrow img { border-radius:8px; }
/* ===== NEWS TOP — DARK BAR + TABS PILL (owner pick, 2026-11-16:
   "I prefer the both" — the top of the same mockup as the footer
   dock, blended into the flat white page: a black header band and
   the tabs in a dark pill above, the black dock below, and the
   white stories framed between them) ===== */
#newsView .nwbar { background:#0e0e11; margin:0 -16px; padding:14px 16px 12px; }
#newsView .nwname { color:#ffffff; }
#newsView .nwstart { color:#ffffff; }
#newsView .nwavatar { background:#232329; color:#ffffff; }
#newsView .nwtabs { background:#17171a; border:0; border-radius:16px; padding:10px 14px 4px; margin-top:12px; }
#newsView .nwtab { color:#9a9aa0; border-bottom:3px solid transparent; }
#newsView .nwtab.on { color:#ffffff; border-bottom-color:transparent; }
#newsView .nwtab.on::after { background:#d0122c; }
/* ===== NEWS FONTS — FOUR JOBS (owner pick, 2026-11-16: "divide
   them that way"): story headlines in Apple's own San Francisco
   (the phone's system font — the real Apple News face); the bars
   and tabs in a clean broadcast grotesque (Archivo — the BBC
   kind); section heads in a strong American news grotesque
   (Libre Franklin — the blog kind); alerts and official notices
   in the plain government face (Public Sans). ===== */
#newsView .nwrow h3, #newsView .nwlive p { font-family:-apple-system, BlinkMacSystemFont, 'SF Pro Display', 'Helvetica Neue', Arial, sans-serif; letter-spacing:-.02em; }
#newsView .nwbar, #newsView .nwtabs, .nwbar5 { font-family:'Archivo', 'Helvetica Neue', Arial, sans-serif; }
#newsView .nwsecthead h2 { font-family:'Libre Franklin', 'Archivo', Arial, sans-serif; letter-spacing:-.01em; }
#newsView .nwalert .tt, #newsView .nwalert .mm { font-family:'Public Sans', 'Helvetica Neue', Arial, sans-serif; }
/* ===== EMBED SCROLL — THE LOCK IS RETIRED (2026-11-17): this rule
   survives only as a guard. The pplock class is never SET anymore
   (newsGo only ever clears it; renderNewsHome and hideAllViews
   strip it too), because every design that locked the shell while
   a framed section was open froze on the owner's phone. Framed
   sections now stretch to their full reported height (the room's
   reporter is ITEM 57 in its pp-fixes.js) and scroll as part of
   the app's own page — the native scroll, flick and glide, same
   as the News feed. The :has() scoping stays so that even a stale
   class could only bite while a framed section is on screen. ===== */
html.pplock:has(#newsView:not(.hidden) #newsEmbed:not(.hidden)), body.pplock:has(#newsView:not(.hidden) #newsEmbed:not(.hidden)) { overflow:hidden !important; height:100%; }
/* ===== THE EXAMPLE'S SIZE — CENTERS ONE BY ONE
   (owner, 2026-11-16, Feeld screenshots: "The size of it and the
   way it is" — and over the centers shot: "I don't like this"):
   photos big but CONTAINED — inside the page margins, rounded
   corners, about square, never blown past the edges or stretched
   down the screen; the writing sits under the photo in the open,
   the name on its own line, nothing cut and nothing covered. ===== */
#ctList.deck { background:#ffffff; padding:12px 16px 88px; }
.ctdeck { height:min(94vw, 58dvh); }
.ctcenter { border-radius:24px; overflow:hidden; background:#e9ebef; }
.ctdeckstrip { flex-wrap:wrap; row-gap:2px; border-top:0; padding:12px 2px 0; }
.ctdeckstrip b { flex:1 1 100%; font-size:17px; white-space:normal; overflow:visible; }
/* ===== ONE BY ONE FEED (owner's video,
   2026-11-16: the photo changes in place on a tap, dots on its
   right edge; the filters sit on top in ONE divided bar) ===== */
.ctfblock { margin-bottom:30px; }
.ctfstage { position:relative; border-radius:24px; overflow:hidden; background:#e9ebef; height:min(94vw, 58dvh); cursor:pointer; }
.ctfstage img { width:100%; height:100%; object-fit:cover; display:block; transition:opacity .18s ease; }
.ctfstage.noph { display:flex; align-items:center; justify-content:center; background:#23395d; color:#fff; font-size:19px; font-weight:700; padding:20px; text-align:center; cursor:default; }
.ctfdots { position:absolute; right:10px; top:50%; transform:translateY(-50%); pointer-events:none; }
#ctList.deck .ctdetails { min-height:0; scroll-snap-align:none; padding:16px 2px 4px; }
/* NO PAGE ZOOM (owner, 2026-11-16, over a centers recording:
   "this can zoom or shift — I don't like it"): the page was a
   website page that could zoom — a double tap on a photo (the
   natural way to change photos) zoomed the page and everything
   shifted and repainted over itself. An app does not zoom:
   touch-action manipulation kills the double-tap zoom, and the
   viewport above refuses scaling. */
html, body { touch-action:manipulation; }
.nwpref{border-top:1px solid #e7e7ea;border-bottom:1px solid #e7e7ea;padding:16px 2px 14px;margin:6px 0;}
.nwprefQ{font-weight:700;font-size:16px;margin-bottom:10px;}
.nwprefOpt{display:block;width:100%;text-align:left;background:#f4f6f9;border:1px solid #dfe4ea;border-radius:12px;padding:12px 14px;font-size:15px;line-height:1.35;margin:0 0 8px;cursor:pointer;font-family:inherit;color:#111;}
.nwprefOr{text-align:center;color:#8a8f98;font-size:12px;margin:2px 0 8px;}
.nwprefNote{color:#8a8f98;font-size:12.5px;margin-top:2px;}
.fndelbtn{background:none;border:none;color:#c8102e;font-size:14px;padding:8px 0;cursor:pointer;font-family:inherit;}
.fndel{background:#c8102e;color:#fff;border:none;border-radius:8px;padding:8px 12px;cursor:pointer;font-family:inherit;font-weight:700;}
.nwptr{overflow:hidden;height:0;text-align:center;font-size:13px;color:#6e6e73;line-height:40px;}
/* FEED WEIGHT + HOME PILL (owner, 2026-11-16, over a centers
   recording: "The home is moving with it"): the One by one feed
   carries every center's FULL details under its photo, so the
   page is the heaviest in the app — while scrolling, the phone
   repaints late: writing doubles and the fixed Home pill gets
   dragged along with the page instead of staying at the bottom.
   (1) Off-screen feed blocks are not rendered at all
   (content-visibility) until they near the screen; (2) the pill
   rides on its own layer (will-change) so page repaints cannot
   drag it. The feed also loads 8 centers at a time, not 20. */
.ctfblock { content-visibility:auto; contain-intrinsic-size:auto 1000px; }
#navPills { will-change:transform; }
/* section heads: big plain black titles */
#newsView .nwsecthead { padding:16px 0 10px; }
#newsView .nwsecthead h2 { font-size:24px; font-weight:800; color:#141416; }
/* loading skeletons take the same card shape */
#newsView .nwskel { background:#fff; border:1px solid #e0d9c6; border-radius:16px; padding:14px 16px; margin:0 0 12px; }
#newsView #nwMore.loading { color:#8a8271; }
/* ME head inside News: one big white rounded panel */
#newsView .nwmehead { background:#fff; border:1px solid #e0d9c6; border-radius:16px; padding:14px 16px; margin:0 0 12px; }
#newsView .nwmehead .av { background:#141416; color:#fff; }
/* embed + story chrome: the way out reads black on cream now */
#newsView .nwstoryweb { color:#141416; }
/* footer: solid BLACK bar; inactive warm grey, current lit white;
   the active icon fills white and its inner detail lines turn
   black so they read as cut-outs on the white fill */
.nwbar5 { background:#141416; border-top:0; box-shadow:none; }
/* The bar grows by the phone's bottom safe area so its labels are never
   under the home indicator (owner's screenshot, 2026-11-16: RECEIPTS and
   QUESTIONS sat half under the white home bar). */
.nwbar5 { height:calc(66px + env(safe-area-inset-bottom, 0px)); padding-bottom:env(safe-area-inset-bottom, 0px); box-sizing:border-box; }
/* Footer as a FLAT bar fixed to the bottom edge (owner pick,
   2026-11-18, replacing the floating dock of 2026-11-16): full width,
   square corners, flush to the screen bottom — icons over labels
   inside it. The bar still grows by the phone's bottom safe area so
   its labels are never under the home indicator. */
.nwbar5 { width:100%; max-width:640px; height:calc(66px + env(safe-area-inset-bottom, 0px)); bottom:0; padding-bottom:env(safe-area-inset-bottom, 0px); border-radius:0; background:#0e0e11; overflow:hidden; }
.nwbnav { color:#8e8e93; }
/* The floating dock stands taller over the page than the old flush
   bar did — the News page needs more room at its foot so the last
   story can scroll fully clear of the dock (live check, 2026-11-16). */
#newsView { padding-bottom:128px; }
#eventsView, #eventPageView, #centersView { padding-bottom:124px; } /* 2026-11-17 sweep: the last content (event addresses, the Party safety note, center details) must clear the floating Home pill and the dock, which were covering it */
.nwbnav { color:#a79d89; }
.nwbnav.on { color:#ffffff; }
.nwbnav.on svg .lz { stroke:#141416; }
.nwbnav.on svg .lzf { fill:#141416; stroke:#141416; }
</style>

<style>
/* ===== APP UPGRADE — PARTY (2026-11-15): Partiful base, DICE date rule, Posh event page =====
   Owner's pick: Partiful is the base (black frame, poster-first cards,
   white date pill on the photo, big section heads); from DICE, yellow
   is only ever the date; from Posh, the event page carries ONE big
   white action pill. Party use stays ours: we add the events, the
   Interested button saves + earns the reminder, Party Buddy inside
   the event page, no ticket selling. CSS + two evCard string edits
   (the date pill, the .evwhen span) — no behaviour changes. */
#eventsView, #eventPageView { background:#060607; color:#f4f4f5; }
#eventsView .card, #eventPageView .card { background:transparent; }
#eventsView h2 { color:#ffffff; font-size:27px; font-weight:800; }
#eventsView .muted, #eventPageView .muted { color:#9d9da5; }
#eventsView .meta, #eventPageView .meta { color:#9d9da5; }
#eventsView a, #eventPageView a { color:#ffffff !important; }
.evwhen { color:#ffd60a; font-weight:700; }
#eventsView .evfacts, #eventPageView .evfacts { margin:9px 0 2px; }
#eventsView .evfrow, #eventPageView .evfrow { margin:3px 0; line-height:1.45; }
#eventsView .evtype, #eventPageView .evtype { color:#9d9da5; }
#eventsView .evplace, #eventPageView .evplace { color:#e8e8ea; }
#eventsView .evsrc, #eventPageView .evsrc { color:#9d9da5; font-size:12px; margin-top:5px; }
#eventsView button.ghost, #eventPageView button.ghost { background:#1d1d20; color:#f4f4f5; border:0; border-radius:999px; box-shadow:none; }
#eventsView .evtabs button { background:#1d1d20; color:#b9b9c0; border:0; border-bottom:0; border-radius:999px; padding:9px 18px; box-shadow:none; }
#eventsView .evtabs button.on { background:#ffffff; color:#000000; border:0; }
#eventsView input[type="text"], #eventsView select, #eventPageView input, #eventPageView textarea, #eventPageView select { background:#17171a; color:#ffffff; border:1px solid #2c2c30; border-radius:12px; }
#eventsView #ev_locBox button:not(.ghost) { background:#ffffff; color:#000000; border:0; border-radius:999px; font-weight:700; box-shadow:none; }
#eventsView .evsec { color:#ffffff; font-size:21px; font-weight:800; margin:22px 0 6px; }
#evList .ev, #evOrgView .ev { display:flex; flex-direction:column; position:relative; padding:0 0 24px; min-height:0; border:0; }
#evList .evph, #evOrgView .evph { order:-1; position:relative; left:auto; top:auto; width:100%; height:auto; aspect-ratio:4/3; border-radius:16px; overflow:hidden; margin:0 0 10px; }
#evList .evph img.flyer, #evOrgView .evph img.flyer { position:absolute; inset:0; width:100%; height:100%; max-height:none; margin:0; border-radius:0; object-fit:cover; }
#evList .evph .emo, #evOrgView .evph .emo { display:block; position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); font-size:44px; }
.evdatepill { position:absolute; top:10px; left:10px; z-index:3; background:#ffffff; color:#000000; font-size:12.5px; font-weight:800; padding:5px 11px; border-radius:999px; }
#evList .ev .ttl, #evOrgView .ev .ttl { color:#ffffff; font-size:18px; font-weight:800; line-height:1.25; }
#eventsView .badge, #eventPageView .badge { background:#1d1d20; color:#c9c9cf; border:0; box-shadow:none; }
#evList button.evint:not(.on), #eventPageView button.evint:not(.on) { background:#ffffff; color:#000000; border:0; border-radius:999px; font-weight:700; box-shadow:none; }
#evList button.evint, #eventPageView button.evint { border-radius:999px; }
#evTasteChips .chip { background:#1d1d20; color:#e8e8ea; border:0; border-radius:999px; padding:7px 12px; box-shadow:none; }
#evTasteChips .chip.boost { background:#ffffff; color:#000000; }
#evTasteChips .chip.mute { opacity:.45; }
#eventsView .evcatrow { background:#121214; border:1px solid #232327; border-radius:14px; padding:13px 14px; margin-bottom:8px; color:#ffffff; box-shadow:none; }
#eventsView .evcatrow.on { background:#ffffff; color:#000000; }
#eventsView .evcic { display:none; }
#eventsView .evcct { color:#9d9da5; }
#eventsView .evcatrow.on .evcct { color:#55555c; }
#eventPageView .evback { display:inline-block; background:#1d1d20; color:#ffffff; padding:8px 15px; border-radius:999px; margin-bottom:14px; }
#eventPageView .ev { display:flex; flex-direction:column; }
#eventPageView .evph { order:-1; position:relative; border-radius:18px; overflow:hidden; margin:0 0 14px; background:transparent; }
#eventPageView .evph img.flyer { width:100%; max-height:430px; object-fit:cover; border-radius:18px; margin:0; display:block; }
#eventPageView .evdatepill { display:none; }
#eventPageView .ttl { color:#ffffff; font-size:25px; font-weight:800; line-height:1.2; }
#eventPageView .ev .brow { display:flex; flex-direction:column; gap:10px; margin-top:14px; }
#eventPageView .ev .brow button { width:100%; padding:15px; font-size:16px; border-radius:999px; }
#eventPageView .buddywrap { border-top:0; background:#101012; border:1px solid #232327; border-radius:18px; padding:16px; margin-top:20px; }
#eventPageView .buddyhead { color:#ffffff; font-size:18px; }
#eventPageView .buddysub { color:#9d9da5; }
#eventPageView .bmatch { background:#17171a; border:1px solid #2c2c30; border-radius:14px; color:#f4f4f5; }
#eventPageView .buddywrap button:not(.ghost) { background:#ffffff; color:#000000; border:0; border-radius:999px; font-weight:700; box-shadow:none; }
</style>

<style>
/* ===== PARTY FIX 2 (2026-11-15, from the live test) =====
   The first walk found: category + refine names dark-on-dark (their
   own colour rules beat the view's), the saved-Interested green and
   the buddy button wrongly took the white pill (both buttons carry
   .evint — told apart by position in .brow), the distance coloured
   gold by an old .dist rule, plain card text inheriting the card's
   dark navy, the photo-less event page showing an empty hero gap,
   and the buddy form's white card swallowing its white buttons. */
#eventsView .card, #eventPageView .card { color:#e9e9ec; }
#eventsView .evcnm { color:#f4f4f5; }
#eventsView .evcatrow.on .evcnm { color:#000000; }
#eventsView .dist, #eventPageView .dist { color:#9d9da5; }
#eventsView button.evint.on, #eventPageView button.evint.on { background:#26262b; color:#ffffff; }
#evList .brow button:last-child, #eventPageView .brow button:last-child { background:#1d1d20; color:#f4f4f5; }
#eventPageView .evph:not(:has(img)) { display:none; }
#eventPageView .bform button:not(.ghost) { background:#111111; color:#ffffff; }
</style>
</head>
<body>
<style>
#ppSplash{position:fixed;inset:0;z-index:9999;background:#1A2842;display:flex;align-items:center;justify-content:center;overflow:hidden;animation:ppSplashOut .45s ease 1.95s forwards}
#ppSplash.hidden{display:none !important}
#ppSplash .ppGlow{position:absolute;width:150vmax;height:150vmax;left:50%;top:50%;background:radial-gradient(circle at 30% 35%,rgba(143,193,255,.20),rgba(143,193,255,0) 55%),radial-gradient(circle at 72% 68%,rgba(217,35,35,.15),rgba(217,35,35,0) 52%);animation:ppGlowMove 2.4s ease forwards}
#ppSplash .ppWord{position:relative;display:flex;align-items:baseline;font-family:Archivo,Arial,Helvetica,sans-serif;font-weight:800;font-size:clamp(27px,9vw,46px);letter-spacing:.5px;color:#ffffff;white-space:nowrap}
#ppSplash .ppP{opacity:0;animation:ppPin .65s cubic-bezier(.2,.7,.3,1) .05s forwards}
#ppSplash .ppC{display:inline-flex;margin-left:.28em;color:#ff4d5e}
#ppSplash .ppC span{opacity:0;display:inline-block;transform:translateY(14px);animation:ppCin .34s ease forwards}
#ppSplash .ppC span:nth-child(1){animation-delay:.78s}
#ppSplash .ppC span:nth-child(2){animation-delay:.85s}
#ppSplash .ppC span:nth-child(3){animation-delay:.92s}
#ppSplash .ppC span:nth-child(4){animation-delay:.99s}
#ppSplash .ppC span:nth-child(5){animation-delay:1.06s}
#ppSplash .ppC span:nth-child(6){animation-delay:1.13s}
#ppSplash .ppC span:nth-child(7){animation-delay:1.20s}
#ppSplash .ppC span:nth-child(8){animation-delay:1.27s}
#ppSplash .ppC span:nth-child(9){animation-delay:1.34s}
@keyframes ppPin{from{opacity:0;transform:scale(.9)}to{opacity:1;transform:scale(1)}}
@keyframes ppCin{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:translateY(0)}}
@keyframes ppGlowMove{from{transform:translate(-54%,-50%) scale(1)}to{transform:translate(-46%,-50%) scale(1.08)}}
@keyframes ppSplashOut{to{opacity:0;visibility:hidden;pointer-events:none}}
@media (prefers-reduced-motion:reduce){#ppSplash{animation-delay:.1s;animation-duration:.2s}#ppSplash .ppP,#ppSplash .ppC span{animation-delay:.01s;animation-duration:.05s}}
</style>
<div id="ppSplash" aria-hidden="true"><div class="ppGlow"></div><div class="ppWord"><span class="ppP">Profilo</span><span class="ppC"><span>C</span><span>o</span><span>m</span><span>m</span><span>u</span><span>n</span><span>i</span><span>t</span><span>y</span></span></div></div>
<div id="shareGate" class="hidden">
  <div class="gateCard">
    <h2>Share today's trending news</h2>
    <div style="font-size:14.5px;color:#dbe5f5;">Share this story once — to WhatsApp or any social — and the app opens for you for the whole day. Tomorrow, share the new trending story.</div>
    <div class="gateTrend" id="gateTrendTitle"></div>
    <div style="font-size:13px;color:#9fb2d0;margin-bottom:12px;">Your share will carry the story link and this line: <i>I am using ProfiloPolitics America to get new informations and see parties this app is so rich.</i></div>
    <div style="margin:0 0 12px;"><button class="ghost" id="gateNext" onclick="gateNextStory()">Next story &#8594;</button></div>
    <div class="sharegrid" id="gateGrid"></div>
    <div class="gateMsg" id="gateMsg"></div>
    <div style="margin-top:14px;"><a href="#" onclick="logout();return false;" style="color:#9fb2d0;font-size:13px;">Log out</a></div>
  </div>
</div>
<script>
(function(){var s=document.getElementById('ppSplash');if(!s){return;}var done=false;function kill(){if(done){return;}done=true;s.classList.add('hidden');}s.addEventListener('click',function(){if(done){return;}s.style.transition='opacity .25s ease';s.style.opacity='0';setTimeout(kill,270);});setTimeout(kill,2700);})();
</script>
<div class="wrap">
  <div class="pphead" id="ppHead"><div class="ppstrip"><span class="nm">PROFILOPOLITICS</span></div>
</div>

  <!-- AUTH -->
  <div id="authView">
    <div class="tabs">
      <button id="tabLogin" class="on" onclick="showAuth('login')">Log in</button>
      <button id="tabJoin" onclick="showAuth('join')">Join</button>
    </div>
    <div class="card" id="loginCard">
      <h2>Log in</h2>
      <input type="email" id="li_email" placeholder="Your email">
      <input type="password" id="li_pin" placeholder="4-digit PIN" inputmode="numeric" maxlength="4">
      <div class="muted" style="margin-bottom:8px;">Already registered on profilopolitics.com? Use that email — first login, the PIN you enter becomes your PIN.</div>
      <button onclick="doLogin()">Log in</button>
      <div style="margin-top:8px;"><a href="#" onclick="showReset();return false;" style="color:#8fc1ff;">Forgot your PIN?</a></div>
      <div class="msg" id="li_msg"></div>
    </div>
    <div class="card hidden" id="resetCard">
      <h2>Reset your PIN</h2>
      <div id="rs_step1">
        <input type="email" id="rs_email" placeholder="Your account email">
        <div class="muted" style="margin-bottom:8px;">We'll email you a 6-digit code. Enter it here within 15 minutes and choose a new PIN.</div>
        <button onclick="doResetRequest()">Email me a code</button>
      </div>
      <div id="rs_step2" class="hidden">
        <input type="text" id="rs_code" placeholder="6-digit code from the email" inputmode="numeric" maxlength="6">
        <input type="password" id="rs_pin" placeholder="Choose a new 4-digit PIN" inputmode="numeric" maxlength="4">
        <button onclick="doResetConfirm()">Set my new PIN</button>
      </div>
      <div class="msg" id="rs_msg"></div>
      <div style="margin-top:8px;"><a href="#" onclick="showAuth('login');return false;" style="color:#8fc1ff;">Back to log in</a></div>
    </div>
    <div class="card hidden" id="joinCard">
      <h2>Join Member News</h2>
      <div id="jo_step1">
      <input type="text" id="jo_name" placeholder="Your name">
      <input type="email" id="jo_email" placeholder="Your email">
      <div style="display:flex;gap:8px;">
        <select id="jo_cc" style="width:118px;flex:none;">
          <option value="1" selected>+1</option>
          <option value="234">+234</option>
          <option value="44">+44</option>
          <option value="61">+61</option>
          <option value="233">+233</option>
          <option value="254">+254</option>
          <option value="27">+27</option>
          <option value="91">+91</option>
          <option value="353">+353</option>
          <option value="971">+971</option>
          <option value="33">+33</option>
          <option value="49">+49</option>
        </select>
        <input type="tel" id="jo_phone" placeholder="Your phone number" inputmode="tel" style="flex:1;">
      </div>
      <input type="password" id="jo_pin" placeholder="Choose a 4-digit PIN" inputmode="numeric" maxlength="4">
      <div class="muted" style="margin-bottom:8px;">Your email and your phone number can each only be used once. We email you a code to confirm the email is yours — nobody joins without it.</div>
      <button onclick="doJoin()">Join</button>
      </div>
      <div id="jo_step2" class="hidden">
      <div class="muted" style="margin-bottom:8px;">We emailed you a 6-digit code. Enter it here to finish joining.</div>
      <input type="text" id="jo_code" placeholder="6-digit code from the email" inputmode="numeric" maxlength="6">
      <button onclick="doJoinConfirm()">Confirm — finish joining</button>
      <div style="margin-top:8px;"><a href="#" onclick="joBack();return false;" style="color:#8fc1ff;">Back</a> &nbsp;·&nbsp; <a href="#" onclick="doJoin();return false;" style="color:#8fc1ff;">Send the code again</a></div>
      </div>
      <div class="msg" id="jo_msg"></div>
    </div>
  </div>

  <!-- HOME -->
  <div id="homeView" class="hidden">
    <div style="margin:2px 0 6px;"><button type="button" class="nwback" onclick="ppBack()">‹ Back</button></div>
    <div class="secbtns">
      <button type="button" class="secbtn c1" onclick="secGoNews()">
        <span class="ic">&#128240;</span>
        <span class="tx"><span class="t">News</span>
        <span class="s" id="secNewsSub"></span></span>
        <span class="chev">&#8250;</span>
      </button>
      <button type="button" class="secbtn c3" id="secBtnEvents" onclick="secGoEvents()">
        <span class="ic">&#128205;</span>
        <span class="tx"><span class="t">Event / party near you</span>
        <span class="s" id="secEventSub">See events closest to you.</span></span>
        <span class="chev">&#8250;</span>
      </button>
      <button type="button" class="secbtn c2" id="secBtnCenters" onclick="showCenters(false)">
        <span class="ic">&#127963;&#65038;</span>
        <span class="tx"><span class="t">Book event center</span>
        <span class="s">See event centers close to you — every listing is checked complete before it goes live.</span></span>
        <span class="chev">&#8250;</span>
      </button>
      <button type="button" class="secbtn c4" onclick="secGoAmendment()">
        <span class="ic">&#9878;&#65038;</span>
        <span class="tx"><span class="t">2nd amendment</span>
        <span class="s">Cases we are following — updated as new information comes.</span></span>
        <span class="chev">&#8250;</span>
      </button>
    </div>
    <div id="randomBanner" class="banner hidden">Your credit is finished. You still <b>get all your news</b> — but opening your topics is paused. <b>Share your news</b> to earn credit and open them again. Highly viewed (Random) stories stay open.</div>

    <!-- Earn-credit card hidden on the owner's urgent order (2026-12-23,
         while Apple reviews the resubmission): credit is suspended until
         his word, and the store listing says nothing is sold. The card
         and its share grid stay in the file, only display is off. -->
    <div class="card" id="shareCard" style="display:none;">
      <h2>Share all your news — earn credit</h2>
      <div class="muted" style="margin-bottom:10px;">One share sends all your news out at once. Share to 1 platform = <b>+1 day</b>. Share to <b>all 6 platforms</b> today = <b>+7 days — a full week</b>. Credit is for sharing — views don't matter. Bank max: 7 days.</div>
      <div class="sharegrid" id="shareGrid"></div>
      <div class="msg" id="share_msg"></div>
    </div>

    <!-- WhatsApp Status picture (owner's order, 2026-11-15): the WhatsApp
         share is a designed picture the member posts on their Status,
         in the app advert's form — not the text bundle. -->
    <div id="waPicView" class="hidden" style="position:fixed;inset:0;background:rgba(0,0,0,.72);z-index:999;overflow:auto;padding:18px 14px;">
      <div class="card" style="max-width:430px;margin:0 auto;">
        <div class="row" style="justify-content:space-between;align-items:center;">
          <h2 style="margin:0;">WhatsApp — post the picture</h2>
          <button class="ghost" onclick="waStatusClose()">&#8249; Back</button>
        </div>
        <div class="muted" style="margin:8px 0;">WhatsApp takes a picture now. Post this one on your <b>Status</b> — everybody who has your number will see it.</div>
        <img src="wa-status-ad.png" alt="Profilo Community" style="width:100%;border-radius:12px;display:block;">
        <button id="waShareBtn" style="width:100%;margin-top:12px;" onclick="waStatusSend()">Share the picture</button>
        <div style="margin-top:10px;"><a href="wa-status-ad.png" download="profilo-community.png">Save the picture instead</a></div>
        <div class="msg" id="wa_msg"></div>
        <div class="muted">If Share does not offer WhatsApp Status: save the picture, open WhatsApp, go to Status, tap +, and pick it.</div>
      </div>
    </div>

    <div class="tabs navrow">
      <button class="on" id="navFeed" onclick="showHome('feed')">My News</button>
      <button id="navEvents" onclick="showHome('events')">Events</button>
      <button id="navCenters" onclick="showCenters(false)">Centers</button>
      <button id="navMarks" onclick="showHome('marks')">My Marks</button>
      <button class="ghost" onclick="logout()">Log out</button>
    </div>

    <div id="feedView">
      <div class="card hidden" id="lockPanel">
        <h2>🔒 Share to access</h2>
        <div style="font-size:14px;margin-bottom:10px;">Your credit is finished, so your topics are paused. The news is still here — you can see every story. To <b>open</b> your topics again, <b>share</b> your news (sharing earns credit, and access opens as soon as credit lands). Highly viewed stories stay open.</div>
        <div class="row">
          <button onclick="lockShare()">Share to access</button>
          
          <button class="ghost" onclick="closeLock()">Close</button>
        </div>
        <div class="msg" id="lock_msg"></div>
      </div>
      <div class="card" id="newsCard"><h2>News</h2>
        <div class="chips" id="newsChips"></div>
        <div id="newsList"></div>
      </div>
      <div class="card" id="mineCard"><h2>Your News</h2><div id="mineList"></div></div>
      <div class="card" id="caseCard"><h2>2nd Amendment Cases</h2><div id="caseList"></div></div>
    </div>

    <div id="marksView" class="hidden">
      <div class="card">
        <h2>Choose the news you want</h2>
        <div class="muted" style="margin-bottom:6px;">Tick your topics. The app also auto-marks from what you read — you can adjust here any time.</div>
        <div id="topicList"></div>
        <label class="chk"><input type="checkbox" id="mk_casesNew"> 2nd Amendment — new cases</label>
        <label class="chk"><input type="checkbox" id="mk_caseUpdates"> 2nd Amendment — case updates</label>
        <label class="chk"><input type="checkbox" id="mk_random" checked> Random — only highly viewed stories</label>
        <button onclick="saveMarks()">Save my marks</button>
        <div class="msg" id="mk_msg"></div>
      </div>
    </div>

  </div>

  <!-- START — the app's hub (app redesign phase 1, 2026-11-07). Only the
       member's ACTIVATED functions appear as doors; if he has activated
       nothing yet, all three doors show ACTIVATE (his registration moment).
       Everything not activated waits in his profile — nowhere else. -->
  <div id="startView" class="hidden">
    <div class="card">
      <div id="doorList"></div>
      <div id="startArea" class="hidden"></div>
      <div class="msg" id="start_msg"></div>
      <div class="row">
        <button class="ghost" onclick="showProfile()">My profile</button>
        <button class="ghost" onclick="showContact()">Contact us</button>
        <button class="ghost" onclick="logout()">Log out</button>
      </div>
    </div>
  </div>

  <!-- CONTACT US (added 2026-11-26 for the Google Play News and Magazines
       policy: a news app must carry a dedicated, easy-to-find page that
       clearly shows its contact information). Reachable from Start,
       from My profile, and from News > ME. -->
  <div id="contactView" class="hidden">
    <div class="card">
      <div class="row" style="justify-content:space-between;align-items:center;">
        <h2 style="margin:0;">Contact us</h2>
        <button class="ghost" onclick="goHome()">← Start</button>
      </div>
      <p style="margin-top:12px;">Profilo Community is published by <b>ProfiloPolitics</b>, an independent U.S. news company. Our mailing address is 244 5th Ave, New York, NY 10001, United States. The news in this app comes from our own website, profilopolitics.com. <!-- PP-MAILING-ADDRESS --></p>
      <div class="profh">Email us</div>
      <p>News tips, questions about the app, or anything about your account — write to us any time:</p>
      <p style="font-size:17px;"><a href="mailto:profilopolitics@gmail.com">profilopolitics@gmail.com</a></p>
      <div class="profh">Our website</div>
      <p><a href="https://profilopolitics.com" target="_blank" rel="noopener">profilopolitics.com</a> — the same contact information is on the Contact page of our website.</p>
      <div class="profh">Who publishes the news</div>
      <p>Every story in this app is published by ProfiloPolitics Editorial on profilopolitics.com. Stories are updated through the day, every day.</p>
    </div>
  </div>

  <!-- PROFILE — your functions + the waiting list (phase 1, 2026-11-07) -->
  <div id="profileView" class="hidden">
    <div class="card">
      <div class="row" style="justify-content:space-between;align-items:center;">
        <h2 style="margin:0;">Profile</h2>
        <button class="ghost" onclick="goHome()">← Start</button>
      </div>
      <div id="profBody" style="margin-top:8px;"></div>
      <div id="profArea" class="hidden"></div>
      <div class="msg" id="prof_msg"></div>
    </div>
  </div>

  <!-- NEWS SHELL (app redesign phase 2, 2026-11-07): News in the approved
       design — app bar, topic tabs, LIVE strip, Trending, story rows, and
       its own bottom bar (NEWS · 2ND AMDT · RECEIPTS · QUESTIONS · ME).
       The 2nd Amendment, Receipts and Questions open as full screens
       INSIDE this shell (embedded live sections); ME is the member's
       news area: his alerts (driven by his ticks) + My ticks. -->
  <div id="newsView" class="hidden">
    <!-- NEWS TOP CLEANUP (2026-11-07): the old standalone "‹ Start" line
         is gone — the same button (class nwstart, onclick goHome) now
         sits as a compact ‹ at the left of the app bar row itself. -->
    <div class="nwbar">
      <button type="button" class="nwstart" onclick="goHome()" aria-label="Back to Start">‹</button>
      <div class="nwavatar">P</div>
      <div class="nwname">Profilo<span>Politics</span></div>
      <button type="button" class="nwicon" onclick="newsSearchToggle()" aria-label="Search the news">
        <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.2"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.8-3.8"/></svg>
      </button>
    </div>
    <div class="nwsearch hidden" id="nwSearchRow"><input type="text" id="nwSearch" placeholder="Search the news" oninput="renderNewsHome()"></div>

    <div id="newsMain">
      <div id="nwPtr" class="nwptr hidden"></div>
      <div class="nwtabs" id="nwTabs"></div>
      <div id="nwLive"></div>
      <div id="nwList"><div class="nwskel" aria-hidden="true"><div class="ph shimmer"></div><div class="tx"><div class="ln shimmer" style="width:94%"></div><div class="ln shimmer" style="width:76%"></div><div class="ln shimmer" style="width:42%"></div></div></div><div class="nwskel" aria-hidden="true"><div class="ph shimmer"></div><div class="tx"><div class="ln shimmer" style="width:88%"></div><div class="ln shimmer" style="width:64%"></div><div class="ln shimmer" style="width:48%"></div></div></div><div class="nwskel" aria-hidden="true"><div class="ph shimmer"></div><div class="tx"><div class="ln shimmer" style="width:91%"></div><div class="ln shimmer" style="width:71%"></div><div class="ln shimmer" style="width:40%"></div></div></div></div>
      <div id="nwGroups"></div>
    </div>

    <div id="newsEmbed" class="hidden">
      <div class="nwembedhead">
        <button type="button" class="nwback" onclick="newsGo('news')">‹ News</button>
        <span class="t" id="nwEmbedTitle"></span>
      </div>
      <iframe id="nwFrame" title="ProfiloPolitics section" loading="lazy"></iframe>
    </div>

    <div id="newsMe" class="hidden">
      <div class="nwmehead">
        <div class="av" id="nwMeInit">P</div>
        <div><b id="nwMeName"></b><span id="nwMeMail"></span></div>
      </div>
      <div class="profh">My alerts</div>
      <div class="muted" style="font-size:13px;">The stories that came to your phone — breaking news, and the topics you marked for more push.</div>
      <div id="nwAlerts"></div>
      <div class="profh">What we understand you want</div>
      <div class="nwuband"><div id="nwUnderstand" style="font-size:15px;line-height:1.55;color:#14181f;"></div>
      <div id="nwUnderstandAct"></div></div>
      <div class="profh" id="nwSavedEvH" style="display:none;">Your saved events</div>
      <div id="nwSavedEv"></div>
      <div class="profh">My news</div>
      <div class="nwmenulist">
        <div class="fnrow" onclick="showTicks('edit')"><span class="fnn">My ticks<span class="fnsub">The questions you ticked — change them any time</span></span><span class="fnopen">Change ›</span></div>
        <div class="fnrow" onclick="showPushTopics()"><span class="fnn">More push<span class="fnsub">Breaking already comes to you — mark topics to get their everyday news too</span></span><span class="fnopen">Open ›</span></div>
        <div class="fnrow" onclick="openLegacyNews()"><span class="fnn">Share your news<span class="fnsub">Share your news, open your topics, see your marks</span></span><span class="fnopen">Open ›</span></div>
        <div class="fnrow" onclick="showProfile()"><span class="fnn">My profile<span class="fnsub">Your functions and the ones waiting</span></span><span class="fnopen">Open ›</span></div>
        <div class="fnrow" onclick="showContact()"><span class="fnn">Contact us<span class="fnsub">Email ProfiloPolitics — news tips, app questions, your account</span></span><span class="fnopen">Open ›</span></div>
        <div class="fnrow" onclick="goHome()"><span class="fnn">Back to Start<span class="fnsub">Your doors</span></span><span class="fnopen">Open ›</span></div>
      </div>
      <div class="profh">Share my news</div>
      <div class="muted" style="font-size:13px;">Share your news from here — sharing earns you credit.</div>
      <div class="nwshare" id="nwShareGrid"></div>
      <div id="nwShareMsg" style="color:#9a9aa0;font-size:12.5px;margin-top:6px;"></div>
      <div class="profh">We ask</div>
      <div class="nwalert"><span class="tt" id="nwFbQ"></span>
        <textarea id="nwFbBody" rows="3" placeholder="Your answer…" style="width:100%;margin-top:8px;border:1px solid #e0d9c6;border-radius:12px;padding:10px;font:inherit;background:#fff;"></textarea>
        <div style="margin-top:8px;"><button type="button" onclick="nwSendFeedback()" style="background:#141416;color:#fff;border:none;border-radius:12px;padding:10px 16px;font-weight:700;">Send feedback</button></div>
        <div class="mm" id="nwFbMsg">We read every answer.</div>
      </div>
      <div class="profh">My account</div>
      <div id="nwAccInfo"></div>
      <div class="nwalert"><span class="tt">My PIN</span>
        <div class="mm">Your PIN is how you sign in — change it any time.</div>
        <div style="margin-top:8px;"><button type="button" onclick="nwPinToggle()" style="background:#fff;color:#141416;border:1px solid #e0d9c6;border-radius:12px;padding:9px 15px;font-weight:700;">Change my PIN</button></div>
        <div id="nwPinForm" class="hidden" style="margin-top:10px;">
          <div style="font-size:13px;color:#5a5f6a;margin-bottom:8px;">To keep your account yours, the change is verified: type the phone number on your account, get a code by email, then set the new PIN.</div>
          <input id="nwPinPhone" type="tel" autocomplete="tel" placeholder="Phone number on your account" style="width:100%;border:1px solid #e0d9c6;border-radius:12px;padding:10px;font:inherit;background:#fff;margin-bottom:8px;">
          <div style="margin-bottom:8px;"><button type="button" onclick="nwPinSend()" style="background:#fff;color:#141416;border:1px solid #141416;border-radius:12px;padding:9px 15px;font-weight:700;">Send code to my email</button></div>
          <input id="nwPinCode" type="password" inputmode="numeric" maxlength="6" placeholder="6-digit code from your email" style="width:100%;border:1px solid #e0d9c6;border-radius:12px;padding:10px;font:inherit;background:#fff;margin-bottom:8px;">
          <input id="nwPin1" type="password" inputmode="numeric" maxlength="4" placeholder="New 4-digit PIN" style="width:100%;border:1px solid #e0d9c6;border-radius:12px;padding:10px;font:inherit;background:#fff;margin-bottom:8px;">
          <input id="nwPin2" type="password" inputmode="numeric" maxlength="4" placeholder="Type the new PIN again" style="width:100%;border:1px solid #e0d9c6;border-radius:12px;padding:10px;font:inherit;background:#fff;">
          <div style="margin-top:8px;"><button type="button" onclick="nwPinSave()" style="background:#141416;color:#fff;border:none;border-radius:12px;padding:10px 16px;font-weight:700;">Save new PIN</button></div>
        </div>
        <div class="mm" id="nwPinMsg"></div>
      </div>
      <div id="nwDelAcc">
        <div class="fnrow" onclick="nwDelAsk()"><span class="fnn" style="color:#c8102e;">Delete my account<span class="fnsub">Everything goes — this cannot be undone</span></span><span class="fnopen">›</span></div>
      </div>      <div class="profh">You could also get</div>
      <div id="nwAddMore"></div>

    </div>

    <!-- STORY VIEW (2026-11-07): the website's own article page, framed
         inside the News shell — see nwOpenStory. The News bar stays
         fixed under it; Back returns to the feed/ME at the same scroll
         position. Nothing on this screen moves the reader to the
         website (the user's ruling, 2026-11-17). -->
    <div id="newsStory" class="hidden">
      <div class="nwembedhead nwstoryhead">
        <button type="button" class="nwback" onclick="newsStoryBack()">‹ Back</button>
        <span class="t" id="nwStoryTitle"></span>
      </div>
      <div id="nwStoryLoad" class="hidden" style="padding:14px 16px;color:#6e6e73;font-size:14px;">Opening the story…</div>
      <iframe id="nwStoryFrame" title="ProfiloPolitics story"></iframe>
    </div>
  </div>

  <!-- TICK QUESTIONS (phase 2): shown before the feed the FIRST time a
       member opens News, and again from News → ME → My ticks. Words are
       the approved design's own (screen 2). -->
  <div id="ticksView" class="hidden">
    <button type="button" class="tkback" onclick="ticksBack()">‹ Back</button>
    <h1 class="tkh1">Opening News for the first time</h1>
    <p class="tksub">Tick the questions you say yes to. Your ticks shape the news that leads your feed. Breaking news reaches your phone on its own — when something just happens, you get it whether you ticked anything or not.</p>
    <div id="tkList"></div>
    <div class="tknote">What you tick leads your feed. What you leave unticked simply waits in the feed. You can change your ticks any time. For more than breaking news on your phone, mark topics under More push in your profile.</div>
    <div class="msg" id="tk_msg"></div>
  </div>

<!-- MORE PUSH (owner's rule, 2026-11-21): the member's own
       extra-push marks, set here in the profile — never at sign-up.
       Breaking news pushes to everyone by default; a marked topic
       adds its everyday news on top. -->
  <div id="pushView" class="hidden" style="padding-bottom:110px;">
    <button type="button" class="tkback" onclick="pushBack()">‹ Back</button>
    <h1 class="tkh1">More push</h1>
    <p class="tksub">Breaking news already comes to your phone — when something just happens, or something is too important to miss, you get it. Mark a topic here and its everyday news will come to your phone too.</p>
    <div id="pushList"></div>
    <div class="tknote">Nothing marked, nothing extra — only breaking. These marks are your own choice, separate from the ticks you made when you joined.</div>
    <div class="msg" id="push_msg"></div>
  </div>

  <div id="fnGateView" class="hidden">
    <div class="fng-card">
      <h2 id="fngTitle">Your credit is finished</h2>
      <p class="fng-desc" id="fngDesc">This function takes 1 credit a day, and your credit is finished. Share your news to earn credit — one share to a platform earns a day. The news is always free.</p>
      <div class="sharegrid" id="fngShareGrid"></div>
      <div class="msg" id="fng_msg"></div>
      
      <button class="ghost" onclick="ppFnGateRefresh()">I have shared — refresh</button>
      <button class="ghost" onclick="openNews()">Read the news — it's free</button>
      <button class="ghost" onclick="goHome()">Back to the doors</button>
    </div>
  </div>
  <div id="eventsView" class="hidden">
    <div class="card">
      <div class="row" id="evHeadRow" style="justify-content:space-between;align-items:center;">
        <h2 style="margin:0;">Events near you</h2>
        <button class="ghost" onclick="goHome()">← Back</button>
      </div>
      <div class="muted" style="margin-bottom:8px;">We bring you where to go and have fun — house parties, concerts, artist appearances and community events across Canada and the USA, closest to you first.</div>
      <div id="ev_tasteHint" class="muted" style="margin-bottom:8px;">👉 Tap the events you like — this page learns what you want and brings it to you first.</div>
      <div class="evtabs">
        <button type="button" id="evTabExplore" class="on" onclick="evShowTab('explore')">Explore</button>
        <button type="button" id="evTabCat" onclick="evShowTab('categories')">Categories</button>
      </div>
      <div id="ev_locBox">
        <div class="row">
          <button onclick="evUseLocation()">📍 Use my location</button>
        </div>
        <div class="muted" style="margin:8px 0 4px;">…or type your city or ZIP/postal code:</div>
        <input type="text" id="ev_place" placeholder="e.g. New York, or 10001">
        <button class="ghost" onclick="evSetPlace()">Set my location</button>
        <div class="msg" id="ev_locMsg"></div>
      </div>
      <div id="ev_locSet" class="hidden">
        <div class="meta" style="margin-bottom:8px;">📍 <span id="ev_locLabel"></span> &nbsp;·&nbsp; <a href="#" style="color:#8fc1ff;" onclick="evClearLocation();return false;">Change</a></div>
        <label class="meta" for="ev_radius">Show events within</label>
        <select id="ev_radius" onchange="evRender()">
          <option value="10">10 miles</option>
          <option value="25">25 miles</option>
          <option value="50" selected>50 miles</option>
          <option value="100">100 miles</option>
          <option value="all">All events</option>
        </select>
      </div>
      <div id="evCatPane" class="hidden">
        <div id="evCatList"></div>
        <div class="evsec" style="margin-top:16px;">Refine</div>
        <div class="evrefine"><span class="evcic">💲</span><span class="evcnm">Price</span><select id="ev_priceSel" onchange="evSetFilter('price', this.value)"></select></div>
        <div class="evrefine"><span class="evcic">🕐</span><span class="evcnm">When</span><select id="ev_whenSel" onchange="evSetFilter('when', this.value)"></select></div>
        <div class="evrefine"><span class="evcic">🏙️</span><span class="evcnm">City</span><select id="ev_city" onchange="evSetFilter('city', this.value)"></select></div>
        <div class="evrefine"><span class="evcic">📍</span><span class="evcnm">Distance</span><select id="ev_radius2" onchange="evRadius2(this.value)"></select></div>
        <div class="muted" style="margin-top:10px;">Tap a kind above and you see only that kind, in the photo grid.</div>
      </div>
      <div id="evExplorePane">
        <div class="meta" id="evFilterCount" style="margin-bottom:8px;"></div>
        <div id="evTasteBox" class="hidden" style="margin-bottom:4px;">
          <div class="meta" style="margin-bottom:5px;">Your event taste — the page learns from what you open. Tap a chip to boost it ★, tap again to mute it, once more to clear it.</div>
          <div id="evTasteChips"></div>
        </div>
        <div id="evOrgView" class="hidden"></div>
        <div id="evList"><div class="muted">Loading events…</div></div>
        <div id="evPastWrap"></div>
      </div>
    </div>

  </div>

  <!-- EVENT CENTERS -->
  <div id="eventPageView" class="hidden">
    <div class="card">
      <span class="evback" onclick="evCloseDetail()">‹ All events</span>
      <div id="evPageBody"></div>
    </div>
  </div>

  <div id="centersView" class="hidden">
    <div class="card" id="ctHeadCard">
      <div class="row" style="justify-content:space-between;align-items:center;">
        <h2 style="margin:0;">🏛️ Event Centers near you</h2>
        <button class="ghost" onclick="ctBack()">← Back</button>
      </div>
      <div class="muted" style="margin:8px 0;">No more going from place to place to find a hall. See every event center around you, and connect with them right here.</div>
      <div id="ct_locBox">
        <div class="muted" style="margin-bottom:4px;">Your postal / ZIP code — given once, it puts the closest centers first:</div>
        <input type="text" id="ct_postal" placeholder="e.g. 10001">
        <button onclick="ctSetPostal()">Set my postal code</button>
        <div class="msg" id="ct_locMsg"></div>
      </div>
      <div id="ct_locSet" class="hidden">
        <div class="meta" style="margin-bottom:8px;">📍 Showing closest to <b id="ct_locLabel"></b> first &nbsp;·&nbsp; <a href="#" style="color:#8fc1ff;" onclick="ctClearPostal();return false;">Change</a></div>
      </div>
    </div>
    <div id="ctCats"></div>
    <div id="ctMode"><button type="button" id="ctModeGrid" onclick="ctSetMode('grid')">Grid</button><button type="button" id="ctModeOne" onclick="ctSetMode('one')">One by one</button></div>
    <div class="card" id="ctListCard">
      <div id="ctList"><div class="muted">Loading centers…</div></div>
    </div>
    <div class="card hidden" id="ctDetailCard">
      <div id="ctDetail"></div>
    </div>
  </div>

  <div id="centerFormView" class="hidden"></div>

  <!-- MANAGER -->
  <div id="verifyView" class="hidden">
    <div class="card">
      <div class="row" style="justify-content:space-between;align-items:center;">
        <h2 style="margin:0;">Verify yourself — once only</h2>
        <button class="ghost" onclick="ppBack()">‹ Back</button>
      </div>
      <p class="muted">To post on Profilo Community we check who you are — one time only. Send a photo of your official ID or passport and a selfie of your face. We confirm the official number on it, and that the name and the face match. When your green tick is on, your post goes live, and everything you post after goes in straight away.</p>
      <div class="msg" id="vf_status"></div>
      <label class="fld">Photo of your ID (passport, driver's licence or ID card)
        <input type="file" id="vf_idFile" accept="image/*">
      </label>
      <button class="ghost" onclick="vfUpload('id')">Upload ID photo</button>
      <div class="msg" id="vf_idMsg"></div>
      <label class="fld">Selfie — your face
        <input type="file" id="vf_selfieFile" accept="image/*">
      </label>
      <button class="ghost" onclick="vfUpload('selfie')">Upload selfie</button>
      <div class="msg" id="vf_selfieMsg"></div>
      <button onclick="vfSubmit()">Send for checking</button>
      <span id="vf_manualWrap" class="hidden"><button class="ghost" onclick="vfManual()">Request manual review</button></span>
      <button class="ghost" onclick="goHome()">Later</button>
      <div class="msg" id="vf_msg"></div>
    </div>
  </div>
  <div id="managerView" class="hidden">
    <div class="card">
      <h2>Manager</h2>
      <input type="password" id="mg_pin" placeholder="Manager PIN" inputmode="numeric">
      <button onclick="mgrLoad()">Open manager</button>
      <button class="ghost" onclick="backAuth()">Back</button>
      <div class="msg" id="mg_msg"></div>
      <div id="mg_body" class="hidden">
        <p><b id="mg_count"></b> members</p>
        <div id="mg_members" style="overflow-x:auto;"></div>
        <h3>Add a 2nd Amendment case</h3>
        <input type="text" id="cs_title" placeholder="Case title">
        <input type="text" id="cs_status" placeholder="Status (e.g. Open, Awaiting sentencing)">
        <input type="text" id="cs_link" placeholder="Link (optional)">
        <button onclick="mgrAddCase()">Add case</button>
        <h3>Post a case update</h3>
        <select id="cs_pick"></select>
        <input type="text" id="cs_ustatus" placeholder="New status (optional)">
        <textarea id="cs_utext" rows="2" placeholder="Update text — what happened"></textarea>
        <button onclick="mgrUpdateCase()">Post update</button>
        <h3>Mark a member paid</h3>
        <input type="email" id="pd_email" placeholder="Member email">
        <input type="number" id="pd_days" value="30" placeholder="Days">
        <button onclick="mgrSetPaid()">Mark paid</button>
        <h3>News feed check</h3>
        <button class="ghost" onclick="mgrDiag()">Diagnose news feed</button>
        <div id="dg_out" class="muted" style="white-space:pre-wrap;word-break:break-all;margin-top:6px;"></div>
        <h3>Events</h3>
        <button class="ghost" onclick="mgrEvents()">Load events</button>
        <div id="mg_events"></div>
        <h3>Event Centers — checking queue</h3>
        <button class="ghost" onclick="mgrCenters()">Load centers</button>
        <div id="mg_centers"></div>
        <h3>Verifications</h3>
        <button class="ghost" onclick="mgrVerifs()">Load verifications</button>
        <div id="mg_verifs"></div>
        <h3 style="margin-top:18px;">Member feedback</h3>
        <button class="ghost" onclick="mgrAppFeedback()">Load feedback</button>
        <div id="mg_app_fb"></div>
      </div>
    </div>
  </div>
</div>
<div id="navPills" class="off">
  <button id="backPill" class="hidden" onclick="goBack()">← Back</button>
  <button id="homePill" onclick="goHome()">⌂ Home</button>
</div>

<!-- NEWS bottom bar (phase 2): persistent while the member is inside News -->
<div id="newsBar" class="nwbar5 hidden">
  <button type="button" class="nwbnav" data-nw="news" onclick="newsGo('news')">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect class="fz" x="3.5" y="4" width="17" height="16" rx="3.5"/><path class="lz" d="M7 9.5h10M7 13.5h10"/></svg>
    NEWS</button>
  <button type="button" class="nwbnav" data-nw="amend" onclick="newsGo('amend')">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path class="fz" d="M12 3l7 3v5c0 4.6-3 8.2-7 10-4-1.8-7-5.4-7-10V6z"/><path class="lz" d="M12 7.4l1.3 2.65 2.92.42-2.11 2.06.5 2.9L12 14.06l-2.61 1.37.5-2.9-2.11-2.06 2.92-.42z"/></svg>
    <span style="font-size:8px;line-height:1.15;letter-spacing:0;">2nd<br>Amendment</span></button>
  <button type="button" class="nwbnav" data-nw="receipts" onclick="newsGo('receipts')">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path class="fz" d="M6 3h12v18l-2-1.4L14 21l-2-1.4L10 21l-2-1.4L6 21z"/><path class="lz" d="M9 8h6M9 12h6"/></svg>
    <span style="font-size:8px;line-height:1.15;letter-spacing:0;">Victims Real<br>Stories</span></button>
  <button type="button" class="nwbnav" data-nw="events" onclick="newsGo('events')">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect class="fz" x="3.5" y="5" width="17" height="15.5" rx="3"/><path class="lz" d="M3.5 10h17M8 3v4M16 3v4M8 15.2h3.2"/></svg>
    <span style="font-size:8px;line-height:1.15;letter-spacing:0;">America's Next<br>Big Events</span></button>
  <button type="button" class="nwbnav" data-nw="me" onclick="newsGo('me')">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle class="fz" cx="12" cy="8" r="3.8"/><path class="fz" d="M4.8 20.2c1.1-3.5 3.9-5.3 7.2-5.3s6.1 1.8 7.2 5.3"/></svg>
    ME</button>
</div>

<!-- Ticks CTA bar (phase 2) -->
<div id="ticksBar" class="tkbar hidden"><button type="button" id="tkDoneBtn" onclick="ticksDone()">Done — Open My News</button></div>

<script>
var S = null;   // state
var F = null;   // feed
var INTENTS = {
  'X': function(t,u){ return 'https://twitter.com/intent/tweet?text=' + encodeURIComponent(t.indexOf(u) >= 0 ? t : (t + '\n' + u)); },
  'Facebook': function(t,u){ return 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(u) + '&quote=' + encodeURIComponent(t); },
  'WhatsApp': function(t,u){ return 'https://wa.me/?text=' + encodeURIComponent(t.indexOf(u) >= 0 ? t : (t + '\n' + u)); },
  'Telegram': function(t,u){ return 'https://t.me/share/url?url=' + encodeURIComponent(u) + '&text=' + encodeURIComponent(t); },
  'Email': function(t,u){ return 'mailto:?subject=' + encodeURIComponent('My ProfiloPolitics news') + '&body=' + encodeURIComponent(t.indexOf(u) >= 0 ? t : (t + '\n' + u)); },
  'Copy link': null
};
function $(id){ return document.getElementById(id); }
function backTarget_(){
  if ($('centerFormView').className !== 'hidden') return 'ctForm';
  if ($('centersView').className !== 'hidden') {
    return $('ctDetailCard').className === 'card' ? 'ctDetail' : 'centers';
  }
  if ($('eventPageView').className !== 'hidden') return 'evPage';
  if ($('evOrgView').className !== 'hidden' && $('evOrgView').innerHTML) return 'evOrg';
  if ($('eventsView').className !== 'hidden') return 'evHome';
  return null;
}
function pillSync(){
  var inApp = $('homeView').className !== 'hidden' || $('centersView').className !== 'hidden' || $('centerFormView').className !== 'hidden'
    || $('eventsView').className !== 'hidden' || $('eventPageView').className !== 'hidden'
    || $('startView').className !== 'hidden' || $('profileView').className !== 'hidden'
    || $('newsView').className !== 'hidden' || $('ticksView').className !== 'hidden';
  $('navPills').className = inApp ? '' : 'off';
  /* Inside News the shell carries its own bottom bar (and the ticks screen
     its own CTA bar) — the floating pills stand down there (phase 2). */
  if ($('newsView').className !== 'hidden' || $('ticksView').className !== 'hidden') $('navPills').className = 'off';
  if ($('startView').className !== 'hidden') $('navPills').className = 'off'; /* the start page IS home — no Home pill on it (Sample 3, 2026-11-16) */
  $('backPill').className = backTarget_() === 'ctForm' ? '' : 'hidden'; /* fix3: the pill is the add-center form's only Back — every other sub-page (events list/detail, organizer, centers list/detail) carries its own in-page Back, and two Backs on one page is the fault the owner flagged */
}
function goBack(){
  var t = backTarget_();
  if (t === 'ctForm') cfBack();
  else if (t === 'ctDetail') { ctCloseDetail(); window.scrollTo({ top: 0, behavior: 'smooth' }); }
  else if (t === 'centers') ctBack();
  else if (t === 'evOrg') evCloseOrganizer();
  else if (t === 'evPage') evCloseDetail();
  else if (t === 'evHome') goHome();
  pillSync();
}
/***** BACK TO PREVIOUS PAGE (owner's rule, 2026-11-13 — "When you open
   there is not back — a button to go back to previous page"): every page
   a member opens carries a way back to the PREVIOUS page. Pages with
   their own specific back keep it untouched (story ‹ Back, ticks
   ‹ Back, event detail ‹ All events, center detail ← All centers,
   the Party / Centers / Profile header backs, the floating back pill).
   The pages that had NONE — the My News dashboard
   (homeView) and Verify — get a ‹ Back button driven by ppBack().
   The model is deliberately small: PP_CUR names the top-level view the
   member is on; PP_PREV[view] remembers the ONE view he came from,
   recorded by ppTrackEnter() as each top-level view is shown.
   hideAllViews() — the reset every door switch funnels through
   (package 1) — first notes the view being left in PP_FROM, and the
   show function that runs next consumes it. Going back deletes the
   used entry, and the page returned to gives up its own stored
   previous too (ppTrackEnter sees the PP_VIA_BACK mark), so repeated
   Backs walk OUT toward the hub — they never bounce between two
   pages the member is moving between. */
var PP_PREV = {}, PP_CUR = null, PP_FROM = null, PP_VIA_BACK = null;
function ppVisibleView_(){
  var ids = ['eventPageView','centerFormView','ticksView','pushView','newsView','eventsView','centersView','profileView','verifyView','managerView','homeView','startView','authView'];
  for (var i = 0; i < ids.length; i++) { var el = $(ids[i]); if (el && el.className !== 'hidden') return ids[i]; }
  return null;
}
function ppTrackEnter(viewId){
  var viaBack = PP_VIA_BACK === viewId;
  PP_VIA_BACK = null;
  if (viaBack) { delete PP_PREV[viewId]; PP_CUR = viewId; ppSavePlace(); return; } /* REFRESH KEEPS YOUR PLACE (package 2e): every landing is recorded, returns included */
  var from = PP_FROM || PP_CUR || ppVisibleView_();
  PP_FROM = null;
  if (from && from !== viewId) PP_PREV[viewId] = from;
  PP_CUR = viewId;
  ppSavePlace(); /* REFRESH KEEPS YOUR PLACE (package 2e): record the screen the member is now on */
}
function ppBack(){
  var cur = PP_CUR || ppVisibleView_();
  var prev = cur ? PP_PREV[cur] : null;
  if (cur) delete PP_PREV[cur]; /* one level only — no ping-pong */
  if (!prev || prev === cur || prev === 'authView' || prev === 'managerView' || prev === 'verifyView') { goHome(); return; }
  PP_VIA_BACK = prev; /* the landing is a RETURN, not a new visit — ppTrackEnter clears that page's stored previous instead of recording this one */
  if (prev === 'startView') showStart();
  else if (prev === 'homeView') openLegacyNews();
  else if (prev === 'newsView') showNewsShell(NEWS_SECTION || 'news');
  else if (prev === 'profileView') showProfile();
  else if (prev === 'eventsView') showHome('events');
  else if (prev === 'centersView') showCenters(false);
  else if (prev === 'ticksView') showTicks(NEWS_TICKS_MODE || 'edit');
  else if (prev === 'pushView') showPushTopics();
  else goHome();
}
/***** REFRESH KEEPS YOUR PLACE (package 2e — owner's complaint,
   2026-11-13: "Why is it if I refresh the page it start from
   beginning? Is that right?" — it is not): the app is one page, and
   which screen is showing used to live only in page memory, so a
   refresh booted back to the doors even though the sign-in itself
   survived. Now the current top-level screen is recorded as it
   changes (ppSavePlace, hooked into ppTrackEnter above and into
   newsGo for the News section), and the boot auto-login restores it
   through the screen's own opener (ppRestorePlace, called from the
   boot IIFE). The record is small and fenced:
   - WHITELIST: only member screens are ever recorded or restored —
     startView, newsView, homeView (My News dashboard), profileView,
     eventsView, centersView. auth, manager, verify and
     the first-run ticks are NEVER a place; sub-states (an open
     story, a center/event detail, an organizer page) are never a
     place either — the parent list or shell is the place.
   - ACCOUNT: the record carries the account email and is restored
     only for that same account; logout() removes it, and a manual
     sign-in overwrites it with the doors (showStart records
     startView), so one member's place can never leak to another.
   - DOORS: a function screen is restored only while the member's
     doors still entitle it (the openers gate again themselves).
     The doors themselves are recorded too: a member who went Home
     and refreshes stays Home — no stale deeper place resurrects.
   - FALLBACK: anything missing, stale or broken lands on the doors,
     exactly as a refresh did before — never a blank screen. */
var PP_PLACE_KEY = 'pp_last_view';
var PP_PLACE_VIEWS = { startView:1, newsView:1, homeView:1, profileView:1, eventsView:1, centersView:1 };
var PP_PLACE_SECTIONS = { news:1, amend:1, receipts:1, events:1, me:1 };
function ppPlaceSection_(){
  /* The News section worth returning to: an open story is a
     sub-state, so it resolves to the section the story was opened
     from, exactly as newsStoryBack resolves it. */
  var s = NEWS_SECTION;
  if (s === 'story') s = (NW_STORY_FROM === 'me') ? 'me' : 'news';
  return PP_PLACE_SECTIONS[s] ? s : 'news';
}
function ppSavePlace(){
  if (!S || !PP_CUR || !PP_PLACE_VIEWS[PP_CUR]) return;
  var email = '';
  try { email = creds().email || ''; } catch (e) {}
  if (!email) return;
  var rec = { e: email, v: PP_CUR, t: Date.now() };
  if (PP_CUR === 'newsView') rec.s = ppPlaceSection_();
  try { localStorage.setItem(PP_PLACE_KEY, JSON.stringify(rec)); } catch (e) {}
}
/* Stamp the member's place again the moment the app goes into
   the background or closes, so the 30-minute return rule measures
   the time AWAY, not the time since the last screen change. */
document.addEventListener('visibilitychange', function(){ if (document.visibilityState === 'hidden') ppSavePlace(); });
window.addEventListener('pagehide', function(){ ppSavePlace(); });
function ppRestorePlace(){
  /* Boot only: returns true when it opened (or is opening) the
     recorded screen, false when the boot should land on the doors
     as it always did. */
  /* ROOMTOP RETURN: a ?go= section tapped on the room's own bottom bar
     wins over the recorded place — the member chose it just now.
     Mirrors the newsView branch below, first-run ticks gate included. */
  if (PP_GO && S) {
    var goEmail = '';
    try { goEmail = creds().email || ''; } catch (e) {}
    if (goEmail) {
      doorsSync();
      if (NEWS_TICKS !== undefined) {
        if (NEWS_TICKS === null) return false;
        showNewsShell(PP_GO); return true;
      }
      var gc = creds();
      run('newsTicks', { email: gc.email, pin: gc.pin }, function(r){
        NEWS_TICKS = (r && r.ticks) ? r.ticks : null; NEWS_LEARNED = (r && r.learned) ? r.learned : {}; NEWS_PREF_OK = (r && r.prefConfirmed) ? r.prefConfirmed : '';
        if (NEWS_TICKS === null) { showStart(); return; }
        try { showNewsShell(PP_GO); } catch (e) { showStart(); }
      }, function(){ NEWS_TICKS = null; showStart(); });
      return true;
    }
  }
  var raw = null;
  try { raw = localStorage.getItem(PP_PLACE_KEY); } catch (e) {}
  if (!raw) return false;
  var rec = null;
  try { rec = JSON.parse(raw); } catch (e) { return false; }
  if (!rec || !rec.v || !PP_PLACE_VIEWS[rec.v] || rec.v === 'startView') return false;
  if (!S) return false;
  var email = '';
  try { email = creds().email || ''; } catch (e) {}
  if (!email || !rec.e || String(rec.e).toLowerCase() !== String(email).toLowerCase()) return false;
  /* Return rule (owner, agreed 2026-11-15): away under 30 minutes —
     land back at the same place; away 30 minutes or more — the
     record is stale, the app starts fresh at the beginning on
     fresh news. Nothing is lost either way: nothing the member saved is lost. */
  if (!rec.t || (Date.now() - rec.t) >= 30 * 60 * 1000) { try { localStorage.removeItem(PP_PLACE_KEY); } catch (e) {} return false; }
  doorsSync(); /* DOORS must reflect this sign-in before the gate checks (renderHome already synced them — belt and braces) */
  try {
    if (rec.v === 'eventsView') { if (!DOORS.party) return false; showHome('events'); return true; }
    if (rec.v === 'centersView') { if (!DOORS.centers) return false; showCenters(false); return true; }
    if (rec.v === 'profileView') { showProfile(); return true; }
    if (rec.v === 'homeView') { openLegacyNews(); return true; }
    if (rec.v === 'newsView') {
      var sec = PP_PLACE_SECTIONS[rec.s] ? rec.s : 'news';
      if (NEWS_TICKS !== undefined) {
        if (NEWS_TICKS === null) return false; /* first-run ticks are never bypassed — the News door runs them as today */
        showNewsShell(sec); return true;
      }
      /* Ticks not loaded yet at boot: load them the way openNews
         does, then enter at the recorded section. A member who has
         never set ticks lands on the doors instead of being
         restored past them; any failure lands on the doors too. */
      var c = creds();
      run('newsTicks', { email: c.email, pin: c.pin }, function(r){
        NEWS_TICKS = (r && r.ticks) ? r.ticks : null; NEWS_LEARNED = (r && r.learned) ? r.learned : {}; NEWS_PREF_OK = (r && r.prefConfirmed) ? r.prefConfirmed : '';
        if (NEWS_TICKS === null) { showStart(); return; }
        try { showNewsShell(sec); } catch (e) { showStart(); }
      }, function(){ NEWS_TICKS = null; showStart(); });
      return true;
    }
  } catch (e) { try { showStart(); } catch (e2) {} return true; }
  return false;
}
function goHome(){
  /* The hub is the START screen now (phase 1, 2026-11-07): every section's
     Back / Home lands here, and functions are entered only through doors. */
  $('centersView').className = 'hidden'; $('centerFormView').className = 'hidden';
  var vv = $('verifyView'); if (vv) vv.className = 'hidden';
  ppHidePages();
  if (S) { $('authView').className = 'hidden'; $('managerView').className = 'hidden'; showStart(); }
  else { showAuth('login'); }
  window.scrollTo({ top: 0, behavior: 'smooth' });
  pillSync();
}
/***** FUNCTION DOORS (app redesign phase 1, 2026-11-07) *****/
var DOORS = { news:false, party:false, centers:false };
var PP_LP_FIRED = 0; /* timestamp of the last long press that fired, so the click that follows it is swallowed, not opened */
var DOOR_SVG = {
  news:    '<svg width="25" height="25" viewBox="0 0 24 24" fill="#fff"><rect x="3" y="4" width="18" height="16" rx="3"/><rect x="6.5" y="8.5" width="11" height="2.2" fill="#1a2842"/><rect x="6.5" y="12.5" width="11" height="2.2" fill="#1a2842"/></svg>',
  party:   '<svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="#1a2842" stroke-width="2"><path d="M4 20V9l8-5 8 5v11"/><path d="M9.5 20v-6h5v6M12 4v3"/></svg>',
  centers: '<svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="#5b3a8e" stroke-width="2"><path d="M4 21V8l8-5 8 5v13"/><path d="M2.5 21h19M9.5 21v-5h5v5M12 3v3"/></svg>'
};
var DOOR_SVG_B = {
  news:    '<svg width="30" height="30" viewBox="0 0 24 24" fill="#ffffff"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z"/></svg>',
  party:   '<svg width="30" height="30" viewBox="0 0 24 24" fill="#ffd60a"><path d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z"/></svg>',
  centers: '<svg width="30" height="30" viewBox="0 0 24 24"><rect x="4" y="3" width="16" height="18" fill="#ffffff"/><rect x="7.5" y="6.5" width="3" height="3" fill="#23395d"/><rect x="13.5" y="6.5" width="3" height="3" fill="#23395d"/><rect x="7.5" y="11.5" width="3" height="3" fill="#23395d"/><rect x="13.5" y="11.5" width="3" height="3" fill="#23395d"/><rect x="10" y="16" width="4" height="5" fill="#23395d"/></svg>'
};
var DOOR_META = {
  news:    { t:'News',          ic:DOOR_SVG.news,    s:'The news you choose — American politics first, as it breaks.' },
  party:   { t:'Party',         ic:DOOR_SVG.party,   s:'Events and parties near you — clubs, house parties, concerts and more.' },
  centers: { t:'Event Centers', ic:DOOR_SVG.centers, s:'Places to hold your own event, near you.' }
};
var DOOR_ORDER = ['news', 'party', 'centers'];
function doorEsc(s){ return String(s == null ? '' : s).replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
function doorsSync(){
  if (S && S.doors) DOORS = { news:!!S.doors.news, party:!!S.doors.party, centers:!!S.doors.centers };
  syncDoorNav();
}
function anyDoor(){ return DOORS.news || DOORS.party || DOORS.centers; }
function syncDoorNav(){
  /* Quiet rule: inside a function, no entry points to a function the
     member has not activated. */
  var map = { navEvents:'party', navCenters:'centers', secBtnEvents:'party', secBtnCenters:'centers' };
  Object.keys(map).forEach(function(id){
    var b = $(id); if (b) b.style.display = DOORS[map[id]] ? '' : 'none';
  });
}
/* NEWS TOP CLEANUP (2026-11-07 — "This two are not the same"): in the
   All Football model the top of News is JUST the app bar — nothing sits
   above it. Our app-level head (#ppHead: the gradient credit strip
   .ppstrip + the share card .pppanel, one wrapper) is therefore HIDDEN
   while the News shell is the active view and restored on any exit.
   hideAllViews() is the universal reset every view change passes
   through, so it always restores; showNewsShell (and My ticks reached
   from inside News) hide again after it. The head can never strand. */
function ppHeadInNews(inNews){
  var h = $('ppHead'); if (h) h.style.display = inNews ? 'none' : '';
}
function ppStopMedia(){
  /* OWNER RULE (2026-11-16): when you go out of a page, what is playing
     stops — the story reader and any video must not keep playing behind
     you. The story frame is unloaded (a story reopens fresh through
     nwOpenStory, which sets the address again); event videos unload the
     same way (the event page rebuilds itself on every open); the framed
     sections (room, receipts, questions) are told through the same
     message channel they already use to report their height. */
  var sf = $('nwStoryFrame');
  if (sf) { var s = sf.getAttribute('src'); if (s && s !== 'about:blank') sf.setAttribute('src', 'about:blank'); }
  var vids = document.querySelectorAll('iframe.vid');
  for (var i = 0; i < vids.length; i++) { var v = vids[i].getAttribute('src'); if (v && v !== 'about:blank') vids[i].setAttribute('src', 'about:blank'); }
  var ms = document.querySelectorAll('audio, video');
  for (var j = 0; j < ms.length; j++) { try { ms[j].pause(); } catch(e){} }
  var nf = $('nwFrame');
  if (nf && nf.contentWindow) { try { nf.contentWindow.postMessage({ pp: 'stopMedia' }, 'https://profilopolitics.com'); } catch(e){} }
}
function hideAllViews(){
  /* BACK TRACKER (2026-11-13): note the view being left BEFORE it is
     hidden — the show function that runs next consumes it via
     ppTrackEnter, so that page's ‹ Back knows the previous page. */
  PP_FROM = ppVisibleView_();
  ppStopMedia(); /* going out stops what is playing (owner rule, 2026-11-16) */
  document.documentElement.classList.remove('pplock'); /* leaving News frees the shell scroll again */
  if (document.body) document.body.classList.remove('pplock');
  ['authView','homeView','managerView','eventsView','eventPageView','centersView','centerFormView','verifyView','startView','profileView','contactView','newsView','ticksView','pushView','fnGateView'].forEach(function(id){
    var el = $(id); if (el) el.className = 'hidden';
  });
  var nb = $('newsBar'); if (nb) nb.className = 'nwbar5 hidden';
  var tb = $('ticksBar'); if (tb) tb.className = 'tkbar hidden';
  ppHeadInNews(false);
  /* TAP RULE (owner, 2026-11-13 — "when you click anything it goes
     down; that shouldn't exist"): every view switch passes through
     this reset, so the reset itself lands the member at the TOP of
     the screen about to be shown. Callers that also scroll after
     showing their view are unaffected (same destination). */
  window.scrollTo(0, 0);
}
function showStart(){
  if (typeof ppPushBootConsume === 'function' && ppPushBootConsume()) return; /* phone push: a tap that waited for sign-in opens its story instead of the doors */
  doorsSync();
  hideAllViews();
  $('startView').className = '';
  ppTrackEnter('startView');
  var list = $('doorList'); list.innerHTML = '';
  var fresh = !anyDoor();
  /* Start heading/sub lines removed 2026-11-08 on the user's order
     ("These writing should be removed — it has no need"): the doors
     stand alone with no writing above them. */
  /* A member with no active function (including one whose only door
     was a removed function) is fresh here: every door stands in its
     ACTIVATE form, so the home screen is never empty. */
  DOOR_ORDER.forEach(function(fn){
    if (fresh || DOORS[fn]) list.appendChild(doorBtn(fn, !fresh));
  });
  window.scrollTo(0, 0); pillSync();
}
function doorBtn(fn, open){
  var meta = DOOR_META[fn];
  var wrap = document.createElement('div'); wrap.className = 'secbtns';
  var b = document.createElement('button');
  b.type = 'button'; b.className = 'secbtn door-' + fn;
  b.innerHTML = '<span class="ic">' + DOOR_SVG_B[fn] + '</span>'
    + '<span class="tx"><span class="t">' + meta.t + '</span><span class="s">' + meta.s + '</span></span>'
    + (open ? '<span class="chev">›</span>' : '<span class="dooract">ACTIVATE</span>');
  b.onclick = function(){
    if (PP_LP_FIRED && (Date.now() - PP_LP_FIRED) < 600) { PP_LP_FIRED = 0; return; } /* the tap that ends a long press is not an open */
    if (open) openDoor(fn); else activateDoor(fn, 'start');
  };
  wrap.appendChild(b);
  return wrap;
}
function openDoor(fn){
  if (!DOORS[fn]) { showStart(); return; }
  if (fn === 'news') { openNews(); }
  else if (fn === 'party') { showHome('events'); }
  else if (fn === 'centers') { showCenters(false); }
  pillSync();
}
function activateDoor(fn, where){
  var c = creds();
  run('doorSet', { email: c.email, pin: c.pin, fn: fn, on: 1 }, function(r){
    if (r.needArea) { showAreaPrompt(fn, where); return; }
    if (r.state) S = r.state;
    doorsSync();
    clearAreaPrompt(where);
    if (where === 'profile') { renderProfile(); return; }
    /* ACTIVATION OPENS THE FUNCTION (2026-11-13): a member who taps a
       function on the doors screen is asking to GO there — landing him
       back on the doors screen after a successful activation reads as
       "it didn't show anything" (the owner's own Party report: Party
       was not activated on his account, the tap activated it, and the
       app quietly returned to Start). every door opens this way. From Profile he is managing his functions,
       so activation there still just re-renders his profile. */
    openDoor(fn);
  }, function(m){ doorMsg(where, m); });
}
/* DEACTIVATE ASKS ONCE (owner's ruling, 2026-11-16): the first tap on
   Deactivate turns the row into the question - Turn off / Keep.
   Nothing is ever lost by deactivating (one flag only); the question
   exists so a mistaken tap can never make a door vanish unchosen. */
var DEACT_ASK = null;
function askDeactivate(fn){ DEACT_ASK = fn; renderProfile(); }
function cancelDeactivate(){ DEACT_ASK = null; renderProfile(); }
/* Delete my account (owner's order, 2026-11-16): a member can delete
   his whole account from My profile and from News > Me. Like
   Deactivate it ASKS ONCE first — but this one does not come back:
   the server removes every row that belongs to him, and the client
   signs him out to the login screen with a plain note. */
var DELACC_ASK = false;
function askDeleteAccount(){ DELACC_ASK = true; renderProfile(); }
function cancelDeleteAccount(){ DELACC_ASK = false; renderProfile(); }
function doDeleteAccount(){
  var c = creds();
  run('deleteAccount', { email: c.email, pin: c.pin }, function(r){
    if (r && r.ok) { DELACC_ASK = false; logout(); var m = $('li_msg'); if (m) m.textContent = 'Your account has been deleted.'; }
    else ppDelFailed((r && r.msg) || 'Could not delete the account.');
  }, function(m){ ppDelFailed(m || 'Could not delete the account.'); });
}
function ppDelFailed(msg){
  var b = $('nwDelAcc') || $('pfDelAcc');
  if (b) b.innerHTML = '<div class="nwalert"><span class="tt">' + esc(msg) + '</span></div>';
}
function nwDelAsk(){
  var b = $('nwDelAcc'); if (!b) return;
  b.innerHTML = '<div class="nwalert"><span class="tt">Delete your account?</span><div class="mm" style="margin:6px 0 10px;">Everything goes — your profile, saved events and credit. This cannot be undone.</div>'
    + '<button type="button" onclick="doDeleteAccount()" style="background:#c8102e;color:#fff;border:none;border-radius:12px;padding:10px 16px;font-weight:700;">Delete everything</button> '
    + '<button type="button" onclick="nwDelReset()" style="background:#f4f6f9;color:#111;border:1px solid #dfe4ea;border-radius:12px;padding:10px 16px;font-weight:700;">Keep my account</button></div>';
}
function nwDelReset(){
  var b = $('nwDelAcc'); if (!b) return;
  b.innerHTML = '<div class="fnrow" onclick="nwDelAsk()"><span class="fnn" style="color:#c8102e;">Delete my account<span class="fnsub">Everything goes — this cannot be undone</span></span><span class="fnopen">›</span></div>';
}
function deactivateDoor(fn){
  var c = creds();
  run('doorSet', { email: c.email, pin: c.pin, fn: fn, on: 0 }, function(r){
    if (r.state) S = r.state;
    doorsSync(); DEACT_ASK = null;
    renderProfile();
  }, function(m){ doorMsg('profile', m); });
}
function doorMsg(where, m){
  var el = $(where === 'profile' ? 'prof_msg' : 'start_msg');
  if (el) el.textContent = m || '';
}
function showAreaPrompt(fn, where){
  var host = $(where === 'profile' ? 'profArea' : 'startArea');
  if (!host) return;
  host.className = 'areabox';
  host.innerHTML = '<label class="fld">Your area, given once — kept on your profile and used by the next function too. Use your phone\'s location, or type your postal / ZIP code.</label>'
    + '<button onclick="activateDoorLocate(\'' + fn + '\',\'' + where + '\')">📍 Use my location</button>'
    + '<div class="muted" style="margin:8px 0 4px;">…or type your postal / ZIP code:</div>'
    + '<input type="text" id="areaInput" placeholder="e.g. 10001">'
    + '<button onclick="activateDoorArea(\'' + fn + '\',\'' + where + '\')">Activate ' + DOOR_META[fn].t + '</button>';
  var inp = $('areaInput'); if (inp) inp.focus();
}
function clearAreaPrompt(where){
  var host = $(where === 'profile' ? 'profArea' : 'startArea');
  if (host) { host.className = 'hidden'; host.innerHTML = ''; }
}
function activateDoorArea(fn, where){
  var inp = $('areaInput');
  var v = inp ? inp.value : '';
  if (!v) { doorMsg(where, 'Type your postal / ZIP code first.'); return; }
  var c = creds();
  run('doorSet', { email: c.email, pin: c.pin, fn: fn, on: 1, area: v }, function(r){
    if (r.needArea) { doorMsg(where, 'That postal / ZIP code does not look right — check it and try again.'); return; }
    if (r.state) S = r.state;
    doorsSync();
    clearAreaPrompt(where);
    doorMsg(where, '');
    if (where === 'profile') { renderProfile(); return; }
    /* ACTIVATION OPENS THE FUNCTION (2026-11-13): same rule as
       activateDoor — once the area is given and the door is on, the
       member is taken INTO the function he just activated instead of
       being left on the doors screen to tap it a second time. */
    openDoor(fn);
  }, function(m){ doorMsg(where, m); });
}
function activateDoorLocate(fn, where){
  /* The door's second way (user, 2026-11-16): allow the phone's location,
     The server turns the position into the postal
     code of the place and keeps THAT on the profile — one area fact,
     whichever way he gave it. */
  if (!navigator.geolocation) { doorMsg(where, 'This device cannot share its location — type your postal / ZIP code instead.'); return; }
  doorMsg(where, 'Getting your location…');
  navigator.geolocation.getCurrentPosition(function(pos){
    var c = creds();
    run('doorSet', { email: c.email, pin: c.pin, fn: fn, on: 1, lat: pos.coords.latitude, lng: pos.coords.longitude }, function(r){
      if (r.needArea) { doorMsg(where, 'Your location did not give a postal code — type it instead.'); return; }
      if (r.state) S = r.state;
      doorsSync();
      clearAreaPrompt(where);
      doorMsg(where, '');
      if (where === 'profile') { renderProfile(); return; }
      openDoor(fn);
    }, function(m){ doorMsg(where, m); });
  }, function(err){
    doorMsg(where, 'Location was not shared — type your postal / ZIP code instead.');
  }, { timeout: 12000, maximumAge: 600000 });
}
function showContact(){
  hideAllViews();
  $('contactView').className = '';
  window.scrollTo(0, 0); pillSync();
}
function showProfile(){
  doorsSync();
  hideAllViews();
  $('profileView').className = '';
  ppTrackEnter('profileView');
  DEACT_ASK = null; renderProfile();
  window.scrollTo(0, 0); pillSync();
}
function renderProfile(){
  var b = $('profBody'); if (!b) return;
  /* The design's profile (screen 6): a member card, then "Your functions"
     (icon, name, Activated, Open › — Deactivate stays one quiet tap away),
     then "Waiting in your profile" with ACTIVATE pills, then the note. */
  var nm = S ? (S.name || '') : '';
  var html = '<div class="profhd"><div class="av">' + doorEsc(nm ? nm.charAt(0).toUpperCase() : 'P') + '</div>'
    + '<div><b>' + doorEsc(nm) + '</b>'
    + '<span>' + doorEsc(S ? S.email : '') + '</span>'
    + '<span>Your area: ' + (S && S.postalCode ? doorEsc(S.postalCode) : 'not set yet — the first function that needs it will ask once') + '</span></div></div>';
  html += '<div class="profh">Your functions</div>';
  var any = false;
  DOOR_ORDER.forEach(function(fn){
    if (!DOORS[fn]) return; any = true;
    if (DEACT_ASK === fn) {
      html += '<div class="fnrow"><span class="fnic door-' + fn + '"><span class="ic" style="display:flex;">' + DOOR_SVG_B[fn] + '</span></span>'
        + '<span class="fnn" style="flex:1;">' + DOOR_META[fn].t + '<span class="fnsub">Turn it off? It will wait here in your profile. Nothing is lost.</span></span>'
        + '<button type="button" class="fndeact armed" onclick="deactivateDoor(\'' + fn + '\')">Turn off</button>'
        + '<button type="button" class="fnkeep" onclick="cancelDeactivate()">Keep</button></div>';
    } else {
      var sub = 'Activated';
      html += '<div class="fnrow"><span class="fnic door-' + fn + '"><span class="ic" style="display:flex;">' + DOOR_SVG_B[fn] + '</span></span>'
        + '<span class="fnn" style="flex:1;">' + DOOR_META[fn].t + '<span class="fnsub">' + sub + '</span></span>'
        + '<button type="button" class="fndeact" onclick="askDeactivate(\'' + fn + '\')">Deactivate</button>'
        + '<button type="button" class="fnopen" onclick="openDoor(\'' + fn + '\')">Open ›</button></div>';
    }
  });
  if (!any) html += '<div class="muted" style="padding:8px 0;">None activated yet.</div>';
  html += '<div class="profh">Waiting in your profile</div>';
  var anyW = false;
  DOOR_ORDER.forEach(function(fn){
    if (DOORS[fn]) return; anyW = true;
    html += '<div class="fnrow"><span class="fnic door-' + fn + '"><span class="ic" style="display:flex;">' + DOOR_SVG_B[fn] + '</span></span>'
      + '<span class="fnn" style="flex:1;">' + DOOR_META[fn].t + '<span class="fnsub">Not activated — it stays here until you want it</span></span>'
      + '<button type="button" class="fnact" onclick="activateDoor(\'' + fn + '\',\'profile\')">ACTIVATE</button></div>';
  });
  if (!anyW) html += '<div class="muted" style="padding:8px 0;">Nothing waiting — everything is on.</div>';
  html += '<div class="profnote">Nothing here is forced on you. A function you leave waiting never appears anywhere else in your app — it only lives on this page, in your profile.</div>';
  html += '<div class="fnrow" onclick="showContact()"><span class="fnn">Contact us<span class="fnsub">Email ProfiloPolitics — news tips, app questions, your account</span></span><span class="fnopen">Open ›</span></div>';
  html += '<div id="pfDelAcc">';
  if (DELACC_ASK) {
    html += '<div class="fnrow" style="display:block;"><span class="fnn">Delete your account?<span class="fnsub">Everything goes — your profile, saved events and credit. This cannot be undone.</span></span>'
      + '<div style="margin-top:10px;"><button type="button" class="fndel" onclick="doDeleteAccount()">Delete everything</button>'
      + '<button type="button" class="fnkeep" onclick="cancelDeleteAccount()">Keep my account</button></div></div>';
  } else {
    html += '<div style="margin-top:16px;"><button type="button" class="fndelbtn" onclick="askDeleteAccount()">Delete my account</button></div>';
  }
  html += '</div>';
  b.innerHTML = html;
}
function creds(){ return { email: localStorage.getItem('pp_email') || '', pin: localStorage.getItem('pp_pin') || '', device_id: ppDeviceId() }; }
/* The device gate (owner, 2026-11-16 — "ban phone just like tinder"):
   one id for this phone, kept in the app's storage and sent with join,
   login and every signed-in call, so a block can ban the phone itself.
   Build 14 moves the same id into the iOS Keychain, where it survives
   deleting and reinstalling the app. */
function ppDeviceId(){
  var d = '';
  try { d = localStorage.getItem('pp_device_id') || ''; } catch (e) {}
  if (!d) {
    d = 'd' + Date.now().toString(36) + Math.random().toString(36).slice(2, 10) + Math.random().toString(36).slice(2, 10);
    try { localStorage.setItem('pp_device_id', d); } catch (e) {}
  }
  return d;
}
/***** ID VERIFICATION (owner's model, 2026-11-03) *****/
var VF = { idPhoto: '', selfie: '' };
function showVerify(){
  ppTrackEnter('verifyView'); /* BACK TRACKER (2026-11-13): this switch is hand-rolled (no hideAllViews) — record the entry while the previous page is still the tracked current */
  ppHeadInNews(false); /* NEWS TOP CLEANUP: manual view switch — restore the app head */
  var c0 = creds();
  if (c0.email) run('login', c0, function(r){ if (r && r.state) { S = r.state; vfStatusRender(); } }, function(){});
  $('authView').className = 'hidden'; $('homeView').className = 'hidden'; $('managerView').className = 'hidden';
  var ev = $('eventsView'); if (ev) ev.className = 'hidden';
  var cv = $('centersView'); if (cv) cv.className = 'hidden';
  var cf = $('centerFormView'); if (cf) cf.className = 'hidden';
  var nw3 = $('newsView'); if (nw3) nw3.className = 'hidden';
  var tk3 = $('ticksView'); if (tk3) tk3.className = 'hidden';
  var nb3 = $('newsBar'); if (nb3) nb3.className = 'nwbar5 hidden';
  var tb3 = $('ticksBar'); if (tb3) tb3.className = 'tkbar hidden';
  ppHidePages();
  $('verifyView').className = '';
  window.scrollTo(0, 0); pillSync();
  vfStatusRender();
}
function vfStatusRender(){
  var el = $('vf_status'); if (!el) return;
  var wrap = $('vf_manualWrap'); if (wrap) wrap.className = 'hidden';
  if (!S) { el.textContent = ''; return; }
  var st = S.verifyStatus || 'none', n = S.verifyAttempts || 0;
  if (st === 'approved') el.textContent = 'You are verified ✓ — your posts go in straight away.';
  else if (st === 'pending') el.textContent = 'Your check is in — it runs on its own. You will hear by email when it is done.';
  else if (st === 'manual') el.textContent = 'Your check needs one more look. Watch your email — the answer comes there.';
  else if (st === 'rejected') {
    el.textContent = 'You could not pass the verification at this time. Get the information right and try again.';
    if (n >= 4 && wrap) wrap.className = '';
  } else el.textContent = '';
}
function vfManual(){
  $('vf_msg').textContent = 'Sending…';
  var c = creds();
  run('requestManualReview', { email: c.email, pin: c.pin }, function(r){
    $('vf_msg').textContent = r.msg || 'Sent for manual review.';
    if (S) { S.verifyStatus = 'manual'; }
    vfStatusRender();
  }, function(m){ $('vf_msg').textContent = m; });
}
function vfUpload(kind){
  var input = kind === 'id' ? $('vf_idFile') : $('vf_selfieFile');
  var msg = kind === 'id' ? $('vf_idMsg') : $('vf_selfieMsg');
  var f = input.files && input.files[0];
  if (!f) { msg.textContent = 'Choose the photo first.'; return; }
  if (!/^image\//.test(f.type || '')) { msg.textContent = 'That is not an image.'; return; }
  if (f.size > 10 * 1024 * 1024) { msg.textContent = 'That photo is over 10 MB.'; return; }
  msg.textContent = 'Uploading…';
  var rd = new FileReader();
  rd.onload = function(){
    var b64 = String(rd.result || '').split(',')[1] || '';
    run('verifyPhoto', { filename: f.name, mimeType: f.type, dataB64: b64 }, function(r){
      if (kind === 'id') VF.idPhoto = r.id; else VF.selfie = r.id;
      msg.textContent = 'Uploaded ✓';
    }, function(m){ msg.textContent = m; });
  };
  rd.onerror = function(){ msg.textContent = 'Could not read that photo.'; };
  rd.readAsDataURL(f);
}
function vfSubmit(){
  if (!VF.idPhoto) { $('vf_msg').textContent = 'Upload the photo of your ID first.'; return; }
  if (!VF.selfie) { $('vf_msg').textContent = 'Upload your selfie first.'; return; }
  $('vf_msg').textContent = 'Sending…';
  var c = creds();
  run('submitVerification', { email: c.email, pin: c.pin, id_photo: VF.idPhoto, selfie_photo: VF.selfie }, function(r){
    $('vf_msg').textContent = r.msg || 'Sent for checking.';
    setTimeout(function(){ goHome(); }, 2400);
  }, function(m){ $('vf_msg').textContent = m; });
}
function run(action, payload, ok, fail){
  /* Ported transport: a fetch POST against api.php replaces the Apps Script
     RPC — same contract: ok:false bodies go to fail(msg), anything else to
     ok(r), transport failures to fail('Connection error — try again.'). The
     X-PP-Transport header marks this as the in-page client (full action
     set); plain HTTP callers of api.php get the restricted whitelist. */
  fetch('api.php', { method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-PP-Transport': 'web' },
    body: JSON.stringify({ action: action, payload: payload || {} }) })
  .then(function(resp){ return resp.json(); })
  .then(function(r){
    if (r && r.ok === false) { if (fail) fail(r.msg || 'Error'); return; }
    ok && ok(r);
  })
  .catch(function(e){ if (fail) fail('Connection error — try again.'); });
}
function showAuth(which){
  PP_PREV = {}; PP_FROM = null; PP_CUR = 'authView'; /* BACK TRACKER (2026-11-13): signed-out root — the previous-page chain starts over */
  ppHeadInNews(false); /* NEWS TOP CLEANUP: manual view switch — restore the app head */
  $('tabLogin').className = which === 'login' ? 'on' : '';
  $('tabJoin').className = which === 'join' ? 'on' : '';
  $('loginCard').className = which === 'login' ? 'card' : 'card hidden';
  $('joinCard').className = which === 'join' ? 'card' : 'card hidden';
  $('resetCard').className = 'card hidden';
  ppHidePages();
  $('authView').className = ''; $('homeView').className = 'hidden'; $('managerView').className = 'hidden';
  var sv = $('startView'); if (sv) sv.className = 'hidden';
  var gv = $('fnGateView'); if (gv) gv.className = 'hidden'; /* per-function credit gate (2026-11-14) never strands over the auth screen */
  var pv = $('profileView'); if (pv) pv.className = 'hidden';
  var nw = $('newsView'); if (nw) nw.className = 'hidden';
  var tk = $('ticksView'); if (tk) tk.className = 'hidden';
  var nb2 = $('newsBar'); if (nb2) nb2.className = 'nwbar5 hidden';
  var tb2 = $('ticksBar'); if (tb2) tb2.className = 'tkbar hidden';
  pillSync();
}
function showReset(){
  $('tabLogin').className = ''; $('tabJoin').className = '';
  $('loginCard').className = 'card hidden'; $('joinCard').className = 'card hidden';
  $('resetCard').className = 'card';
  $('rs_step1').className = ''; $('rs_step2').className = 'hidden'; $('rs_msg').textContent = '';
  ppHidePages();
  $('authView').className = ''; $('homeView').className = 'hidden'; $('managerView').className = 'hidden';
  var e = $('li_email').value; if (e) $('rs_email').value = e;
  pillSync();
}
function doResetRequest(){
  var email = $('rs_email').value;
  run('pinResetRequest', { email: email }, function(r){
    $('rs_msg').textContent = r.msg;
    $('rs_step1').className = 'hidden'; $('rs_step2').className = '';
  }, function(m){ $('rs_msg').textContent = m; });
}
function doResetConfirm(){
  var email = $('rs_email').value, code = $('rs_code').value, pin = $('rs_pin').value;
  run('pinResetConfirm', { email: email, code: code, newPin: pin }, function(r){
    localStorage.setItem('pp_email', email); localStorage.setItem('pp_pin', pin);
    S = r.state; F = r.feed; evMergeServerTaste(r.state && r.state.eventTaste); evMergeServerSaved(r.state && r.state.savedEvents); renderHome(); showStart();
  }, function(m){ $('rs_msg').textContent = m; });
}
function doLogin(){
  var email = $('li_email').value, pin = $('li_pin').value;
  run('login', { email: email, pin: pin, device_id: ppDeviceId() }, function(r){
    localStorage.setItem('pp_email', email); localStorage.setItem('pp_pin', pin);
    S = r.state; F = r.feed; evMergeServerTaste(r.state && r.state.eventTaste); evMergeServerSaved(r.state && r.state.savedEvents); renderHome(); showStart();
  }, function(m){ $('li_msg').textContent = m; });
}
var JO_PENDING = null;
function doJoin(){
  var nat = $('jo_phone').value.replace(/\D+/g, '').replace(/^0+/, '');
  JO_PENDING = { name: $('jo_name').value, email: $('jo_email').value, pin: $('jo_pin').value, phone: $('jo_cc').value + nat, device_id: ppDeviceId() };
  $('jo_msg').textContent = 'Sending your code…';
  run('joinStart', JO_PENDING, function(r){
    $('jo_msg').textContent = r.msg || 'We emailed you a 6-digit code.';
    $('jo_step1').className = 'hidden'; $('jo_step2').className = '';
  }, function(m){ $('jo_msg').textContent = m; });
}
function doJoinConfirm(){
  if (!JO_PENDING) { joBack(); return; }
  var payload = {}; for (var k in JO_PENDING) payload[k] = JO_PENDING[k];
  payload.code = $('jo_code').value;
  run('join', payload, function(r){
    localStorage.setItem('pp_email', JO_PENDING.email); localStorage.setItem('pp_pin', JO_PENDING.pin);
    S = r.state; F = r.feed; evMergeServerTaste(r.state && r.state.eventTaste); evMergeServerSaved(r.state && r.state.savedEvents); renderHome(); showStart();
  }, function(m){ $('jo_msg').textContent = m; });
}
function joBack(){ $('jo_step2').className = 'hidden'; $('jo_step1').className = ''; $('jo_msg').textContent = ''; }
function logout(){ localStorage.removeItem('pp_email'); localStorage.removeItem('pp_pin'); localStorage.removeItem('pp_last_view'); S = null; F = null; NEWS_TICKS = undefined; NEWS_LEARNED = {}; NEWS_PREF_OK = ''; showAuth('login'); } /* tickfix 2026-11-07: ticks are per-member — never carry one member's ticks into the next sign-in on this browser; pp_last_view removed too (package 2e): a recorded place is per-member the same way */
/* The user's layout rule (2026-10-30): only NEWS lives down the home page.
   Every other section — Events, Party Buddy, Centers, 2nd Amendment — opens
   as its OWN PAGE. showHome('events' | 'buddy') therefore hides homeView
   entirely and shows that section's page; 'feed' | 'marks' stay home. */
function ppHidePages(){
  var ev = $('eventsView'); if (ev) ev.className = 'hidden';
  var ep = $('eventPageView'); if (ep) ep.className = 'hidden';
}
/***** PER-FUNCTION CREDIT GATE (owner's model, 2026-11-14) *****
   Party and Event Centers each take 1 credit on the first use
   of the day — the server action fnEnter decides and charges. News is
   free and never comes through here. Before Nov 30 the server is in
   its free period (S.freeNow) and every entry simply proceeds, exactly
   as today; a function already entered
   today proceeds. Only a member with no credit, on/after Nov 30,
   meets the gate below — share to earn. */
var PP_FN_PENDING = null;
/* CREDIT SUSPENDED (owner's order, 2026-11-27): the credit is off until
   the app is fully working — every function opens freely. Set to false
   to bring the per-function credit gate back. */
var PP_CREDIT_SUSPENDED = true;
function ppEasternToday(){
  try { return new Intl.DateTimeFormat('en-CA', { timeZone: 'America/New_York', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date()); }
  catch (e) { var d = new Date(); return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
}
function ppFnEnter(fn, proceed){
  if (PP_CREDIT_SUSPENDED) { proceed(); return; }
  if (!S) { proceed(); return; }
  if (S.freeNow || S.paid) { proceed(); return; }
  if (S.fnUsed && S.fnUsed[fn] && S.fnDay === ppEasternToday()) { proceed(); return; }
  PP_FN_PENDING = { fn: fn, proceed: proceed };
  var c = creds();
  run('fnEnter', { email: c.email, pin: c.pin, fn: fn }, function(r){
    if (r.state) S = r.state;
    if (r.allowed) {
      var p = PP_FN_PENDING; PP_FN_PENDING = null;
      if (p) p.proceed();
    } else {
      ppShowFnGate(fn);
    }
  }, function(m){
    /* A failed call must not strand the member: the gate can retry the
       entry through its share / refresh paths. */
    ppShowFnGate(fn);
  });
}
function ppShowFnGate(fn){
  if (!PP_FN_PENDING) PP_FN_PENDING = { fn: fn, proceed: function(){ openDoor(fn); } };
  hideAllViews();
  var names = { party: 'Party', centers: 'Event Centers' };
  $('fngTitle').textContent = 'Your credit is finished';
  $('fngDesc').textContent = (names[fn] || 'This function') + ' takes 1 credit a day, and your credit is finished. Share your news to earn credit — one share to a platform earns a day. The news is always free.';
  ppFnGateGrid();
  $('fng_msg').textContent = '';
  $('fnGateView').className = '';
  window.scrollTo(0, 0);
  pillSync();
}
function ppFnGateGrid(){
  var g = $('fngShareGrid'); if (!g) return;
  g.innerHTML = '';
  (S.platforms || []).forEach(function(p){
    var b = document.createElement('button');
    b.textContent = p + ((S.sharedToday || []).indexOf(p) >= 0 ? ' \u2713' : '');
    if ((S.sharedToday || []).indexOf(p) >= 0) b.className = 'done';
    b.onclick = function(){ ppFnGateShare(p); };
    g.appendChild(b);
  });
}
function ppFnGateShare(platform){
  var b = bundleText();
  var intent = INTENTS[platform];
  if (platform === 'WhatsApp') { waStatusOpen(); } else if (intent) { window.open(intent(b.text, b.url), '_blank'); }
  else if (navigator.clipboard) { navigator.clipboard.writeText(b.text.indexOf(b.url) >= 0 ? b.text : (b.text + '\n' + b.url)); }
  var c = creds();
  run('share', { email: c.email, pin: c.pin, platform: platform }, function(r){
    S = r.state;
    if (r.credit > 0) {
      var fn = PP_FN_PENDING ? PP_FN_PENDING.fn : null;
      var proceed = PP_FN_PENDING ? PP_FN_PENDING.proceed : null;
      PP_FN_PENDING = null;
      $('fnGateView').className = 'hidden';
      if (fn && proceed) ppFnEnter(fn, proceed);
      else goHome();
    } else {
      $('fng_msg').textContent = 'Share recorded. Balance: ' + r.credit + ' days — share to a platform you have not used today to earn a day.';
      ppFnGateGrid();
    }
  }, function(m){ $('fng_msg').textContent = m; });
}
function ppFnGateRefresh(){
  var c = creds();
  if (!c.email || !c.pin) { showAuth('login'); return; }
  run('login', c, function(r){
    S = r.state; F = r.feed; doorsSync();
    var fn = PP_FN_PENDING ? PP_FN_PENDING.fn : null;
    var proceed = PP_FN_PENDING ? PP_FN_PENDING.proceed : null;
    if (fn && (S.paid || (S.credit > 0))) {
      PP_FN_PENDING = null;
      $('fnGateView').className = 'hidden';
      ppFnEnter(fn, proceed);
    } else if (fn) {
      ppShowFnGate(fn);
      $('fng_msg').textContent = 'No credit on this account yet — share your news to earn a day, then refresh.';
    } else {
      $('fnGateView').className = 'hidden';
      goHome();
    }
  }, function(m){ $('fng_msg').textContent = m; });
}
function showHome(which){
  /* Per-function credit gate (2026-11-14): entering Party passes the
     daily entry check first; every other section goes straight in. */
  if (which === 'events' && S && DOORS.party) { ppFnEnter('party', function(){ showHome_('events'); }); return; }
  showHome_(which);
}
function showHome_(which){
  ppHeadInNews(false); /* NEWS TOP CLEANUP: manual view switch — restore the app head */
  if (which === 'events' && !DOORS.party) { showStart(); return; } /* Party door gate (phase 1) */
  $('navFeed').className = which === 'feed' ? 'on' : '';
  $('navMarks').className = which === 'marks' ? 'on' : '';
  $('navEvents').className = which === 'events' ? 'on' : '';
  var nb = $('navBuddy'); if (nb) nb.className = which === 'buddy' ? 'on' : '';
  if (which === 'events') {
    /* Full screen switch through the universal reset, like News and
       Profile: the old hand-rolled hide list left startView standing,
       so Party opened UNDER the doors screen and the page dropped
       (owner's tap rule, 2026-11-13). hideAllViews covers everything
       the old list hid (homeView, centersView, centerFormView and —
       via its own list — eventPageView) and lands the member at the
       top. */
    hideAllViews();
    if (typeof EV !== 'undefined') EV.detailId = null;
    $('eventsView').className = ''; ppFlareExempt($('eventsView')); evInit();
    ppTrackEnter('eventsView');
    window.scrollTo(0, 0);
    pillSync();
    return;
  }
  ppHidePages();
  $('homeView').className = '';
  ppTrackEnter('homeView');
  $('feedView').className = which === 'feed' ? '' : 'hidden';
  $('marksView').className = which === 'marks' ? '' : 'hidden';
  if (typeof EV !== 'undefined') EV.detailId = null;
  pillSync();
}
/***** SECTION BUTTONS (v4 front — user-approved design, 2026-10-30) *****/
function secGoNews(){
  showHome('feed');
  var n = $('newsCard');
  if (n) n.scrollIntoView({ block: 'start' });
}
function secGoEvents(){
  showHome('events');
}
function secGoAmendment(){
  /* NO LEAVING THE APP (owner's correction, 2026-11-15): this button used
     to open the website room in a browser tab — inside the app that
     strands the member on the blog with no way back. The room lives
     inside the News shell: enter News at the room section instead. */
  PP_NEWS_GOTO = 'amend';
  openNews();
}
function secDateFmt(ds){
  var p = String(ds || '').split('-');
  if (p.length !== 3) return String(ds || '');
  var d = new Date(Number(p[0]), Number(p[1]) - 1, Number(p[2]));
  if (isNaN(d.getTime())) return String(ds || '');
  var wd = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'][d.getDay()];
  var mo = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'][d.getMonth()];
  return wd + ', ' + mo + ' ' + d.getDate() + ', ' + d.getFullYear();
}
function secEventLine(){
  var list = (typeof EV !== 'undefined' && EV.list) ? EV.list : [];
  if (!list.length) return 'See events closest to you.';
  var pick = null, loc = null;
  try { loc = evLoc(); } catch (e) {}
  if (loc) {
    var best = null;
    list.forEach(function(e){
      if (e.lat === null || e.lng === null || e.lat === '' || e.lng === '' || e.lat === undefined || e.lng === undefined) return;
      var d = evDistMi(loc.lat, loc.lng, Number(e.lat), Number(e.lng));
      if (best === null || d < best.d || (d === best.d && String(e.date) < String(best.e.date))) best = { e: e, d: d };
    });
    if (best) pick = best.e;
  }
  if (!pick) pick = list[0]; /* EV.list arrives from the server sorted by date — soonest first */
  var place = '';
  if (pick.address) {
    var seg = String(pick.address).split(',')[0].replace(/^\s+|\s+$/g, '');
    if (seg && !/^\d/.test(seg)) place = seg; /* venue name leads the address */
  }
  if (!place) place = pick.city || '';
  else if (pick.city && place !== pick.city) place += ', ' + pick.city;
  return pick.title + (place ? ' — ' + place : '') +
    (pick.date ? ' · ' + secDateFmt(pick.date) : '') + (pick.time ? ' · ' + pick.time : '');
}
function secBtnUpdate(){
  var ns = $('secNewsSub');
  if (ns) {
    var latest = (F && F.latest) || [];
    ns.textContent = latest.length ? latest[0].title : 'Latest stories, updated all day.';
  }
  var es = $('secEventSub');
  if (es) es.textContent = secEventLine();
}
function renderHome(){
  doorsSync();
  ppHidePages();
  $('authView').className = 'hidden'; $('managerView').className = 'hidden'; $('homeView').className = '';
  pillSync();
  /* Welcome/credit card replaced by the subscribe bar (Nov 3 design): the
     m_name / m_credit / m_mode elements no longer exist. */
  $('randomBanner').className = (!S.paid && S.mode === 'random') ? 'banner' : 'banner hidden';
  // share grid
  var g = $('shareGrid'); g.innerHTML = '';
  (S.platforms || []).forEach(function(p){
    var b = document.createElement('button');
    b.textContent = p + ((S.sharedToday || []).indexOf(p) >= 0 ? ' ✓' : '');
    if ((S.sharedToday || []).indexOf(p) >= 0) b.className = 'done';
    b.onclick = function(){ doShare(p); };
    g.appendChild(b);
  });
  renderFeed(); renderMarks();
  secBtnUpdate();
  checkGate(); /* share-to-open gate (2026-12-21) */
  /* The Events section button shows the nearest upcoming event — load the same
     events data the Events tab uses (once), then refresh the button line. */
  if (DOORS.party && typeof EV !== 'undefined' && !EV.loaded && !EV._secLoading) {
    EV._secLoading = true;
    run('events', {}, function(r){ EV.list = r.events || []; EV.loaded = true; EV._secLoading = false; secBtnUpdate(); },
      function(){ EV._secLoading = false; });
  }
}
function bundleText(){
  /* One share auto-generates the bundle (owner's order, 2026-11-03):
     10 news headlines, each with its own link under it. The pool is the
     member's own feed first, topped up from the top stories, deduped. */
  var seen = {}, arts = [];
  ((F && F.mine) || []).concat((F && F.top) || []).forEach(function(a){
    var k = a.url || a.title;
    if (!k || seen[k]) return;
    seen[k] = 1; arts.push(a);
  });
  var lines = ['My ProfiloPolitics news:'];
  arts.slice(0, 10).forEach(function(a){
    lines.push('• ' + a.title);
    if (a.url) lines.push(a.url);
  });
  /* The share's single URL (for platforms that take one link): the first
     story that has one (locked stories carry no URL; highly viewed
     stories are never locked), else the site root. */
  var url = 'https://profilopolitics.com';
  for (var i = 0; i < arts.length; i++) { if (arts[i].url) { url = arts[i].url; break; } }
  return { text: lines.join('\n'), url: url };
}
/* WhatsApp Status picture (owner's order, 2026-11-15): for WhatsApp the
   member receives the app advert as a picture, made to be posted on their
   WhatsApp Status. The credit recording in each share path is unchanged —
   only what the member receives for WhatsApp changes. */
function waStatusOpen(){
  $('waPicView').className = '';
  window.scrollTo(0, 0);
}
function waStatusClose(){
  $('waPicView').className = 'hidden';
}
function waStatusSend(){
  var msg = $('wa_msg');
  function fallback(){
    msg.textContent = 'Save the picture instead (the link under the picture), then open WhatsApp, go to Status, tap +, and pick it.';
  }
  try {
    fetch('wa-status-ad.png').then(function(r){ return r.blob(); }).then(function(blob){
      var file = new File([blob], 'profilo-community.png', { type: 'image/png' });
      if (navigator.canShare && navigator.canShare({ files: [file] })) {
        navigator.share({ files: [file] }).then(function(){ msg.textContent = 'Shared. If WhatsApp opened, choose My Status.'; }, function(){ fallback(); });
      } else { fallback(); }
    }, function(){ fallback(); });
  } catch (e) { fallback(); }
}
/* SHARE-TO-OPEN GATE (owner's design, 2026-12-21): after the first
   7 free days, one share of the day's trending news opens the app for
   the day. The server decides (S.shareGate); the share is recorded by
   the same 'share' action as every other share. */
var GATE_AD = 'I am using ProfiloPolitics America to get new informations and see parties this app is so rich: https://app.profilopolitics.com/';
var GATE_IDX = 0;
function gateStory(){
  var list = (S && S.trends && S.trends.length) ? S.trends : ((S && S.trend) ? [S.trend] : []);
  if (!list.length) return {};
  if (GATE_IDX >= list.length) GATE_IDX = 0;
  return list[GATE_IDX];
}
function gateNextStory(){
  var list = (S && S.trends) || [];
  if (list.length > 1) { GATE_IDX = (GATE_IDX + 1) % list.length; }
  var pl = gatePayload();
  $('gateTrendTitle').textContent = pl.title;
  $('gateMsg').textContent = '';
}
function gatePayload(){
  var t = gateStory();
  return { title: t.title || '', url: t.url || '', text: (t.title || '') + '\n' + GATE_AD };
}
function gateOpenTarget(platform, pl){
  var full = pl.text + '\n' + pl.url;
  if (platform === 'WhatsApp') { window.open('https://wa.me/?text=' + encodeURIComponent(full), '_blank'); }
  else if (platform === 'X') { window.open('https://twitter.com/intent/tweet?text=' + encodeURIComponent(full), '_blank'); }
  else if (platform === 'Facebook') { window.open('https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(pl.url) + '&quote=' + encodeURIComponent(GATE_AD), '_blank'); }
  /* Facebook form (owner's approved design, 2026-12-22): the quote is
     his line + the app link ONLY — the story rides as the big card
     Facebook builds from the story link (photo + headline), so the
     headline never appears twice and no link breaks across lines.
     Every other platform keeps the full text as before. */
  else if (platform === 'Telegram') { window.open('https://t.me/share/url?url=' + encodeURIComponent(pl.url) + '&text=' + encodeURIComponent(pl.text), '_blank'); }
  else if (platform === 'Email') { window.open('mailto:?subject=' + encodeURIComponent(pl.title) + '&body=' + encodeURIComponent(full), '_blank'); }
  else if (navigator.clipboard) { navigator.clipboard.writeText(full); }
}
function gateShare(platform){
  var pl = gatePayload();
  gateOpenTarget(platform, pl);
  var c = creds();
  run('share', { email: c.email, pin: c.pin, platform: platform }, function(r){
    if (r && r.state) S = r.state;
    checkGate();
    if (S && !S.shareGate) { renderHome(); }
    else { $('gateMsg').textContent = 'Share recorded — one moment…'; }
  }, function(m){ $('gateMsg').textContent = m; });
}
function checkGate(){
  var g = $('shareGate');
  if (!g) return;
  if (S && S.shareGate) {
    var pl = gatePayload();
    $('gateTrendTitle').textContent = pl.title;
    var nb = $('gateNext');
    if (nb) nb.style.display = ((S.trends || []).length > 1) ? '' : 'none';
    var grid = $('gateGrid'); grid.innerHTML = '';
    (S.platforms || []).forEach(function(p){
      var b = document.createElement('button');
      b.textContent = p;
      b.onclick = function(){ gateShare(p); };
      grid.appendChild(b);
    });
    g.className = '';
    document.body.style.overflow = 'hidden';
  } else {
    g.className = 'hidden';
    document.body.style.overflow = '';
  }
}
function doShare(platform){
  var b = bundleText();
  var intent = INTENTS[platform];
  if (platform === 'WhatsApp') { waStatusOpen(); } else if (intent) { window.open(intent(b.text, b.url), '_blank'); }
  else if (navigator.clipboard) { navigator.clipboard.writeText(b.text.indexOf(b.url) >= 0 ? b.text : (b.text + '\n' + b.url)); }
  var c = creds();
  run('share', { email: c.email, pin: c.pin, platform: platform }, function(r){
    S = r.state;
    $('share_msg').textContent = r.granted > 0 ? ('+' + r.granted + ' day(s) of credit earned. Balance: ' + r.credit + ' days.') : 'Share recorded. Balance: ' + r.credit + ' days.';
    /* Refresh the feed from the server: if this share earned credit, a locked
       member's stories come back unlocked — access opens as soon as credit lands. */
    run('feed', { email: c.email, pin: c.pin }, function(r2){
      S = r2.state; F = r2.feed; closeLock(); renderHome();
    }, function(){ renderHome(); });
  }, function(m){ $('share_msg').textContent = m; });
}
function artHtml(a){
  var img = a.img ? '<img src="' + a.img + '" alt="">' : '';
  if (a.locked) {
    /* Locked story (pay-or-share): renders as a normal card, but there is no link —
       the server never sent the URL. Tapping it opens the pay-or-share panel. */
    return '<div class="art">' + img + '<div><a class="lockedlink" href="#" onclick="return openLocked()">' + a.title +
      '<span class="lockbadge">🔒 LOCKED</span></a>' +
      '<div class="meta">' + (a.cat || '') + (a.views ? ' • ' + a.views + ' views' : '') + (a.date ? ' • ' + a.date : '') +
      ' • Share to access</div></div></div>';
  }
  return '<div class="art">' + img + '<div><a href="' + a.url + '" data-cat="' + (a.cat || '').replace(/"/g, '') + '" onclick="return homeStoryTap(this)">' + a.title + '</a>' +
    '<div class="meta">' + (a.cat || '') + (a.views ? ' • ' + a.views + ' views' : '') + (a.date ? ' • ' + a.date : '') + '</div></div></div>';
}
function openLocked(){
  var p = $('lockPanel');
  if (p) { p.className = 'card'; p.scrollIntoView({ block: 'start' }); }
  return false;
}
function closeLock(){
  var p = $('lockPanel');
  if (p) p.className = 'card hidden';
}
function lockShare(){
  closeLock();
  var sc = $('shareCard');
  if (sc) sc.scrollIntoView({ block: 'start' });
  $('share_msg').textContent = 'Pick a platform below — sharing earns your credit, and your news opens as soon as the credit lands.';
}
function readArt(cat){
  var c = creds();
  if (cat) run('read', { email: c.email, pin: c.pin, category: cat }, function(){});
  return true;
}
var NEWSF = { f: '__latest' };
function setNewsFilter(f){ NEWSF.f = f; renderNews(); }
function renderNews(){
  var chipsEl = $('newsChips'), listEl = $('newsList');
  if (!chipsEl || !listEl) return;
  var latest = (F && F.latest) || [];
  /* Pay-or-share lock (2026-10-30): a credit-out member's feed renders as normal —
     Latest, Highly Viewed and category choices all show. Their chosen-topic stories
     arrive from the server flagged locked (no URL) and render locked via artHtml;
     highly viewed (Random) stories stay open. */
  var cats = (F && F.categories) || [];
  var defs = [{ v: '__latest', t: 'Latest' }, { v: '__top', t: 'Highly Viewed' }]
    .concat(cats.map(function(c){ return { v: c, t: c }; }));
  chipsEl.innerHTML = defs.map(function(d){
    return '<button type="button" class="' + (NEWSF.f === d.v ? 'on' : '') + '" onclick="setNewsFilter(\'' + d.v.replace(/'/g, "\\'") + '\')">' + esc(d.t) + '</button>';
  }).join('');
  var list;
  if (NEWSF.f === '__top') {
    /* Locked members get the server's own highly-viewed set (F.top) here — those
       stories are never locked, so the Random lane stays fully open for them.
       Everyone else keeps the existing latest-by-views behaviour, unchanged. */
    list = (S && S.locked) ? ((F && F.top) || [])
      : latest.slice().sort(function(a, b){ return (b.views || 0) - (a.views || 0); }).slice(0, 20);
  }
  else if (NEWSF.f === '__latest') list = latest;
  else list = latest.filter(function(a){ return a.cat === NEWSF.f; });
  listEl.innerHTML = list.length ? list.map(artHtml).join('') : '<div class="muted">No stories in this choice yet.</div>';
}
function renderFeed(){
  NEWSF.f = '__latest'; /* the app always opens on Latest (the user's order, 2026-10-28) */
  renderNews();
  var mine = (F && F.mine) || [];
  $('mineList').innerHTML = mine.length ? mine.map(artHtml).join('') : '<div class="muted">No stories in your marks yet. Read stories below and the app auto-marks what you like — or set your topics in My Marks.</div>';
  $('mineCard').style.display = ''; /* locked members still SEE their news (locked) — never hide it */
  var cases = (F && F.cases) || [];
  $('caseCard').style.display = cases.length ? '' : 'none';
  $('caseList').innerHTML = cases.map(function(cs){
    var isNew = cs.opened && cs.opened === cs.updated;
    return '<div class="case"><b>' + cs.title + '</b>' + (isNew ? '<span class="new">NEW</span>' : '') +
      '<div class="meta">' + cs.status + ' • updated ' + cs.updated + '</div>' +
      (cs.update_text ? '<div style="font-size:13px;margin-top:3px;">' + cs.update_text + '</div>' : '') +
      (cs.link ? '<div style="margin-top:3px;"><a style="color:#8fc1ff;font-size:13px;" href="' + cs.link + '" onclick="return homeCaseTap(this)">Open case</a></div>' : '') + '</div>';
  }).join('');
}
function renderMarks(){
  var cats = (F && F.categories) || [];
  var topics = (S && S.marks && S.marks.topics) || [];
  $('topicList').innerHTML = cats.map(function(c){
    return '<label class="chk"><input type="checkbox" class="tp" value="' + c + '"' + (topics.indexOf(c) >= 0 ? ' checked' : '') + '> ' + c + '</label>';
  }).join('');
  if (S && S.marks) {
    $('mk_casesNew').checked = !!S.marks.casesNew;
    $('mk_caseUpdates').checked = !!S.marks.caseUpdates;
    $('mk_random').checked = S.marks.random !== false;
  }
}
function saveMarks(){
  var topics = [];
  document.querySelectorAll('.tp').forEach(function(el){ if (el.checked) topics.push(el.value); });
  var c = creds();
  run('marks', { email: c.email, pin: c.pin, marks: { topics: topics, casesNew: $('mk_casesNew').checked, caseUpdates: $('mk_caseUpdates').checked, random: $('mk_random').checked } }, function(r){
    S = r.state; F = r.feed; $('mk_msg').textContent = 'Saved. Your news now follows your marks.';
    renderHome();
  }, function(m){ $('mk_msg').textContent = m; });
}
function showManager(){
  ppHeadInNews(false); /* NEWS TOP CLEANUP: manual view switch — restore the app head */
  ppHidePages();
  $('authView').className = 'hidden'; $('homeView').className = 'hidden'; $('managerView').className = '';
  pillSync();
}
function backAuth(){ showAuth('login'); }
function mgrCall(sub, extra, ok){
  var payload = { pin: $('mg_pin').value, sub: sub };
  for (var k in (extra || {})) payload[k] = extra[k];
  run('manager', payload, ok, function(m){ $('mg_msg').textContent = m; });
}
function mgrLoad(){
  mgrCall('stats', {}, function(r){
    $('mg_msg').textContent = '';
    $('mg_body').className = '';
    $('mg_count').textContent = r.count;
    $('mg_members').innerHTML = '<table><tr><th>Email</th><th>Name</th><th>Credit</th><th>Paid until</th><th>Joined</th></tr>' +
      r.members.map(function(m){ return '<tr><td>' + m.email + '</td><td>' + m.name + '</td><td>' + m.credit + '</td><td>' + (m.paid_until || '—') + '</td><td>' + m.joined + '</td></tr>'; }).join('') + '</table>';
    $('cs_pick').innerHTML = (r.cases || []).map(function(cs){ return '<option value="' + cs.id + '">' + cs.title + '</option>'; }).join('');
  });
}
function mgrAddCase(){
  mgrCall('addCase', { title: $('cs_title').value, status: $('cs_status').value, link: $('cs_link').value }, function(r){
    $('mg_msg').textContent = 'Case added.'; mgrLoad();
  });
}
function mgrUpdateCase(){
  mgrCall('updateCase', { id: $('cs_pick').value, status: $('cs_ustatus').value, update_text: $('cs_utext').value }, function(r){
    $('mg_msg').textContent = 'Update posted.'; mgrLoad();
  });
}
function mgrSetPaid(){
  mgrCall('setPaid', { email: $('pd_email').value, days: Number($('pd_days').value || 30) }, function(r){
    $('mg_msg').textContent = 'Member marked paid.'; mgrLoad();
  });
}
function mgrDiag(){
  $('dg_out').textContent = 'Checking the blog feed…';
  mgrCall('diag', {}, function(r){ $('dg_out').textContent = JSON.stringify(r.diag, null, 1); });
}
/***** EVENTS *****/
var EV = { list: [], loaded: false, byId: {}, open: {}, past: [], pastById: {}, pastLoaded: false, orgName: null, detailId: null };
var EV_TYPE_LABELS = { 'party': 'Party', 'house party': 'House Party', 'sports': 'Sports',
  'concert': 'Concert / Artist Appearance', 'artist appearance': 'Concert / Artist Appearance',
  'community': 'Community', 'rally': 'Rally', 'other': 'Other' };
/***** EVENT FILTERS (added 2026-10-30, the user's order: "group it with the type
 * of events so one can know easily — house party, club party, artist, outside —
 * filter price, filter location miles, all night") *****
 * Events are grouped by kind; the viewer filters by kind, price, when and city.
 * Location/distance uses the existing 📍 location + radius control above —
 * these filters combine with it. Group for party/other is read from the
 * event's own title/address/description words, never invented. Price bands use
 * the first $ amount in the event's own price text; a paid event with no
 * readable amount matches only "Any price" and "Paid". */
var EV_FILTER_KEY = 'pp_ev_filter';
var EV_GROUPS = [ ['all', 'All events'], ['house', 'House party'], ['club', 'Club party'],
  ['party', 'Party'], ['concert', 'Concert / Artist'], ['outdoor', 'Outdoor'],
  ['sports', 'Sports'], ['community', 'Community'], ['other', 'Other'] ];
var EV_GROUP_LABELS = { house: 'House Party', club: 'Club Party', party: 'Party',
  concert: 'Concert / Artist', outdoor: 'Outdoor', sports: 'Sports',
  community: 'Community', other: 'Other' };
var EV_PRICES = [ ['any', 'Any price'], ['free', 'Free'], ['u25', 'Under $25'],
  ['m25', '$25–$50'], ['o50', '$50+'], ['paid', 'Paid'] ];
var EV_WHENS = [ ['any', 'Any time'], ['today', 'Today'], ['tonight', 'Tonight'],
  ['weekend', 'This weekend'], ['late', 'Late night'] ];
function evFilter(){
  var d = { group: 'all', price: 'any', when: 'any', city: '' };
  try { var f = JSON.parse(localStorage.getItem(EV_FILTER_KEY) || 'null');
    if (f) { for (var k in d) { if (f[k]) d[k] = f[k]; } } } catch (e) {}
  return d;
}
function evFiltersActive(f){ return f.group !== 'all' || f.price !== 'any' || f.when !== 'any' || !!f.city; }
function evSetFilter(kind, val){
  var f = evFilter(); f[kind] = val;
  try { localStorage.setItem(EV_FILTER_KEY, JSON.stringify(f)); } catch (e) {}
  evRender();
}
function evClearFilters(){
  try { localStorage.removeItem(EV_FILTER_KEY); } catch (e) {}
  evRender();
}
function evGroup(e){
  var t = evTypeKey(e);
  if (t === 'house party') return 'house';
  if (t === 'concert' || t === 'artist appearance') return 'concert';
  if (t === 'sports') return 'sports';
  if (t === 'community' || t === 'rally') return 'community';
  if (t === 'party' || t === 'other') {
    var s = (String(e.title || '') + ' ' + String(e.address || '')).toLowerCase();
    if (/\bhouse party\b|\bmansion\b|\bvilla\b|\bestate\b/.test(s)) return 'house';
    if (/\boutdoor\b|\bopen air\b|\bpark\b|\bgarden\b|\brooftop\b|\bbeach\b|\bpool party\b|\bbackyard\b|\bblock party\b|\bfairground/.test(s)) return 'outdoor';
    if (/\bnightclub\b|\bclub\b|\bnightlife\b|\blounge\b/.test(s)) return 'club';
    return t === 'party' ? 'party' : 'other';
  }
  return 'other';
}
function evMinPrice(e){
  if (e.price_type !== 'Paid') return 0;
  var m = String(e.price_text || '').match(/\$\s*(\d+(?:\.\d{1,2})?)/);
  return m ? parseFloat(m[1]) : null;
}
function evStartHour(e){
  var m = String(e.time || '').match(/(\d{1,2})(?::(\d{2}))?\s*([AP]M)?/i);
  if (!m) return null;
  var h = parseInt(m[1], 10);
  if (m[3]) { var ap = m[3].toUpperCase(); if (ap === 'PM' && h < 12) h += 12; if (ap === 'AM' && h === 12) h = 0; }
  return h;
}
function evTodayStr(){
  try { return new Date().toLocaleDateString('en-CA', { timeZone: 'America/New_York' }); }
  catch (e) { return ''; }
}
function evPassesFilters(e, f){
  if (f.group !== 'all' && evGroup(e) !== f.group) return false;
  if (f.city && String(e.city || '') !== f.city) return false;
  if (f.price === 'free' && e.price_type === 'Paid') return false;
  if (f.price === 'paid' && e.price_type !== 'Paid') return false;
  if (f.price === 'u25' || f.price === 'm25' || f.price === 'o50') {
    var p = evMinPrice(e);
    if (p === null) return false;
    if (f.price === 'u25' && !(p < 25)) return false;
    if (f.price === 'm25' && !(p >= 25 && p <= 50)) return false;
    if (f.price === 'o50' && !(p > 50)) return false;
  }
  if (f.when === 'today' && e.date !== evTodayStr()) return false;
  if (f.when === 'tonight') {
    var h1 = evStartHour(e);
    if (e.date !== evTodayStr() || h1 === null || h1 < 18) return false;
  }
  if (f.when === 'late') {
    var h2 = evStartHour(e);
    if (h2 === null || h2 < 22) return false;
  }
  if (f.when === 'weekend') {
    var d = new Date(String(e.date || '') + 'T12:00:00');
    if (isNaN(d.getTime())) return false;
    var dow = d.getDay();
    if (dow !== 5 && dow !== 6 && dow !== 0) return false;
    var t0 = new Date(evTodayStr() + 'T12:00:00');
    var diff = (d - t0) / 86400000;
    if (diff < 0 || diff > 7) return false;
  }
  return true;
}
var EV_GROUP_EMOJI = { all: '✨', house: '🏠', club: '🎧', party: '🎉', concert: '🎤', outdoor: '🌳', sports: '🏀', community: '👥', other: '✨' };
var EV_TAB = 'explore';
function evShowTab(tab){
  /* Each tab is its own part (the user's rule, 2026-10-30): Post shows only
     the post form, Explore only the grid, Categories only the list — nothing
     scrolls down to a form sitting below the others. */
  EV_TAB = tab;
  var ex = $('evExplorePane'), cp = $('evCatPane'), pp = $('evPostPane');
  if (ex) ex.className = tab === 'explore' ? '' : 'hidden';
  if (cp) cp.className = tab === 'categories' ? '' : 'hidden';
  if (pp) pp.className = tab === 'post' ? '' : 'hidden';
  var be = $('evTabExplore'), bc = $('evTabCat'), bp = $('evTabPost');
  if (be) be.className = tab === 'explore' ? 'on' : '';
  if (bc) bc.className = tab === 'categories' ? 'on' : '';
  if (bp) bp.className = tab === 'post' ? 'on' : '';
  if (tab === 'categories') evRenderFilters();
  window.scrollTo(0, 0);
}
function evPickGroup(g){
  evSetFilter('group', g);
  evShowTab('explore');
  var v = $('eventsView');
  if (v) v.scrollIntoView();
}
function evRadius2(v){
  var r1 = $('ev_radius');
  if (r1) r1.value = v;
  evRender();
}
function evRenderFilters(){
  var f = evFilter();
  var counts = {};
  (EV.list || []).forEach(function(e){ var g = evGroup(e); counts[g] = (counts[g] || 0) + 1; });
  var cl = $('evCatList');
  if (cl) {
    cl.innerHTML = EV_GROUPS.map(function(o){
      var c = o[0] === 'all' ? (EV.list || []).length : (counts[o[0]] || 0);
      return '<div class="evcatrow' + (f.group === o[0] ? ' on' : '') + '" onclick="evPickGroup(\'' + o[0] + '\')">' +
        '<span class="evcic">' + (EV_GROUP_EMOJI[o[0]] || '✨') + '</span>' +
        '<span class="evcnm">' + esc(o[1]) + '</span>' +
        '<span class="evcct">' + c + '</span><span class="evcar">›</span></div>';
    }).join('');
  }
  function fillSel(id, opts, cur){
    var s = $(id);
    if (!s) return;
    s.innerHTML = opts.map(function(o){
      return '<option value="' + esc(o[0]) + '">' + esc(o[1]) + '</option>';
    }).join('');
    s.value = cur;
  }
  fillSel('ev_priceSel', EV_PRICES, f.price);
  fillSel('ev_whenSel', EV_WHENS, f.when);
  var c = $('ev_city');
  if (c) {
    var cc = {};
    (EV.list || []).forEach(function(e){ if (e.city) cc[e.city] = (cc[e.city] || 0) + 1; });
    var cities = Object.keys(cc).sort(function(a, b){ return cc[b] - cc[a]; }).slice(0, 40);
    var cur = cities.indexOf(f.city) >= 0 ? f.city : '';
    c.innerHTML = '<option value="">All cities</option>' + cities.map(function(x){
      return '<option value="' + esc(x) + '"' + (x === cur ? ' selected' : '') + '>' +
        esc(x) + ' (' + cc[x] + ')</option>';
    }).join('');
  }
  var r2 = $('ev_radius2'), r1 = $('ev_radius');
  if (r2) {
    r2.innerHTML = [['10', '10 miles'], ['25', '25 miles'], ['50', '50 miles'], ['100', '100 miles'], ['all', 'All events']].map(function(o){
      return '<option value="' + o[0] + '">' + o[1] + '</option>';
    }).join('');
    r2.value = r1 ? r1.value : '50';
  }
}
function evFilterNote(shown, total){
  var el = $('evFilterCount');
  if (!el) return;
  var f = evFilter();
  el.innerHTML = 'Showing ' + shown + ' of ' + total + ' events' +
    (evFiltersActive(f) ? ' &nbsp;·&nbsp; <a href="#" style="color:#8fc1ff;" onclick="evClearFilters();return false;">Clear filters</a>' : '');
}
/***** EVENT TASTE — personalization (added 2026-10-28) *****
 * Same law as the news marks: the page AUTO-MARKS from behaviour (learned counts —
 * open = 1, contact = 2, interested = 3; a type/price counts as favoured at >= 2,
 * like news topics), and the viewer can boost/mute the marks — manual wins over learning.
 * The profile lives in localStorage for every viewer; for a logged-in member it also
 * persists server-side (Members.event_taste_json) and merges back on login, taking the
 * stronger signal per type/price. Every interaction is also sent to the server log. */
var EV_TASTE_KEY = 'pp_ev_taste';
var EV_W_CLIENT = { open: 1, contact: 2, interested: 3 };
var EV_CHIP_LABELS = { 'party': 'Parties', 'house party': 'House Parties', 'sports': 'Sports',
  'concert': 'Concerts', 'community': 'Community', 'rally': 'Rallies', 'other': 'Other events' };
function evTaste(){
  var d = { learned: { types: {}, prices: {} }, manual: { types: {}, prices: {} }, saved: [] };
  try {
    var raw = localStorage.getItem(EV_TASTE_KEY);
    if (raw) {
      var t = JSON.parse(raw);
      if (t && typeof t === 'object') {
        if (t.learned) { d.learned.types = t.learned.types || {}; d.learned.prices = t.learned.prices || {}; }
        if (t.manual) { d.manual.types = t.manual.types || {}; d.manual.prices = t.manual.prices || {}; }
        if (t.saved && t.saved.length) d.saved = t.saved;
      }
    }
  } catch (e) {}
  return d;
}
function evSaveTaste(t){ try { localStorage.setItem(EV_TASTE_KEY, JSON.stringify(t)); } catch (e) {} }
function evTasteScore(t, kind, key){
  if ((t.manual[kind] || {})[key] === 'mute') return -1;
  var s = Number((t.learned[kind] || {})[key] || 0);
  if ((t.manual[kind] || {})[key] === 'boost') s += 5;
  return s;
}
function evHasSignal(t){
  var any = false, k;
  ['types', 'prices'].forEach(function(kind){
    for (k in (t.learned[kind] || {})) if (Number(t.learned[kind][k]) > 0) any = true;
    for (k in (t.manual[kind] || {})) any = true;
  });
  return any;
}
function evTypeKey(e){ return String(e.type || 'other').toLowerCase(); }
function evPriceKey(e){ return e.price_type === 'Paid' ? 'Paid' : 'Free'; }
function evFavoured(t, e){
  if ((t.manual.types || {})[evTypeKey(e)] === 'mute') return false;
  if ((t.manual.prices || {})[evPriceKey(e)] === 'mute') return false;
  return evTasteScore(t, 'types', evTypeKey(e)) >= 2 || evTasteScore(t, 'prices', evPriceKey(e)) >= 2;
}
function evMergeServerTaste(st){
  if (!st || typeof st !== 'object') return;
  var t = evTaste();
  ['types', 'prices'].forEach(function(kind){
    var lt = t.learned[kind] || {}, sl = (st.learned && st.learned[kind]) || {};
    var out = {};
    Object.keys(lt).forEach(function(k){ out[k] = lt[k]; });
    Object.keys(sl).forEach(function(k){ out[k] = Math.max(Number(out[k] || 0), Number(sl[k] || 0)); });
    t.learned[kind] = out;
    var lm = t.manual[kind] || {}, sm = (st.manual && st.manual[kind]) || {};
    var mo = {};
    Object.keys(sm).forEach(function(k){ mo[k] = sm[k]; });
    Object.keys(lm).forEach(function(k){ mo[k] = lm[k]; });
    t.manual[kind] = mo;
  });
  evSaveTaste(t);
}
function evMergeServerSaved(ids){
  /* Package 4: the server copy of a member's saves is the durable one.
     On every sign-in the server list (state.savedEvents) is UNIONED into
     the local taste cache — never replaced — so a save made on this
     device just before sign-in completes is not lost; localStorage is
     demoted to the write-through cache the list renders from.
     Migration (design §5): ids this device holds that the server list
     lacked are lifted with ONE evSavedSet call carrying the union list
     (the server INSERT IGNOREs — it can add, never delete). The reply
     carries the full server list, which this function merges again and
     finds nothing left to lift — so the lift fires once per member, with
     no flag and no prompt. Without a server list (no sign-in state),
     nothing is merged and nothing is lifted. */
  if (!ids || Object.prototype.toString.call(ids) !== '[object Array]') return;
  var server = {};
  ids.forEach(function(id){ server[String(id)] = true; });
  var t = evTaste();
  var changed = false;
  ids.forEach(function(id){
    id = String(id);
    if (t.saved.indexOf(id) < 0) { t.saved.push(id); changed = true; }
  });
  if (changed) evSaveTaste(t);
  var missing = t.saved.filter(function(id){ return !server[String(id)]; });
  if (missing.length) {
    var c = creds();
    if (c.email && c.pin) {
      run('evSavedSet', { email: c.email, pin: c.pin, saved: t.saved.slice() },
        function(r){ if (r && r.savedEvents) evMergeServerSaved(r.savedEvents); }, function(){});
    }
  }
}
function evTasteHit(action, e, rerenderList){
  var t = evTaste();
  var w = EV_W_CLIENT[action] || 0;
  if (w > 0) {
    t.learned.types[evTypeKey(e)] = Math.min(999, Number(t.learned.types[evTypeKey(e)] || 0) + w);
    t.learned.prices[evPriceKey(e)] = Math.min(999, Number(t.learned.prices[evPriceKey(e)] || 0) + w);
    evSaveTaste(t);
  }
  var c = creds();
  run('evInteract', { email: c.email, pin: c.pin, event_id: e.id, action: action, type: e.type, price_type: e.price_type },
    function(r){ if (r && r.eventTaste) { evMergeServerTaste(r.eventTaste); evRenderTaste(); } }, function(){});
  evRenderTaste();
  if (rerenderList) evRender();
}
function evOpen(id){
  var e = EV.byId[id];
  if (!e) return false;
  if (!EV.open[id]) { EV.open[id] = true; evTasteHit('open', e, true); }
  return false;
}
function evContact(id){
  var e = EV.byId[id];
  if (e) evTasteHit('contact', e, false);
  return true;
}
function evInterested(id){
  var e = EV.byId[id];
  if (!e) return;
  var t = evTaste();
  var i = t.saved.indexOf(id);
  if (i >= 0) {
    t.saved.splice(i, 1); evSaveTaste(t);
    var c = creds();
    run('evInteract', { email: c.email, pin: c.pin, event_id: id, action: 'uninterested', type: e.type, price_type: e.price_type }, function(){}, function(){});
    evRenderTaste(); evRender();
  } else {
    t.saved.push(id); evSaveTaste(t);
    evTasteHit('interested', e, true);
  }
}
function evChipTap(kind, key){
  var t = evTaste();
  var cur = (t.manual[kind] || {})[key];
  if (!cur) t.manual[kind][key] = 'boost';
  else if (cur === 'boost') t.manual[kind][key] = 'mute';
  else delete t.manual[kind][key];
  evSaveTaste(t);
  var c = creds();
  if (c.email && c.pin) {
    run('evTasteSet', { email: c.email, pin: c.pin, taste: { learned: t.learned, manual: t.manual } },
      function(r){ if (r && r.eventTaste) evMergeServerTaste(r.eventTaste); }, function(){});
  }
  evRenderTaste(); evRender();
}
function evRenderTaste(){
  var t = evTaste();
  var hint = $('ev_tasteHint');
  if (hint) hint.className = evHasSignal(t) ? 'hidden' : 'muted';
  var box = $('evTasteBox'), chips = $('evTasteChips');
  if (!box || !chips) return;
  function chip(kind, key, label){
    var man = (t.manual[kind] || {})[key];
    var n = Number((t.learned[kind] || {})[key] || 0);
    var cls = 'chip' + (man === 'boost' ? ' boost' : '') + (man === 'mute' ? ' mute' : '');
    return '<button type="button" class="' + cls + '" onclick="evChipTap(\'' + kind + '\',\'' + key.replace(/'/g, '') + '\')">' +
      (man === 'boost' ? '★ ' : '') + esc(label) + (n > 0 ? ' ×' + n : '') + (man === 'mute' ? ' (muted)' : '') + '</button>';
  }
  var html = '', seen = {};
  Object.keys(t.learned.types).forEach(function(k){ seen['t:' + k] = 1; html += chip('types', k, EV_CHIP_LABELS[k] || k); });
  Object.keys(t.manual.types).forEach(function(k){ if (!seen['t:' + k]) html += chip('types', k, EV_CHIP_LABELS[k] || k); });
  var pseen = {};
  Object.keys(t.learned.prices).forEach(function(k){ pseen[k] = 1; html += chip('prices', k, k === 'Paid' ? 'Paid events' : 'Free events'); });
  Object.keys(t.manual.prices).forEach(function(k){ if (!pseen[k]) html += chip('prices', k, k === 'Paid' ? 'Paid events' : 'Free events'); });
  box.className = html ? '' : 'hidden';
  if (html) box.style.marginBottom = '4px';
  chips.innerHTML = html;
}
function evLoc(){
  try {
    var la = localStorage.getItem('pp_ev_lat'), ln = localStorage.getItem('pp_ev_lng');
    if (la !== null && ln !== null && la !== '' && ln !== '') {
      return { lat: parseFloat(la), lng: parseFloat(ln), label: localStorage.getItem('pp_ev_label') || 'Your location' };
    }
  } catch (e) {}
  return null;
}
function evSaveLoc(lat, lng, label){
  try {
    localStorage.setItem('pp_ev_lat', String(lat));
    localStorage.setItem('pp_ev_lng', String(lng));
    localStorage.setItem('pp_ev_label', label || 'Your location');
  } catch (e) {}
}

/* PARTY USES THE DOOR POSTAL CODE (user, 2026-11-16): the location is
   collected ONCE at the door and kept on the profile — Party takes it
   from there instead of asking again on its own page. Seeds only when
   the member has not set a Party place of his own; an explicit Change
   (evClearLocation) is never overridden within the same page session. */
var EV_SEED_TRIED = false;
function evSeedLocFromPostal(){
  if (EV_SEED_TRIED) return;
  if (evLoc()) return;
  var p = (typeof ctPostal === 'function') ? ctPostal() : '';
  if (!p) return;
  EV_SEED_TRIED = true;
  run('geocodePlace', { query: p }, function(r){
    if (r && typeof r.lat === 'number' && typeof r.lng === 'number') {
      evSaveLoc(r.lat, r.lng, p);
      evSyncLocUI(); evRender();
    }
  }, function(){});
}

function evClearLocation(){
  try { localStorage.removeItem('pp_ev_lat'); localStorage.removeItem('pp_ev_lng'); localStorage.removeItem('pp_ev_label'); } catch (e) {}
  evSyncLocUI(); evRender();
}
function evSyncLocUI(){
  var loc = evLoc();
  $('ev_locBox').className = loc ? 'hidden' : '';
  $('ev_locSet').className = loc ? '' : 'hidden';
  if (loc) $('ev_locLabel').textContent = loc.label;
}
function evInit(){
  evSeedLocFromPostal();
  evSyncLocUI();
  if (!EV.pastLoaded) {
    run('pastEvents', {}, function(r){ EV.past = r.events || []; EV.pastLoaded = true; evRenderPast(); }, function(){});
  }
  if (EV.loaded) { evRender(); return; }
  run('events', {}, function(r){ EV.list = r.events || []; EV.loaded = true; evRender(); },
    function(m){ $('evList').innerHTML = '<div class="muted">' + m + '</div>'; });
}
function evUseLocation(){
  if (!navigator.geolocation) { $('ev_locMsg').textContent = 'This device cannot share its location — type your city or ZIP instead.'; return; }
  $('ev_locMsg').textContent = 'Getting your location…';
  navigator.geolocation.getCurrentPosition(function(pos){
    evSaveLoc(pos.coords.latitude, pos.coords.longitude, 'My current location');
    $('ev_locMsg').textContent = '';
    evSyncLocUI(); evRender();
  }, function(err){
    $('ev_locMsg').textContent = 'Location was not shared — type your city or ZIP instead.';
  }, { timeout: 12000, maximumAge: 600000 });
}
function evSetPlace(){
  var q = $('ev_place').value.replace(/^\s+|\s+$/g, '');
  if (!q) { $('ev_locMsg').textContent = 'Type a city or ZIP/postal code first.'; return; }
  $('ev_locMsg').textContent = 'Finding ' + q + '…';
  run('geocodePlace', { query: q }, function(r){
    evSaveLoc(r.lat, r.lng, q);
    $('ev_locMsg').textContent = '';
    evSyncLocUI(); evRender();
  }, function(m){ $('ev_locMsg').textContent = m; });
}
function evDistMi(la1, ln1, la2, ln2){
  var R = 3958.8, rad = Math.PI / 180;
  var dLa = (la2 - la1) * rad, dLn = (ln2 - ln1) * rad;
  var a = Math.sin(dLa / 2) * Math.sin(dLa / 2) + Math.cos(la1 * rad) * Math.cos(la2 * rad) * Math.sin(dLn / 2) * Math.sin(dLn / 2);
  return 2 * R * Math.asin(Math.sqrt(a));
}
function esc(s){
  return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}
function evCard(e){
  var price = e.price_type === 'Paid'
    ? '<span class="badge paid">PAID' + (e.price_text ? ' · ' + esc(e.price_text) : '') + '</span>'
    : '<span class="badge free">FREE</span>';
  var src = e.posted_by === 'profilopolitics' ? 'Posted by ProfiloPolitics' : 'Posted by the organizer';
  var when = '<span class="evwhen">' + esc(evDateShort(e.date)) + (e.time ? ' · ' + esc(e.time) : '') + '</span>';
  var where = esc([e.city, e.region].filter(Boolean).join(', '));
  var dist = (typeof e._dist === 'number')
    ? ' · <span class="dist">' + (e._dist < 0.1 ? 'under 0.1' : e._dist.toFixed(1)) + ' mi away</span>' : '';
  /* Package 3b: the poster slot is always emitted — the flat group tile
     stands behind the photo, so a photo-less event shows a deliberate
     tile (never an empty gap); in the Explore list CSS §7b lays the
     slot photo-left, on the event page the photo keeps its old style. */
  var evg = evGroup(e);
  var flyer = '<div class="evph evg-' + evg + '" style="cursor:pointer;" onclick="evOpenDetail(\'' + e.id + '\')"><span class="emo">' + (EV_GROUP_EMOJI[evg] || '✨') + '</span>' +
    (e.flyer_url ? '<img class="flyer" src="' + esc(e.flyer_url) + '" alt="" onerror="this.style.display=\'none\'">' : '') +
    '<span class="evdatepill">' + esc(evDateShort(e.date)) + (e.time ? ' · ' + esc(e.time) : '') + '</span></div>';
  var contact = '';
  if (e.organizer_contact) {
    var c = e.organizer_contact;
    var isUrl = /^https?:\/\//i.test(c);
    var href = isUrl ? c : (/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(c) ? 'mailto:' + c : 'tel:' + c.replace(/[^+\d]/g, ''));
    var orgName = e.organizer_name
      ? '<a class="orglink" href="#" onclick="return evOrganizerByEvent(\'' + e.id + '\')">' + esc(e.organizer_name) + '</a>'
      : '—';
    /* 2026-11-13: a web address is the link, never the printed label — the raw URL used to wrap as text on the card, and its query string read as a false date range. */
    contact = '<div class="meta">Organizer: ' + orgName + ' · <a style="color:#8fc1ff;" href="' + esc(href) + '" target="_blank" onclick="evContact(\'' + e.id + '\')">' + esc(isUrl ? 'Event page & tickets' : c) + '</a></div>';
  }
  var desc = '';
  if (e.description) {
    var full = String(e.description);
    if (full.length > 160 && !EV.open[e.id]) {
      desc = '<div style="font-size:14px;margin-top:5px;">' + esc(full.slice(0, 160)) + '… <a href="#" style="color:#8fc1ff;" onclick="return evOpen(\'' + e.id + '\')">More</a></div>';
    } else {
      desc = '<div style="font-size:14px;margin-top:5px;">' + esc(full) + '</div>';
    }
  }
  var intBtn = '<div class="brow" style="margin-top:8px;"><button type="button" class="' + (e._saved ? 'evint on' : 'ghost evint') +
    '" onclick="evInterested(\'' + e.id + '\')">' + (e._saved ? '★ Interested — saved' : '☆ I\'m interested') + '</button>' +
    '<button type="button" class="ghost evint" onclick="evWantBuddy(\'' + e.id + '\')">🎉 I want a party buddy</button></div>';
  var typeLabel = EV_GROUP_LABELS[evGroup(e)] || EV_TYPE_LABELS[e.type] || e.type || 'Event';
  var placeText = e.address ? esc(e.address) : where;
  var placeRow = (placeText || dist)
    ? '<div class="evfrow evplace">' + (placeText ? placeText + dist : dist.replace(' · ', '')) + '</div>' : '';
  return '<div class="ev"><div class="ttl" style="cursor:pointer;" onclick="evOpenDetail(\'' + e.id + '\')">' + esc(e.title) + '</div>' + flyer +
    '<div class="evfacts">' +
    '<div class="evfrow">' + when + '<span class="evtype"> · ' + esc(typeLabel) + '</span></div>' +
    placeRow +
    '<div class="evfrow">' + price + '</div>' +
    '<div class="evsrc">' + src + (e.verified === 'yes' ? ' · ✓ Verified' : '') + '</div>' +
    '</div>' +
    desc + contact + intBtn + '</div>';
}
function evSections_(arr){
  var picked = arr.filter(function(e){ return e._foryou; });
  if (!picked.length) return arr.map(evCard).join('');
  var rest = arr.filter(function(e){ return !e._foryou; });
  var h = '<div class="evsec">Picked for you</div>' + picked.map(evCard).join('');
  if (rest.length) h += '<div class="evsec">More events</div>' + rest.map(evCard).join('');
  return h;
}
function evSavedStripHtml(list){
  /* Package 4: the "★ Saved" strip — the member's saved, still-upcoming
     events at the very top of the Party list, above Picked for you, in
     the same card shape as the list itself (photo-left in Explore, with
     the same Interested button, so unsave works right there). Built from
     the loaded list — live + upcoming only — filtered by the saved ids
     (e._saved, set by evRender from the taste cache the server now
     re-floors at every sign-in). It is also the in-app half of the
     day-before reminder: in its last days a saved event sits in the
     member's face whenever they open Party. Renders nothing at all when
     the member has no saves in the list. */
  var saved = (list || []).filter(function(e){ return e._saved; });
  if (!saved.length) return '';
  return '<div class="evsec">★ Saved</div>' + saved.map(evCard).join('');
}
function evDateShort(ds){
  var d = new Date(String(ds || '') + 'T12:00:00');
  if (isNaN(d.getTime())) return String(ds || '');
  return d.toLocaleDateString('en-US', { weekday: 'short' }) + ', ' +
    d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
}
function evPriceShort(e){
  if (e.price_type !== 'Paid') return 'Free';
  var m = String(e.price_text || '').match(/\$\s*(\d+(?:\.\d{1,2})?)/);
  if (!m) return 'Paid';
  var v = Math.round(parseFloat(m[1]));
  return v === 0 ? 'Free' : '$' + String(v);
}
function evBadge(e){
  var today = evTodayStr();
  if (e.date === today) {
    var h = evStartHour(e);
    return (h !== null && h >= 17) ? 'Tonight' : 'Today';
  }
  var tmr = new Date(today + 'T12:00:00');
  tmr.setDate(tmr.getDate() + 1);
  if (e.date === tmr.toLocaleDateString('en-CA')) return 'Tomorrow';
  if (e._foryou) return '★ For you';
  return '';
}
function evTile(e){
  var g = evGroup(e);
  var label = EV_GROUP_LABELS[g] || e.type || 'Event';
  var bdg = evBadge(e);
  var img = e.flyer_url ? '<img src="' + esc(e.flyer_url) + '" alt="" onerror="this.remove()">' : '';
  var poster = '<div class="evposter evg-' + g + '">' + img +
    (bdg ? '<span class="bdg">' + esc(bdg) + '</span>' : '') +
    (e.flyer_url ? '' : '<span class="emo">' + (EV_GROUP_EMOJI[g] || '✨') + '</span>' +
      '<span class="pt">' + esc(e.title) + '</span>' +
      '<span class="ps">' + esc(label) + (e.city ? ' · ' + esc(e.city) : '') + '</span>') +
    '</div>';
  var l2 = evDateShort(e.date) + (e.city ? ' · ' + esc(e.city) : '') +
    (typeof e._dist === 'number' ? ' · ' + (e._dist < 0.1 ? 'under 0.1' : e._dist.toFixed(1)) + ' mi' : '');
  return '<div class="evtile" onclick="evOpenDetail(\'' + e.id + '\')">' + poster +
    '<div class="l1">' + esc(evPriceShort(e)) + ' · ' + esc(e.title) + '</div>' +
    '<div class="l2">' + l2 + '</div></div>';
}
function evGridSections_(arr){
  var picked = arr.filter(function(e){ return e._foryou; });
  if (!picked.length) return '<div class="evgrid">' + arr.map(evTile).join('') + '</div>';
  var rest = arr.filter(function(e){ return !e._foryou; });
  var h = '<div class="evsec">Picked for you</div><div class="evgrid">' + picked.map(evTile).join('') + '</div>';
  if (rest.length) h += '<div class="evsec">More events</div><div class="evgrid">' + rest.map(evTile).join('') + '</div>';
  return h;
}
function evOpenDetail(id){
  var e = EV.byId[id];
  if (!e) return;
  EV.detailId = id;
  if (!EV.open[id]) { EV.open[id] = true; evTasteHit('open', e, false); }
  evRenderPage();
  $('eventsView').className = 'hidden';
  $('eventPageView').className = '';
  window.scrollTo(0, 0);
  pillSync();
}
function evRenderPage(){
  var pb = $('evPageBody');
  var e = EV.detailId ? EV.byId[EV.detailId] : null;
  if (!pb || !e) return;
  var locD = evLoc();
  if (locD && e.lat !== null && e.lng !== null && e.lat !== '' && e.lng !== '') {
    e._dist = evDistMi(locD.lat, locD.lng, Number(e.lat), Number(e.lng));
  }
  pb.innerHTML = evCard(e) + '<div id="evBuddyBox"></div>';
  buddyLoad(e.id);
  buddyPollStart();
}
function evCloseDetail(){
  buddyPollStop();
  ppStopMedia();
  EV.detailId = null;
  $('eventPageView').className = 'hidden';
  $('eventsView').className = '';
  window.scrollTo(0, 0);
  pillSync();
}
/* ---------------- Party Buddy (event page) ----------------
   Offers + requests for THIS event. v2: no contact details anywhere —
   matched members chat inside the app (buddyChatHtml), at most 2 open
   chats per member, either side can end a chat. */
var BUDDY = { eventId: null, data: null, askOpen: '', postOpen: false, wantPost: false, timer: null };
/* Party Buddy lives INSIDE each event (the user's rule, 2026-10-30) — the
   "I want a party buddy" button beside "I'm interested" opens the event page
   (if not already on it) and takes the member straight to the offer form. */
function evWantBuddy(id){
  if (EV.detailId !== id) evOpenDetail(id);
  BUDDY.wantPost = true;
  if (BUDDY.data && BUDDY.eventId === id) {
    BUDDY.wantPost = false;
    BUDDY.postOpen = true;
    buddyRender();
    buddyScroll();
  }
}
function buddyScroll(){
  var b = $('evBuddyBox');
  if (b) b.scrollIntoView({ block: 'start', behavior: 'smooth' });
}
function buddyLoad(eventId, silent){
  BUDDY.eventId = eventId;
  var box = $('evBuddyBox');
  if (!box) return;
  var c = creds();
  if (!c.email || !c.pin) { box.innerHTML = ''; return; }
  if (!silent) box.innerHTML = '<div class="buddywrap"><div class="buddyhead">🎉 Party Buddy — this event</div><div class="buddysub">Loading…</div></div>';
  run('buddyGet', { email: c.email, pin: c.pin, event_id: eventId }, function(r){
    BUDDY.data = r;
    if (BUDDY.wantPost) {
      BUDDY.wantPost = false;
      BUDDY.postOpen = true;
      buddyRender();
      buddyScroll();
    } else {
      buddyRender();
    }
  }, function(msg){
    if (!silent) box.innerHTML = '<div class="buddywrap"><div class="buddyhead">🎉 Party Buddy — this event</div><div class="bmsg">' + esc(msg) + '</div></div>';
  });
}
/* While an event page is open, keep its buddy chats fresh (20s). Typed text
   and focus are preserved across refreshes by buddyRender. */
function buddyPollStart(){
  buddyPollStop();
  BUDDY.timer = setInterval(function(){
    if (BUDDY.eventId && $('eventPageView') && $('eventPageView').className !== 'hidden') buddyLoad(BUDDY.eventId, true);
    else buddyPollStop();
  }, 20000);
}
function buddyPollStop(){
  if (BUDDY.timer) { clearInterval(BUDDY.timer); BUDDY.timer = null; }
}
function buddyApply(r){ BUDDY.data = r; BUDDY.askOpen = ''; BUDDY.postOpen = false; buddyRender(); }
function buddyErr(msg){
  var el = $('bf_msg');
  if (el) { el.textContent = msg; el.scrollIntoView({ block: 'nearest' }); }
}
function buddyCall(action, payload){
  var c = creds();
  payload.email = c.email; payload.pin = c.pin;
  run(action, payload, buddyApply, buddyErr);
}
function buddyRender(){
  var box = $('evBuddyBox');
  if (!box || !BUDDY.data) return;
  /* Preserve anything being typed (chat boxes, forms) across re-renders. */
  var keep = {}, focusId = '';
  box.querySelectorAll('.bkeep').forEach(function(el){ keep[el.id] = el.value; });
  if (document.activeElement && document.activeElement.id) focusId = document.activeElement.id;
  var offers = BUDDY.data.offers || [];
  var mine = null;
  offers.forEach(function(o){ if (o.mine) mine = o; });
  var openChats = BUDDY.data.openChats || 0, chatCap = BUDDY.data.chatCap || 2;
  var h = '<div class="buddywrap"><div class="buddyhead">🎉 Party Buddy — this event</div>'
    + '<div class="buddysub">Don\'t go alone. No numbers are shared — matched buddies chat here, inside the app.</div>'
    + '<div class="bmsg" id="bf_msg"></div>';
  if (mine) h += buddyMineHtml(mine);
  offers.forEach(function(o){ if (!o.mine) h += buddyOfferHtml(o); });
  if (!offers.length) h += '<div class="buddysub" style="margin-top:10px;">Nobody has posted an offer yet — be the first.</div>';
  if (!mine) {
    if (openChats >= chatCap) {
      h += '<div class="bslots">💬 You have <b>' + openChats + ' of ' + chatCap + '</b> buddy chats open. End one of them to post a new offer.</div>';
    } else if (BUDDY.postOpen) {
      h += '<div class="bform">'
        + '<div class="bname">Your offer</div>'
        + '<textarea class="bin bkeep" id="bf_note" rows="2" placeholder="Say it in your own words — e.g. I\'m going solo, looking for someone to roll with."></textarea>'
        + '<div class="brow"><button onclick="buddyPost()">Post my offer</button>'
        + '<button class="bbtn2" onclick="BUDDY.postOpen=false;buddyRender();">Cancel</button></div></div>';
    } else {
      h += '<button style="width:100%;margin-top:14px;" onclick="BUDDY.postOpen=true;buddyRender();">I need a buddy — post my offer</button>';
    }
  }
  if (openChats > 0) h += '<div class="bslots">💬 You have <b>' + openChats + ' of ' + chatCap + '</b> buddy chats open across all events.</div>';
  h += '<div class="block-note">🔒 Chats stay in the app — nobody sees your number. Either side can tap End chat at any time. Meet at the event venue, where other people are.</div></div>';
  box.innerHTML = h;
  Object.keys(keep).forEach(function(id){ var el = $(id); if (el) el.value = keep[id]; });
  if (focusId && keep[focusId] !== undefined) { var f = $(focusId); if (f) { f.focus(); try { f.setSelectionRange(f.value.length, f.value.length); } catch (e) {} } }
}
function buddyWantsText(o){
  var left = o.wants - (o.accepted || 0);
  if (left <= 0) return 'FULL';
  return o.wants === 1 ? 'WANTS 1 BUDDY' : ('WANTS ' + left + ' MORE');
}
function buddyTime(at){
  var t = String(at || '').slice(11, 16);
  if (!/^\d{2}:\d{2}$/.test(t)) return '';
  var hh = parseInt(t.slice(0, 2), 10), mm = t.slice(3, 5);
  var ap = hh >= 12 ? 'PM' : 'AM'; hh = hh % 12; if (hh === 0) hh = 12;
  return hh + ':' + mm + ' ' + ap;
}
/* The in-app chat of one match — messages, the send row, and End chat
   (either side). An ended chat stays readable but takes no new messages. */
function buddyChatHtml(chat, otherName){
  if (!chat) return '';
  var h = '<div class="bmatch"><div class="bwho"><span class="bav">' + esc((otherName || 'M').charAt(0).toUpperCase()) + '</span>'
    + '<span class="bname">You\'re matched with ' + esc(otherName) + '</span>'
    + (chat.open ? '<button class="bend" style="margin-left:auto;" onclick="buddyEndChat(\'' + chat.requestId + '\')">End chat</button>' : '')
    + '</div>';
  if (chat.open) {
    h += '<div class="buddysub" style="margin-top:4px;">Buddy chat is open — plan where to meet, right here.</div><div class="bchat">';
    (chat.messages || []).forEach(function(mm){
      h += '<div class="bcmsg' + (mm.mine ? ' me' : '') + '">' + esc(mm.text) + '<span class="bctime">' + esc(buddyTime(mm.at)) + '</span></div>';
    });
    if (!(chat.messages || []).length) h += '<div class="buddysub">No messages yet — say hi.</div>';
    h += '</div><div class="bchatrow"><input class="bin bkeep" id="bc_in_' + chat.requestId + '" type="text" placeholder="Message ' + esc(otherName) + '…" onkeydown="if(event.key===\'Enter\'){buddyChatSend(\'' + chat.requestId + '\');}">'
      + '<button onclick="buddyChatSend(\'' + chat.requestId + '\')">Send</button></div>';
  } else {
    h += '<div class="buddysub" style="margin-top:4px;">This chat has ended.</div>';
    if ((chat.messages || []).length) {
      h += '<div class="bchat">';
      chat.messages.forEach(function(mm){
        h += '<div class="bcmsg' + (mm.mine ? ' me' : '') + '">' + esc(mm.text) + '<span class="bctime">' + esc(buddyTime(mm.at)) + '</span></div>';
      });
      h += '</div>';
    }
  }
  return h + '</div>';
}
function buddyChatSend(reqId){
  var inp = $('bc_in_' + reqId);
  var text = inp ? inp.value : '';
  if (!String(text).replace(/^\s+|\s+$/g, '')) return;
  buddyCall('buddySend', { request_id: reqId, text: text });
}
function buddyEndChat(reqId){ buddyCall('buddyEnd', { request_id: reqId }); }

function buddyOfferHtml(o){
  var h = '<div class="boffer"><div class="bwho"><span class="bav">' + esc((o.name || 'M').charAt(0).toUpperCase()) + '</span>'
    + '<span class="bname">' + esc(o.name) + '</span><span class="bwants">' + buddyWantsText(o) + '</span></div>'
    + '<div class="bnote">“' + esc(o.note) + '”</div>';
  if (o.myStatus === 'accepted') {
    h += buddyChatHtml(o.chat, o.name);
  } else if (o.myStatus === 'pending') {
    h += '<div class="buddysub" style="margin-top:8px;">Request sent — waiting for ' + esc(o.name) + ' to answer.</div>'
      + '<button class="bbtn2" onclick="buddyCancel(\'' + o.myRequestId + '\')">Cancel my request</button>';
  } else if (o.myStatus === 'declined') {
    h += '<div class="buddysub" style="margin-top:8px;">' + esc(o.name) + ' didn\'t accept this time.</div>';
  } else {
    if (o.myStatus === 'ended') h += buddyChatHtml(o.chat, o.name);
    if ((o.accepted || 0) >= (o.wants || 1)) {
      h += '<div class="buddysub" style="margin-top:8px;">' + esc(o.name) + ' already has a buddy for this one.</div>';
    } else if (BUDDY.askOpen === o.id) {
      h += '<div class="bform"><textarea class="bin bkeep" id="bf_msg_' + o.id + '" rows="2" placeholder="A short line — e.g. I\'m down, let\'s link up."></textarea>'
        + '<div class="brow"><button class="bbtn" onclick="buddyAsk(\'' + o.id + '\')">Send request</button>'
        + '<button class="bbtn2" onclick="BUDDY.askOpen=\'\';buddyRender();">Cancel</button></div></div>';
    } else {
      h += '<button class="bbtn" onclick="BUDDY.askOpen=\'' + o.id + '\';buddyRender();">Ask to go together</button>';
    }
  }
  return h + '</div>';
}
function buddyMineHtml(o){
  var h = '<div class="boffer"><div class="bwho"><span class="bav me">' + esc((o.name || 'M').charAt(0).toUpperCase()) + '</span>'
    + '<span class="bname">Your offer</span><span class="bwants">' + buddyWantsText(o) + '</span></div>'
    + '<div class="bnote">“' + esc(o.note) + '”</div>';
  var reqs = o.requests || [];
  var pend = reqs.filter(function(r){ return r.status === 'pending'; });
  var acc = reqs.filter(function(r){ return r.status === 'accepted'; });
  var ended = reqs.filter(function(r){ return r.status === 'ended'; });
  if (pend.length) {
    h += '<div class="evsec">Requests for you</div>';
    pend.forEach(function(r){
      h += '<div class="breq"><div class="bwho"><span class="bav">' + esc((r.name || 'M').charAt(0).toUpperCase()) + '</span><span class="bname">' + esc(r.name) + '</span></div>'
        + (r.message ? '<div class="bnote">“' + esc(r.message) + '”</div>' : '')
        + '<div class="brow" style="margin-top:8px;"><button class="baccept" onclick="buddyRespond(\'' + r.id + '\',true)">Accept</button>'
        + '<button class="bbtn2" style="margin-top:0;" onclick="buddyRespond(\'' + r.id + '\',false)">No thanks</button></div></div>';
    });
  }
  acc.forEach(function(r){ h += buddyChatHtml(r.chat, r.name); });
  ended.forEach(function(r){ h += buddyChatHtml(r.chat, r.name); });
  if (!pend.length && !acc.length && !ended.length) h += '<div class="buddysub" style="margin-top:8px;">No requests yet — your offer is live for members on this event.</div>';
  h += '<button class="bbtn2" onclick="buddyRemove(\'' + o.id + '\')">Take down my offer</button>';
  return h + '</div>';
}
function buddyPost(){
  var note = ($('bf_note') || {}).value || '';
  buddyCall('buddyOffer', { event_id: BUDDY.eventId, note: note, wants: 1 });
}
function buddyAsk(offerId){
  var msg = ($('bf_msg_' + offerId) || {}).value || '';
  buddyCall('buddyRequest', { offer_id: offerId, message: msg });
}
function buddyRespond(reqId, accept){ buddyCall('buddyRespond', { request_id: reqId, accept: accept ? 1 : 0 }); }
function buddyRemove(offerId){ buddyCall('buddyRemove', { offer_id: offerId }); }
function buddyCancel(reqId){ buddyCall('buddyCancel', { request_id: reqId }); }
/* ---------------- Party Buddy management helpers ----------------
   NOTE (2026-10-30): the user ruled Party Buddy must NOT be an outside
   section — it lives inside each event only. The My-Buddy view was removed;
   members manage offers/requests on the event page itself. */
function buddyMineLoad(){
  var body = $('buddyMineBody');
  if (!body) return;
  var c = creds();
  if (!c.email || !c.pin) { body.innerHTML = '<div class="muted">Log in to see your Party Buddy.</div>'; return; }
  body.innerHTML = '<div class="muted">Loading…</div>';
  run('buddyMine', { email: c.email, pin: c.pin }, buddyMineRender, function(msg){
    body.innerHTML = '<div class="bmsg">' + esc(msg) + '</div>';
  });
}
function buddyMineEventLine(ev){
  var bits = [];
  if (ev.date) bits.push(secDateFmt(ev.date));
  if (ev.city) bits.push(esc(ev.city));
  return '<div class="buddysub">' + bits.join(' · ') + '</div>';
}
function buddyMineRender(r){
  var body = $('buddyMineBody');
  if (!body) return;
  var offers = r.offers || [], reqs = r.requests || [];
  if (!offers.length && !reqs.length) {
    body.innerHTML = '<div class="muted">Nothing yet. Open any event and tap <b>“I need a buddy”</b> — or ask to go together on someone\'s offer.</div>';
    return;
  }
  var h = '';
  if (offers.length) {
    h += '<div class="evsec">Your offers</div>';
    offers.forEach(function(o){
      h += '<div class="boffer"><div class="bname">' + esc(o.event.title) + '</div>' + buddyMineEventLine(o.event)
        + '<div class="bnote">“' + esc(o.note) + '”</div>'
        + '<div class="brow"><button class="bbtn" onclick="buddyOpenEvent(\'' + o.event.id + '\')">Open the event page</button>'
        + '<button class="bbtn2" onclick="buddyMineRemove(\'' + o.id + '\')">Take down my offer</button></div>';
      var pend = (o.requests || []).filter(function(x){ return x.status === 'pending'; });
      var acc = (o.requests || []).filter(function(x){ return x.status === 'accepted'; });
      pend.forEach(function(x){
        h += '<div class="breq"><div class="bwho"><span class="bav">' + esc((x.name || 'M').charAt(0).toUpperCase()) + '</span><span class="bname">' + esc(x.name) + '</span></div>'
          + (x.message ? '<div class="bnote">“' + esc(x.message) + '”</div>' : '')
          + '<div class="brow" style="margin-top:8px;"><button class="baccept" onclick="buddyMineRespond(\'' + x.id + '\',true)">Accept</button>'
          + '<button class="bbtn2" style="margin-top:0;" onclick="buddyMineRespond(\'' + x.id + '\',false)">No thanks</button></div></div>';
      });
      acc.forEach(function(x){
        h += '<div class="bmatch">✅ <b>Matched with ' + esc(x.name) + '</b> — ' + (x.chatOpen ? 'chat open on the event page.' : 'chat ended.') + '</div>';
      });
      if (!pend.length && !acc.length) h += '<div class="buddysub" style="margin-top:6px;">No requests yet.</div>';
      h += '</div>';
    });
  }
  if (reqs.length) {
    h += '<div class="evsec">Your requests</div>';
    reqs.forEach(function(x){
      h += '<div class="boffer"><div class="bname">' + esc(x.event.title) + '</div>' + buddyMineEventLine(x.event)
        + '<div class="buddysub">' + esc(x.ownerName) + '\'s offer</div>';
      if (x.status === 'accepted') {
        h += '<div class="bmatch">✅ <b>You\'re matched with ' + esc(x.ownerName) + '</b> — ' + (x.chatOpen ? 'your buddy chat is open on the event page.' : 'the chat has ended.') + '</div>';
      } else if (x.status === 'pending') {
        h += '<div class="buddysub" style="margin-top:6px;">Waiting for ' + esc(x.ownerName) + ' to answer.</div>'
          + '<div class="brow"><button class="bbtn" onclick="buddyOpenEvent(\'' + x.event.id + '\')">Open the event page</button>'
          + '<button class="bbtn2" onclick="buddyMineCancel(\'' + x.id + '\')">Cancel my request</button></div>';
      } else {
        h += '<div class="buddysub" style="margin-top:6px;">' + esc(x.ownerName) + ' didn\'t accept this time.</div>';
      }
      h += '</div>';
    });
  }
  body.innerHTML = h;
}
function buddyMineCall(action, payload){
  var c = creds();
  payload.email = c.email; payload.pin = c.pin;
  run(action, payload, function(){ buddyMineLoad(); }, function(msg){
    var el = $('buddyMineMsg');
    if (el) el.textContent = msg;
  });
}
function buddyMineRespond(reqId, accept){ buddyMineCall('buddyRespond', { request_id: reqId, accept: accept ? 1 : 0 }); }
function buddyMineRemove(offerId){ buddyMineCall('buddyRemove', { offer_id: offerId }); }
function buddyMineCancel(reqId){ buddyMineCall('buddyCancel', { request_id: reqId }); }
function buddyOpenEvent(eventId){
  showHome('events');
  var tries = 0;
  var iv = setInterval(function(){
    if (typeof EV !== 'undefined' && EV.byId && EV.byId[eventId]) {
      clearInterval(iv);
      evOpenDetail(eventId);
    } else if (++tries > 24) {
      clearInterval(iv);
    }
  }, 250);
}
/* evPaintList (package 2d): paint a list box progressively — the
   first 40 nodes at once, the rest in slices of 120 — instead of one
   wholesale innerHTML. The full HTML string is parsed ONCE into a
   detached holder (no live layout while it parses), then the nodes
   are moved in; the visible screenful is on the page immediately and
   the remainder lands below it within a few frames. A generation
   counter on the box itself stops a superseded paint mid-run: every
   paint of that box — chunked or instant — starts a new generation.
   Used for the Party list and the past-events list, which are rebuilt
   on every filter/radius/tab interaction; their container card is
   also outside the flare system now (see ppFlareScan), so nothing
   painted here can be held invisible. Exact HTML in, exact nodes
   out — sections, order and handlers are untouched. */
function evPaintList(box, html){
  if (!box) return;
  var seq = box._ppSeq = (box._ppSeq || 0) + 1;
  var tmp = document.createElement('div');
  tmp.innerHTML = html;
  var nodes = [];
  while (tmp.firstChild) nodes.push(tmp.removeChild(tmp.firstChild));
  box.innerHTML = '';
  var i = 0;
  var step = function(){
    if (box._ppSeq !== seq) return; /* a newer paint owns this box */
    var end = Math.min(i + (i === 0 ? 40 : 120), nodes.length);
    for (; i < end; i++) box.appendChild(nodes[i]);
    if (i < nodes.length) setTimeout(step, 0);
  };
  step();
  ppFlareExempt($('eventsView'));
}
function evRender(){
  evRenderTaste();
  evRenderFilters();
  var box = $('evList');
  var list = (EV.list || []).slice();
  var t = evTaste();
  var signal = evHasSignal(t);
  EV.byId = {};
  list.forEach(function(e){
    EV.byId[e.id] = e;
    e._foryou = signal && evFavoured(t, e);
    e._saved = t.saved.indexOf(e.id) >= 0;
  });
  if (EV.detailId && EV.byId[EV.detailId] && $('eventPageView') && $('eventPageView').className !== 'hidden') {
    evRenderPage();
  }
  var f = evFilter();
  var loc = evLoc();
  if (!loc) {
    var filtered = list.filter(function(e){ return evPassesFilters(e, f); });
    evFilterNote(filtered.length, list.length);
    if (!list.length) {
      evPaintList(box, '<div class="muted">No events posted yet — check back soon. Set your location above and events near you will come first.</div>');
    } else if (!filtered.length) {
      evPaintList(box, evSavedStripHtml(list) + '<div class="muted">No events match those filters. <a href="#" style="color:#8fc1ff;" onclick="evClearFilters();return false;">Clear the filters</a> to see everything.</div>');
    } else {
      evPaintList(box, evSavedStripHtml(list) + evSections_(filtered));
    }
    return;
  }
  list.forEach(function(e){
    e._dist = (e.lat !== null && e.lng !== null && e.lat !== '' && e.lng !== '') ? evDistMi(loc.lat, loc.lng, Number(e.lat), Number(e.lng)) : null;
  });
  var rv = $('ev_radius').value;
  var inRange, outNote = '';
  if (rv === 'all') { inRange = list; }
  else {
    var rad = parseFloat(rv);
    inRange = list.filter(function(e){ return typeof e._dist === 'number' && e._dist <= rad; });
    var noCoord = list.filter(function(e){ return typeof e._dist !== 'number'; }).length;
    if (noCoord) outNote = '<div class="muted" style="margin-top:8px;">' + noCoord + ' event(s) have no mappable location yet and are not shown in this range.</div>';
  }
  inRange.sort(function(a, b){
    var da = (typeof a._dist === 'number') ? a._dist : 1e9, db = (typeof b._dist === 'number') ? b._dist : 1e9;
    if (da !== db) return da - db;
    return a.date < b.date ? -1 : 1;
  });
  var inRangeAll = inRange;
  inRange = inRange.filter(function(e){ return evPassesFilters(e, f); });
  evFilterNote(inRange.length, list.length);
  if (!inRange.length) {
    evPaintList(box, evSavedStripHtml(list) + (inRangeAll.length
      ? '<div class="muted">No events match those filters in this range. <a href="#" style="color:#8fc1ff;" onclick="evClearFilters();return false;">Clear the filters</a> to see everything nearby.</div>'
      : '<div class="muted">No events near you yet. We are adding events across Canada and the USA — widen the range above or check back soon.</div>'));
    return;
  }
  evPaintList(box, evSavedStripHtml(list) + evSections_(inRange) + outNote);
}
/***** PAST EVENTS + EVENT VIDEOS + ORGANIZER PAGE (added 2026-10-28) *****
 * Past events stay listed so people can see how an organizer's events used to be.
 * The organizer adds a video link after the event; YouTube plays inline, other
 * platforms open on tap. Tapping an organizer name opens their page: all their
 * events in one place — upcoming, and past ones with their videos. */
function evVideoHtml(e){
  var u = String(e.video_url || '');
  if (!u) return '';
  var m = u.match(/(?:youtube\.com\/(?:watch\?[^#]*v=|shorts\/|live\/)|youtu\.be\/)([\w-]{6,})/i);
  if (m) return '<iframe class="vid" src="https://www.youtube-nocookie.com/embed/' + m[1] + '" allowfullscreen title="Event video"></iframe>';
  return '<a class="watchvid" href="' + esc(u) + '" target="_blank">▶ Watch how it was</a>';
}
function evPastCard(e){
  var price = e.price_type === 'Paid'
    ? '<span class="badge paid">PAID' + (e.price_text ? ' · ' + esc(e.price_text) : '') + '</span>'
    : '<span class="badge free">FREE</span>';
  var src = e.posted_by === 'profilopolitics' ? 'Posted by ProfiloPolitics' : 'Posted by the organizer';
  var when = '<span class="evwhen">' + esc(e.date) + (e.time ? ' · ' + esc(e.time) : '') + '</span>';
  var where = esc([e.city, e.region].filter(Boolean).join(', '));
  var org = e.organizer_name
    ? '<div class="meta">Organizer: <a class="orglink" href="#" onclick="return evOrganizerByEvent(\'' + e.id + '\')">' + esc(e.organizer_name) + '</a></div>'
    : '';
  var vid = evVideoHtml(e);
  var addForm = '';
  if (!e.video_url) {
    addForm = '<div style="margin-top:8px;"><div class="meta" style="margin-bottom:5px;">Organizer: add the video of this event — show people how it was.</div>' +
      '<input type="text" id="vv_name_' + e.id + '" placeholder="Your organizer name (as on the event)">' +
      '<input type="text" id="vv_url_' + e.id + '" placeholder="Video link (YouTube, TikTok or Instagram)">' +
      '<button type="button" class="ghost evint" onclick="evAddVideo(\'' + e.id + '\')">Add video</button>' +
      '<div class="msg" id="vv_msg_' + e.id + '"></div></div>';
  }
  return '<div class="ev"><div class="ttl">' + esc(e.title) + '</div>' +
    '<div style="margin:6px 0;">' + price + '<span class="badge src">' + src + '</span>' +
    (e.verified === 'yes' ? '<span class="badge ver">✓ Verified</span>' : '') + '</div>' +
    '<div class="meta">' + esc(EV_TYPE_LABELS[e.type] || e.type || 'Event') + ' · ' + when + (where ? ' · ' + where : '') + '</div>' +
    (e.address ? '<div class="meta">' + esc(e.address) + '</div>' : '') +
    org + vid + addForm + '</div>';
}
function evRenderPast(){
  var wrap = $('evPastWrap');
  if (!wrap) return;
  EV.pastById = {};
  (EV.past || []).forEach(function(e){ EV.pastById[e.id] = e; });
  if (EV.orgName) { evShowOrganizer(EV.orgName); return; }
  if (!EV.past || !EV.past.length) { wrap.innerHTML = ''; return; }
  evPaintList(wrap, '<div class="evsec" style="margin-top:16px;">Past events — see how they were</div>' +
    '<div class="muted" style="margin:4px 0 2px;">These events have happened. Watch the videos to see how each organizer\'s events go.</div>' +
    EV.past.map(evPastCard).join(''));
}
function evOrganizerByEvent(id){
  var e = EV.byId[id] || EV.pastById[id];
  if (e && e.organizer_name) evShowOrganizer(e.organizer_name);
  return false;
}
function evShowOrganizer(name){
  EV.orgName = name;
  var up = (EV.list || []).filter(function(e){ return e.organizer_name === name; });
  var past = (EV.past || []).filter(function(e){ return e.organizer_name === name; });
  var h = '<div class="row" style="justify-content:space-between;align-items:center;">' +
    '<div style="font-weight:bold;font-size:16px;">Events by ' + esc(name) + '</div>' +
    '<button type="button" class="ghost evint" onclick="evCloseOrganizer()">← All events</button></div>';
  if (up.length) h += '<div class="evsec">Coming up</div>' + up.map(evCard).join('');
  if (past.length) h += '<div class="evsec">Past events — see how they were</div>' + past.map(evPastCard).join('');
  if (!up.length && !past.length) h += '<div class="muted" style="margin-top:8px;">No events listed under this name right now.</div>';
  var v = $('evOrgView');
  v.innerHTML = h; v.className = '';
  var eh1 = $('evHeadRow'); if (eh1) eh1.style.display = 'none'; /* fix3: the header row's Back leaves Party altogether — while the organizer page is open the only Back is its own "\u2190 All events", to the list the member came from */
  $('evList').className = 'hidden'; $('evPastWrap').className = 'hidden';
  pillSync();
  v.scrollIntoView({ block: 'start' });
}
function evCloseOrganizer(){
  EV.orgName = null;
  $('evOrgView').className = 'hidden'; $('evOrgView').innerHTML = '';
  var eh2 = $('evHeadRow'); if (eh2) eh2.style.display = ''; /* fix3: header row (and its Back) returns with the list */
  $('evList').className = ''; $('evPastWrap').className = '';
  evRender(); evRenderPast(); pillSync();
}
function evAddVideo(id){
  var name = $('vv_name_' + id).value, url = $('vv_url_' + id).value;
  var msg = $('vv_msg_' + id);
  if (!name.replace(/^\s+|\s+$/g, '') || !url.replace(/^\s+|\s+$/g, '')) { msg.textContent = 'Enter your organizer name and the video link.'; return; }
  msg.textContent = 'Adding…';
  run('addEventVideo', { id: id, video_url: url, organizer_name: name }, function(r){
    EV.past = r.pastEvents || EV.past;
    if (EV.orgName) evShowOrganizer(EV.orgName); else evRenderPast();
  }, function(m){ msg.textContent = m; });
}
function peAsToggle(){
  var as = document.querySelector('input[name="pe_as"]:checked').value;
  $('pe_pin').className = as === 'profilopolitics' ? '' : 'hidden';
}
function evPost(){
  var as = document.querySelector('input[name="pe_as"]:checked').value;
  var cred = creds();
  if (as === 'organizer' && !cred.email) {
    $('pe_msg').textContent = 'Join or log in first — only registered members can post a party or event.';
    return;
  }
  var payload = {
    title: $('pe_title').value, type: $('pe_type').value, date: $('pe_date').value,
    time: $('pe_time').value, address: $('pe_address').value, city: $('pe_city').value,
    region: $('pe_region').value, country: $('pe_country').value,
    price_type: $('pe_price_type').value, price_text: $('pe_price_text').value,
    flyer_url: $('pe_flyer').value, organizer_name: $('pe_org_name').value,
    organizer_contact: $('pe_org_contact').value, posted_by: as,
    managerPin: as === 'profilopolitics' ? $('pe_pin').value : '',
    email: cred.email, pin: cred.pin
  };
  if (!payload.title || !payload.date || !payload.organizer_contact) {
    $('pe_msg').textContent = 'Title, date and organizer contact are required.';
    return;
  }
  $('pe_msg').textContent = 'Posting…';
  run('addEvent', payload, function(r){
    EV.list = r.events || EV.list; EV.loaded = true;
    ['pe_title','pe_time','pe_address','pe_city','pe_region','pe_price_text','pe_flyer','pe_org_name','pe_org_contact'].forEach(function(id){ $(id).value = ''; });
    evRender();
    if (r.needsVerification) {
      $('pe_msg').textContent = 'Posted — one more step: verify yourself once and it goes live.';
      setTimeout(showVerify, 1000);
    } else {
      $('pe_msg').textContent = 'Your event is live.' + (r.geocoded ? '' : ' (We could not map the address, so it may not appear in distance ranges yet.)');
    }
  }, function(m){ $('pe_msg').textContent = m; });
}
function mgrEvents(){
  mgrCall('events', {}, function(r){
    $('mg_events').innerHTML = (r.events || []).length ? (r.events || []).map(function(e){
      return '<div class="case"><b>' + esc(e.title) + '</b>' +
        '<div class="meta">' + esc(e.date) + (e.time ? ' · ' + esc(e.time) : '') + ' · ' + esc([e.city, e.region].filter(Boolean).join(', ')) +
        ' · ' + (e.posted_by === 'profilopolitics' ? 'Posted by ProfiloPolitics' : 'Posted by the organizer') +
        ' · verified: ' + esc(e.verified) + ' · status: ' + esc(e.status) +
        (e.lat !== null && e.lat !== '' ? ' · 📍 mapped' : ' · ⚠ no coordinates') + '</div>' +
        '<div class="row" style="margin-top:5px;">' +
        (e.verified !== 'yes' ? '<button class="ghost" onclick="mgrVerifyEvent(\'' + e.id + '\')">Mark verified</button>' : '') +
        (e.status !== 'removed' ? '<button class="ghost" onclick="mgrRemoveEvent(\'' + e.id + '\')">Remove</button>' : '') +
        '</div></div>';
    }).join('') : '<div class="muted">No events yet.</div>';
  });
}
function mgrVerifyEvent(id){
  mgrCall('verifyEvent', { id: id }, function(r){ $('mg_msg').textContent = 'Event marked verified.'; mgrEvents(); });
}
function mgrRemoveEvent(id){
  mgrCall('removeEvent', { id: id }, function(r){ $('mg_msg').textContent = 'Event removed.'; mgrEvents(); });
}
/***** EVENT CENTERS (added 2026-10-30) *****/
var CT = { list: [], byId: {}, loaded: false, guest: false, photos: [], type: '', basis: 'per day', _bound: false };
var CT_TYPES = ['Event hall','Conference center','Church hall','Hotel hall','Community hall','Party house','Private house / villa','Mansion','Penthouse / apartment','Loft','Rooftop','Garden / backyard','Farm / barn','Pool house','Converted garage','Warehouse','Large grounds / field','Tent','Other'];
var CT_HAS = ['Indoor hall','Outdoor space','Stage','Dance floor','Getting-ready rooms','Parking','Air conditioning','Heating','Kitchen','Bar area','Restrooms','Sound system','Microphones','Projector / screens','Lighting','Generator backup','Security / CCTV','Wi-Fi','Wheelchair accessible'];
var CT_PROVIDES = ['DJ','Lighting','Chairs','Tables','Sound system','Setup & decoration','Cleaning after','Event staff','MC','In-house catering','Photography space','Security staff'];
var CT_ALLOW = ['Alcohol','Outside food / catering','Your own DJ','Early setup','Children','Smoking area','Overnight stay'];
var CT_DONT = ['Smoking inside','Alcohol','Fireworks','Events past midnight','Loud music after a set hour — neighbours'];
var CT_SUITS = ['Wedding','Birthday','Church programme','Conference','Concert','Party','Photo / film shoot','Sports','Funeral / memorial','School event','Other'];
var CT_AREAS = ['Inside','Outside & entrance','Stage','Set up for an event','Kitchen','Restrooms','Parking','Other'];
function ctPostal(){
  if (S && S.postalCode) return S.postalCode;
  try { return localStorage.getItem('pp_ct_postal') || ''; } catch (e) { return ''; }
}
function ctSaveLocalPostal(p){ try { localStorage.setItem('pp_ct_postal', p); } catch (e) {} }
function showCenters(guest){
  /* Per-function credit gate (2026-11-14): guest browse from the auth
     screen is never gated; a signed-in member entering Event Centers
     passes the daily entry check first. */
  if (!guest && S && DOORS.centers) { ppFnEnter('centers', function(){ showCenters_(false); }); return; }
  showCenters_(guest);
}
function showCenters_(guest){
  ppHeadInNews(false); /* NEWS TOP CLEANUP: manual view switch — restore the app head */
  if (!guest && S && !DOORS.centers) { showStart(); return; } /* Event Centers door gate (phase 1); guest browse from the auth screen is untouched */
  CT.guest = !!guest;
  /* Full screen switch through the universal reset, like News and
     Profile: the old hand-rolled hide list left startView standing,
     so Centers opened UNDER the doors screen, and this switch never
     scrolled to the top at all (owner's tap rule, 2026-11-13).
     hideAllViews covers everything the old list hid (authView,
     homeView, managerView, centerFormView and — via its
     own list — eventsView/eventPageView) and lands at the top. */
  hideAllViews();
  $('centersView').className = '';
  ppTrackEnter('centersView');
  CT.filter = ''; var cc9 = $('ctCats'); if (cc9) cc9.className = ''; if (CT.list && CT.list.length) ctBuildCats();
  $('ctDetailCard').className = 'card hidden'; $('ctListCard').className = 'card';
  var hc3 = $('ctHeadCard'); if (hc3) hc3.className = 'card'; /* fix3: entering Centers always lands on the list with its header */
  ctUnflare(); /* a flare-stranded list card is visible the moment the view opens (package 2b) */
  ppFlareExempt($('centersView')); /* and no flare state of any kind survives inside the view (package 2d) */
  ctSyncLocUI(); ctLoad(); pillSync();
}
function ctBack(){
  $('centersView').className = 'hidden'; $('centerFormView').className = 'hidden';
  if (S) { goHome(); } else { showAuth('login'); } /* back lands on the start screen (phase 1 hub) */
  pillSync();
}
function ctSyncLocUI(){
  var p = ctPostal();
  /* While the member is changing their code (CT.changing, set by
     ctClearPostal) the form stays open even though a code is saved —
     the saved code keeps driving the list until a new one is set
     (package 2b). */
  var asking = !p || !!CT.changing;
  $('ct_locBox').className = asking ? '' : 'hidden';
  $('ct_locSet').className = asking ? 'hidden' : '';
  if (p) $('ct_locLabel').textContent = p;
}
function ctSetPostal(){
  var p = $('ct_postal').value.replace(/^\s+|\s+$/g, '').toUpperCase();
  if (!p) { $('ct_locMsg').textContent = 'Type your postal / ZIP code first.'; return; }
  var c = creds();
  if (S && c.email && c.pin) {
    $('ct_locMsg').textContent = 'Saving…';
    run('setPostal', { email: c.email, pin: c.pin, postal: p }, function(r){
      S.postalCode = r.postalCode; ctSaveLocalPostal(r.postalCode);
      $('ct_locMsg').textContent = ''; CT.changing = false; ctSyncLocUI(); ctLoad();
    }, function(m){ $('ct_locMsg').textContent = m; });
  } else {
    ctSaveLocalPostal(p); CT.changing = false; ctSyncLocUI(); ctLoad();
  }
}
function ctClearPostal(){
  $('ct_postal').value = '';
  CT.changing = true;
  /* "Change" only re-opens the form (package 2b): the saved postal code
     is NOT wiped here any more. The old behaviour destroyed both client
     copies at tap time (localStorage.removeItem + S.postalCode = '')
     before any new code was saved, and — since package 2 (item 11) —
     without reloading, so nothing on screen changed: the destruction
     was invisible until the NEXT load (door re-entry above all), which
     then went out with no postal code at all and the server answered
     with its name order and no distances, while the member's profile
     still held the code. The saved code now stays in force until a new
     one is successfully set in ctSetPostal, and the list on screen
     stays as it is until then (package 2, item 11 — no reload, no
     alphabetical flash). */
  ctSyncLocUI();
}
function ctLoad(){
  /* Keep the list already on screen while the fresh one loads; the
     loading line shows only when there is no list yet — blanking the
     list on every reload flashed an empty/wrong list at the member
     (live test, 2026-11-13). */
  if (!CT.list || !CT.list.length) $('ctList').innerHTML = '<div class="muted">Loading centers…</div>';
  CT.deckIdx = 0;
  var ctc = creds(); /* carry creds so the server can apply the centers door gate to signed-in members */
  run('centers', { postal: ctPostal(), email: ctc.email, pin: ctc.pin }, function(r){
    CT.list = r.centers || []; CT.loaded = true; CT.byId = {};
    CT.list.forEach(function(c){ CT.byId[c.id] = c; });
    ctBuildCats(); ctRender();
  }, function(m){ $('ctList').innerHTML = '<div class="muted">' + esc(m) + '</div>'; });
}
function ctCard(c){
  /* Instagram form (the user's order, 2026-11-16): the centers list is a
     photo grid — each center is one square photo tile; the information
     lives in the opened center (ctOpen: sliding photos, then every
     detail). A center with no photo gets a name tile in the centers
     colour, and a photo that fails to load falls back to the same tile
     (the name bar stays). */
  var dist = (typeof c.dist === 'number')
    ? (c.dist < 0.1 ? 'under 0.1' : c.dist.toFixed(1)) + ' mi away'
    : [c.city, c.region].filter(Boolean).join(', ');
  var meta = esc(c.type) + (dist ? ' · ' + esc(dist) : '');
  var nm = esc(c.name) + (c.owner_verified ? ' ✓' : '');
  if (c.photos && c.photos.length) {
    return '<div class="cttile" onclick="ctOpen(\'' + c.id + '\')">' +
      '<img src="' + esc(c.photos[0].url) + '" alt="" loading="lazy" onerror="this.style.display=\'none\'">' +
      '<div class="bar"><div class="nm">' + nm + '</div><div class="meta">' + meta + '</div></div></div>';
  }
  return '<div class="cttile noph" onclick="ctOpen(\'' + c.id + '\')"><div class="nm">' + nm + '</div></div>';
}
function ctUnflare(){
  /* The SMART CLICKS flare reveal can strand a centers card at
     opacity:0 for the rest of the page session: ppFlareScan marks a
     shown .card 'flare' (index.php, .flare { opacity:0 }) and never
     re-checks a card that already carries the class — the only way
     back is its IntersectionObserver at threshold .12. #ctListCard,
     once ~1,800 centers are painted into it, stands hundreds of
     thousands of px tall, so no phone viewport can ever show 12% of
     it: if the card is ever marked while it is not intersecting, it
     can never earn 'in' by scrolling, and ctRender only replaces the
     card's CHILDREN — the card element and its stuck state survive
     every reload and door re-entry, leaving the full list in the DOM
     but invisible. A centers card put in front of the member is
     therefore brought fully in here, at the moment it is painted or
     shown (package 2b). No-op when no flare is pending. */
  ['ctListCard', 'ctDetailCard'].forEach(function(id){
    var el = $(id);
    if (el && el.classList.contains('flare') && !el.classList.contains('in')) el.classList.add('in');
  });
}
var CT_HOUSE_TYPES = { 'Party house': 1, 'Private house / villa': 1, 'Pool house': 1 };
var CT_CATS = ['Party', 'Wedding', 'Birthday', 'House party', 'Conference', 'Concert', 'Photo / film shoot', 'Sports', 'School event', 'Funeral / memorial', 'Church programme'];
function ctCatCount(n){
  var k = 0;
  CT.list.forEach(function(c){
    if (n === 'House party') { if (CT_HOUSE_TYPES[c.type]) k++; }
    else if ((c.suits || []).indexOf(n) >= 0) k++;
  });
  return k;
}
function ctViewList(){
  if (!CT.filter) return CT.list;
  return CT.list.filter(function(c){
    if (CT.filter === 'House party') return !!CT_HOUSE_TYPES[c.type];
    return (c.suits || []).indexOf(CT.filter) >= 0;
  });
}
function ctBuildCats(){
  var box = $('ctCats'); if (!box) return;
  var html = '<button type="button" class="ctchip' + (!CT.filter ? ' on' : '') + '" onclick="ctSetFilter(\'\')">All</button>';
  CT_CATS.forEach(function(n){
    if (!ctCatCount(n)) return;
    html += '<button type="button" class="ctchip' + (CT.filter === n ? ' on' : '') + '" onclick="ctSetFilter(\'' + n + '\')">' + esc(n) + '</button>';
  });
  box.innerHTML = html;
}
function ctSetFilter(n){ CT.filter = n || ''; ctBuildCats(); ctRender(); window.scrollTo(0, 0); }
function ctModeGet(){
  /* The member's chosen way of seeing the centers (the user's order,
     2026-11-16): the photo grid, or one by one. The pick is kept on
     the device, so the centers open the way he left them. */
  if (CT.mode) return CT.mode;
  var m = '';
  try { m = localStorage.getItem('pp_ct_mode') || ''; } catch (e) {}
  CT.mode = (m === 'one') ? 'one' : 'grid';
  return CT.mode;
}
function ctSyncMode(){
  var one = ctModeGet() === 'one';
  var g = $('ctModeGrid'), o = $('ctModeOne');
  if (g) g.className = one ? '' : 'on';
  if (o) o.className = one ? 'on' : '';
}
function ctSetMode(m){
  CT.mode = (m === 'one') ? 'one' : 'grid';
  try { localStorage.setItem('pp_ct_mode', CT.mode); } catch (e) {}
  CT.deckIdx = 0;
  ctSyncMode(); ctRender(); window.scrollTo(0, 0);
}
function ctFeedCard(c, i){
  /* One center in the ONE BY ONE feed (owner's Feeld video,
     2026-11-16: "let me make a video and show you how this slides" —
     the photo stays in its frame and changes when you tap its side;
     nothing goes up; the details sit under the photo and you scroll
     DOWN the page to the next center). The photo carries NO writing
     but the dots on its right edge (the user's orders, 2026-11-16). */
  var dist = (typeof c.dist === 'number')
    ? (c.dist < 0.1 ? 'under 0.1' : c.dist.toFixed(1)) + ' mi away'
    : [c.city, c.region].filter(Boolean).join(', ');
  var meta = esc(c.type) + (dist ? ' · ' + esc(dist) : '');
  var nm = esc(c.name) + (c.owner_verified ? ' ✓' : '');
  var stage;
  if (c.photos && c.photos.length) {
    stage = '<div class="ctfstage" data-p="0" onclick="ctFeedTap(event,' + i + ')">'
      + '<img id="ctfimg_' + i + '" src="' + esc(c.photos[0].url) + '" alt="" loading="lazy" decoding="async" draggable="false" onerror="this.style.opacity=\'0\'">'
      + (c.photos.length > 1 ? '<div class="ctfdots" id="ctfdots_' + i + '">' + ctFeedDots(c.photos.length, 0) + '</div>' : '')
      + '</div>';
  } else {
    stage = '<div class="ctfstage noph"><div>' + nm + '</div></div>';
  }
  return '<div class="ctfblock" id="ctfb_' + i + '">' + stage
    + '<div class="ctdeckstrip" onclick="ctFeedStripTap(' + i + ')"><b>' + nm + '</b>'
    + '<span>' + meta + ' · ' + (i + 1) + ' / ' + (CT.deckList || []).length + '</span>'
    + '<span class="ctdsgo">Details ↓</span></div>'
    + '<div class="ctdetails" id="ctfdet_' + i + '"><div class="ctdname">' + nm + '</div>' + (c._full ? ctDetailRest(c) : '<div class="muted">Tap Details to see everything about this center.</div>') + '</div></div>';
}
function ctFeedDots(n, cur){
  var s = '';
  for (var k = 0; k < n; k++) s += (k === cur)
    ? '<span style="display:block;width:6px;height:16px;border-radius:3px;margin:3px 0;background:#fff"></span>'
    : '<span style="display:block;width:6px;height:6px;border-radius:50%;margin:3px 0;background:rgba(255,255,255,.45)"></span>';
  return s;
}
function ctFeedTap(ev, i){
  /* Tap the photo's side to change it IN PLACE (the video's way):
     left side goes back, right side goes forward, wrapping round.
     The page does not move and nothing scrolls up. */
  var st = ev.currentTarget; if (!st) return;
  var c = (CT.deckList || [])[i];
  if (!c || !c.photos || c.photos.length < 2) return;
  var r = st.getBoundingClientRect(); if (!r.width) return;
  var cur = parseInt(st.getAttribute('data-p') || '0', 10) || 0;
  var nx = ((ev.clientX - r.left) < r.width * 0.4) ? cur - 1 : cur + 1;
  if (nx < 0) nx = c.photos.length - 1;
  if (nx >= c.photos.length) nx = 0;
  st.setAttribute('data-p', String(nx));
  var img = $('ctfimg_' + i);
  if (img) { img.style.opacity = '0'; img.onload = function(){ img.style.opacity = '1'; }; img.src = c.photos[nx].url; }
  var d = $('ctfdots_' + i); if (d) d.innerHTML = ctFeedDots(c.photos.length, nx);
}
function ctFeedStripTap(i){
  /* Tapping the strip takes the member down to this center's full
     details, which live under its photo in the page scroll. The list
     travels light now, so the first tap on a center fetches its
     details first, then the scroll follows. */
  var det = $('ctfdet_' + i); if (!det) return;
  var go = function(){ var d = $('ctfdet_' + i); if (d) window.scrollTo({ top: d.getBoundingClientRect().top + window.scrollY - 8, behavior: 'smooth' }); };
  var c = (CT.deckList || [])[i];
  if (!c || c._full) { go(); return; }
  det.innerHTML = '<div class="ctdname">' + esc(c.name) + (c.owner_verified ? ' ✓' : '') + '</div><div class="muted">Loading the details…</div>';
  ctFetchDetail(c, function(full){
    var d = $('ctfdet_' + i); if (!d) return;
    d.innerHTML = '<div class="ctdname">' + esc(c.name) + (c.owner_verified ? ' ✓' : '') + '</div>' +
      (full ? ctDetailRest(full) : '<div class="muted">The details could not load — tap Details to try again.</div>');
    go();
  });
}
function ctRenderDeck(box, list){
  /* ONE BY ONE is a downward feed now (owner's Feeld video,
     2026-11-16): center after center down the page, each with its
     photo on top and its full details under it. The old sideways
     deck with its up/down photo stack is gone — "it goes up, I
     don't want it that way." */
  CT.deckList = list; CT.deckShown = 0;
  box.innerHTML = '<div class="ctfeed" id="ctFeed"></div>';
  ctDeckMore();
  /* Coming back from a center's own page (ctCloseDetail repaints):
     land on the same center the member left. */
  var idx = CT.deckIdx || 0;
  if (idx > 0) {
    while ((CT.deckShown || 0) <= idx) { var before = CT.deckShown; ctDeckMore(); if (CT.deckShown === before) break; }
    var land = function(){
      var b = $('ctfb_' + idx); if (!b) return;
      window.scrollTo(0, b.getBoundingClientRect().top + window.scrollY - 8);
    };
    if (window.requestAnimationFrame) requestAnimationFrame(land);
    setTimeout(land, 60);
  }
}
function ctDeckMore(){
  var feed = $('ctFeed'); if (!feed) return;
  var list = CT.deckList || [];
  var from = CT.deckShown || 0;
  var slice = list.slice(from, from + 8);
  if (!slice.length) return;
  feed.insertAdjacentHTML('beforeend', slice.map(function(c, k){ return ctFeedCard(c, from + k); }).join(''));
  CT.deckShown = from + slice.length;
}
function ctFeedScroll(){
  /* The one-by-one feed rides the page's own scroll: build more
     centers before the member reaches the end, and remember the
     center nearest the top so a repaint lands back on it. */
  if (!CT || CT.mode !== 'one') return;
  var feed = $('ctFeed'); if (!feed) return;
  var list = CT.deckList || [];
  if ((CT.deckShown || 0) < list.length
      && window.innerHeight + window.scrollY > document.body.scrollHeight - 1800) ctDeckMore();
  var n = Math.min(CT.deckShown || 0, list.length);
  for (var i = 0; i < n; i++) {
    var b = $('ctfb_' + i); if (!b) continue;
    if (b.getBoundingClientRect().bottom > 140) { CT.deckIdx = i; break; }
  }
}
window.addEventListener('scroll', ctFeedScroll, { passive: true });
function ctDeckStripUpdate(){
  /* The writing lives DOWN here, under the stage — never on the
     photo (the user's order, 2026-11-16): this strip names the center
     the member is on and where it sits in the run. */
  var st = $('ctDeckStrip'); if (!st) return;
  var list = CT.deckList || [];
  var i = CT.deckIdx || 0;
  var c = list[i];
  if (!c) { st.innerHTML = ''; return; }
  var dist = (typeof c.dist === 'number')
    ? (c.dist < 0.1 ? 'under 0.1' : c.dist.toFixed(1)) + ' mi away'
    : [c.city, c.region].filter(Boolean).join(', ');
  st.innerHTML = '<b>' + esc(c.name) + (c.owner_verified ? ' ✓' : '') + '</b>' +
    '<span>' + esc(c.type) + (dist ? ' · ' + esc(dist) : '') + ' · ' + (i + 1) + ' / ' + list.length + '</span>' +
    '<span class="ctdsgo">Details ↓</span>';
}
function ctDeckStripTap(){
  /* Tapping the strip scrolls the current center down to its full
     details, the same as tapping its photo. */
  if (CT.dragMoved) return;
  var deck = $('ctDeck'); if (!deck) return;
  var cen = deck.children[CT.deckIdx || 0]; if (!cen) return;
  var ph = cen.querySelector('.ctphotos'), det = cen.querySelector('.ctdetails');
  if (ph && det) ph.scrollTo({ top: det.offsetTop, behavior: 'smooth' });
}
function ctDeckTap(el){
  /* A tap on a center in the deck scrolls down to that center's full
     details — they live under its photos (the user's order,
     2026-11-16: "the full details should be down"). A drag is not a
     tap: ctDragEnd raises dragMoved for a breath after a real drag,
     and the click the browser fires on release is swallowed here. */
  if (CT.dragMoved || !el) return;
  var cen = el.closest ? el.closest('.ctcenter') : null;
  if (!cen) return;
  var ph = cen.querySelector('.ctphotos'), det = cen.querySelector('.ctdetails');
  if (ph && det) ph.scrollTo({ top: det.offsetTop, behavior: 'smooth' });
}
var CT_DRAG = null;
function ctDragStart(e){
  /* Mouse members get drag-to-scroll (a mouse drag cannot scroll an
     overflow stage on its own); touch members keep the native swipe —
     this handler steps aside for touch and pen. */
  if (e.pointerType && e.pointerType !== 'mouse') return;
  var deck = $('ctDeck'); if (!deck) return;
  var ph = (e.target && e.target.closest) ? e.target.closest('.ctphotos') : null;
  CT_DRAG = { x: e.clientX, y: e.clientY, deck: deck, ph: ph, sl: deck.scrollLeft, st: ph ? ph.scrollTop : 0, axis: '', moved: false };
}
function ctDragMove(e){
  var d = CT_DRAG; if (!d) return;
  if (e.buttons === 0) { ctDragEnd(); return; } /* released outside the stage — the drag is over */
  var dx = e.clientX - d.x, dy = e.clientY - d.y;
  if (!d.axis) {
    if (Math.abs(dx) < 4 && Math.abs(dy) < 4) return;
    d.axis = Math.abs(dx) >= Math.abs(dy) ? 'x' : 'y';
  }
  if (d.axis === 'x') { d.deck.scrollLeft = d.sl - dx; d.moved = true; }
  else if (d.ph) { d.ph.scrollTop = d.st - dy; d.moved = true; }
  if (d.moved && e.cancelable) e.preventDefault();
}
function ctDragEnd(){
  var d = CT_DRAG; CT_DRAG = null;
  if (d && d.moved) { CT.dragMoved = true; setTimeout(function(){ CT.dragMoved = false; }, 80); }
}
function ctRender(){
  var box = $('ctList');
  /* Every render supersedes the previous one (package 2d): a chunk
     run still appending for an older list stops at its next step. */
  var seq = CT.renderSeq = (CT.renderSeq || 0) + 1;
  var list = ctViewList();
  ctSyncMode();
  if (!list.length) {
    box.className = '';
    box.innerHTML = CT.filter
      ? '<div class="muted">No centers under &quot;' + esc(CT.filter) + '&quot; yet — tap All to see every center near you.</div>'
      : '<div class="muted">No event centers listed near you yet — we are adding spaces across Canada and the USA.</div>';
    ctUnflare(); ppFlareExempt($('centersView'));
    return;
  }
  if (CT.mode === 'one') { box.className = 'deck'; ctRenderDeck(box, list); ctUnflare(); ppFlareExempt($('centersView')); return; }
  box.className = '';
  /* Chunked paint (package 2d): the first 60 rows go in at once and
     the rest follow in slices of 150. Building all ~1,800 photo rows
     in ONE innerHTML blocked the main thread for seconds before
     anything could paint — and every fresh row then had to pass the
     flare's mark -> observe -> intersect path before it became
     visible (the rows are exempt now, see ppFlareScan). First paint
     is now one screenful; appends land below the member's position,
     so the scroll restore in ctCloseDetail (package 2, item 14)
     still lands on the same rows. Order is CT.list's, unchanged;
     search/Set/detail behaviour is untouched. */
  box.innerHTML = list.slice(0, 60).map(ctCard).join('');
  ctUnflare(); ppFlareExempt($('centersView'));
  var i = 60;
  var step = function(){
    if (CT.renderSeq !== seq) return; /* a newer render owns the list */
    box.insertAdjacentHTML('beforeend', list.slice(i, i + 150).map(ctCard).join(''));
    i += 150;
    if (i < list.length) setTimeout(step, 0);
  };
  if (i < list.length) setTimeout(step, 0);
}
function ctTicks(title, items){
  if (!items || !items.length) return '';
  return '<div class="evsec">' + esc(title) + '</div><div style="font-size:14px;">' +
    items.map(function(i){ return '✓ ' + esc(i); }).join(' · ') + '</div>';
}
function ctMove(dir){
  var track = document.getElementById('ctSlides'); if (!track) return;
  track.scrollBy({ left: dir * track.clientWidth, behavior: 'smooth' });
}
function ctCountUpd(track){
  var el = document.getElementById('ctCount'); if (!el || !track.children.length) return;
  var i = Math.round(track.scrollLeft / track.clientWidth) + 1;
  if (i < 1) i = 1; if (i > track.children.length) i = track.children.length;
  el.textContent = i + ' / ' + track.children.length;
}
function ctDetailRest(c){
  /* Everything about one center after its name and photos —
     the same body the full center page shows. Built once here
     so the page and the one-by-one deck (which carries these
     details under the photos) can never drift apart. */
  var nums = [];
  function num(label, v, unit){ if (v !== null && v !== undefined && v !== '') nums.push('<div>' + label + ': <b>' + esc(v) + (unit || '') + '</b></div>'); }
  num('Capacity — seated', c.cap_seated, ' guests'); num('Capacity — standing', c.cap_standing, ' guests');
  num('Parking', c.parking_cars, ' cars'); num('Deposit', c.deposit);
  num('Tables', c.tables_n); num('Chairs', c.chairs_n); num('Restrooms', c.restrooms_n);
  num('Bedrooms', c.bedrooms_n); num('Bathrooms', c.bathrooms_n);
  var hours = '';
  if (c.open_24h === 'yes') hours = 'Open 24 hours';
  else if (c.start_time || c.close_time) hours = [(c.start_time ? 'Open ' + esc(c.start_time) : ''), (c.close_time ? 'Close ' + esc(c.close_time) : '')].filter(Boolean).join(' – ');
  var prov = (c.provides || []).map(function(p){ return '✓ ' + esc(p.n) + (p.x ? ' (extra: ' + esc(p.x) + ')' : ' (included)'); }).join(' · ');
  var extras = (c.extras || []).map(function(x){ return esc(x.name) + (x.cost ? ': ' + esc(x.cost) : ''); }).join(' · ');
  var wa = String(c.whatsapp || '').replace(/[^+\d]/g, '');
  var contact = (c.phone || wa || c.email) ? '<div style="margin-top:10px;">' +
    (c.phone ? '<a class="ctbtn blue" href="tel:' + esc(String(c.phone).replace(/[^+\d]/g, '')) + '">📞 Call</a>' : '') +
    (wa ? '<a class="ctbtn" href="https://wa.me/' + esc(wa.replace(/^\+/, '')) + '" target="_blank">WhatsApp</a>' : '') +
    (c.email ? '<a class="ctbtn blue" href="mailto:' + esc(c.email) + '">Email</a>' : '') + '</div>' : '';
  var mapQ = encodeURIComponent([c.address, c.city, c.region, c.postal_code, c.country].filter(Boolean).join(', '));
  var near = (c.nearbyEvents || []).map(function(e){
    return '<div class="case"><b>' + esc(e.title) + '</b><div class="meta">' + esc(e.date) + (e.time ? ' · ' + esc(e.time) : '') + (e.city ? ' · ' + esc(e.city) : '') + '</div></div>';
  }).join('');
  var tent = '';
  if (c.type === 'Tent' && c.tent && (c.tent.size || c.tent.capacity || c.tent.setup)) {
    var tentParts = [];
    if (c.tent.size) tentParts.push('Size: <b>' + esc(c.tent.size) + '</b>');
    if (c.tent.capacity) tentParts.push('Capacity under the tent: <b>' + esc(c.tent.capacity) + '</b>');
    if (c.tent.setup) tentParts.push('Setup and teardown: ' + esc(c.tent.setup));
    tent = '<div class="evsec">Tent</div><div style="font-size:14px;">' + tentParts.join(' · ') + '</div>';
  }
  var numbersSec = '';
  if (nums.length) numbersSec += '<div class="evsec">The numbers</div><div class="ctnums">' + nums.join('') + '</div>';
  if (c.min_booking || c.size_text) numbersSec += '<div class="meta">' + [(c.min_booking ? 'Minimum booking: ' + esc(c.min_booking) : ''), (c.size_text ? 'Size: ' + esc(c.size_text) : '')].filter(Boolean).join(' · ') + '</div>';
  var costParts = [];
  if (c.price) costParts.push('Price: <b>' + esc(c.price) + (c.price_basis ? ' ' + esc(c.price_basis) : '') + '</b>');
  if (c.deposit) costParts.push('Deposit: <b>' + esc(c.deposit) + '</b>');
  if (extras) costParts.push('Extras: ' + extras);
  var costSec = costParts.length ? '<div class="evsec">The whole cost — no surprises</div><div style="font-size:14px;">' + costParts.join(' · ') + '</div>' : '';
  var coversSec = c.price_covers ? '<div class="evsec">What the price covers</div><div style="font-size:14px;">' + esc(c.price_covers) + '</div>' : '';
  var hoursParts = [];
  if (hours) hoursParts.push(hours);
  if (c.days_available) hoursParts.push('Days: ' + esc(c.days_available));
  if (c.blocked_dates) hoursParts.push('Dates already taken: ' + esc(c.blocked_dates));
  if (c.booking_how) hoursParts.push('How booking works: ' + esc(c.booking_how));
  if (c.payment_methods) hoursParts.push('Payment: ' + esc(c.payment_methods));
  if (c.cancellation) hoursParts.push('Cancellation: ' + esc(c.cancellation));
  var hoursSec = hoursParts.length ? '<div class="evsec">Hours & booking</div><div style="font-size:14px;">' + hoursParts.join('<br>') + '</div>' : '';
  return ((c.price || typeof c.dist === 'number') ? '<div style="margin:5px 0;">' + (c.price ? '<span class="ctprice">' + esc(c.price) + (c.price_basis ? ' ' + esc(c.price_basis) : '') + '</span>' : '') +
    (typeof c.dist === 'number' ? ' <span class="dist">' + (c.dist < 0.1 ? 'under 0.1' : c.dist.toFixed(1)) + ' mi away</span>' : '') + '</div>' : '') +
    '<div class="meta">' + esc(c.type) + ' · ' + esc([c.address, c.city, c.region, c.postal_code, c.country].filter(Boolean).join(', ')) +
    ' · <a style="color:#8fc1ff;" href="https://www.google.com/maps/search/?api=1&query=' + mapQ + '" target="_blank">Map pin</a></div>' +
    (c.landmark ? '<div class="meta">📍 ' + esc(c.landmark) + '</div>' : '') +
    '<div class="meta">Uploaded by ' + esc(c.uploaded_by) + (c.checked_date ? ' · <b style="color:#7be495;">Checked ✓ — confirmed ' + esc(c.checked_date) + '</b>' : '') + '</div>' +
    (c.description ? '<div style="font-size:14px;margin-top:8px;">' + esc(c.description) + '</div>' : '') +
    numbersSec +
    costSec +
    coversSec +
    ctTicks('What the center has', c.has) +
    (prov ? '<div class="evsec">What they provide</div><div style="font-size:14px;">' + prov + '</div>' : '') +
    ctTicks('Suits these events', c.suits) +
    ctTicks('We allow', c.allow) +
    ctTicks('We don\'t allow', c.dontallow) +
    (c.other_rules ? '<div class="meta">Other rules: ' + esc(c.other_rules) + '</div>' : '') +
    tent +
    (c.rain_backup ? '<div class="evsec">Rain plan</div><div style="font-size:14px;">' + esc(c.rain_backup) + '</div>' : '') +
    hoursSec +
    (c.video_url ? '<div style="margin-top:8px;"><a class="watchvid" href="' + esc(c.video_url) + '" target="_blank">▶ Walk-through video</a></div>' : '') +
    (c.tour_url ? '<div style="margin-top:4px;"><a style="color:#8fc1ff;" href="' + esc(c.tour_url) + '" target="_blank">360° virtual tour</a></div>' : '') +
    contact +
    (near ? '<div class="evsec">Events near this center</div><div class="muted">Upcoming events in this center\'s area.</div>' + near : '');
}
function ctFetchDetail(c, done){
  /* The browse list travels light (2026-11-16): the full details of
     a center ride in only when the member opens the center — on its
     own page, or through the Details strip in the one-by-one feed.
     The fetched row is merged into the list object itself, so a
     repaint keeps it and nothing ever loads twice. */
  if (!c || c._full) { if (done) done(c || null); return; }
  if (c._loading) { (c._waiters = c._waiters || []).push(done); return; }
  c._loading = true; c._waiters = [done];
  var ctc = creds();
  var finish = function(full){
    c._loading = false;
    var ws = c._waiters || []; c._waiters = [];
    ws.forEach(function(w){ if (w) w(full); });
  };
  run('centerDetail', { id: c.id, postal: ctPostal(), email: ctc.email, pin: ctc.pin }, function(r){
    if (r && r.center) {
      var keepDist = c.dist;
      Object.keys(r.center).forEach(function(k){ c[k] = r.center[k]; });
      if (typeof keepDist === 'number' && typeof c.dist !== 'number') c.dist = keepDist;
      c._full = true;
      finish(c);
    } else finish(null);
  }, function(m){ finish(null); });
}
function ctOpen(id){
  var c = CT.byId[id]; if (!c) return;
  var gal = '';
  if (c.photos && c.photos.length) {
    var slides = c.photos.map(function(ph){ return '<img src="' + esc(ph.url) + '" alt="' + esc(ph.area) + '" title="' + esc(ph.area) + '" onerror="this.style.display=\'none\'">'; }).join('');
    gal = '<div class="ctgal"><div class="ctslides" id="ctSlides" onscroll="ctCountUpd(this)">' + slides + '</div>' +
      (c.photos.length > 1 ? '<button type="button" class="ctnav ctprev" onclick="ctMove(-1)" aria-label="Previous photo">‹</button><button type="button" class="ctnav ctnext" onclick="ctMove(1)" aria-label="Next photo">›</button><div class="ctcount" id="ctCount">1 / ' + c.photos.length + '</div>' : '') + '</div>';
  }
  CT.openId = id;
  $('ctDetail').innerHTML =
    '<div class="row" style="justify-content:space-between;align-items:center;"><div style="font-weight:bold;font-size:18px;">' + esc(c.name) + '</div>' +
    '<button type="button" class="ghost evint" onclick="ctCloseDetail()">← All centers</button></div>' +
    gal +
    '<div id="ctRest">' + (c._full ? ctDetailRest(c) : '<div class="muted">Loading the details…</div>') + '</div>';
  if (!c._full) {
    ctFetchDetail(c, function(full){
      var box = $('ctRest'); if (!box || CT.openId !== id) return;
      box.innerHTML = full ? ctDetailRest(full) : '<div class="muted">The details could not load — go back and open the center again.</div>';
    });
  }
  CT.listScroll = window.pageYOffset || 0; /* the member's place in the list — ctCloseDetail lands them back there */
  $('ctListCard').className = 'card hidden'; $('ctDetailCard').className = 'card';
  var hc1 = $('ctHeadCard'); if (hc1) hc1.className = 'card hidden';
  var cc1 = $('ctCats'); if (cc1) cc1.className = 'hidden';
  var cm1 = $('ctMode'); if (cm1) cm1.className = 'hidden'; /* fix3: the header's Back leaves Centers altogether — while a detail is open the only Back is the detail's own "\u2190 All centers", to the list the member came from */
  ctUnflare(); /* the detail card must never sit in the flare's hidden state (package 2b) */
  ppFlareExempt($('centersView')); /* the whole view stays out of the flare system (package 2d) */
  pillSync();
  $('ctDetailCard').scrollIntoView({ block: 'start' });
}
function ctCloseDetail(){
  /* Repaint the list from memory before anything is shown (package
     2b): the centers are already in CT.list, so the return can ALWAYS
     paint. Package 2 (item 14) only swapped the two cards' visibility
     and scrolled to the offset saved by ctOpen — if the painted list
     was stale, or the list card was sitting in the flare reveal's
     hidden state (see ctUnflare), the member landed on a blank screen
     that nothing in the session could heal, because no step in the
     return path ever repainted or unhid the card. */
  ctRender();
  $('ctDetailCard').className = 'card hidden'; $('ctListCard').className = 'card';
  var hc2 = $('ctHeadCard'); if (hc2) hc2.className = 'card';
  var cc2 = $('ctCats'); if (cc2) cc2.className = '';
  var cm2 = $('ctMode'); if (cm2) cm2.className = ''; /* fix3: header card (and its Back) returns with the list */
  ctUnflare();
  /* Return to the member's place in the list (saved by ctOpen). The
     old close left the window at the detail's scroll depth, which
     landed on a blank stretch of the long list (live test, 2026-11-13).
     The scroll now runs after the repaint above, against the list in
     its final form. */
  window.scrollTo(0, CT.listScroll || 0);
  pillSync();
}
/***** ADD-CENTER FORM *****/
function cfRenderChips(){
  $('cf_typeChips').innerHTML = CT_TYPES.map(function(t){
    return '<button type="button" class="' + (CT.type === t ? 'on' : '') + '" onclick="cfSetType(\'' + t + '\')">' + esc(t) + '</button>';
  }).join('');
  $('cf_basisChips').innerHTML = ['per day','per hour','per event'].map(function(b){
    var label = b === 'per day' ? 'Per day' : (b === 'per hour' ? 'Per hour' : 'Per event');
    return '<button type="button" class="' + (CT.basis === b ? 'on' : '') + '" onclick="cfSetBasis(\'' + b + '\')">' + label + '</button>';
  }).join('');
}
function cfSetType(t){
  CT.type = t;
  $('cf_tentBox').className = t === 'Tent' ? '' : 'hidden';
  cfRenderChips(); cfComp();
}
function cfSetBasis(b){ CT.basis = b; cfRenderChips(); }
function cfChk(id, items, withExtra){
  $(id).innerHTML = items.map(function(it){
    return '<label class="chk"><input type="checkbox" class="' + id + '_i" value="' + esc(it) + '" onchange="cfComp()">' + esc(it) +
      (withExtra ? '<input type="text" class="extraIn" placeholder="extra cost?" onclick="event.stopPropagation()">' : '') + '</label>';
  }).join('');
}
function cfGatherTicks(id){
  var out = [];
  document.querySelectorAll('.' + id + '_i:checked').forEach(function(el){ out.push(el.value); });
  return out;
}
function cfGatherProvides(){
  var out = [];
  document.querySelectorAll('.cf_provides_i:checked').forEach(function(el){
    var x = '';
    var inp = el.parentNode.querySelector('.extraIn');
    if (inp) x = inp.value.replace(/^\s+|\s+$/g, '');
    out.push({ n: el.value, x: x });
  });
  return out;
}
function cfOpen(){
  CT.photos = [];
  $('centersView').className = 'hidden'; $('centerFormView').className = '';
  cfChk('cf_has', CT_HAS, false);
  cfChk('cf_provides', CT_PROVIDES, true);
  cfChk('cf_allow', CT_ALLOW, false);
  cfChk('cf_dont', CT_DONT, false);
  cfChk('cf_suits', CT_SUITS, false);
  $('cf_photoArea').innerHTML = CT_AREAS.map(function(a){ return '<option>' + esc(a) + '</option>'; }).join('');
  if (!CT._bound) { CT._bound = true; $('centerFormView').addEventListener('input', cfComp); }
  cfSetType(CT.type || 'Event hall');
  cfPhotoRender(); cfComp(); pillSync();
  window.scrollTo(0, 0);
}
function cfBack(){ $('centerFormView').className = 'hidden'; $('centersView').className = ''; pillSync(); }
function cfAsToggle(){
  var as = document.querySelector('input[name="cf_as"]:checked').value;
  $('cf_pin').className = as === 'profilopolitics' ? '' : 'hidden';
}
function cfHoursToggle(){ $('cf_hoursRow').style.opacity = $('cf_open24').checked ? '0.4' : '1'; }
function cfPhotoRender(){
  var n = CT.photos.length;
  $('cf_photoN').textContent = n;
  $('cf_photoPill').textContent = n >= 10 ? 'READY ✓' : (10 - n) + ' MORE NEEDED';
  $('cf_photoPill').className = 'pill' + (n >= 10 ? ' green' : '');
  $('cf_photoList').innerHTML = CT.photos.map(function(p, i){
    return '<div class="photorow"><img src="' + esc(p.url) + '" alt=""><div style="flex:1;" class="meta">' + esc(p.area) + '</div>' +
      '<button type="button" class="ghost evint" onclick="cfPhotoRemove(' + i + ')">Remove</button></div>';
  }).join('');
  cfComp();
}
function cfPhotoRemove(i){ CT.photos.splice(i, 1); cfPhotoRender(); }
function cfUploadPhotos(){
  var files = $('cf_photoFile').files;
  if (!files || !files.length) { $('cf_photoMsg').textContent = 'Choose one or more photos first.'; return; }
  var area = $('cf_photoArea').value;
  var queue = Array.prototype.slice.call(files);
  $('cf_photoMsg').textContent = 'Uploading ' + queue.length + ' photo(s)…';
  function next(){
    if (!queue.length) {
      $('cf_photoMsg').textContent = 'Photos uploaded: ' + CT.photos.length + ' of 10 minimum.';
      $('cf_photoFile').value = '';
      return;
    }
    var f = queue.shift();
    if (!/^image\//.test(f.type || '')) { $('cf_photoMsg').textContent = f.name + ' is not an image — skipped.'; next(); return; }
    if (f.size > 10 * 1024 * 1024) { $('cf_photoMsg').textContent = f.name + ' is over 10 MB — skipped.'; next(); return; }
    var rd = new FileReader();
    rd.onload = function(){
      var b64 = String(rd.result || '').split(',')[1] || '';
      run('centerPhoto', { filename: f.name, mimeType: f.type, dataB64: b64 }, function(r){
        CT.photos.push({ id: r.id, url: r.url, area: area });
        cfPhotoRender(); next();
      }, function(m){ $('cf_photoMsg').textContent = m; next(); });
    };
    rd.onerror = function(){ $('cf_photoMsg').textContent = 'Could not read ' + f.name + '.'; next(); };
    rd.readAsDataURL(f);
  }
  next();
}
function cfComp(){
  var el = $('cf_comp'); if (!el) return;
  var checks = [];
  function ck(ok){ checks.push(ok ? 1 : 0); }
  function filled(id){ return !!$(id).value.replace(/^\s+|\s+$/g, ''); }
  ck(filled('cf_name')); ck(!!CT.type); ck(filled('cf_address')); ck(filled('cf_city')); ck(filled('cf_postal'));
  ck(filled('cf_owner')); ck(filled('cf_phone')); ck(filled('cf_whatsapp'));
  ck(Number($('cf_price').value) > 0); ck($('cf_parking').value !== ''); ck($('cf_deposit').value !== '');
  ck(Number($('cf_cap_seated').value) > 0); ck(filled('cf_min_booking')); ck(filled('cf_covers'));
  ck(document.querySelectorAll('.cf_has_i:checked').length >= 1);
  ck(document.querySelectorAll('.cf_suits_i:checked').length >= 1);
  ck(filled('cf_description')); ck(filled('cf_days')); ck(filled('cf_cancellation'));
  ck(CT.photos.length >= 10);
  var done = 0; checks.forEach(function(x){ done += x; });
  el.textContent = 'Your listing is ' + Math.round(done / checks.length * 100) + '% complete.';
}
/***** ADD-CENTER FORM — DESCRIBE-TO-FILL *****
   The owner writes about their place in their own words (or pastes flyer /
   website text) in the box at the top of the form; cfAutofill reads it and
   fills every form field it can find real evidence for. Conservative on
   purpose: a field is filled only when a clear pattern matches — nothing is
   guessed or invented — and every lookup is guarded, so a missing field can
   never break the form. The owner then reviews the filled form (that review
   is the preview) and sends it as normal. */
function cfAutofill(){
  var ta = $('cf_autoText'); if (!ta) return;
  var msg = $('cf_autoMsg');
  var raw = ta.value.replace(/^\s+|\s+$/g, '');
  if (!raw) { if (msg) msg.textContent = 'Write a few lines about your center first — then press the button.'; return; }
  var t = ' ' + raw.toLowerCase().replace(/\s+/g, ' ') + ' ';
  var filled = 0;
  function set(id, val){
    var el = $(id);
    if (el && val !== null && val !== undefined && String(val) !== '') { el.value = val; filled++; }
  }
  function setOnce(id, val){
    var el = $(id);
    if (el && !el.value && val) { el.value = val; filled++; }
  }
  function capAfter(re){ var m = t.match(re); return m ? m[1].replace(/,/g, '') : null; }
  function hasPhrase(ph){
    var esc = ph.replace(/[.*+?^${}()|[\]\\]/g, '\\$&').replace(/\s+/g, '\\s+');
    return new RegExp('(^|[^a-z0-9])' + esc + '([^a-z0-9]|$)').test(t);
  }
  function tick(cls, value){
    document.querySelectorAll('.' + cls).forEach(function(el){
      if (el.value === value && !el.checked) { el.checked = true; filled++; }
    });
  }
  function sentenceWith(re){
    var parts = raw.split(/[.!?\n]+/);
    for (var i = 0; i < parts.length; i++) {
      var s = parts[i].replace(/^\s+|\s+$/g, '');
      if (s && re.test(s)) return s;
    }
    return null;
  }
  /* Contact — email, WhatsApp (the number right after the word), phone. */
  var em = raw.match(/[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}/i);
  if (em) setOnce('cf_email', em[0]);
  var waM = t.match(/whatsapp[^0-9+]{0,15}(\+?\d[\d\s().-]{6,}\d)/);
  var waNum = waM ? waM[1].replace(/\s+$/, '') : null;
  if (waNum) set('cf_whatsapp', waNum);
  var phM = raw.match(/(\+?1[\s.-]?)?\(?\d{3}\)?[\s.-]\d{3}[\s.-]\d{4}/) || raw.match(/\+\d[\d\s-]{7,}\d/);
  if (phM) {
    var ph = phM[0].replace(/^\s+|\s+$/g, '');
    if (!waNum || ph.replace(/\D/g, '') !== waNum.replace(/\D/g, '')) set('cf_phone', ph);
  }
  /* Video / tour links pasted in the text. */
  var urls = raw.match(/https?:\/\/[^\s)]+/g) || [];
  urls.forEach(function(u){
    if (/youtube\.|youtu\.be|tiktok\./i.test(u)) setOnce('cf_video', u);
    else if (/matterport|360|virtual[-\s]?tour/i.test(u)) setOnce('cf_tour', u);
  });
  /* Postal code + country — the two location facts with a reliable shape. */
  var pc = raw.match(/[A-Za-z]\d[A-Za-z][ -]?\d[A-Za-z]\d/) || raw.match(/(^|[^\d$])(\d{5}(?:-\d{4})?)\b/);
  if (pc) set('cf_postal', (pc[2] || pc[0]).toUpperCase());
  if (/\bcanada\b/.test(t)) set('cf_country', 'Canada');
  else if (/\b(usa|u\.s\.a\.|united states)\b/.test(t)) set('cf_country', 'USA');
  /* Landmark — "10 minutes from the airport", "next to …". */
  var lm = raw.match(/\d+\s*(?:min|minutes?)\s*(?:drive\s*)?from\s+[^\n.,;]{3,50}/i)
        || raw.match(/(?:right\s+)?(?:next\s+to|opposite|behind|beside|near)\s+(?:the\s+)?[^\n.,;]{3,50}/i);
  if (lm) setOnce('cf_landmark', lm[0].replace(/\s+$/, ''));
  /* Type of center — strong words only. */
  var typeMap = [
    [/church hall/, 'Church hall'],
    [/conference (?:center|centre)/, 'Conference center'],
    [/community (?:hall|center|centre)/, 'Community hall'],
    [/hotel (?:ballroom|hall|events?\b)/, 'Hotel hall'],
    [/party house/, 'Party house'],
    [/\bmansion\b/, 'Mansion'],
    [/\brooftop\b/, 'Rooftop'],
    [/\bwarehouse\b/, 'Warehouse'],
    [/\bfarm\b|\bbarn\b/, 'Farm / barn'],
    [/\bloft\b/, 'Loft'],
    [/garden|backyard/, 'Garden / backyard'],
    [/\btent\b|\bmarquee\b/, 'Tent'],
    [/event hall/, 'Event hall']
  ];
  for (var ti = 0; ti < typeMap.length; ti++) {
    if (typeMap[ti][0].test(t) && typeof cfSetType === 'function') { cfSetType(typeMap[ti][1]); filled++; break; }
  }
  /* Price + basis, deposit. */
  var price = null, basis = null, pm;
  pm = t.match(/\$\s*([0-9][0-9,]*(?:\.[0-9]{1,2})?)\s*(?:per|a|an|each|\/)\s*(day|hour|event|night)\b/);
  if (pm) { price = pm[1].replace(/,/g, ''); basis = pm[2] === 'hour' ? 'per hour' : (pm[2] === 'event' ? 'per event' : 'per day'); }
  if (!price) {
    pm = t.match(/(?:price|rate|cost|rental|hire)(?:\s+is)?[^$\d]{0,25}\$\s*([0-9][0-9,]*(?:\.[0-9]{1,2})?)/);
    if (pm) price = pm[1].replace(/,/g, '');
  }
  if (price) set('cf_price', price);
  if (!basis && price && /(?:for|per) (?:the |a )?day\b/.test(t)) basis = 'per day';
  if (basis && typeof cfSetBasis === 'function') { cfSetBasis(basis); filled++; }
  var dep = t.match(/deposit[^$\d]{0,20}\$\s*([0-9][0-9,]*(?:\.[0-9]{1,2})?)/)
         || t.match(/\$\s*([0-9][0-9,]*)\s*(?:refundable\s+)?deposit\b/);
  if (dep) set('cf_deposit', dep[1].replace(/,/g, ''));
  else if (/\bno deposit\b/.test(t)) set('cf_deposit', '0');
  /* The numbers — capacities, parking, size, rooms, chairs & tables. */
  var seated = capAfter(/(?:seats?|seated|seating|sits?)\s+(?:up\s+to\s+)?([0-9][0-9,]*)/)
    || capAfter(/(?:capacity|holds?|accommodates?|fits?)\s+(?:up\s+to\s+)?([0-9][0-9,]*)/)
    || capAfter(/([0-9][0-9,]*)\s+(?:guests|people|persons)\s+(?:seated|sitting)/)
    || capAfter(/([0-9][0-9,]*)\s+seats?\b/)
    || capAfter(/([0-9][0-9,]*)\s+(?:seated|guests|people)\b/);
  if (seated) set('cf_cap_seated', seated);
  var standing = capAfter(/(?:standing(?:\s+room)?|stands)\s+(?:up\s+to\s+)?([0-9][0-9,]*)/)
    || capAfter(/([0-9][0-9,]*)\s+standing\b/);
  if (standing) set('cf_cap_standing', standing);
  var parkN = capAfter(/parking\s+(?:for\s+)?(?:up\s+to\s+)?([0-9][0-9,]*)/)
    || capAfter(/([0-9][0-9,]*)\s*(?:car\s+|vehicle\s+)?parking\s*(?:spaces|spots)?\b/)
    || capAfter(/([0-9][0-9,]*)\s+parking\s+spaces\b/);
  if (parkN) set('cf_parking', parkN);
  var sz = t.match(/([0-9][0-9,]*)\s*(?:sq\.?\s*ft|square\s*feet|sqft)\b/);
  if (sz) set('cf_size', sz[1] + ' sq ft');
  var beds = capAfter(/([0-9]+)\s*(?:bedrooms?|br)\b/);
  if (beds) set('cf_bedrooms', beds);
  var baths = capAfter(/([0-9]+)\s*bathrooms?\b/);
  if (baths) set('cf_bathrooms', baths);
  var rests = capAfter(/([0-9]+)\s*(?:restrooms?|washrooms?)\b/);
  if (rests) set('cf_restrooms', rests);
  var chairs = capAfter(/chairs?\s+(?:for\s+)?(?:up\s+to\s+)?([0-9][0-9,]*)/)
    || capAfter(/([0-9][0-9,]*)\s+chairs?\b/);
  if (chairs) { set('cf_chairs', chairs); tick('cf_provides_i', 'Chairs'); }
  var tables = capAfter(/tables?\s+(?:for\s+)?(?:up\s+to\s+)?([0-9][0-9,]*)/)
    || capAfter(/([0-9][0-9,]*)\s+tables?\b/);
  if (tables) { set('cf_tables', tables); tick('cf_provides_i', 'Tables'); }
  /* Minimum booking. */
  var mb = t.match(/(?:minimum|min\.?|at least)\s+(?:booking\s+)?(?:of\s+)?([0-9]+)\s*(hours?|hrs?|days?)/)
        || t.match(/([0-9]+)\s*(hours?|hrs?|days?)\s+minimum/);
  if (mb) {
    var unit = mb[2].indexOf('day') === 0 ? (mb[1] === '1' ? 'day' : 'days') : (mb[1] === '1' ? 'hour' : 'hours');
    set('cf_min_booking', mb[1] + ' ' + unit);
  } else if (/full day only/.test(t)) set('cf_min_booking', 'Full day only');
  /* Hours — open 24 hours, or a range like "9am to 11pm". */
  function fmtTime(h, m, ap){
    h = parseInt(h, 10); m = m ? parseInt(m, 10) : 0;
    if (ap) { ap = ap.toLowerCase(); if (ap === 'pm' && h < 12) h += 12; if (ap === 'am' && h === 12) h = 0; }
    var ap2 = h >= 12 ? 'PM' : 'AM'; var h12 = h % 12; if (h12 === 0) h12 = 12;
    return h12 + ':' + (m < 10 ? '0' + m : m) + ' ' + ap2;
  }
  if (/open\s+24\s*(?:hours|hrs)|24\s*(?:hours|hrs)\s*(?:a\s*day|daily)|around\s+the\s+clock/.test(t)) {
    var o24 = $('cf_open24');
    if (o24 && !o24.checked) { o24.checked = true; filled++; }
  } else {
    var hr = t.match(/(\d{1,2})(?::([0-5]\d))?\s*(am|pm)?\s*(?:to|-|–|until)\s*(\d{1,2})(?::([0-5]\d))?\s*(am|pm)/);
    if (hr) {
      var ap1 = hr[3];
      if (!ap1) ap1 = (hr[6] === 'pm' && parseInt(hr[1], 10) < parseInt(hr[4], 10)) ? 'pm' : (hr[6] === 'pm' ? 'am' : 'pm');
      set('cf_start', fmtTime(hr[1], hr[2], ap1));
      set('cf_close', fmtTime(hr[4], hr[5], hr[6]));
    } else {
      var op = t.match(/(?:opens?|opening|from)\s+(?:at\s+)?(\d{1,2})(?::([0-5]\d))?\s*(am|pm)/);
      if (op) set('cf_start', fmtTime(op[1], op[2], op[3]));
      var cl = t.match(/(?:clos\w+|until|till)\s+(?:at\s+)?(\d{1,2})(?::([0-5]\d))?\s*(am|pm)/);
      if (cl) set('cf_close', fmtTime(cl[1], cl[2], cl[3]));
    }
  }
  /* Days available. */
  var days = null;
  if (/every\s*day|daily|7\s*days\s*a\s*week|all\s*week/.test(t)) days = 'Every day (Mon–Sun)';
  else if (/weekends?\s*only/.test(t)) days = 'Weekends only';
  else if (/weekdays?\s*only/.test(t)) days = 'Weekdays only (Mon–Fri)';
  else {
    var dayNames = [['monday', 'Mon'], ['tuesday', 'Tue'], ['wednesday', 'Wed'], ['thursday', 'Thu'], ['friday', 'Fri'], ['saturday', 'Sat'], ['sunday', 'Sun']];
    var foundDays = [];
    dayNames.forEach(function(d){ if (hasPhrase(d[0]) || hasPhrase(d[0] + 's') || hasPhrase(d[1].toLowerCase())) foundDays.push(d); });
    if (foundDays.length >= 2) days = foundDays.map(function(d){ return d[1]; }).join(', ');
    else if (foundDays.length === 1) days = foundDays[0][0].charAt(0).toUpperCase() + foundDays[0][0].slice(1) + 's';
  }
  if (days) set('cf_days', days);
  /* Tick boxes — what the center has / provides / suits, and clear "allowed" statements. */
  var tickMap = {
    cf_has_i: {
      'Indoor hall': ['indoor hall', 'inside hall'],
      'Outdoor space': ['outdoor space', 'outdoor area', 'outside space'],
      'Stage': ['stage'],
      'Dance floor': ['dance floor', 'dancefloor'],
      'Getting-ready rooms': ['getting-ready', 'getting ready', 'bridal room', 'dressing room'],
      'Parking': ['parking'],
      'Air conditioning': ['air conditioning', 'air conditioned', 'air-conditioning', 'central air', 'a/c'],
      'Heating': ['heating', 'heated hall', 'heated space'],
      'Kitchen': ['kitchen'],
      'Bar area': ['bar area', 'bar counter', 'wet bar'],
      'Restrooms': ['restrooms', 'restroom', 'washrooms', 'washroom'],
      'Sound system': ['sound system', 'pa system', 'speakers'],
      'Microphones': ['microphones', 'microphone', 'mic'],
      'Projector / screens': ['projector', 'big screen', 'screens'],
      'Lighting': ['lighting'],
      'Generator backup': ['generator backup', 'generator', 'backup power'],
      'Security / CCTV': ['cctv', 'security cameras'],
      'Wi-Fi': ['wi-fi', 'wifi', 'internet'],
      'Wheelchair accessible': ['wheelchair accessible', 'wheelchair access', 'fully accessible']
    },
    cf_provides_i: {
      'DJ': ['dj'],
      'Lighting': ['lighting', 'uplighting'],
      'Chairs': ['chairs', 'chair'],
      'Tables': ['tables', 'table'],
      'Sound system': ['sound system', 'pa system', 'speakers'],
      'Setup & decoration': ['setup and decoration', 'set up and decoration', 'decoration', 'we set up', 'setup included'],
      'Cleaning after': ['cleaning after', 'clean-up after', 'cleanup after', 'we clean', 'cleaning included', 'cleaning service'],
      'Event staff': ['event staff', 'staff included', 'our staff', 'staff on site', 'staff on-site'],
      'MC': ['mc', 'master of ceremonies', 'emcee'],
      'In-house catering': ['in-house catering', 'in house catering', 'catering included', 'our catering', 'catering provided'],
      'Photography space': ['photography space', 'photo area', 'photo backdrop', 'photography backdrop'],
      'Security staff': ['security staff', 'security guard', 'security guards', 'security provided']
    },
    cf_suits_i: {
      'Wedding': ['wedding', 'weddings'],
      'Birthday': ['birthday', 'birthdays'],
      'Church programme': ['church programme', 'church program', 'church service', 'church events', 'church'],
      'Conference': ['conference', 'conferences', 'meetings', 'seminar', 'workshop'],
      'Concert': ['concert', 'concerts', 'live music'],
      'Party': ['party', 'parties', 'celebration', 'celebrations'],
      'Photo / film shoot': ['photo shoot', 'film shoot', 'photoshoot', 'filming'],
      'Sports': ['sports', 'sporting'],
      'Funeral / memorial': ['funeral', 'funerals', 'memorial', 'memorials'],
      'School event': ['school event', 'school events', 'prom', 'graduation']
    },
    cf_allow_i: {
      'Alcohol': ['alcohol allowed', 'alcohol permitted', 'byob', 'bring your own alcohol', 'licensed bar'],
      'Outside food / catering': ['outside food', 'outside catering', 'your own food', 'own catering', 'bring your own food'],
      'Your own DJ': ['your own dj', 'own dj', 'bring your own dj'],
      'Early setup': ['early setup', 'set up early', 'early access for setup'],
      'Children': ['children welcome', 'kids welcome', 'children allowed', 'kid-friendly', 'kid friendly', 'family friendly'],
      'Smoking area': ['smoking area', 'designated smoking'],
      'Overnight stay': ['overnight stay', 'overnight stays', 'stay overnight', 'stay the night']
    }
  };
  Object.keys(tickMap).forEach(function(cls){
    Object.keys(tickMap[cls]).forEach(function(value){
      if (value === 'Parking' && /no parking|without parking/.test(t)) return;
      var phrases = tickMap[cls][value];
      for (var i = 0; i < phrases.length; i++) { if (hasPhrase(phrases[i])) { tick(cls, value); break; } }
    });
  });
  /* What the price covers — the sentence that says so. */
  var cov = sentenceWith(/price (includes|covers)|included in the price/i);
  if (cov) setOnce('cf_covers', cov);
  /* Paid extras with named fields on the form. */
  var xc = t.match(/cleaning(?:\s*fee)?[^$\d]{0,15}\$\s*([0-9][0-9,]*)/);
  if (xc) set('cf_x_cleaning', '$' + xc[1]);
  var xk = t.match(/corkage[^$\d]{0,15}\$\s*([0-9][0-9,]*)/);
  if (xk) set('cf_x_corkage', '$' + xk[1]);
  var xo = t.match(/overtime[^$\d]{0,20}\$\s*([0-9][0-9,]*)/);
  if (xo) set('cf_x_overtime', '$' + xo[1] + (/overtime[^.\n]{0,40}(?:per hour|\/hr)/.test(t) ? '/hr' : ''));
  /* Payment methods — only from a payment / "we accept" statement. */
  var paySeg = null, pmSeg;
  pmSeg = t.match(/payment\s*(?:methods?)?[^:\n]{0,20}[:\-]\s*([^\n.;]+)/);
  if (pmSeg) paySeg = pmSeg[1];
  if (!paySeg) { pmSeg = t.match(/(?:we\s+)?accept\s+([^.\n;]+)/); if (pmSeg) paySeg = pmSeg[1]; }
  if (paySeg) {
    var methods = [];
    if (/\bcash\b/.test(paySeg)) methods.push('Cash');
    if (/credit|debit|\bcard\b/.test(paySeg)) methods.push('Card');
    if (/e-?transfer|interac/.test(paySeg)) methods.push('E-transfer');
    if (/bank transfer|wire transfer/.test(paySeg)) methods.push('Bank transfer');
    if (/cheque|\bcheck\b/.test(paySeg)) methods.push('Cheque');
    if (/paypal/.test(paySeg)) methods.push('PayPal');
    if (/venmo/.test(paySeg)) methods.push('Venmo');
    if (/zelle/.test(paySeg)) methods.push('Zelle');
    if (methods.length) set('cf_payments', methods.join(', '));
  }
  /* Dates already taken — only real date shapes after a booked/taken word. */
  var bd = t.match(/(?:already\s+)?(?:booked|taken|unavailable|not available|blocked)(?:\s+(?:up\s+)?(?:on|for|dates?))?\s*[:\-]?\s*([a-z0-9, \/&-]{4,90})/);
  if (bd) {
    var dates = bd[1].match(/(?:jan|feb|mar|apr|may|jun|jul|aug|sep|oct|nov|dec)[a-z]*\.?\s+\d{1,2}(?:st|nd|rd|th)?(?:,?\s+\d{4})?|\d{4}-\d{2}-\d{2}|\d{1,2}\/\d{1,2}(?:\/\d{2,4})?/g);
    if (dates && dates.length) set('cf_blocked', dates.join(', '));
  }
  /* Rain plan, cancellation, booking, other rules — the sentence/line that states each. */
  var rain = sentenceWith(/rain/i);
  if (rain && /(backup|indoor|inside|hall|tent|marquee|plan|cover)/i.test(rain)) setOnce('cf_rain', rain);
  var canc = sentenceWith(/cancel/i);
  if (canc) setOnce('cf_cancellation', canc.slice(0, 300));
  var bk = raw.match(/(?:to\s+book|booking|bookings)\s*[:\-]\s*([^\n.]+)/i);
  if (bk) setOnce('cf_booking', bk[1].replace(/^\s+|\s+$/g, ''));
  else {
    var bs = sentenceWith(/\bbook\b/i);
    if (bs && /(call|whatsapp|email|phone|text|message)/i.test(bs)) setOnce('cf_booking', bs);
  }
  var rl = raw.match(/(?:other\s+)?rules?\s*[:\-]\s*([^\n]+)/i) || raw.match(/please\s+note\s*[:\-]\s*([^\n]+)/i);
  if (rl) setOnce('cf_other_rules', rl[1].replace(/^\s+|\s+$/g, '').slice(0, 300));
  /* Tent details — only on explicit tent words in the text. */
  var tsz = t.match(/tent\s*(?:is\s*)?(\d+\s*(?:x|by)\s*\d+\s*(?:ft|feet)?)/)
         || t.match(/(\d+\s*(?:x|by)\s*\d+\s*(?:ft|feet))\s*(?:tent|marquee)/);
  if (tsz) set('cf_tent_size', tsz[1]);
  var tcap = capAfter(/(?:tent|marquee)[^.]{0,40}?(?:seats|holds|fits|capacity)\s+(?:up\s+to\s+)?([0-9][0-9,]*)/);
  if (tcap) set('cf_tent_capacity', tcap);
  var tsel = $('cf_tent_setup');
  if (tsel) {
    var setupVal = null;
    if (/we\s+(?:set\s*up|setup)\s+and\s+(?:take\s*down|teardown)|owner\s+sets\s+up/.test(t)) setupVal = 'Owner sets up and takes down';
    else if (/you\s+(?:set\s*up|setup)|renter\s+sets\s+up/.test(t)) setupVal = 'Renter sets up and takes down';
    if (setupVal) {
      for (var oi = 0; oi < tsel.options.length; oi++) {
        if (tsel.options[oi].text === setupVal) { tsel.value = tsel.options[oi].value; filled++; break; }
      }
    }
  }
  /* The description itself — the owner's full words, if the field is empty. */
  var filledBeforeDesc = filled;
  var descEl = $('cf_description');
  if (descEl && !descEl.value.replace(/^\s+|\s+$/g, '')) { descEl.value = raw.slice(0, 1000); filled++; }
  if (typeof cfHoursToggle === 'function') cfHoursToggle();
  if (typeof cfComp === 'function') cfComp();
  if (msg) msg.textContent = filledBeforeDesc > 0
    ? '✓ Done — we filled what we could find from your words. Check the form below and add anything missing.'
    : 'We could not find the usual details in that text — fill the form below as normal.';
}
function cfSubmit(){
  var as = document.querySelector('input[name="cf_as"]:checked').value;
  var extras = [];
  [['Cleaning fee','cf_x_cleaning'],['Corkage','cf_x_corkage'],['Overtime','cf_x_overtime']].forEach(function(pair){
    var v = $(pair[1]).value.replace(/^\s+|\s+$/g, '');
    if (v) extras.push({ name: pair[0], cost: v });
  });
  var payload = {
    as: as, managerPin: as === 'profilopolitics' ? $('cf_pin').value : '',
    submitter_email: S ? S.email : '',
    pin: S ? (creds().pin || '') : '',
    name: $('cf_name').value, type: CT.type, address: $('cf_address').value, city: $('cf_city').value,
    region: $('cf_region').value, postal_code: $('cf_postal').value, country: $('cf_country').value,
    landmark: $('cf_landmark').value,
    owner_name: $('cf_owner').value, phone: $('cf_phone').value, whatsapp: $('cf_whatsapp').value, email: $('cf_email').value,
    price: $('cf_price').value, price_basis: CT.basis, min_booking: $('cf_min_booking').value,
    cap_seated: $('cf_cap_seated').value, cap_standing: $('cf_cap_standing').value,
    parking_cars: $('cf_parking').value, deposit: $('cf_deposit').value, size_text: $('cf_size').value,
    tables_n: $('cf_tables').value, chairs_n: $('cf_chairs').value, restrooms_n: $('cf_restrooms').value,
    bedrooms_n: $('cf_bedrooms').value, bathrooms_n: $('cf_bathrooms').value,
    tent: { size: $('cf_tent_size').value, capacity: $('cf_tent_capacity').value, setup: $('cf_tent_setup').value },
    price_covers: $('cf_covers').value, extras: extras,
    has: cfGatherTicks('cf_has'), provides: cfGatherProvides(),
    allow: cfGatherTicks('cf_allow'), dontallow: cfGatherTicks('cf_dont'),
    other_rules: $('cf_other_rules').value, suits: cfGatherTicks('cf_suits'),
    photos: CT.photos, video_url: $('cf_video').value, tour_url: $('cf_tour').value,
    description: $('cf_description').value, days_available: $('cf_days').value,
    open_24h: $('cf_open24').checked ? 'yes' : 'no',
    start_time: $('cf_start').value, close_time: $('cf_close').value,
    blocked_dates: $('cf_blocked').value, rain_backup: $('cf_rain').value,
    booking_how: $('cf_booking').value, payment_methods: $('cf_payments').value,
    cancellation: $('cf_cancellation').value
  };
  cfComp();
  $('cf_msg').textContent = 'Sending for checking…';
  run('addCenter', payload, function(r){
    $('cf_msg').textContent = r.msg || 'Sent for checking.';
    CT.loaded = false;
    if (r.needsVerification) {
      setTimeout(showVerify, 1400);
    } else {
      setTimeout(function(){ cfBack(); ctLoad(); }, 1400);
    }
  }, function(m){ $('cf_msg').textContent = m; });
}
/***** MANAGER — EVENT CENTERS QUEUE *****/
function mgrCenters(){
  mgrCall('centers', {}, function(r){ ctMgrRender(r.centers || []); });
}
function ctMgrRender(list){
  if (!list.length) { $('mg_centers').innerHTML = '<div class="muted">No centers yet.</div>'; return; }
  $('mg_centers').innerHTML = list.map(function(c){
    var comp = c.completeness || { ok: false, missing: [], photoCount: 0, areasCovered: [] };
    var compLine = comp.ok ? '<span style="color:#7be495;">✓ Complete</span>'
      : '<span style="color:#ffd166;">Missing: ' + esc((comp.missing || []).join('; ')) + '</span>';
    return '<div class="case"><b>' + esc(c.name) + '</b> <span class="badge src">' + esc(c.status) + '</span>' +
      '<div class="meta">' + esc(c.type) + ' · ' + esc([c.city, c.region].filter(Boolean).join(', ')) + ' ' + esc(c.postal_code) +
      ' · ' + esc(c.price) + ' ' + esc(c.price_basis) + ' · Uploaded by ' + esc(c.uploaded_by) +
      ' · submitted ' + esc(c.submitted) + (c.checked_date ? ' · checked ' + esc(c.checked_date) : '') + '</div>' +
      '<div class="meta">Photos: ' + comp.photoCount + ' · Areas: ' + esc((comp.areasCovered || []).join(', ') || '—') + '<br>' + compLine + '</div>' +
      '<div class="row" style="margin-top:5px;">' +
      (c.status === 'pending' ? '<button class="ghost" onclick="mgrApproveCenter(\'' + c.id + '\')">Approve — go live</button><button class="ghost" onclick="mgrRejectCenter(\'' + c.id + '\')">Reject</button>' : '') +
      (c.status === 'live' ? '<button class="ghost" onclick="mgrRemoveCenter(\'' + c.id + '\')">Remove</button>' : '') +
      '<button class="ghost" onclick="mgrDeleteCenter(\'' + c.id + '\')">Delete fully</button>' +
      '</div></div>';
  }).join('');
}
function mgrApproveCenter(id){ mgrCall('approveCenter', { id: id }, function(r){ $('mg_msg').textContent = 'Center is live.'; ctMgrRender(r.centers || []); }); }
function mgrRejectCenter(id){ mgrCall('rejectCenter', { id: id }, function(r){ $('mg_msg').textContent = 'Center rejected — stays hidden.'; ctMgrRender(r.centers || []); }); }
function mgrRemoveCenter(id){ mgrCall('removeCenter', { id: id }, function(r){ $('mg_msg').textContent = 'Center removed.'; ctMgrRender(r.centers || []); }); }
function mgrDeleteCenter(id){ mgrCall('deleteCenter', { id: id }, function(r){ $('mg_msg').textContent = 'Center deleted (photos trashed).'; ctMgrRender(r.centers || []); }); }
/***** MANAGER — VERIFICATIONS QUEUE (2026-11-03) *****/
function mgrVerifs(){
  mgrCall('verifications', {}, function(r){
    var list = r.verifications || [];
    $('mg_verifs').innerHTML = list.length ? list.map(function(v){
      return '<div class="case"><b>' + esc(v.name || v.email) + '</b> <span class="badge src">' + esc(v.status) + '</span>' +
        '<div class="meta">' + esc(v.email) + ' · sent ' + esc(v.submitted) + (v.decided ? ' · decided ' + esc(v.decided) : '') +
        ' · AI tries: ' + (v.attempts || 0) + (v.manual ? ' · <b>MANUAL REVIEW REQUESTED</b>' : '') + '</div>' +
        '<div class="row" style="margin-top:5px;">' +
        '<a href="' + esc(v.id_url) + '" target="_blank" rel="noopener"><img src="' + esc(v.id_url) + '" style="width:110px;height:80px;object-fit:cover;border-radius:6px;" alt="ID photo"></a>' +
        '<a href="' + esc(v.selfie_url) + '" target="_blank" rel="noopener"><img src="' + esc(v.selfie_url) + '" style="width:80px;height:80px;object-fit:cover;border-radius:6px;" alt="Selfie"></a></div>' +
        ((v.status === 'pending' || v.status === 'manual') ? '<div class="row" style="margin-top:5px;"><button class="ghost" onclick="mgrApproveVerif(\'' + v.email.replace(/'/g, '') + '\')">Approve — turn the tick on</button><button class="ghost" onclick="mgrRejectVerif(\'' + v.email.replace(/'/g, '') + '\')">Reject</button></div>' : '') +
        '</div>';
    }).join('') : '<div class="muted">No verifications yet.</div>';
  });
}
function mgrApproveVerif(email){ mgrCall('approveVerification', { email: email }, function(r){ $('mg_msg').textContent = 'Verified — tick on, waiting posts released.'; mgrVerifs(); }); }
function mgrRejectVerif(email){ mgrCall('rejectVerification', { email: email }, function(r){ $('mg_msg').textContent = 'Verification rejected.'; mgrVerifs(); }); }
// auto-login
/* =====================================================================
   NEWS SHELL + TICK QUESTIONS (app redesign phase 2, 2026-11-07)
   Inside News everything is news: the feed home in the approved design,
   the 2nd Amendment / Receipts / Questions as full screens inside the
   shell (embedded live sections), and ME — the member's alerts + ticks.
   The first open of News is gated by the tick questions: what he ticks
   is what reaches him as alerts; the feed itself stays whole. Ticks are
   stored server-side (member_news_ticks) via the newsTicks actions.
   ===================================================================== */
var NEWS_TICKS = undefined;
var NEWS_LEARNED = {}; /* topics his question answers taught the app (owner, 2026-11-17) */
var NEWS_PREF_OK = ''; /* date he confirmed the understanding is right, '' = not confirmed */ /* undefined = not loaded yet; null = never set */
var NEWS_TICKS_MODE = 'first';
var NEWS_TAB = '__latest';
/* ROOMTOP RETURN (2026-11-17): the room now lives as its own page (see
   ppRoomTopLevel); its bottom bar links back into the app with
   ?go=<section>. The section is read ONCE here, then stripped from the
   address so a refresh never re-triggers it. 'amend' is excluded: the
   room's bar never sends it, and the app must not bounce back out. */
var PP_GO = null;
try {
  var __ppGoQ = new URLSearchParams(location.search);
  var __ppGo = __ppGoQ.get('go');
  if (__ppGo && PP_PLACE_SECTIONS[__ppGo] && __ppGo !== 'amend') {
    PP_GO = __ppGo;
    __ppGoQ.delete('go');
    var __ppQs = __ppGoQ.toString();
    history.replaceState(null, '', location.pathname + (__ppQs ? '?' + __ppQs : '') + location.hash);
  }
} catch (e) {}
var NEWS_SECTION = 'news';
var NEWS_EMBEDS = {
  amend:     { t:'2nd Amendment', url:'https://profilopolitics.com/2nd-amendment-chat/' },
  /* The framed pages carry a version stamp (?ppv=): browsers keep a
     SEPARATE cache for a page framed under the app from the same page
     visited directly, and the framed copy was still serving last
     week's Receipts long after the file changed (proven 2026-11-17:
     direct visit new, app frame old). Bump the stamp whenever a
     framed page changes and every app picks the new copy up at once. */
  receipts:  { t:'The Receipts',  url:'https://profilopolitics.com/backend/public/the-receipts/?ppv=20261117' },
  events:    { t:'America\'s Next Big Events', url:'https://profilopolitics.com/events/?ppv=20261213' }
};
var TICK_QS = [
  { k:'whitehouse',  q:'Do you want to know what is happening at the White House and with President Trump?', s:'Decisions, statements, people in and out.' },
  { k:'elections',   q:'Do you want election news?', s:'Campaigns, candidates, voting and results.' },
  { k:'immigration', q:'Do you want immigration news?', s:'The border, deportations and new rules.' },
  { k:'courts',      q:'Do you want courts and crime news?', s:'Big trials, verdicts and cases being followed.' },
  { k:'economy',     q:'Do you want economy and money news?', s:'Jobs, taxes, prices and interest rates.' },
  { k:'states',      q:'Do you want news from the states and governors?', s:'What states are doing, state by state.' },
  { k:'amendment',   q:'Do you want Second Amendment and self-defence case updates?', s:'The cases being tracked in the 2nd Amendment room.' },
  { k:'biggest',     q:'Do you want the single biggest story of the day, whatever it is?', s:'One alert — only when a story is truly big.' }
];
var TICK_DEFAULTS = { whitehouse:true, elections:true, immigration:true, courts:false,
                      economy:true, states:false, amendment:true, biggest:true };
var TICK_MATCH = {
  whitehouse:  /white house|trump|president|administration|oval office/i,
  elections:   /election|vote|voting|ballot|campaign|primary|midterm|senate race|house race/i,
  immigration: /immigra|border|deport|ice agent|migrant|asylum/i,
  courts:      /court|judge|trial|verdict|lawsuit|crime|police|shooting|sentenc|indict/i,
  economy:     /econom|tax|jobs|inflation|market|tariff|federal reserve|interest rate|gas price/i,
  states:      /governor|legislature|state law|state house/i
};

/* NO LEAVING THE APP (owner's correction, 2026-11-15): the home screen's
   News stories and its 2nd Amendment button used to open
   profilopolitics.com pages in a browser tab — inside the app that
   throws the member onto the blog with no way back. Home taps now enter
   the app's own News shell: PP_NEWS_GOTO names the section to land on
   and PP_NEWS_AFTER (optional) opens the exact story or case once the
   shell is up. enterNewsOrTicks / ticksDone consume both via
   ppNewsConsume() and reset them, so a plain News entry always lands
   on the feed. When the member still owes his first topic ticks, the
   pair survives the ticks screen and ticksDone consumes them. */
var PP_NEWS_GOTO = 'news';
var PP_NEWS_AFTER = null;
var PP_FEED_AT = 0;
function ppFeedTopId(){
  if (!F) return null;
  var a = (F.latest && F.latest[0]) || (F.top && F.top[0]) || null;
  return a ? (a.id || a.url || null) : null;
}
function ppRefreshFeed(){
  /* OWNER (2026-11-16): news on the blog must reflect in the app within
     20 seconds. The feed used to load only at sign-in; now it is pulled
     fresh whenever News is entered, and every 20 seconds while the feed
     is on screen. The server's own copy of the blog list is 15 seconds
     (lib.php pp_articles), so a new story lands inside his 20. A member
     who has scrolled down is never disturbed: the new feed is held and
     only painted when he is near the top or enters News again. */
  if (!S) return;
  var now = Date.now();
  if (PP_FEED_AT && now - PP_FEED_AT < 15000) return;
  PP_FEED_AT = now; /* stamp first: a slow fetch must not stack */
  var before = ppFeedTopId();
  var c = creds();
  run('feed', { email: c.email, pin: c.pin }, function(r){
    if (!r || !r.feed) return;
    S = r.state; F = r.feed; PP_FEED_AT = Date.now();
    var nv = $('newsView');
    if (nv && nv.className !== 'hidden' && typeof NEWS_SECTION !== 'undefined' && NEWS_SECTION === 'news' && ppFeedTopId() !== before && (window.pageYOffset || 0) < 300) renderNewsHome();
    var hv = $('homeView');
    if (hv && hv.className !== 'hidden') renderHome();
  }, function(){});
}
setInterval(function(){
  if (document.visibilityState !== 'visible') return;
  var nv = $('newsView');
  if (!nv || nv.className === 'hidden') return;
  if (typeof NEWS_SECTION === 'undefined' || NEWS_SECTION !== 'news') return;
  ppRefreshFeed();
}, 20000);
function ppNewsConsume(){
  var g = PP_NEWS_GOTO || 'news';
  var after = PP_NEWS_AFTER;
  PP_NEWS_GOTO = 'news'; PP_NEWS_AFTER = null;
  showNewsShell(g);
  if (after) after();
}
function homeStoryTap(el){
  var url = el.getAttribute('href');
  var cat = el.getAttribute('data-cat') || '';
  if (cat) readArt(cat);
  if (!url) return false;
  var title = el.textContent || '';
  PP_NEWS_GOTO = 'news';
  PP_NEWS_AFTER = function(){ nwOpenStory(url, nwFindStory(url) || { url: url, title: title }, 'news'); };
  openNews();
  return false;
}
function homeCaseTap(el){
  var url = el.getAttribute('href');
  if (!url) return false;
  PP_NEWS_GOTO = 'amend';
  PP_NEWS_AFTER = function(){
    var f = $('nwFrame');
    if (f && f.getAttribute('src') !== url) { f.style.height = ''; f.setAttribute('src', url); }
  };
  openNews();
  return false;
}
function openNews(){
  if (NEWS_TICKS !== undefined) { enterNewsOrTicks(); return; }
  /* Tickfix 2026-11-07: run() does NOT inject auth — every authed action
     must carry email + pin itself (as doorSet does). The phase-2 tick
     calls sent none, so pp_auth failed and ticks never loaded or saved. */
  var c = creds();
  run('newsTicks', { email: c.email, pin: c.pin }, function(r){
    NEWS_TICKS = (r && r.ticks) ? r.ticks : null; NEWS_LEARNED = (r && r.learned) ? r.learned : {}; NEWS_PREF_OK = (r && r.prefConfirmed) ? r.prefConfirmed : '';
    enterNewsOrTicks();
  }, function(){ NEWS_TICKS = null; enterNewsOrTicks(); });
}
function enterNewsOrTicks(){
  if (typeof ppPushNewsEntry === 'function') ppPushNewsEntry(); /* phone push (2026-11-20): permission ask + a waiting push tap ride the News entry */
  if (NEWS_TICKS === null) { showTicks('first'); return; }
  ppNewsConsume();
}
function showNewsShell(sec){
  hideAllViews();
  $('newsView').className = '';
  ppTrackEnter('newsView');
  $('newsBar').className = 'nwbar5';
  ppHeadInNews(true); /* NEWS TOP CLEANUP: nothing above the News app bar */
  newsGo(sec || 'news');
  var av = document.querySelector('#newsView .nwavatar');
  if (av && S && S.name) av.textContent = S.name.charAt(0).toUpperCase();
  window.scrollTo(0, 0);
  pillSync();
}
function ppRoomTopLevel(){
  /* ROOM OUT OF THE FRAME (2026-11-17, build "roomtop"). Four frame
     designs in one night (stretch+lock, stretch, fixed window,
     stretch+stopgrow) all failed on the owner's phone the same way:
     a gentle scroll goes, a hard flick sticks, and the bottom bar's
     taps wait - because his finger scrolls the framed page, not the
     app's own page, and the framed page is the heaviest in the app.
     The News feed has never faulted: it is the app's own page. So the
     room now opens as its OWN page in the webview - a top-level page
     with its own native scroll, exactly like the feed - and the room
     page carries the same bottom bar (its ITEM 66) whose items link
     back here with ?go=<section>. The recorded place is set to the
     feed before leaving, so a cold boot never bounces straight out;
     a suspended webview simply restores the room page itself. */
  try { NEWS_SECTION = 'news'; ppSavePlace(); } catch (e) {}
  location.href = 'https://profilopolitics.com/2nd-amendment-chat/?fromapp=1';
}
function newsGo(sec){
  if (sec === 'amend') { ppRoomTopLevel(); return; }
  if ($('newsView').className === 'hidden') { showNewsShell(sec); return; }
  ppRefreshFeed();
  NEWS_SECTION = sec;
  ppSavePlace(); /* REFRESH KEEPS YOUR PLACE (package 2e): a section switch inside News is part of the member's place */
  var bar = document.querySelectorAll('#newsBar .nwbnav');
  for (var i = 0; i < bar.length; i++) bar[i].className = 'nwbnav' + (bar[i].getAttribute('data-nw') === sec ? ' on' : '');
  $('newsMain').className = (sec === 'news') ? '' : 'hidden';
  $('newsEmbed').className = (sec === 'amend' || sec === 'receipts' || sec === 'events') ? '' : 'hidden';
  $('newsMe').className = (sec === 'me') ? '' : 'hidden';
  /* NO LOCK (2026-11-17): the shell is NEVER locked for a framed
     section. The framed page stretches to its full height (see the
     frameHeight listener) and the member scrolls the app's own page
     — the same native scroll, flick and glide as the News feed.
     Every earlier design that locked the shell while a framed
     section was open froze on the owner's phone, and the fixed
     in-frame window lost the flick's glide. The toggles below now
     only ever CLEAR the class, so no stale lock can survive. */
  var ppLock = false;
  document.documentElement.classList.toggle('pplock', ppLock);
  if (document.body) document.body.classList.toggle('pplock', ppLock);
  if ($('newsStory') && $('newsStory').className !== 'hidden') ppStopMedia();
  var nst = $('newsStory'); if (nst) nst.className = 'hidden'; /* story view yields to any bar section */
  if (sec === 'news') { NW_PREF_DONE = false; NW_PREF_Q = null; renderNewsHome(); }
  if (NEWS_EMBEDS[sec]) {
    var em = NEWS_EMBEDS[sec], f = $('nwFrame');
    $('nwEmbedTitle').textContent = em.t;
    /* RETAP = WAY HOME (2026-11-08): a tap on the section's own bar
       button always brings the framed section back to its home page,
       even when the member has wandered deep inside it (e.g. a case
       page in the room) and even when this section is already the
       active one - the current frame URL decides, not the tab. */
    if (f.getAttribute('src') !== em.url) { f.style.height = ''; f.setAttribute('src', em.url); }
    else if (NEWS_SECTION === sec) { f.style.height = ''; f.src = em.url; }
  }
  if (sec === 'me') renderNewsMe();
  window.scrollTo(0, 0);
}
/* ---- EMBED HEIGHT SYNC: a framed page reports its own full height
   (postMessage from profilopolitics.com) and its frame stretches to
   it, so the page scrolls as part of the app's own page — one
   native scroll for the story frame AND the section frame (room /
   Receipts / Questions). See the ONE SCROLL, NO LOCK note in the
   listener below. ---- */
window.addEventListener('message', function(e){
  if (e.origin !== 'https://profilopolitics.com') return;
  var d = e.data || {};
  if (d.pp !== 'frameHeight' || !d.h) return;
  var h = Math.max(320, Math.min(30000, +d.h || 0));
  if (!h) return;
  /* The story frame gets the same one-scroll treatment (2026-11-08,
     the sweep): when a story is open, its page reports its height the
     same way and the frame stretches to it. The message SOURCE decides
     which frame grows, so a hidden section page can never resize the
     story the member is reading, or the other way round. */
  var st = $('newsStory'), sf = $('nwStoryFrame');
  if (st && st.className !== 'hidden' && sf && e.source === sf.contentWindow) { sf.style.height = h + 'px'; return; }
  var em = $('newsEmbed'), f = $('nwFrame');
  if (!em || em.className === 'hidden' || !f) return;
  if (e.source !== f.contentWindow) return;
  /* ONE SCROLL, NO LOCK (2026-11-17): the framed section (room /
     Receipts / Questions) stretches to its full reported height and
     the member scrolls the app's own page — the same native scroll
     as the News feed, slow drag or quick flick. The shell is never
     locked (see newsGo): the lock was the poison in the first
     stretch design, and the fixed in-frame window that replaced it
     lost the flick's glide on the owner's phone (his words: "if you
     slide it slowly it will slide but if you slide it gentle it
     will [not] work — it should work whether slow or quick"). */
  f.style.height = h + 'px';
  ppEmbedNearBottom();
});
/* ---- EMBED LOAD-MORE RELAY - RETIRED 2026-11-17 (build "stopgrow").
   The 2026-11-08 relay told the framed page to load its next chunk as
   the member neared the bottom - so the page GREW TALLER WHILE HE WAS
   SCROLLING. Every growth resized the frame mid-gesture: on the owner's
   phone a hard flick stuck dead (owner: "if you scroll easy it goes but
   if you are not so easy it stuck"), and the constant re-laying-out of
   the giant page made even the bottom bar's taps wait before answering
   (owner: "you have to wait for a while"). RULE: the page never grows
   while the member scrolls. A framed page loads more only from its OWN
   "See more" button, tapped while nothing is moving. The function name
   stays as a no-op because the frame-height listener still calls it. */
function ppEmbedNearBottom(){}
function newsSearchToggle(){
  /* The row's resting class is "nwsearch hidden", so testing the whole
     className against 'hidden' made the FIRST tap a no-op — it only
     stripped the nwsearch class and the box stayed hidden until a
     second tap (live test, 2026-11-13: the magnifier "did nothing").
     Test for the hidden class itself. */
  var row = $('nwSearchRow'); if (!row) return;
  var open = row.className.indexOf('hidden') < 0;
  row.className = open ? 'hidden' : 'nwsearch';
  if (!open) { var inp = $('nwSearch'); if (inp) inp.focus(); }
}
function nwRel(dateStr){
  /* The blog API dates stories by day only — so times say Today /
     Yesterday / the date itself, never an invented hour. */
  if (!dateStr) return '';
  var p = String(dateStr).slice(0, 10).split('-');
  if (p.length < 3) return String(dateStr);
  var d = new Date(+p[0], +p[1] - 1, +p[2]);
  var now = new Date(); var today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
  var diff = Math.round((today - d) / 86400000);
  if (diff <= 0) return 'Today';
  if (diff === 1) return 'Yesterday';
  return d.toLocaleDateString('en-US', { month:'short', day:'numeric' });
}
function nwRow(a, rank){
  var img = a.img ? '<img src="' + esc(a.img) + '" alt="" loading="lazy">' : '';
  /* Story taps open INSIDE the shell (nwStoryTap → the website's own
     page in the story frame); the href stays the real article URL.
     Locked rows keep their plain title + lock detour, untouched. */
  var title = a.locked ? esc(a.title) : '<a href="' + esc(a.url) + '" onclick="return nwStoryTap(event,this)">' + esc(a.title) + '</a>';
  var click = a.locked ? ' onclick="openLegacyNewsLocked()"' : '';
  var rk = nwReadKey(a);
  return '<div class="nwrow' + (rk && nwIsRead(a) ? ' read' : '') + '"' + (rk ? ' data-nwread="' + esc(rk) + '"' : '') + click + '>' + img + '<div class="txt"><h3>' + title + '</h3>'
    + '<div class="meta"><span class="time">' + (a.cat ? esc(a.cat) + ' · ' : '') + nwRel(a.date) + '</span>'
    + '<span class="views"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#8a8a8e" stroke-width="2"><path d="M2.5 12S6 5 12 5s9.5 7 9.5 7-3.5 7-9.5 7S2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/></svg>'
    + (a.views || 0).toLocaleString() + '</span></div></div></div>';
}
function nwAgo(ts){
  /* Breaking headlines carry their posting time (owner's order,
     2026-12-23: "In headline put how many minutes ago... Like 2 min
     ago... 1 month ago... depending on when the headline was
     posted"). Minutes first, then hours, days, weeks, months. */
  var s = Math.floor(Date.now() / 1000) - (+ts || 0);
  if (!ts || s < 0) return '';
  if (s < 60) return 'Just now';
  var m = Math.floor(s / 60);
  if (m < 60) return m + ' min ago';
  var h = Math.floor(m / 60);
  if (h < 24) return h + (h === 1 ? ' hr ago' : ' hrs ago');
  var d = Math.floor(h / 24);
  if (d < 7) return d + (d === 1 ? ' day ago' : ' days ago');
  var w = Math.floor(d / 7);
  if (d < 30) return w + (w === 1 ? ' week ago' : ' weeks ago');
  var mo = Math.floor(d / 30);
  return mo + (mo === 1 ? ' month ago' : ' months ago');
}
function nwBrkCard(b){
  var url = 'https://profilopolitics.com/breaking-news-headlines/?fromapp=1#' + b.id;
  var img = b.img ? '<img src="' + esc(b.img) + '" alt="" loading="lazy">' : '';
  return '<div class="nwbrk" onclick="nwOpenStory(\'' + url + '\', { title: \'Breaking News Headlines\' })">'
    + img
    + '<div class="nwbrkTx"><span class="nwbrkChip">BREAKING</span>' + (b.ts ? '<span class="nwbrkTime">' + nwAgo(b.ts) + '</span>' : '') + '<h3>' + esc(b.title) + '</h3>'
    + (b.line ? '<p>' + esc(b.line) + '</p>' : '') + '</div></div>';
}
function openLegacyNews(){
  hideAllViews(); $('homeView').className = ''; showHome('feed'); window.scrollTo(0, 0); pillSync();
}
function openLegacyNewsLocked(){
  /* A locked story opens the feed's own lock panel, exactly as the
     feed has always handled it (credit + sharing, untouched). */
  openLegacyNews(); openLocked();
}
/* =====================================================================
   ENDLESS FEED (the user's order, 2026-11-07, with the All Football
   model in hand: "When you go down it load and open more"). The list
   is REVEALED in chunks — the first NW_FEED_FIRST stories, then
   NW_FEED_STEP more each time the end sentinel (#nwMore) nears the
   screen. No "load more" button. Tab switches and searches re-render
   via renderNewsHome, which resets the counters to the first chunk.
   Newly revealed rows get the scroll flare via ppFlareScan. Where
   IntersectionObserver does not exist, everything held is shown.
   FEED PAGINATION (2026-11-07): the pools F.latest / F.top first hold
   only blog page 1, so when the reveal runs out the sentinel FETCHES
   the next page (action feedMore, email+pin from creds) and the pools
   grow — the feed keeps going the way the model's does. NW_PAGE is
   the last page folded into the pools; NW_END is set when the blog
   says there is no page after it, and then the feed simply ends, no
   message. Both live for the session: tab switches rebuild each tab's
   list from the grown pools, so the pools only ever grow. */
var NW_FEED_ITEMS = [], NW_FEED_SHOWN = 0, nwFeedIO = null;
var NW_FEED_FIRST = 3, NW_FEED_STEP = 10;
var NW_PAGE = 1, NW_END = false, NW_FETCHING = false, NW_POOL_LEN = 0, NW_FETCH_FAILS = 0;
var NW_TREND_HTML = '';
var NW_TREND_ALL_HTML = ''; /* all-time Trending block, shown deep in the feed (owner's order, 2026-12-05) */
var NW_TREND_ALL_DONE = false;
var NW_TREND_USED = {}; /* ids shown in Trending this session — kept out of the Headline flow so no story shows twice */
var NW_CATS_SEEN = []; /* every category tab seen this session — tabs never vanish or reshuffle mid-session */
var NW_PREV_TAB = null; /* the tab the strip was last rendered for — a re-render for the SAME tab keeps the strip where the reader slid it; only a tab change brings the picked tab into view (2026-11-23) */
/* =====================================================================
   SERVER SEARCH (fix, 2026-12-15): the local filter in nwTabList /
   renderNewsHome only sees the feed pages fetched so far, and on a
   category tab only that category — so a story outside the loaded
   pools (a World Politics story searched from the American Politics
   tab) wrongly showed "Nothing here yet." A non-empty search now
   also asks the blog API, which searches the WHOLE blog, and its
   results replace the list on EVERY tab. The local filter still
   renders instantly underneath and stays as the fallback if the
   fetch fails. */
var NW_SEARCH = null;         /* { q:'<lowercased query>', items:[feed-shaped rows] } */
var NW_SEARCH_PENDING = null; /* lowercased query a fetch is in flight for */
var NW_SEARCH_FAILED = null;  /* lowercased query whose fetch failed — no auto-retry */
var NW_SEARCH_SEQ = 0;        /* stale-response guard */
var NW_SEARCH_TIMER = null;
function nwSearchResults(q){
  if (!q || !NW_SEARCH || NW_SEARCH.q !== q) return null;
  return NW_SEARCH.items;
}
function nwSearchEnsure(rawQ){
  var key = (rawQ || '').trim().toLowerCase();
  if (!key) { NW_SEARCH = null; NW_SEARCH_PENDING = null; NW_SEARCH_FAILED = null; return; }
  if (NW_SEARCH && NW_SEARCH.q === key) return;
  if (NW_SEARCH_PENDING === key || NW_SEARCH_FAILED === key) return;
  if (NW_SEARCH_TIMER) clearTimeout(NW_SEARCH_TIMER);
  NW_SEARCH_TIMER = setTimeout(function(){ nwSearchFetch(rawQ, key); }, 350);
}
function nwSearchFetch(rawQ, key){
  NW_SEARCH_PENDING = key; NW_SEARCH_FAILED = null;
  renderNewsHome(); /* shows "Searching\u2026" while the local list is empty */
  var seq = ++NW_SEARCH_SEQ;
  var url = 'https://profilopolitics.com/backend/public/api/articles?search=' + encodeURIComponent((rawQ || '').trim()) + '&per_page=50';
  fetch(url).then(function(r){ return r.json(); }).then(function(j){
    if (NW_SEARCH_PENDING === key) NW_SEARCH_PENDING = null;
    if (seq !== NW_SEARCH_SEQ) return; /* a newer search superseded this one */
    var cur = ($('nwSearch') && $('nwSearch').value || '').trim().toLowerCase();
    if (cur !== key) return;           /* the member has moved on */
    var rows = (j && j.data) || [];
    NW_SEARCH = { q: key, items: rows.map(nwSearchMap) };
    renderNewsHome();
  }).catch(function(){
    /* Fetch failed — the local filter stays as the fallback. */
    if (NW_SEARCH_PENDING === key) NW_SEARCH_PENDING = null;
    NW_SEARCH_FAILED = key;
    var cur = ($('nwSearch') && $('nwSearch').value || '').trim().toLowerCase();
    if (cur === key) renderNewsHome();
  });
}
function nwSearchMap(a){
  var img = a.featured_image || '';
  if (img && img.charAt(0) === '/') img = 'https://profilopolitics.com' + img;
  return {
    id: a.id,
    title: a.title || '',
    cat: (a.category && a.category.name) || '',
    img: img,
    url: 'https://profilopolitics.com/article/' + a.slug,
    date: a.published_at || a.created_at || '',
    views: a.views || 0,
    locked: false
  };
}
function nwTabList(){
  /* The current tab's full list, derived from the pools exactly as
     renderNewsHome derives it (search filter included), deduped by
     id — used to extend NW_FEED_ITEMS when a fetched page lands. */
  if (!F) return [];
  var q = ($('nwSearch') && $('nwSearch').value || '').trim().toLowerCase();
  var srvList = nwSearchResults(q);
  if (srvList) return srvList.slice();
  function filt(list){ return q ? (list || []).filter(function(a){ return (a.title || '').toLowerCase().indexOf(q) >= 0 || (a.cat || '').toLowerCase().indexOf(q) >= 0; }) : (list || []); }
  var src = NEWS_TAB === '__latest' ? filt(F.latest)
    : (NEWS_TAB === '__top' ? filt(F.top)
    : filt((F.latest || []).concat(F.top || [])).filter(function(a){ return a.cat === NEWS_TAB; }));
  var out = [], seen = {};
  (src || []).forEach(function(a){ if (seen[a.id]) return; seen[a.id] = 1; out.push(a); });
  if (NEWS_TAB === '__latest' && !q) out = nwPrefLead(out);
  return out;
}
/* =====================================================================
   SECTIONED HEADLINE FEED (owner's brief, 2026-11-22, on the Apple
   News arrangement, in OUR flat design): the Headline feed opens
   exactly as it always has — flat rows — and after the first
   NW_GROUP_AFTER stories the rest is GROUPED into category sections
   as it reveals, each section in a different arrangement (a big-photo
   lead, two side by side, plain rows — rotating by section), so the
   scroll stays interesting instead of going down and down in one
   design. Nothing is hidden: every story still shows, only arranged.
   A VIDEOS section (stories carrying a video, as swipeable video
   cards) and a FROM THE ARCHIVE section (random very old articles the
   server rides along as F.archive) sit inside the grouped stretch.
   Headline tab only; Hot, the category tabs and search keep the flat
   rows they have always had.
   V5 (2026-11-22, owner's live-test report): the sections are now
   BLOCKS of NW_BLOCK_SIZE stories. Grouped stories queue per
   category; a full queue — or the end of the feed — builds the next
   block and appends it at the very bottom, categories taking turns
   in rotation. Nothing is inserted above the reader, no block ever
   changes shape after it is built, every category keeps its turn,
   and each block rolls its own arrangement.
   V6 (2026-11-22, owner's second live-test report): the turns are
   now FAIR — the category with the fewest blocks so far goes next,
   never the same category twice in a row while another waits, and
   a category still waiting for its first block may open with a
   half block, so thin categories show in the scroll too.
   V7 (2026-11-22, owner's third live-test report): a half block
   from another category now also breaks any back-to-back repeat,
   and a failed page load retries on its own — a reader at the
   bottom cannot scroll to re-arm the loader, so one failed load
   used to look exactly like the end of the feed.
   V8 (2026-11-22, owner's fourth live-test report): a streak cap
   (never 3 blocks of one category in a row — the third waits for
   another category to be ready), and the Archive joins the feed
   deep in the scroll (~800 stories shown) instead of only at the
   very end of a ~1,900-story feed.
   V9 (2026-11-23, owner's word on his screenshot of the top of the
   feed: "I thought it is going to be at least 20 before the designs
   and the 20 will be the newest, according to when posted"): the
   plain run at the top is at least TWENTY stories, and those twenty
   are the newest in the order they were posted — NW_GROUP_AFTER is
   20, and nwPrefLead never reorders inside that run (preferences
   lead only below it). */
var NW_GROUP_AFTER = 20;
var NW_BLOCK_SIZE = 8;       /* stories per category block (v5) */
var NW_GROUPS = null;        /* { order:[names], byCat:{name:{el,n,duo,variant}} } */
var NW_GROUP_USED = {};      /* ids pulled out of the flow into the Videos rail */
var NW_VID_DONE = false, NW_ARCH_DONE = false;
var NW_SECT_ORDER = ['American Politics', 'Elections', 'Foreign Affairs', 'World Politics', 'Entertainment', 'Business & Markets', 'Sports'];
function nwSectName(cat){
  if (cat === 'Business' || cat === 'Markets' || cat === 'Business & Markets') return 'Business & Markets';
  return cat ? cat : 'More News';
}
function nwGroupedMode(){
  if (NEWS_TAB !== '__latest') return false;
  var q = ($('nwSearch') && $('nwSearch').value || '').trim();
  return !q;
}
function nwTitleHtml(a){
  return a.locked ? esc(a.title) : '<a href="' + esc(a.url) + '" onclick="return nwStoryTap(event,this)">' + esc(a.title) + '</a>';
}
function nwMetaHtml(a){
  return '<div class="meta"><span class="time">' + (a.cat ? esc(a.cat) + ' · ' : '') + nwRel(a.date) + '</span>'
    + '<span class="views"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#8a8a8e" stroke-width="2"><path d="M2.5 12S6 5 12 5s9.5 7 9.5 7-3.5 7-9.5 7S2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/></svg>'
    + (a.views || 0).toLocaleString() + '</span></div>';
}
function nwLeadHtml(a){
  var rk = nwReadKey(a);
  var click = a.locked ? ' onclick="openLegacyNewsLocked()"' : '';
  return '<div class="nwlead' + (rk && nwIsRead(a) ? ' read' : '') + '"' + (rk ? ' data-nwread="' + esc(rk) + '"' : '') + click + '>'
    + (a.img ? (a.locked ? '<img src=\"' + esc(a.img) + '\" alt=\"\" loading=\"lazy\">' : '<a href=\"' + esc(a.url) + '\" onclick=\"return nwStoryTap(event,this)\"><img src=\"' + esc(a.img) + '\" alt=\"\" loading=\"lazy\"></a>') : '')
    + '<h3>' + nwTitleHtml(a) + '</h3>' + nwMetaHtml(a) + '</div>';
}
function nwCellHtml(a){
  var rk = nwReadKey(a);
  var click = a.locked ? ' onclick="openLegacyNewsLocked()"' : '';
  return '<div class="nwcell' + (rk && nwIsRead(a) ? ' read' : '') + '"' + (rk ? ' data-nwread="' + esc(rk) + '"' : '') + click + '>'
    + (a.img ? (a.locked ? '<img src=\"' + esc(a.img) + '\" alt=\"\" loading=\"lazy\">' : '<a href=\"' + esc(a.url) + '\" onclick=\"return nwStoryTap(event,this)\"><img src=\"' + esc(a.img) + '\" alt=\"\" loading=\"lazy\"></a>') : '')
    + '<h4>' + nwTitleHtml(a) + '</h4>'
    + '<div class="meta"><span class="time">' + nwRel(a.date) + '</span></div></div>';
}
function nwVidUrl(a){
  var u = a.url || '';
  if (!u) return u;
  return u + (u.indexOf('?') >= 0 ? '&' : '?') + 'ppv=1';
}
function nwVidCardHtml(a){
  var rk = nwReadKey(a);
  var click = a.locked ? ' onclick="openLegacyNewsLocked()"' : '';
  var vtitle = a.locked ? esc(a.title) : '<a href="' + esc(nwVidUrl(a)) + '" onclick="return nwStoryTap(event,this)">' + esc(a.title) + '</a>';
  return '<div class="nwvidcard' + (rk && nwIsRead(a) ? ' read' : '') + '"' + (rk ? ' data-nwread="' + esc(rk) + '"' : '') + click + '>'
    + '<div class="th">' + (a.img ? (a.locked ? '<img src=\"' + esc(a.img) + '\" alt=\"\" loading=\"lazy\">' : '<a href=\"' + esc(nwVidUrl(a)) + '\" onclick=\"return nwStoryTap(event,this)\"><img src=\"' + esc(a.img) + '\" alt=\"\" loading=\"lazy\"></a>') : '')
    + '<span class="play"><svg width="15" height="15" viewBox="0 0 24 24" fill="#fff"><path d="M8 5v14l11-7z"/></svg></span></div>'
    + '<h4>' + vtitle + '</h4></div>';
}
function nwGroupsReset(){
  NW_GROUPS = { queues: {}, rot: 0, built: {}, last: '', streak: 0 };
  NW_GROUP_USED = {}; NW_VID_DONE = false; NW_ARCH_DONE = false;
  var g = $('nwGroups'); if (g) g.innerHTML = '';
}
function nwGroupsAppend(el){
  /* Blocks only ever land at the END of the groups (before From the
     Archive, which always closes the feed) — never above the reader. */
  var box = $('nwGroups'); if (!box) return;
  var arch = box.querySelector('[data-sect="From the Archive"]');
  if (arch) box.insertBefore(el, arch); else box.appendChild(el);
}
function nwBlockEl(name){
  var sub = name === 'Videos' ? 'Watch the story' : (name === 'From the Archive' ? 'Older stories, back again' : '');
  var el = document.createElement('div');
  el.className = 'nwsect'; el.setAttribute('data-sect', name);
  el.innerHTML = '<div class="nwsecthead"><h2>' + esc(name) + '</h2>' + (sub ? '<span>' + esc(sub) + '</span>' : '') + '</div>';
  return el;
}
function nwBlockAdd(rec, a){
  var pos = rec.n; rec.n++;
  var v = rec.variant, kind;
  if (v === 0) kind = pos === 0 ? 'lead' : (pos <= 2 ? 'duo' : 'row');
  else if (v === 1) kind = pos <= 1 ? 'duo' : (pos === 2 ? 'lead' : 'row');
  else kind = pos === 0 ? 'row' : (pos === 1 ? 'lead' : (pos <= 3 ? 'duo' : 'row'));
  if (kind === 'lead') rec.el.insertAdjacentHTML('beforeend', nwLeadHtml(a));
  else if (kind === 'duo') {
    if (!rec.duo) { rec.el.insertAdjacentHTML('beforeend', '<div class="nwduo"></div>'); rec.duo = rec.el.lastElementChild; }
    rec.duo.insertAdjacentHTML('beforeend', nwCellHtml(a));
    if (rec.duo.children.length >= 2) rec.duo = null;
  }
  else rec.el.insertAdjacentHTML('beforeend', nwRow(a));
}
function nwBlockBuild(name, items){
  if (!items || !items.length) return;
  var el = nwBlockEl(name);
  nwGroupsAppend(el);
  var rec = { el: el, n: 0, duo: null, variant: Math.floor(Math.random() * 3) };
  items.forEach(function(a){ nwBlockAdd(rec, a); });
}
function nwQueueAdd(name, a){
  if (!NW_GROUPS) nwGroupsReset();
  var q = NW_GROUPS.queues[name];
  if (!q) q = NW_GROUPS.queues[name] = [];
  q.push(a);
}
function nwFlushBlocks(final){
  if (!NW_GROUPS) return;
  var G = NW_GROUPS;
  if (!G.built) G.built = {};
  var cats = NW_SECT_ORDER.concat(['More News']);
  Object.keys(G.queues).forEach(function(k){ if (cats.indexOf(k) < 0) cats.push(k); });
  var totalBuilt = 0;
  Object.keys(G.built).forEach(function(k){ totalBuilt += G.built[k]; });
  function eligible(name){
    var q = G.queues[name];
    if (!q || !q.length) return false;
    if (final || q.length >= NW_BLOCK_SIZE) return true;
    /* V6 fairness: a category that has not had a block yet may open
       with a half block once a few blocks exist, so thin categories
       (Elections, World Politics) appear in the scroll instead of
       waiting for the very end of the feed. */
    return q.length >= 4 && !G.built[name] && totalBuilt >= 2;
  }
  var guard = 0;
  while (guard++ < 500) {
    var elig = cats.filter(eligible);
    if (!elig.length) break;
    /* Fair turn (v6): never the category that just built while
       another eligible one waits; then the one with the fewest
       blocks so far; the rotation order breaks ties. */
    var pool = elig.filter(function(n){ return n !== G.last; });
    if (!pool.length) pool = elig;
    pool.sort(function(a, b){
      var da = (cats.indexOf(a) - G.rot + cats.length) % cats.length;
      var db = (cats.indexOf(b) - G.rot + cats.length) % cats.length;
      return da - db;
    });
    var picked = pool[0], bestBuilt = (G.built[picked] || 0);
    for (var s = 1; s < pool.length; s++) {
      var b = G.built[pool[s]] || 0;
      if (b < bestBuilt) { picked = pool[s]; bestBuilt = b; }
    }
    /* Repeat-breaker (v7): if the fair pick is the category that
       just built, and another category holds at least a half block,
       that category goes next instead — no back-to-back runs while
       anyone else has stories waiting. */
    if (picked === G.last) {
      var alts = cats.filter(function(n){ return n !== picked && G.queues[n] && G.queues[n].length >= 4; });
      if (alts.length) {
        alts.sort(function(a, b){
          var da = (cats.indexOf(a) - G.rot + cats.length) % cats.length;
          var db = (cats.indexOf(b) - G.rot + cats.length) % cats.length;
          return da - db;
        });
        var alt = alts[0], altBuilt = (G.built[alt] || 0);
        for (var t = 1; t < alts.length; t++) {
          var ab = G.built[alts[t]] || 0;
          if (ab < altBuilt) { alt = alts[t]; altBuilt = ab; }
        }
        picked = alt;
      }
    }
    /* Streak cap (v8): never a third block of the same category in
       a row — if the pick repeats the last category twice over and
       no other category could take the turn (the repeat-breaker
       above already looked), leave the stories queued; a later
       flush, fed by newer pages, builds the other category first.
       The final flush builds everything regardless. */
    if (!final && picked === G.last && (G.streak || 0) >= 2) break;
    var items = G.queues[picked].splice(0, NW_BLOCK_SIZE);
    G.built[picked] = (G.built[picked] || 0) + 1;
    G.streak = (picked === G.last) ? (G.streak || 0) + 1 : 1;
    G.last = picked;
    G.rot = (cats.indexOf(picked) + 1) % cats.length;
    nwBlockBuild(picked, items);
  }
}
function nwVideosBuild(){
  if (NW_VID_DONE) return; NW_VID_DONE = true;
  var shown = {};
  NW_FEED_ITEMS.slice(0, NW_GROUP_AFTER).forEach(function(a){ if (a && a.id !== undefined && a.id !== null) shown[a.id] = 1; });
  Object.keys(NW_TREND_USED).forEach(function(id){ shown[id] = 1; });
  var vids = [];
  nwAlertPool().forEach(function(a){
    if (a && a.vid && !shown[a.id] && !NW_GROUP_USED[a.id]) { NW_GROUP_USED[a.id] = 1; vids.push(a); }
  });
  if (!vids.length) return;
  vids = vids.slice(0, 10);
  var el = nwBlockEl('Videos');
  nwGroupsAppend(el);
  el.insertAdjacentHTML('beforeend', '<div class="nwvidrail">' + vids.map(nwVidCardHtml).join('') + '</div>');
}
function nwArchiveBuild(){
  if (NW_ARCH_DONE) return; NW_ARCH_DONE = true;
  var arch = (F && F.archive) || [];
  if (!arch.length) return;
  var shown = {};
  NW_FEED_ITEMS.forEach(function(a){ if (a && a.id !== undefined && a.id !== null) shown[a.id] = 1; });
  var items = arch.filter(function(a){ return a && a.id !== undefined && a.id !== null && !shown[a.id] && !NW_GROUP_USED[a.id]; }).slice(0, 8);
  if (items.length) nwBlockBuild('From the Archive', items);
}
function nwFeedMore(first){
  var box = $('nwList'); if (!box) return;
  var n = first ? NW_FEED_FIRST : NW_FEED_STEP;
  if (!('IntersectionObserver' in window)) n = NW_FEED_ITEMS.length;
  var end = Math.min(NW_FEED_SHOWN + n, NW_FEED_ITEMS.length), html = '';
  var grouped = nwGroupedMode();
  for (var i = NW_FEED_SHOWN; i < end; i++) {
    var it = NW_FEED_ITEMS[i];
    if (grouped && i >= NW_GROUP_AFTER) {
      if (NW_GROUP_USED[it.id]) continue;
      if (!NW_VID_DONE) nwVideosBuild();
      if (NW_GROUP_USED[it.id]) continue;
      nwQueueAdd(nwSectName(it.cat), it);
      continue;
    }
    html += nwRow(it);
  }
  NW_FEED_SHOWN = end;
  /* Trending sits INSIDE the Headline flow (the owner's word,
     2026-11-08: "Trending should come after a couple of the earliest
     news") — after the first NW_FEED_FIRST newest stories have been
     revealed, the Trending block is appended once, right there in the
     list; the rest of the feed then continues below it. Headline tab
     only, and only once per render. */
  if (first && NEWS_TAB === '__latest' && NW_TREND_HTML && !$('nwTrendInFeed')) {
    html += '<div id="nwTrendInFeed">' + NW_TREND_HTML + '</div>';
  }
  if (first && NEWS_TAB === '__latest' && NW_PREF_Q && !NW_PREF_DONE && !$('nwPrefCard')) {
    html += nwPrefHtml();
  }
  var s = $('nwMore'); if (s && s.parentNode) s.parentNode.removeChild(s);
  if (html) box.insertAdjacentHTML('beforeend', html);
  if (NW_FEED_SHOWN < NW_FEED_ITEMS.length || !NW_END) {
    /* More to reveal — or more pages to fetch: the sentinel stays. */
    box.insertAdjacentHTML('beforeend', '<div id="nwMore" aria-hidden="true"></div>');
    nwFeedWatch();
  }
  ppFlareScan(box);
  var gb = $('nwGroups'); if (gb) ppFlareScan(gb);
  if (grouped) {
    var feedDone = NW_END && NW_FEED_SHOWN >= NW_FEED_ITEMS.length;
    nwFlushBlocks(feedDone);
    /* The Archive closes the feed at the true end — and joins it
       deep in the scroll too (v8): once ~800 stories have been
       shown it builds, and later blocks insert before it, so it
       stays the last section either way. */
    if (!NW_ARCH_DONE && (feedDone || NW_FEED_SHOWN >= 800)) nwArchiveBuild();
  }
  /* All-time Trending joins the feed here: once 50 stories have
     been revealed it is appended to the groups (before From the
     Archive, which nwGroupsAppend always keeps last). */
  if (!NW_TREND_ALL_DONE && NEWS_TAB === '__latest' && NW_TREND_ALL_HTML && NW_FEED_SHOWN >= 50 && !$('nwTrendAllInFeed')) {
    NW_TREND_ALL_DONE = true;
    var tel = document.createElement('div');
    tel.id = 'nwTrendAllInFeed';
    tel.innerHTML = NW_TREND_ALL_HTML;
    nwGroupsAppend(tel);
  }
  /* The sentinel is created inside #nwList, which sits ABOVE
     #nwGroups on the page: once sections exist it must move to the
     very end of the groups, or scrolling through the sections never
     brings it back into view and the feed stops (owner's report,
     2026-11-22). appendChild moves the node; the observer follows. */
  if (grouped) { var gb2 = $('nwGroups'), s3 = $('nwMore'); if (gb2 && s3 && gb2.children.length) gb2.appendChild(s3); }
}
function nwFeedWatch(){
  var s = $('nwMore'); if (!s || !('IntersectionObserver' in window)) return;
  if (!nwFeedIO) {
    nwFeedIO = new IntersectionObserver(function(entries){
      entries.forEach(function(en){
        if (en.isIntersecting) { nwFeedIO.unobserve(en.target); nwFeedAdvance(); }
      });
    }, { rootMargin: '0px 0px 500px 0px' });
  }
  nwFeedIO.disconnect();
  nwFeedIO.observe(s);
}
function nwFeedAdvance(){
  if (NW_FEED_SHOWN < NW_FEED_ITEMS.length) { nwFeedMore(false); return; }
  nwFetchMore();
}
function nwFetchMore(){
  if (!F || NW_FETCHING) return;
  /* A fresh page-1 pool (a re-login, a marks save, a pull-refresh)
     shrinks F.latest back — restart pagination from page 1 rather
     than skip pages. This check must run BEFORE the NW_END stop:
     a pool that shrank under a finished feed leaves NW_END set,
     and the feed would never page again. */
  if ((F.latest || []).length < NW_POOL_LEN) { NW_PAGE = 1; NW_END = false; }
  if (NW_END) return;
  NW_POOL_LEN = (F.latest || []).length;
  NW_FETCHING = true;
  var s = $('nwMore');
  if (s) { s.className = 'loading'; s.textContent = 'Loading more…'; }
  var c = creds();
  run('feedMore', { email: c.email, pin: c.pin, page: NW_PAGE + 1 }, function(r){
    NW_FETCHING = false;
    if (!r || !r.ok) { nwFetchFailed(); return; }
    NW_FETCH_FAILS = 0;
    var prevPage = NW_PAGE;
    NW_PAGE = r.page || (NW_PAGE + 1);
    F.latest = F.latest || []; F.top = F.top || [];
    var have = {};
    F.latest.forEach(function(a){ have[a.id] = 1; });
    (r.latest || []).forEach(function(a){ if (!have[a.id]) { have[a.id] = 1; F.latest.push(a); } });
    var haveTop = {};
    F.top.forEach(function(a){ haveTop[a.id] = 1; });
    (r.topMore || []).forEach(function(a){ if (!haveTop[a.id]) { haveTop[a.id] = 1; F.top.push(a); } });
    /* The hot pool merges each page's most-viewed and re-sorts by
       views, the way the server ranks its top list. */
    F.top.sort(function(x, y){ return (y.views || 0) - (x.views || 0); });
    NW_POOL_LEN = F.latest.length;
    if (r.end || NW_PAGE <= prevPage) NW_END = true;
    /* Extend the CURRENT tab's list with the newly matching items —
       deduped by id against everything already listed/rendered. For
       Hot the extension follows the re-sorted pool order, appending
       only the not-yet-listed tail; rows already on screen keep
       their places. */
    var inList = {};
    NW_FEED_ITEMS.forEach(function(a){ inList[a.id] = 1; });
    var liveId0 = ((NEWS_TAB === '__latest' || NEWS_TAB === '__top') && F.latest && F.latest[0]) ? F.latest[0].id : null;
    nwTabList().forEach(function(a){ if (!inList[a.id] && a.id !== liveId0 && !(NEWS_TAB === '__latest' && NW_TREND_USED[a.id])) { inList[a.id] = 1; NW_FEED_ITEMS.push(a); } });
    nwFeedMore(false);
  }, function(){ NW_FETCHING = false; nwFetchFailed(); });
}
function nwFetchFailed(){
  /* Hide the seam, keep NW_END false, and let the NEXT scroll re-arm
     the sentinel — one attempt per re-arm, never a spin loop.
     V7: a reader already at the bottom cannot scroll again, so the
     old rule left the feed looking finished after one failed load
     (and the Archive, built only at the true end, never appeared).
     A failed load now also retries on its own a few times with a
     short backoff; the scroll re-arm below stays as the backstop. */
  var s = $('nwMore');
  if (s) { s.className = ''; s.textContent = ''; }
  NW_FETCH_FAILS++;
  if (NW_FETCH_FAILS <= 3) {
    setTimeout(function(){ if (!NW_END && !NW_FETCHING) nwFetchMore(); }, 1500 * NW_FETCH_FAILS);
  }
  var rearm = function(){
    window.removeEventListener('scroll', rearm);
    nwFeedWatch();
  };
  window.addEventListener('scroll', rearm, { passive: true });
}
function renderNewsHome(){
  /* SCROLL GUARD (2026-11-17): the News home can never sit frozen —
     the framed-section scroll lock belongs to those sections alone,
     so if it is somehow still on when the home renders, it comes off. */
  if (typeof NEWS_SECTION !== 'undefined' && NEWS_SECTION === 'news') {
    document.documentElement.classList.remove('pplock');
    if (document.body) document.body.classList.remove('pplock');
  }
  if (!F) return;
  var tabs = [{ k:'__latest', t:'Headline' }, { k:'__breaking', t:'Breaking News Headlines' }];
  /* Tab order (the owner's word, 2026-11-08): Headline, Hot, then
     American Politics first of the categories; the OTHER categories
     follow by their views — the category whose stories carry more
     views comes first. The sums come from the feed pool itself
     (latest + top, deduped by id), so the order follows the news. */
  var catViews = {}, catSeen = {};
  (F.latest || []).concat(F.top || []).forEach(function(a){
    if (!a || a.id === undefined || a.id === null || catSeen[a.id]) return;
    catSeen[a.id] = 1;
    if (a.cat) catViews[a.cat] = (catViews[a.cat] || 0) + (parseInt(a.views, 10) || 0);
  });
  var cats = (F.allCats && F.allCats.length ? F.allCats : (F.categories || [])).slice();
  /* Session-stable tabs (2026-11-17 sweep: World Politics was missing
     on first load, then popped in after a search): once a category
     has appeared it stays for the session, the main sections lead in
     a fixed order, and the rest follow by views — the strip never
     reshuffles between renders. */
  cats.forEach(function(c){ if (NW_CATS_SEEN.indexOf(c) < 0) NW_CATS_SEEN.push(c); });
  NW_CATS_SEEN.forEach(function(c){ if (cats.indexOf(c) < 0) cats.push(c); });
  var NW_CAT_ORDER = ['American Politics', 'Foreign Affairs', 'World Politics', 'Elections', 'Business & Markets', 'Sports', 'Entertainment'];
  cats.sort(function(x, y){
    var ix = NW_CAT_ORDER.indexOf(x), iy = NW_CAT_ORDER.indexOf(y);
    if (ix >= 0 || iy >= 0) return (ix < 0 ? 99 : ix) - (iy < 0 ? 99 : iy);
    return (catViews[y] || 0) - (catViews[x] || 0);
  });
  cats.forEach(function(c){ tabs.push({ k:c, t:c }); });
  NW_TABS = tabs;
  var th = '';
  tabs.forEach(function(tb, i){ th += '<button type="button" class="nwtab' + (NEWS_TAB === tb.k ? ' on' : '') + '" onclick="newsTabIdx(' + i + ')">' + esc(tb.t) + '</button>'; });
  /* End spacer: some WebViews drop a scroll container's end padding,
     which left the last tab stranded half off the edge (live test,
     2026-11-13: "Electio"). The spacer guarantees the final tab can
     always be scrolled fully into view, and the active tab is
     brought into view on every render. */
  th += '<span aria-hidden="true" style="flex:none;width:10px;"></span>';
  var tabsEl = $('nwTabs');
  var prevSl = tabsEl ? tabsEl.scrollLeft : 0;
  var tabChanged = (NW_PREV_TAB !== NEWS_TAB);
  tabsEl.innerHTML = th;
  if (!tabChanged && prevSl) { try { tabsEl.scrollLeft = prevSl; } catch (e) {} }
  var onTab = document.querySelector('#nwTabs .nwtab.on');
  if (onTab && onTab.scrollIntoView && (tabChanged || !prevSl)) { try { onTab.scrollIntoView({ block:'nearest', inline:'nearest' }); } catch (e) {} }
  NW_PREV_TAB = NEWS_TAB;
  var q = ($('nwSearch') && $('nwSearch').value || '').trim().toLowerCase();
  function filt(list){ return q ? (list || []).filter(function(a){ return (a.title || '').toLowerCase().indexOf(q) >= 0 || (a.cat || '').toLowerCase().indexOf(q) >= 0; }) : (list || []); }
  var latest = filt(F.latest), top = filt(F.top);
  if (q) nwSearchEnsure(($('nwSearch') && $('nwSearch').value) || '');
  /* LIVE band only on Headline and Hot (owner's ruling, 2026-12-04):
       category tabs show only their own posts, no LIVE band. */
       var live = (NEWS_TAB === '__latest' || NEWS_TAB === '__top') ? latest[0] : null;
  $('nwLive').innerHTML = live
    ? '<div class="nwlive" onclick="newsLiveOpen()">'
      + (live.img ? '<img src="' + esc(live.img) + '" alt="" loading="lazy">' : '')
      + '<div class="nwlTx"><span class="nwlivechip">LIVE</span><p>' + esc(live.title)
      + '</p><small>' + esc(live.cat || '') + (live.date ? ' · ' + nwRel(live.date) : '') + '</small></div></div>'
    : '';
  /* The rendered list is settled FIRST — the Trending block below
     is deduped against it. */
  var catList = filt((F.latest || []).concat(F.top || [])).filter(function(a){ return a.cat === NEWS_TAB; });
  var list = NEWS_TAB === '__latest' ? latest : (NEWS_TAB === '__top' ? top : catList);
  /* SERVER SEARCH (2026-12-15): whole-blog results for this query
     replace the tab list on EVERY tab — no category filter, no LIVE
     band — the story the member searched for is the story he gets. */
  var srvSearch = nwSearchResults(q);
  if (srvSearch) { list = srvSearch.slice(); live = null; $('nwLive').innerHTML = ''; }
  /* BREAKING NEWS HEADLINES tab (owner's order, 2026-12-22 — it
     replaces the Hot tab): the live wire cards from F.breaking —
     photo, the long headline in full, and the one short line — in
     the wire's own order. A tap opens the wire page at that
     headline inside the story frame. Search on this tab filters
     the wire by its own words; a server search still wins. */
  if (NEWS_TAB === '__breaking' && !srvSearch) {
    var bk = (F.breaking || []).filter(function(b){
      return !q || (b.title || '').toLowerCase().indexOf(q) >= 0 || (b.line || '').toLowerCase().indexOf(q) >= 0;
    });
    NW_FEED_ITEMS = [];
    $('nwList').innerHTML = bk.length ? bk.map(nwBrkCard).join('') : '<div class="muted" style="padding:16px 0;">Nothing here yet.</div>';
    if (typeof ppFlareExempt === 'function') ppFlareExempt($('newsView'));
    ppFlareScan($('newsView'));
    return;
  }
  var seen = {};
  NW_FEED_ITEMS = [];
  /* The LIVE band above already shows the newest story — it must not
     appear again as a row under it (owner's screenshot, 2026-11-16:
     the same story twice at the top of the page). */
  var liveId = live ? live.id : null, liveUrl = live ? (live.url || '') : '';
  list.forEach(function(a){
    if (seen[a.id]) return; seen[a.id] = 1;
    if (live && ((liveId !== null && liveId !== undefined && liveId !== '' && a.id === liveId) || (liveUrl && a.url && a.url === liveUrl))) return;
    NW_FEED_ITEMS.push(a);
  });
  /* Trending is no longer rendered above the list: it is stored here
     and nwFeedMore inserts it into the Headline flow after the first
     few newest stories (the owner's word, 2026-11-08). DEDUPE
     (live test, 2026-11-13): the same story was appearing twice on
     the home — once in the Headline flow and again inside Trending —
     because Trending was drawn from F.top with no check against the
     list being rendered under it. A story is skipped here when its
     identity (id, else URL) is already in the rendered list or
     already used in this block; up to 4 fresh ones are taken, and
     when none are left the block (and its heading) is not shown. */
  NW_TREND_HTML = '';
  if (NEWS_TAB === '__latest' && top.length && !srvSearch) {
    var inFlow = {}, tUsed = {}, tRows = '', tN = 0;
    /* Dedupe against what is ON SCREEN at the top — the LIVE band and
       the first chunk above the Trending block — NOT the whole pool:
       deduping against the entire list made Trending vanish once the
       pools grew (every top story was already somewhere in the flow),
       which the 2026-11-17 sweep caught after a search-and-return.
       The picks are then REMOVED from the flow below, so no story
       ever shows twice. */
    NW_FEED_ITEMS.slice(0, NW_FEED_FIRST).forEach(function(a){
      if (a.id !== undefined && a.id !== null && a.id !== '') inFlow['i:' + a.id] = 1;
      if (a.url) inFlow['u:' + a.url] = 1;
    });
    if (live) { /* the LIVE band's story stays out of Trending too */
      if (live.id !== undefined && live.id !== null && live.id !== '') inFlow['i:' + live.id] = 1;
      if (live.url) inFlow['u:' + live.url] = 1;
    }
    top.forEach(function(a){
      if (tN >= 4) return;
      var ki = (a.id !== undefined && a.id !== null && a.id !== '') ? 'i:' + a.id : '';
      var ku = a.url ? 'u:' + a.url : '';
      if ((ki && (inFlow[ki] || tUsed[ki])) || (ku && (inFlow[ku] || tUsed[ku]))) return;
      if (ki) tUsed[ki] = 1;
      if (ku) tUsed[ku] = 1;
      if (a.id !== undefined && a.id !== null && a.id !== '') NW_TREND_USED[a.id] = 1;
      tRows += nwRow(a); tN++;
    });
    if (tN) {
      NW_TREND_HTML = '<div class="nwsecthead"><span class="flame"><svg width="17" height="17" viewBox="0 0 24 24" fill="#f97316"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></svg></span><h2>Trending</h2><span>24h Top News</span></div>' + tRows
        + '<button type="button" class="nwall" onclick="newsTab(\'__top\')">All Trending News &nbsp;&gt;</button>';
      /* The Trending picks leave the Headline flow entirely — they
         show once, inside Trending, and the feed continues below. */
      NW_FEED_ITEMS = NW_FEED_ITEMS.filter(function(a){
        var ki = (a.id !== undefined && a.id !== null && a.id !== '') ? 'i:' + a.id : '';
        var ku = a.url ? 'u:' + a.url : '';
        return !((ki && tUsed[ki]) || (ku && tUsed[ku]));
      });
    }
  }
  /* All-time Trending (the owner's order, 2026-12-05): the block in
     the form Trending has today — most-viewed overall, no 24-hour
     cut — built here and inserted by nwFeedMore once 50 stories
     have been revealed in the Headline flow. Same dedupe rules as
     the 24h block: never a story already on screen at the top, in
     the LIVE band, or in the 24h Trending block; its picks leave
     the flow below so no story shows twice. */
  NW_TREND_ALL_HTML = ''; NW_TREND_ALL_DONE = false;
  if (NEWS_TAB === '__latest' && F && F.topAll && F.topAll.length && !srvSearch) {
    var aIn = {}, aUsed = {}, aRows = '', aN = 0;
    NW_FEED_ITEMS.slice(0, NW_FEED_FIRST).forEach(function(a){
      if (a.id !== undefined && a.id !== null && a.id !== '') aIn['i:' + a.id] = 1;
      if (a.url) aIn['u:' + a.url] = 1;
    });
    if (live) {
      if (live.id !== undefined && live.id !== null && live.id !== '') aIn['i:' + live.id] = 1;
      if (live.url) aIn['u:' + live.url] = 1;
    }
    Object.keys(NW_TREND_USED).forEach(function(id){ aIn['i:' + id] = 1; });
    filt(F.topAll).forEach(function(a){
      if (aN >= 4) return;
      var ki = (a.id !== undefined && a.id !== null && a.id !== '') ? 'i:' + a.id : '';
      var ku = a.url ? 'u:' + a.url : '';
      if ((ki && (aIn[ki] || aUsed[ki])) || (ku && (aIn[ku] || aUsed[ku]))) return;
      if (ki) aUsed[ki] = 1;
      if (ku) aUsed[ku] = 1;
      if (a.id !== undefined && a.id !== null && a.id !== '') NW_TREND_USED[a.id] = 1;
      aRows += nwRow(a); aN++;
    });
    if (aN) {
      NW_TREND_ALL_HTML = '<div class="nwsecthead"><span class="flame"><svg width="17" height="17" viewBox="0 0 24 24" fill="#f97316"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></svg></span><h2>Trending</h2><span>Top News</span></div>' + aRows;
      NW_FEED_ITEMS = NW_FEED_ITEMS.filter(function(a){
        var ki = (a.id !== undefined && a.id !== null && a.id !== '') ? 'i:' + a.id : '';
        var ku = a.url ? 'u:' + a.url : '';
        return !((ki && aUsed[ki]) || (ku && aUsed[ku]));
      });
    }
  }
  /* The Headline feed serves on the member's preferences: his own
     stories lead, the rest wait below (see nwPrefLead). A search is
     the member's own on-the-spot choice, so it is never reordered. */
  if (NEWS_TAB === '__latest' && !q) NW_FEED_ITEMS = nwPrefLead(NW_FEED_ITEMS);
  NW_FEED_SHOWN = 0;
  nwGroupsReset();
  $('nwList').innerHTML = NW_FEED_ITEMS.length ? '' : '<div class="muted" style="padding:16px 0;">' + ((q && !srvSearch && NW_SEARCH_PENDING === q) ? 'Searching\u2026' : 'Nothing here yet.') + '</div>';
  if (NW_FEED_ITEMS.length) nwFeedMore(true);
  nwPrefLoad();
  /* ME bell badge: the member's alert count, kept current with the feed. */
  var n = nwAlertCount(), bd = $('nwBellBadge');
  if (bd) { bd.textContent = n; bd.className = 'nwbadge' + (n ? '' : ' hidden'); }
  if (typeof ppFlareExempt === 'function') ppFlareExempt($('newsView'));
  ppFlareScan($('newsView'));
}
function newsLiveOpen(){
  var a = F && F.latest && F.latest[0];
  if (!a) return;
  if (a.locked) { openLegacyNewsLocked(); return; }
  if (a.url) nwOpenStory(a.url, a, 'news');
}
/* =====================================================================
   IN-APP STORY VIEW + READ STATE (the user's decision, 2026-11-07:
   "If we open the news in the app then the views will not go to the
   website" — answered by opening the WEBSITE'S OWN page, not a copy).
   Every story tap inside the News shell — feed rows (all tabs), the
   LIVE band, Trending rows, ME "My alerts" rows — loads the article's
   real URL in #nwStoryFrame inside the shell, the same treatment the
   2nd Amendment / Receipts / Questions sections already get, with
   #newsBar fixed under it. The website keeps the view: it is the real
   blog page loading, so Analytics and ads fire as a normal read.
   A locked story is NEVER framed past its gate — the existing locked
   detour (openLegacyNewsLocked) runs first, exactly as before.
   Back returns to the pane he came from at the SAME scroll position:
   the feed DOM, NW_FEED_ITEMS and NW_FEED_SHOWN are never touched by
   the detour, so the endless-feed state survives whole.
   READ STATE (All Football study, verified): opening a story marks
   it read; its headline renders GREY in the feed, Trending and his
   alerts afterwards, on this device, kept in localStorage (last 500).
   ===================================================================== */
var NW_READ_KEY = 'pp_read_stories_v1';
var NW_STORY_FROM = 'news', NW_STORY_SCROLL = 0;
function nwReadKey(a){
  if (!a) return '';
  if (a.url) { var m = String(a.url).match(/\/article\/([^/?#]+)/); if (m) return 's:' + m[1]; }
  if (a.id !== undefined && a.id !== null && a.id !== '') return 'i:' + a.id;
  return a.url ? 'u:' + String(a.url) : '';
}
function nwReadSet(){
  try { var v = JSON.parse(localStorage.getItem(NW_READ_KEY) || '[]'); return (v && v.length !== undefined) ? v : []; }
  catch (e) { return []; }
}
function nwIsRead(a){
  var k = nwReadKey(a);
  return !!k && nwReadSet().indexOf(k) >= 0;
}
function nwMarkRead(a){
  var k = nwReadKey(a); if (!k) return;
  var arr = nwReadSet(), i = arr.indexOf(k);
  if (i >= 0) arr.splice(i, 1);
  arr.push(k);
  while (arr.length > 500) arr.shift();
  try { localStorage.setItem(NW_READ_KEY, JSON.stringify(arr)); } catch (e) {}
  nwApplyReadDom(k);
}
function nwApplyReadDom(k){
  if (!k) return;
  var rows = document.querySelectorAll('[data-nwread="' + k + '"]');
  for (var i = 0; i < rows.length; i++) rows[i].classList.add('read');
}
function nwFindStory(url){
  if (!F || !url) return null;
  var pools = [F.latest, F.top, F.mine];
  if (NW_SEARCH && NW_SEARCH.items) pools.push(NW_SEARCH.items);
  for (var p = 0; p < pools.length; p++) {
    var list = pools[p] || [];
    for (var i = 0; i < list.length; i++) if (list[i].url === url) return list[i];
  }
  return null;
}
function nwStoryTap(ev, el){
  if (ev && ev.preventDefault) ev.preventDefault();
  var url = (el && el.getAttribute) ? el.getAttribute('href') : '';
  if (!url) return false;
  nwOpenStory(url, nwFindStory(url), NEWS_SECTION === 'me' ? 'me' : 'news');
  return false;
}
function nwOpenStory(url, a, from){
  if (!url) return;
  if (url.indexOf('https://profilopolitics.com/article/') === 0 && url.indexOf('fromapp=1') === -1) url += (url.indexOf('?') === -1 ? '?fromapp=1' : '&fromapp=1');
  if (a && a.locked) { openLegacyNewsLocked(); return; } /* the gate first — never frame a locked story */
  NW_STORY_FROM = (from === 'me') ? 'me' : 'news';
  NW_STORY_SCROLL = window.pageYOffset || (document.documentElement && document.documentElement.scrollTop) || 0;
  nwMarkRead(a || { url: url });
  $('nwStoryTitle').textContent = (a && a.title) ? a.title : 'Story';
  var f = $('nwStoryFrame');
  if (f.getAttribute('src') !== url) {
    f.style.height = ''; f.setAttribute('src', url);
    var ld = $('nwStoryLoad'); if (ld) ld.className = '';
    f.onload = function(){ var l2 = $('nwStoryLoad'); if (l2) l2.className = 'hidden'; };
  }
  $('newsMain').className = 'hidden';
  $('newsEmbed').className = 'hidden';
  $('newsMe').className = 'hidden';
  $('newsStory').className = '';
  NEWS_SECTION = 'story';
  /* The bar stays, and the section he came from stays lit — a feed
     story keeps NEWS active, the model's own arrangement. */
  var want = (NW_STORY_FROM === 'me') ? 'me' : 'news';
  var bar = document.querySelectorAll('#newsBar .nwbnav');
  for (var i = 0; i < bar.length; i++) bar[i].className = 'nwbnav' + (bar[i].getAttribute('data-nw') === want ? ' on' : '');
  window.scrollTo(0, 0);
}
function newsStoryBack(){
  ppStopMedia();
  $('newsStory').className = 'hidden';
  if (NW_STORY_FROM === 'me') { $('newsMe').className = ''; NEWS_SECTION = 'me'; }
  else { $('newsMain').className = ''; NEWS_SECTION = 'news'; }
  /* No re-render: the feed/ME DOM is exactly as he left it — same
     chunks revealed, and Back restores the scroll position he left
     (deliberate 2026-11-07 design — KEPT on review 2026-11-13: the
     owner's tap rule kills the page dropping UNDER a tap; Back
     returning him to his place in the feed is not that fault). */
  window.scrollTo(0, NW_STORY_SCROLL);
}
var NW_TABS = [];
function newsTab(k){
  NEWS_TAB = k;
  renderNewsHome();
  window.scrollTo(0, 0);
}
function newsTabIdx(i){
  if (NW_TABS[i]) newsTab(NW_TABS[i].k);
}
function tickMatches(tk, text){
  var re = TICK_MATCH[tk];
  return re ? re.test(text || '') : false;
}
function nwPrefMine(a){
  /* Is this story one of the member's own? The same test the ME
     segments and the phone push use: a topic he ticked, a topic his
     answers taught the app (learned weight above zero), the biggest
     story when he ticked for it, or his server-picked own-topic
     pool (F.mine). */
  if (!a) return false;
  if (NEWS_TICKS && NEWS_TICKS.biggest && F && F.top && F.top[0] && a.id === F.top[0].id) return true;
  var text = (a.title || '') + ' ' + (a.cat || '');
  for (var i = 0; i < TICK_QS.length; i++) {
    var k = TICK_QS[i].k;
    if (k === 'biggest') continue;
    var on = (NEWS_TICKS && NEWS_TICKS[k]) || (NEWS_LEARNED && Number(NEWS_LEARNED[k] || 0) > 0);
    if (!on) continue;
    if (k === 'amendment') { if (a.cat && /amendment|gun/i.test(a.cat)) return true; }
    else if (tickMatches(k, text)) return true;
  }
  return false;
}
function nwPrefLead(list){
  /* SERVE ON PREFERENCES (owner, 2026-11-20: the app "keep asking
     me what I want but it isn't using it"): the member's own stories
     lead, in the order they already had, and everything else waits
     below — nothing hidden, nothing removed. This is the ticks
     screen's own promise: "What you tick is what comes to you. What
     you leave unticked simply waits in the feed." */
  if (!NEWS_TICKS || !list || list.length < 2) return list;
  /* TOP RUN (owner, 2026-11-23): the first NW_GROUP_AFTER stories
     are the newest, in the order they were posted — the preference
     lead never pulls a story into that run or pushes one out of
     it. Below the run the lead applies as before: his own stories
     first, everything else waiting under them. */
  var head = list.slice(0, NW_GROUP_AFTER), tail = list.slice(NW_GROUP_AFTER);
  var mineIds = {};
  ((F && F.mine) || []).forEach(function(m){ if (m && m.id !== undefined && m.id !== null) mineIds[m.id] = 1; });
  var mine = [], rest = [];
  tail.forEach(function(a){
    if (mineIds[a.id] || nwPrefMine(a)) mine.push(a); else rest.push(a);
  });
  return mine.length ? head.concat(mine, rest) : list;
}
function nwAlertPool(){
  /* The widest pool the shell already holds: the newest stories, the
     member's own-topic stories and the top stories, deduped. */
  var seen = {}, pool = [];
  function add(a){ if (a && a.id && !seen[a.id]) { seen[a.id] = 1; pool.push(a); } }
  ((F && F.latest) || []).forEach(add);
  ((F && F.mine) || []).forEach(add);
  ((F && F.top) || []).forEach(add);
  return pool;
}
function nwAlertRow(a){
  var inner = (a.locked || !a.url)
    ? '<span class="tt">' + esc(a.title) + '</span>'
    : '<span class="tt"><a href="' + esc(a.url) + '" onclick="return nwStoryTap(event,this)">' + esc(a.title) + '</a></span>';
  var rk = nwReadKey(a);
  var img = a.img ? '<img class="nwathumb" src="' + esc(a.img) + '" alt="" loading="lazy" onerror="this.style.display=\'none\'">' : '';
  return '<div class="nwalert' + (img ? ' hasimg' : '') + (rk && nwIsRead(a) ? ' read' : '') + '"' + (rk ? ' data-nwread="' + esc(rk) + '"' : '') + '>' + img
    + '<div class="nwabody">' + inner
    + '<div class="mm">' + esc(a.cat || '') + (a.date ? ' \u00b7 ' + nwRel(a.date) : '') + '</div></div></div>';
}
function nwSegments(){
  /* ME SEGMENTS (owner, 2026-11-17: "Why is this not segment — a lot
     should be here"): his alerts grouped under the things he ticked,
     one segment each, the biggest story first. A story sits in the
     first segment it matches — never twice. */
  if (!F || !NEWS_TICKS) return '';
  var pool = nwAlertPool(), used = {}, html = '';
  function seg(k, rows){
    if (!rows.length) return;
    html += '<div class="nwsegh">' + esc(PREF_LABELS[k] || k) + '</div>' + rows.join('');
  }
  if (NEWS_TICKS.biggest && F.top && F.top[0]) {
    used[F.top[0].id] = 1;
    seg('biggest', [nwAlertRow(F.top[0])]);
  }
  TICK_QS.forEach(function(t){
    var k = t.k;
    if (k === 'biggest' || !NEWS_TICKS[k]) return;
    var rows = [];
    if (k === 'amendment') {
      pool.forEach(function(a){
        if (rows.length >= 6 || used[a.id]) return;
        if (a.cat && /amendment|gun/i.test(a.cat)) { used[a.id] = 1; rows.push(nwAlertRow(a)); }
      });
      (F.cases || []).forEach(function(cs){
        var upd = cs.update_text ? '<div class="upd">' + esc(cs.update_text) + '</div>' : '';
        rows.push('<div class="nwalert nwcase"><span class="tt"><a href="#" onclick="newsGo(\'amend\');return false;">' + esc(cs.title || '') + '</a></span>' + upd
          + '<div class="mm">2nd Amendment case' + (cs.updated ? ' \u00b7 updated ' + esc(cs.updated) : '') + '</div></div>');
      });
    } else if (TICK_MATCH[k]) {
      pool.forEach(function(a){
        if (rows.length >= 6 || used[a.id]) return;
        var text = (a.title || '') + ' ' + (a.cat || '');
        if (tickMatches(k, text)) { used[a.id] = 1; rows.push(nwAlertRow(a)); }
      });
    }
    seg(k, rows);
  });
  /* From his answers (owner, 2026-11-17): a topic he keeps picking in
     the questions gets its own segment here even when he never ticked
     it — the answers are used, and his ticks stay untouched. */
  TICK_QS.forEach(function(t){
    var k = t.k;
    if (k === 'biggest' || (NEWS_TICKS && NEWS_TICKS[k])) return;
    if (!NEWS_LEARNED || Number(NEWS_LEARNED[k] || 0) < 2) return;
    var rows = [];
    if (k === 'amendment') {
      pool.forEach(function(a){
        if (rows.length >= 6 || used[a.id]) return;
        if (a.cat && /amendment|gun/i.test(a.cat)) { used[a.id] = 1; rows.push(nwAlertRow(a)); }
      });
      (F.cases || []).forEach(function(cs){
        var upd = cs.update_text ? '<div class="upd">' + esc(cs.update_text) + '</div>' : '';
        rows.push('<div class="nwalert nwcase"><span class="tt"><a href="#" onclick="newsGo(\'amend\');return false;">' + esc(cs.title || '') + '</a></span>' + upd
          + '<div class="mm">2nd Amendment case' + (cs.updated ? ' \u00b7 updated ' + esc(cs.updated) : '') + '</div></div>');
      });
    } else if (TICK_MATCH[k]) {
      pool.forEach(function(a){
        if (rows.length >= 6 || used[a.id]) return;
        var text = (a.title || '') + ' ' + (a.cat || '');
        if (tickMatches(k, text)) { used[a.id] = 1; rows.push(nwAlertRow(a)); }
      });
    }
    if (rows.length) html += '<div class="nwsegh">' + esc(PREF_LABELS[k] || k) + ' \u00b7 from your answers</div>' + rows.join('');
  });
  /* His own-topic stories that matched no tick still belong to him. */
  var mineIds = {};
  (F.mine || []).forEach(function(m){ mineIds[m.id] = 1; });
  var rest = [];
  pool.forEach(function(a){ if (!used[a.id] && mineIds[a.id]) { used[a.id] = 1; rest.push(nwAlertRow(a)); } });
  if (rest.length) html += '<div class="nwsegh">Your topics</div>' + rest.join('');
  return html;
}
function nwAlertCount(){
  /* How many rows the ME segments will show — the ME badge count. */
  if (!F || !NEWS_TICKS) return 0;
  var pool = nwAlertPool(), used = {}, n = 0;
  if (NEWS_TICKS.biggest && F.top && F.top[0]) { used[F.top[0].id] = 1; n++; }
  TICK_QS.forEach(function(t){
    var k = t.k;
    if (k === 'biggest' || !NEWS_TICKS[k]) return;
    var c = 0;
    if (k === 'amendment') {
      pool.forEach(function(a){ if (c >= 6 || used[a.id]) return; if (a.cat && /amendment|gun/i.test(a.cat)) { used[a.id] = 1; c++; } });
      n += c + ((F.cases || []).length);
    } else if (TICK_MATCH[k]) {
      pool.forEach(function(a){ if (c >= 6 || used[a.id]) return; if (tickMatches(k, (a.title || '') + ' ' + (a.cat || ''))) { used[a.id] = 1; c++; } });
      n += c;
    }
  });
  var mineIds = {};
  (F.mine || []).forEach(function(m){ mineIds[m.id] = 1; });
  pool.forEach(function(a){ if (!used[a.id] && mineIds[a.id]) { used[a.id] = 1; n++; } });
  return n;
}
function nwRenderUnderstandAct(any){
  var box = $('nwUnderstandAct'); if (!box) return;
  if (!any) { box.innerHTML = ''; return; }
  if (NEWS_PREF_OK) {
    box.innerHTML = '<div style="font-size:13px;color:#5a5f6a;margin-top:6px;">You said this is right \u2014 so the questions will come rarely now. If it changes, tell us:</div>'
      + '<div style="margin-top:6px;"><button type="button" onclick="nwPrefConfirm(\'no\')" style="background:#fff;color:#141416;border:1px solid #141416;border-radius:12px;padding:8px 14px;font-weight:700;">Not right \u2014 ask me more</button></div>'
      + '<div class="mm" id="nwUnderstandMsg"></div>';
  } else {
    box.innerHTML = '<div style="font-size:13px;color:#5a5f6a;margin-top:6px;">Is this right?</div>'
      + '<div style="margin-top:6px;display:flex;gap:8px;"><button type="button" onclick="nwPrefConfirm(\'yes\')" style="background:#141416;color:#fff;border:none;border-radius:12px;padding:8px 14px;font-weight:700;">Yes, that\u2019s right</button>'
      + '<button type="button" onclick="nwPrefConfirm(\'no\')" style="background:#fff;color:#141416;border:1px solid #141416;border-radius:12px;padding:8px 14px;font-weight:700;">No \u2014 I need more</button></div>'
      + '<div class="mm" id="nwUnderstandMsg"></div>';
  }
}
function nwPrefConfirm(ok){
  var c = creds();
  run('prefConfirm', { email: c.email, pin: c.pin, ok: ok }, function(r){
    NEWS_PREF_OK = (r && r.confirmed) ? r.confirmed : '';
    nwRenderUnderstandAct(true);
    var msg = $('nwUnderstandMsg');
    if (msg) msg.textContent = ok === 'yes' ? 'Good \u2014 we understand. The questions will come rarely now.' : 'Okay \u2014 we will keep asking until we get it right.';
  }, function(m){
    var msg = $('nwUnderstandMsg');
    if (msg) msg.textContent = m || 'That could not be saved just now.';
  });
}
function renderNewsMe(){
  var fbq = $('nwFbQ'); if (fbq) fbq.textContent = ppFbQuestion();
  $('nwMeName').textContent = S ? (S.name || '') : '';
  $('nwMeMail').textContent = S ? (S.email || '') : '';
  var ini = $('nwMeInit'); if (ini && S && S.name) ini.textContent = S.name.charAt(0).toUpperCase();
  /* What we understand he wants — told back to him in plain words,
     from his ticks AND from what his answers taught (owner, 2026-11-17:
     the questions must be USED internally, and he can judge the
     understanding: yes = we ask rarely now, no = we keep asking).
     His ticks are never changed by an answer. */
  var labels = [];
  TICK_QS.forEach(function(t){ if (NEWS_TICKS && NEWS_TICKS[t.k]) labels.push(PREF_LABELS[t.k] || t.k); });
  var learnedLabels = [];
  TICK_QS.forEach(function(t){
    if (NEWS_TICKS && NEWS_TICKS[t.k]) return;
    if (NEWS_LEARNED && Number(NEWS_LEARNED[t.k] || 0) >= 2) learnedLabels.push(PREF_LABELS[t.k] || t.k);
  });
  var un = $('nwUnderstand');
  if (un) {
    var txt = '';
    if (labels.length) txt = 'This is the news we understand you want to get: ' + labels.join(' \u00b7 ') + '.';
    if (learnedLabels.length) txt += (txt ? ' ' : '') + 'From your answers, you also lean to: ' + learnedLabels.join(' \u00b7 ') + '.';
    if (!txt) txt = 'You have not ticked anything yet \u2014 tick what you want and it will come to you here.';
    un.textContent = txt;
  }
  nwRenderUnderstandAct(!!(labels.length || learnedLabels.length));
  var segHtml = nwSegments();
  $('nwAlerts').innerHTML = segHtml || '<div class="muted" style="padding:10px 0;">No alerts right now \u2014 your ticks decide what lands here.</div>';
  nwRenderAddMore();
  nwRenderShare();
  nwRenderSavedEv();
  nwRenderAccount();
}
function nwRenderAddMore(){
  var box = $('nwAddMore'); if (!box) return;
  var html = '';
  TICK_QS.forEach(function(t){
    if (NEWS_TICKS && NEWS_TICKS[t.k]) return;
    html += '<div class="nwadd"><div><b>' + esc(PREF_LABELS[t.k] || t.k) + '</b><div style="color:#9a9aa0;font-size:12.5px;margin-top:2px;">' + esc(t.s) + '</div></div>'
      + '<button type="button" onclick="nwAddTick(\'' + t.k + '\')">Add</button></div>';
  });
  box.innerHTML = html || '<div class="muted" style="padding:10px 0;">You are getting everything \u2014 every segment is on.</div>';
}
function nwAddTick(k){
  var payload = {};
  TICK_QS.forEach(function(t){ payload[t.k] = !!(NEWS_TICKS && NEWS_TICKS[t.k]); });
  payload[k] = true;
  var c = creds();
  run('newsTicksSave', { email: c.email, pin: c.pin, ticks: payload }, function(r){
    NEWS_TICKS = (r && r.ticks) ? r.ticks : payload;
    renderNewsMe();
  }, function(m){
    var box = $('nwAddMore');
    if (box) box.insertAdjacentHTML('beforeend', '<div style="color:#c8102e;font-size:12.5px;padding-top:6px;">' + esc(m || 'That could not be added just now.') + '</div>');
  });
}
function nwRenderShare(){
  var g = $('nwShareGrid'); if (!g || !S) return;
  var html = '';
  (S.platforms || []).forEach(function(p){
    var done = (S.sharedToday || []).indexOf(p) >= 0;
    html += '<button type="button" class="' + (done ? 'done' : '') + '" onclick="nwShareMe(\'' + String(p).replace(/'/g, "\\'") + '\')">' + esc(p) + (done ? ' \u2713' : '') + '</button>';
  });
  g.innerHTML = html;
}
function nwShareMe(p){
  /* Sharing from the ME page (owner, 2026-11-17: "Sharing the news
     from there") — the same bundle and the same credit recording as
     the home share grid, with the answer shown here. */
  var msg = $('nwShareMsg');
  var b = bundleText();
  var intent = INTENTS[p];
  if (p === 'WhatsApp') { waStatusOpen(); }
  else if (intent) { window.open(intent(b.text, b.url), '_blank'); }
  else if (navigator.clipboard) { navigator.clipboard.writeText(b.text.indexOf(b.url) >= 0 ? b.text : (b.text + '\n' + b.url)); }
  var c = creds();
  run('share', { email: c.email, pin: c.pin, platform: p }, function(r){
    if (r && r.state) S = r.state;
    if (msg) msg.textContent = r.granted > 0 ? ('+' + r.granted + ' day(s) of credit earned. Balance: ' + r.credit + ' days.') : 'Share recorded. Balance: ' + r.credit + ' days.';
    nwRenderShare();
  }, function(m){ if (msg) msg.textContent = m; });
}
function nwRenderSavedEv(){
  var head = $('nwSavedEvH'), box = $('nwSavedEv');
  if (!head || !box) return;
  var t = evTaste();
  var ids = (t && t.saved) || [];
  function paint(){
    var byId = {};
    ((typeof EV !== 'undefined' && EV.list) || []).forEach(function(e){ byId[e.id] = e; });
    var rows = [];
    ids.forEach(function(id){
      var e = byId[id]; if (!e) return;
      rows.push('<div class="nwalert"><span class="tt"><a href="#" onclick="nwOpenSavedEv(\'' + e.id + '\');return false;">' + esc(e.title) + '</a></span>'
        + '<div class="mm">' + esc(e.city || '') + (e.date ? ' \u00b7 ' + esc(e.date) : '') + (e.time ? ' \u00b7 ' + esc(e.time) : '') + '</div></div>');
    });
    head.style.display = rows.length ? '' : 'none';
    box.innerHTML = rows.join('');
  }
  if (!ids.length) { head.style.display = 'none'; box.innerHTML = ''; return; }
  if (typeof EV !== 'undefined' && EV.loaded) { paint(); return; }
  if (typeof EV !== 'undefined' && !EV._meLoading) {
    EV._meLoading = true;
    run('events', {}, function(r){
      EV.list = r.events || []; EV.loaded = true; EV._meLoading = false;
      EV.byId = {}; EV.list.forEach(function(e){ EV.byId[e.id] = e; });
      paint();
    }, function(){ EV._meLoading = false; });
  }
}
function nwOpenSavedEv(id){
  ppFnEnter('party', function(){
    showHome_('events');
    var tries = 0;
    (function wait(){
      if (typeof EV !== 'undefined' && EV.byId && EV.byId[id]) { evOpenDetail(id); return; }
      if (++tries < 20) setTimeout(wait, 300);
    })();
  });
}
function nwRenderAccount(){
  var box = $('nwAccInfo'); if (!box || !S) return;
  function row(k, v){ return '<div class="r"><span>' + esc(k) + '</span><b>' + esc(v) + '</b></div>'; }
  var doors = [];
  if (typeof DOORS !== 'undefined') {
    if (DOORS.news) doors.push('News');
    if (DOORS.party) doors.push('Party');
    if (DOORS.centers) doors.push('Event Centers');
  }
  box.innerHTML = '<div class="nwacc">'
    + row('Name', S.name || '')
    + row('Email', S.email || '')
    + row('Credit', (S.credit || 0) + ' day(s)')
    + row('Membership', S.paid ? ('Paid' + (S.paidUntil ? ' \u2014 until ' + S.paidUntil : '')) : 'Free')
    + (S.postalCode ? row('Your area', S.postalCode) : '')
    + row('Functions on', doors.length ? doors.join(' \u00b7 ') : 'None yet')
    + (S.verified !== undefined ? row('ID check', S.verified ? 'Verified' : 'Not verified') : '')
    + '</div>';
}
function nwPinToggle(){
  var f = $('nwPinForm'); if (!f) return;
  f.className = (f.className === 'hidden') ? '' : 'hidden';
}
function nwPinSend(){
  var ph = $('nwPinPhone'), msg = $('nwPinMsg');
  var phone = ((ph && ph.value) || '').trim();
  if (!phone) { if (msg) msg.textContent = 'Type the phone number on your account first.'; return; }
  var c = creds();
  if (msg) msg.textContent = 'Sending\u2026';
  run('pinChangeStart', { email: c.email, pin: c.pin, phone: phone }, function(r){
    if (msg) msg.textContent = (r && r.msg) ? r.msg : 'A 6-digit code is on its way to your email.';
  }, function(m){ if (msg) msg.textContent = m || 'That could not be sent just now.'; });
}
function nwPinSave(){
  var p1 = $('nwPin1'), p2 = $('nwPin2'), cd = $('nwPinCode'), msg = $('nwPinMsg');
  var v1 = ((p1 && p1.value) || '').trim(), v2 = ((p2 && p2.value) || '').trim();
  var code = ((cd && cd.value) || '').trim();
  if (!/^\d{6}$/.test(code)) { if (msg) msg.textContent = 'Enter the 6-digit code from the email.'; return; }
  if (!/^\d{4}$/.test(v1)) { if (msg) msg.textContent = 'Choose a 4-digit PIN.'; return; }
  if (v1 !== v2) { if (msg) msg.textContent = 'The two PINs do not match \u2014 type the same PIN twice.'; return; }
  var c = creds();
  if (v1 === c.pin) { if (msg) msg.textContent = 'That is already your PIN \u2014 choose a different one.'; return; }
  if (msg) msg.textContent = 'Saving\u2026';
  run('pinChange', { email: c.email, pin: c.pin, code: code, newPin: v1 }, function(r){
    try { localStorage.setItem('pp_pin', v1); } catch (e) {}
    if (p1) p1.value = ''; if (p2) p2.value = ''; if (cd) cd.value = '';
    var f = $('nwPinForm'); if (f) f.className = 'hidden';
    if (msg) msg.textContent = 'Your PIN is changed. Use it next time you sign in.';
  }, function(m){ if (msg) msg.textContent = m || 'That could not be saved just now.'; });
}
/* ---- tick questions ---- */
var TK_STATE = {};
function showTicks(mode){
  NEWS_TICKS_MODE = mode || 'first';
  TK_STATE = {};
  var src = (mode === 'edit' && NEWS_TICKS) ? NEWS_TICKS : TICK_DEFAULTS;
  TICK_QS.forEach(function(t){ TK_STATE[t.k] = !!src[t.k]; });
  var html = '';
  TICK_QS.forEach(function(t){
    html += '<div class="tkq" onclick="tkToggle(\'' + t.k + '\')"><span class="tkbox' + (TK_STATE[t.k] ? ' on' : '')
      + '" id="tkb_' + t.k + '">' + (TK_STATE[t.k] ? '✓' : '') + '</span><p>' + esc(t.q) + '<span>' + esc(t.s) + '</span></p></div>';
  });
  $('tkList').innerHTML = html;
  $('tk_msg').textContent = '';
  $('tkDoneBtn').textContent = (mode === 'edit') ? 'Save my ticks' : 'Done — Open My News';
  hideAllViews();
  $('ticksView').className = '';
  ppTrackEnter('ticksView');
  $('ticksBar').className = 'tkbar';
  if (mode === 'edit') {
    /* Footer persistence (the user's order, 2026-11-07 — "The footers
       up and down the profile"): My ticks reached from inside News
       keeps the News bar fixed at the bottom, ME still its active
       item, and the ticks CTA bar rides directly above it. First-open
       ticks precede the shell and stay bar-free. hideAllViews() has
       already reset every bar, and ticksBack/ticksDone return through
       showNewsShell, so these classes can never strand. */
    $('ticksView').className = 'aboveBar';
    $('ticksBar').className = 'tkbar aboveBar';
    $('newsBar').className = 'nwbar5';
    ppHeadInNews(true); /* NEWS TOP CLEANUP: My ticks from inside News keeps the app head hidden too */
  }
  window.scrollTo(0, 0);
  pillSync();
}
function tkToggle(k){
  TK_STATE[k] = !TK_STATE[k];
  var b = $('tkb_' + k);
  if (b) { b.className = 'tkbox' + (TK_STATE[k] ? ' on' : ''); b.textContent = TK_STATE[k] ? '✓' : ''; }
}
function ticksBack(){
  if (NEWS_TICKS_MODE === 'edit') { showNewsShell('me'); } else { goHome(); }
}
function ticksDone(){
  var payload = {};
  TICK_QS.forEach(function(t){ payload[t.k] = !!TK_STATE[t.k]; });
  $('tk_msg').textContent = 'Saving…';
  var c = creds(); /* tickfix 2026-11-07: carry auth, like doorSet */
  run('newsTicksSave', { email: c.email, pin: c.pin, ticks: payload }, function(r){
    NEWS_TICKS = (r && r.ticks) ? r.ticks : payload;
    /* Saving from My ticks (edit) returns to the ME page he came from —
       the same landing ticksBack already gives; only the first-open
       flow consumes into the feed (sweep fault, 2026-11-16). */
    if (NEWS_TICKS_MODE === 'edit') { showNewsShell('me'); return; }
    ppNewsConsume();
  }, function(m){ $('tk_msg').textContent = m; });
}
/* ---- more push: the member's own extra-push marks (owner's rule,
   2026-11-21). Breaking pushes to everyone by default; these marks
   add everyday news on the marked topics. Every tap saves at once,
   so there is no save button to forget. ---- */
var PUSH_QS = [
  { k:'whitehouse',  q:'The White House & President Trump', s:'Everyday news from the White House, not only breaking.' },
  { k:'elections',   q:'Elections & campaigns', s:'Campaigns, candidates, voting and results.' },
  { k:'immigration', q:'Immigration & the border', s:'The border, deportations and new rules.' },
  { k:'courts',      q:'Courts & crime', s:'Trials, verdicts and cases being followed.' },
  { k:'economy',     q:'Economy & money', s:'Jobs, taxes, prices and interest rates.' },
  { k:'states',      q:'States & governors', s:'What states are doing, state by state.' },
  { k:'amendment',   q:'2nd Amendment cases', s:'The cases being tracked in the 2nd Amendment room.' }
];
var PUSH_STATE = {};
function showPushTopics(){
  hideAllViews();
  $('pushView').className = 'aboveBar';
  $('newsBar').className = 'nwbar5';
  ppHeadInNews(true);
  ppTrackEnter('pushView');
  window.scrollTo(0, 0);
  pillSync();
  $('push_msg').textContent = '';
  $('pushList').innerHTML = '<p class="tksub">Loading…</p>';
  var c = creds();
  run('pushTopics', { email: c.email, pin: c.pin }, function(r){
    PUSH_STATE = (r && r.topics) ? r.topics : {};
    renderPushList();
  }, function(m){ $('push_msg').textContent = m || 'Could not load your marks just now.'; renderPushList(); });
}
function renderPushList(){
  var html = '';
  PUSH_QS.forEach(function(t){
    html += '<div class="tkq" onclick="pushToggle(\'' + t.k + '\')"><span class="tkbox' + (PUSH_STATE[t.k] ? ' on' : '')
      + '" id="pb_' + t.k + '">' + (PUSH_STATE[t.k] ? '✓' : '') + '</span><p>' + esc(t.q) + '<span>' + esc(t.s) + '</span></p></div>';
  });
  $('pushList').innerHTML = html;
}
function pushToggle(k){
  PUSH_STATE[k] = !PUSH_STATE[k];
  var b = $('pb_' + k);
  if (b) { b.className = 'tkbox' + (PUSH_STATE[k] ? ' on' : ''); b.textContent = PUSH_STATE[k] ? '✓' : ''; }
  var payload = {};
  PUSH_QS.forEach(function(t){ payload[t.k] = !!PUSH_STATE[t.k]; });
  var c = creds();
  run('pushTopicsSave', { email: c.email, pin: c.pin, topics: payload }, function(r){
    if (r && r.topics) PUSH_STATE = r.topics;
    $('push_msg').textContent = 'Saved.';
  }, function(m){ $('push_msg').textContent = m; });
}
function pushBack(){ showNewsShell('me'); }

/* =====================================================================
   SMART CLICKS — the user's interaction language (phase 2)
   Flare: elements rise in with a soft fade + one light sheen sweep as
   they scroll into view. Slick: view changes ease in (CSS transitions +
   the .viewenter rise). Both honour prefers-reduced-motion (CSS side).
   ===================================================================== */
var PP_REDUCED = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
var PP_FLARE_SEL = '.card,.secbtn,.nwrow,.art,.case,.evtile,.ctcard,.fnrow,.tkq';
var ppFlareIO = null;
function ppFlareScan(root){
  if (PP_REDUCED || !('IntersectionObserver' in window)) return;
  if (!ppFlareIO) {
    ppFlareIO = new IntersectionObserver(function(entries){
      entries.forEach(function(en){
        if (en.isIntersecting) { en.target.classList.add('in'); ppFlareIO.unobserve(en.target); }
      });
    }, { threshold: .12, rootMargin: '0px 0px -6% 0px' });
  }
  var els = (root || document).querySelectorAll(PP_FLARE_SEL);
  var batch = 0;
  els.forEach(function(el){
    /* Directory lists are EXEMPT from the flare (package 2d): nothing
       inside the Event Centers or Party views is ever marked or held
       at opacity:0. Their rows are rebuilt wholesale on every load,
       sort and return, so the mark -> observe -> intersect path left
       whole painted lists invisible for seconds at a time — and the
       Party view's one giant .card can never reach the observer's
       12% threshold at all (the #ctListCard trap, package 2b). The
       check runs before any measuring, so the ~2,300 directory
       elements also stop costing a getBoundingClientRect on every
       whole-document rescan. The flare stays everywhere else. */
    if (el.closest && el.closest('#centersView,#eventsView,#newsView')) return;
    if (el.classList.contains('flare') || el.classList.contains('in')) return;
    var r = el.getBoundingClientRect();
    if (r.height === 0) return; /* hidden views measure zero — scanned on show */
    el.classList.add('flare');
    el.style.transitionDelay = Math.min(batch++ * 45, 220) + 'ms';
    ppFlareIO.observe(el);
  });
}
/* ppFlareExempt (package 2d): clear any flare state inside an exempt
   view — the root itself and every descendant — so no state left over
   from before the exemption (or from a card completed by ctUnflare)
   can hold a directory screen invisible: observed elements are
   unobserved, the flare/in classes come off, and the stagger delay
   is cleared. Called whenever a directory view is shown or painted.
   No-op when nothing inside carries flare state. */
function ppFlareExempt(root){
  if (!root) return;
  var els = [];
  if (root.classList && root.classList.contains('flare')) els.push(root);
  if (root.querySelectorAll) {
    var found = root.querySelectorAll('.flare');
    for (var i = 0; i < found.length; i++) els.push(found[i]);
  }
  els.forEach(function(el){
    if (ppFlareIO) ppFlareIO.unobserve(el);
    el.classList.remove('flare'); el.classList.remove('in');
    el.style.transitionDelay = '';
  });
}
/* Watch the DOM: new content gets the flare; a view that just became
   visible gets the slick entrance + a flare scan of what is now on show. */
if (window.MutationObserver && !PP_REDUCED) {
  var ppMoTimer = 0;
  new MutationObserver(function(muts){
    var viewShown = false;
    for (var i = 0; i < muts.length; i++) {
      var m = muts[i];
      if (m.type === 'attributes' && m.target && m.target.id && /View$/.test(m.target.id)
          && m.oldValue === 'hidden' && m.target.className !== 'hidden') {
        m.target.classList.add('viewenter');
        viewShown = true;
      }
    }
    if (viewShown || muts.length) {
      clearTimeout(ppMoTimer);
      ppMoTimer = setTimeout(function(){ ppFlareScan(document.body); }, 60);
    }
  }).observe(document.body, { childList:true, subtree:true, attributes:true, attributeFilter:['class'], attributeOldValue:true });
}
document.addEventListener('DOMContentLoaded', function(){ ppFlareScan(document.body); });

(function(){
  var c = creds();
  if (c.email && c.pin) {
    $('li_email').value = c.email; $('li_pin').value = c.pin;
    /* REFRESH KEEPS YOUR PLACE (package 2e): after the boot
       auto-login, return the member to the screen he was on when a
       place is recorded for this account — the doors remain the
       landing whenever there is none. */
    run('login', c, function(r){ S = r.state; F = r.feed; evMergeServerTaste(r.state && r.state.eventTaste); evMergeServerSaved(r.state && r.state.savedEvents); renderHome(); if (!ppRestorePlace()) showStart(); }, function(){ showAuth('login'); });
  }
})();
</script>
<script>
/* Feedback ask (owner's ruling, 2026-11-15): the app always asks its
   members for feedback, and the question is always a different one —
   it turns by the day, never the same one twice in a row. 
   The ask lives in News > Me (nwSendFeedback); the question rides into the stored feedback so the
   read shows what was asked. */
var PP_FB_QUESTIONS = ['What is not working for you in this app?', 'What should we fix first?', 'What do you want to see here that is not here?', 'Is the news giving you what you came for?', 'What would make you open this app every day?', 'Tell us one thing you like, and one thing you don\u2019t.'];
function ppFbQuestion(){
  var now = new Date();
  var day = Math.floor((now - new Date(now.getFullYear(), 0, 0)) / 86400000);
  return PP_FB_QUESTIONS[day % PP_FB_QUESTIONS.length];
}
function nwSendFeedback(){
  var b = $('nwFbBody'), msg = $('nwFbMsg'); if (!b) return;
  if (!b.value.trim()) { if (msg) msg.textContent = 'Write your answer first.'; return; }
  var c = creds();
  run('appFeedback', { email: c.email, pin: c.pin, body: 'Question: ' + ppFbQuestion() + '\n' + b.value },
    function(r){ if (msg) msg.textContent = r.msg || 'Thank you.'; b.value = ''; },
    function(m){ if (msg) msg.textContent = m; });
}
/* Preference questions — choose between two (owner's ruling,
   2026-11-16): the app keeps asking, one question at a time in the
   Headline flow, and learns what the member will likely like. The
   server keeps the weights; a story answer also teaches the For You
   feed. Answering earns credit (the first answer of a day), and the
   card says so before he answers. The ticks he set at the door are
   never changed by an answer. One question per News entry. */
var NW_PREF_Q = null, NW_PREF_LOADING = false, NW_PREF_DONE = false;
var PREF_LABELS = { whitehouse:'The White House & President Trump', elections:'Elections & campaigns', immigration:'Immigration & the border', courts:'Courts & crime', economy:'Economy & money', states:'States & governors', amendment:'2nd Amendment cases', biggest:'The biggest story of the day' };
function nwPrefLoad(){
  if (NW_PREF_Q || NW_PREF_LOADING || NW_PREF_DONE || !NEWS_TICKS) return;
  if (NEWS_TAB !== '__latest') return;
  NW_PREF_LOADING = true;
  var c = creds();
  run('prefNext', { email: c.email, pin: c.pin }, function(r){
    NW_PREF_LOADING = false;
    if (r && r.ok && r.q) { NW_PREF_Q = r.q; nwPrefInsert(); }
  }, function(){ NW_PREF_LOADING = false; });
}
function nwPrefHtml(){
  var q = NW_PREF_Q; if (!q) return '';
  function opt(side, o){
    var label = q.kind === 'topic' ? (PREF_LABELS[o.topic] || o.topic) : o.label;
    return '<button type="button" class="nwprefOpt" onclick="nwPrefAnswer(\'' + side + '\')">' + esc(label) + '</button>';
  }
  return '<div class="nwpref" id="nwPrefCard"><div class="nwprefQ">Quick question — which would you rather read?</div>'
    + opt('a', q.a) + '<div class="nwprefOr">or</div>' + opt('b', q.b)
    + '<div class="nwprefNote">Your answers teach the app what to bring you. Answering earns credit.</div></div>';
}
function nwPrefInsert(){
  if (!NW_PREF_Q || NW_PREF_DONE || $('nwPrefCard')) return;
  var box = $('nwList'); if (!box) return;
  var s = $('nwMore');
  if (s && s.parentNode === box) s.insertAdjacentHTML('beforebegin', nwPrefHtml());
  else box.insertAdjacentHTML('beforeend', nwPrefHtml());
}
function nwPrefAnswer(pick){
  var q = NW_PREF_Q; if (!q) return;
  var card = $('nwPrefCard');
  var c = creds();
  run('prefAnswer', { email: c.email, pin: c.pin, key: q.key, pick: pick }, function(r){
    NW_PREF_DONE = true; NW_PREF_Q = null;
    if (r && r.weights) NEWS_LEARNED = r.weights;
    if (card) card.innerHTML = '<div class="nwprefQ">Got it — the app will bring you more of that.</div>'
      + '<div class="nwprefNote">' + (r && r.granted ? '+1 credit added for answering today.' : 'Answer noted.') + '</div>';
  }, function(m){
    NW_PREF_DONE = true; NW_PREF_Q = null;
    if (card) card.innerHTML = '<div class="nwprefNote">' + esc(m || 'That one could not be saved — the next question will come.') + '</div>';
  });
}
/* Pull down to refresh (owner's order, 2026-11-16: "The app need to
   allow down as a way to refresh the news" — he showed the gesture
   working in another app and not in our News). On the News home, at
   the very top, a pull down past the threshold fetches the feed fresh
   and repaints it. Only the News home: framed sections own their own
   scroll (pplock) and the story view is left alone. */
var NW_PTR = { y: 0, pulling: false, dy: 0, dead: false };
function nwPtrActive(){
  var nv = $('newsView'); if (!nv || nv.className === 'hidden') return false;
  if (typeof NEWS_SECTION === 'undefined' || NEWS_SECTION !== 'news') return false;
  var nm = $('newsMain'); if (!nm || nm.className === 'hidden') return false;
  var st = $('newsStory'); if (st && st.className !== 'hidden') return false;
  return (window.pageYOffset || 0) <= 0;
}
function nwPtrStart(x, y){
  if (NW_PTR.pulling) return; /* a second start (pointer + compat mouse overlap) must not zero a pull already under way */
  NW_PTR.dy = 0; NW_PTR.max = 0; NW_PTR.armed = false; NW_PTR.dead = false;
  if (!nwPtrActive()) return;
  NW_PTR.x = x; NW_PTR.y = y; NW_PTR.pulling = true;
  document.body.style.userSelect = 'none';
}
function nwPtrMove(x, y, ev){
  if (!NW_PTR.pulling || NW_PTR.dead) return;
  var dy = y - NW_PTR.y;
  /* SIDEWAYS SAFETY (owner, 2026-11-23: the category tabs would not
     slide): a gesture that is mostly horizontal belongs to the tab
     strip (or any sideways scroller) — the pull judges it dead at
     once and never preventDefaults it. */
  var dx = x - (NW_PTR.x || 0);
  if (Math.abs(dx) > 10 && Math.abs(dx) >= Math.abs(dy)) { NW_PTR.dead = true; if (NW_PTR.dy) nwPtrReset(); NW_PTR.dy = 0; return; }
  /* DIRECTION SAFETY (owner's phone, 2026-11-17: the News feed would
     not scroll at all): the first clear movement decides the gesture.
     Upward movement — or the page actually scrolling — hands the
     gesture to the browser for good: the pull never engages and
     preventDefault is never called, so no swipe can be claimed by
     the pull and killed. */
  if (dy < -6 || (window.pageYOffset || 0) > 0) { NW_PTR.dead = true; if (NW_PTR.dy) nwPtrReset(); NW_PTR.dy = 0; return; }
  if (dy <= 0) return;
  NW_PTR.dy = dy;
  if (dy > NW_PTR.max) NW_PTR.max = dy;
  if (NW_PTR.max > 140) NW_PTR.armed = true; /* latched: once the pull has gone far enough, the release refreshes */
  var bar = $('nwPtr'); if (!bar) return;
  bar.className = 'nwptr';
  bar.style.transition = 'none';
  bar.style.height = Math.min(64, Math.round(dy * 0.5)) + 'px';
  bar.textContent = NW_PTR.max > 140 ? 'Release to refresh' : 'Pull down to refresh';
  /* Only a clear downward pull (past 24px) may hold the page, and
     only from here on — the opening pixels of every touch stay free
     for the browser to scroll with. */
  if (dy > 24 && ev && ev.cancelable) ev.preventDefault();
}
function nwPtrEnd(){
  if (!NW_PTR.pulling) return;
  NW_PTR.pulling = false; NW_PTR.dead = false;
  document.body.style.userSelect = '';
  /* The release is judged on the LATCHED arm flag (set the moment the
     pull passed the threshold), not on any value that a stray event
     could have reset before the release arrived. */
  var go = NW_PTR.armed === true;
  NW_PTR.dy = 0; NW_PTR.max = 0; NW_PTR.armed = false;
  if (go) nwPullRefresh(); else nwPtrReset();
}
document.addEventListener('touchstart', function(e){
  NW_PTR.lastTouch = Date.now();
  if (e.touches.length) nwPtrStart(e.touches[0].clientX, e.touches[0].clientY);
}, { passive: true });
document.addEventListener('touchmove', function(e){
  if (e.touches.length) nwPtrMove(e.touches[0].clientX, e.touches[0].clientY, e);
}, { passive: false });
document.addEventListener('touchend', function(){ nwPtrEnd(); });
document.addEventListener('touchcancel', function(){ nwPtrEnd(); });
/* The same pull with a mouse — the test browser drags with a mouse,
   and the first sweep could not fire the touch path at all (it only
   selected text). Emulated mouse events after a real touch are
   ignored via lastTouch. Pointer events are a third path into the
   same helpers; all three are idempotent, so overlaps are harmless. */
document.addEventListener('mousedown', function(e){
  if (e.button !== 0) return;
  if (NW_PTR.lastTouch && Date.now() - NW_PTR.lastTouch < 800) return;
  nwPtrStart(e.clientX, e.clientY);
});
document.addEventListener('mousemove', function(e){
  if (!NW_PTR.pulling) return;
  if (NW_PTR.lastTouch && Date.now() - NW_PTR.lastTouch < 800) return;
  nwPtrMove(e.clientX, e.clientY, e);
});
document.addEventListener('mouseup', function(){ nwPtrEnd(); });
document.addEventListener('pointerdown', function(e){
  if (e.isPrimary === false) return;
  nwPtrStart(e.clientX, e.clientY);
});
document.addEventListener('pointermove', function(e){
  if (e.isPrimary === false) return;
  nwPtrMove(e.clientX, e.clientY, e);
});
document.addEventListener('pointerup', function(){ nwPtrEnd(); });
document.addEventListener('pointercancel', function(){ nwPtrEnd(); });
/* TAB STRIP MOUSE DRAG (owner, 2026-11-23: the categories would not
   slide): a mouse cannot scroll an overflow strip natively, so drag
   it like a finger. Touch is left to the native swipe. A drag that
   actually moved swallows the click it ends on, so it never taps
   the tab it happened to start on. */
(function(){
  var el = document.getElementById('nwTabs'); if (!el) return;
  var drag = null;
  el.addEventListener('pointerdown', function(e){
    if (e.pointerType !== 'mouse') return;
    drag = { x: e.clientX, sl: el.scrollLeft, moved: false };
  });
  document.addEventListener('pointermove', function(e){
    if (!drag) return;
    var dx = e.clientX - drag.x;
    if (Math.abs(dx) > 4) drag.moved = true;
    if (drag.moved) el.scrollLeft = drag.sl - dx;
  });
  document.addEventListener('pointerup', function(){
    if (drag && drag.moved) document.addEventListener('click', function(ev){ ev.stopPropagation(); ev.preventDefault(); }, { capture: true, once: true });
    drag = null;
  });
})();
function nwPtrReset(){
  document.body.style.userSelect = '';
  var bar = $('nwPtr'); if (!bar) return;
  bar.style.transition = 'height .18s ease';
  bar.style.height = '0px';
  bar.textContent = '';
  bar.className = 'nwptr hidden';
}
function nwPullRefresh(){
  var bar = $('nwPtr');
  if (bar) { bar.className = 'nwptr'; bar.style.transition = 'height .18s ease'; bar.style.height = '40px'; bar.textContent = 'Refreshing…'; }
  var c = creds();
  run('feed', { email: c.email, pin: c.pin }, function(r){
    if (r && r.feed) {
      /* A refresh replaces the whole feed: the pool falls back to the
         newest stories only. If the session had paged deeper than
         that, pagination must restart or the list can never grow
         again — a category that showed all its stories before the
         refresh came back showing one (owner's report, 2026-11-23). */
      if ((r.feed.latest || []).length < NW_POOL_LEN) { NW_PAGE = 1; NW_END = false; }
      S = r.state; F = r.feed; PP_FEED_AT = Date.now(); renderNewsHome();
    }
    /* A refresh that lands in well under a second with unchanged data
       is invisible — two sweep re-tests (2026-11-16) could not tell it
       had happened. Hold an "Updated ✓" on the strip for a moment so
       the member (and any test) can SEE that it worked. */
    var b2 = $('nwPtr');
    if (b2) { b2.className = 'nwptr'; b2.style.transition = 'none'; b2.style.height = '40px'; b2.textContent = 'Updated ✓'; }
    setTimeout(nwPtrReset, 1500);
  }, function(){
    var b3 = $('nwPtr');
    if (b3) { b3.className = 'nwptr'; b3.style.transition = 'none'; b3.style.height = '40px'; b3.textContent = 'Could not refresh'; }
    setTimeout(nwPtrReset, 1500);
  });
}
/* Manager: member feedback reading. */
function mgrAppFeedback(){
  mgrCall('appFeedback', {}, function(r){
    var list = r.feedback || [];
    $('mg_app_fb').innerHTML = list.length ? list.map(function(f){
      return '<div style="border-top:1px solid #33507e;padding:8px 0;"><b>' + esc(f.scope) + '</b> \u00b7 ' + esc(f.email) + ' \u00b7 ' + esc(f.created) + '<br>' + esc(f.body) + '</div>';
    }).join('') : '<div class="muted">No feedback yet.</div>';
  });
}

/* Screen entrances use the .viewenter rise (the observer above, guarded
   by the hidden -> visible check). An extra .ppin observer added on
   2026-11-16 was REMOVED the same day: it reacted to its own class
   changes and could keep restarting, and it fought .viewenter. */
</script>

<script>
/* ---------------- Phone push (owner's ruling, 2026-11-16; built
   2026-11-20) ----------------------------------------------------
   In the native shell only: when a member is signed in and enters
   News, ask for push permission (at most once per session), register
   with APNs through the Capacitor PushNotifications plugin, and send
   the token to the server with the app's own run() transport
   ('pushToken'). A tap on a push opens its story through the same
   PP_NEWS_AFTER path a home-story tap uses; a story missing from
   the feed the member holds is pulled fresh once before News home
   becomes the fallback, and a tap that arrives before sign-in has
   finished waits in PP_PUSH_PENDING and is consumed at the doors
   page (ppPushBootConsume in showStart), not left sitting. On the
   web — and in any older shell without the plugin — every entry
   point is guarded and does nothing, and nothing here ever blocks
   or delays the UI. */
var PP_PUSH_READY = false;   /* listeners registered */
var PP_PUSH_ASKED = false;   /* permission asked this session */
var PP_PUSH_PENDING = null;  /* article id from a push tap, waiting for sign-in / News */

function ppPushPlugin(){
  try {
    if (typeof window === 'undefined' || !window.Capacitor) return null;
    if (!window.Capacitor.isNativePlatform || !window.Capacitor.isNativePlatform()) return null;
    var pl = (window.Capacitor.Plugins && window.Capacitor.Plugins.PushNotifications) || null;
    return pl;
  } catch (e) { return null; }
}

function ppPushSetup(){
  if (PP_PUSH_READY) return;
  var PN = ppPushPlugin();
  if (!PN) return;
  PP_PUSH_READY = true;
  try {
    PN.addListener('registration', function(t){
      var c = creds();
      if (!S || !c.email || !c.pin || !t || !t.value) return;
      run('pushToken', { email: c.email, pin: c.pin, token: t.value, platform: 'ios' }, function(){}, function(){});
    });
    PN.addListener('registrationError', function(){}); /* silent — push is best-effort */
    PN.addListener('pushNotificationActionPerformed', function(ev){
      var d = (ev && ev.notification && ev.notification.data) || {};
      var aid = (d.article_id !== undefined && d.article_id !== null) ? d.article_id : null;
      if (aid !== null) ppPushOpen(aid);
    });
    PN.addListener('pushNotificationReceived', function(){}); /* foreground display is the shell's presentationOptions — nothing visible to do */
  } catch (e) {}
}

/* Find a story by id in the feed the member already holds — the
   same pools nwFindStory walks by url. */
function ppPushFindById(id){
  if (!F || id === null || id === undefined) return null;
  var pools = [F.latest, F.top, F.mine];
  for (var p = 0; p < pools.length; p++) {
    var list = pools[p] || [];
    for (var i = 0; i < list.length; i++) if (String(list[i].id) === String(id)) return list[i];
  }
  return null;
}

/* Open the story a push points to. Signed out (a cold start from a
   lock-screen tap), the id waits in PP_PUSH_PENDING and the News
   entry after sign-in consumes it. */
function ppPushGo(a, viaEntry){
  PP_NEWS_GOTO = 'news';
  PP_NEWS_AFTER = (a && a.url) ? function(){ nwOpenStory(a.url, a, 'news'); } : null;
  if (viaEntry) {
    /* The News entry already in flight consumes PP_NEWS_AFTER via
       ppNewsConsume — unless this resolve returned late, when the
       shell is already up: then open the story directly. */
    var nv = $('newsView');
    if (PP_NEWS_AFTER && nv && nv.className !== 'hidden' && typeof NEWS_SECTION !== 'undefined' && NEWS_SECTION !== 'story') {
      var f = PP_NEWS_AFTER; PP_NEWS_AFTER = null; f();
    }
    return;
  }
  openNews();
}
function ppPushResolve(aid, viaEntry){
  var a = ppPushFindById(aid);
  if (a && a.url) { ppPushGo(a, viaEntry); return; }
  var c = creds();
  if (!c.email || !c.pin) { ppPushGo(null, viaEntry); return; }
  run('feed', { email: c.email, pin: c.pin }, function(r){
    if (r) { if (r.state) S = r.state; if (r.feed) { F = r.feed; PP_FEED_AT = Date.now(); } }
    ppPushGo(ppPushFindById(aid), viaEntry);
  }, function(){ ppPushGo(null, viaEntry); });
}
function ppPushOpen(aid){
  if (!S) { PP_PUSH_PENDING = aid; return; }
  ppPushResolve(aid, false);
}
/* Consume a push tap that arrived before sign-in finished. Hooked
   at the top of showStart: when it takes the tap, the doors page is
   NOT shown and the tapped story opens instead. Returns true when
   it consumed a tap. (Fix 2026-11-21: the pending tap used to be
   consumed only on News entry, so a cold-start tap stopped at the
   doors page and never reached its story.) */
function ppPushBootConsume(){
  if (PP_PUSH_PENDING === null || PP_PUSH_PENDING === undefined || !S) return false;
  var aid = PP_PUSH_PENDING; PP_PUSH_PENDING = null;
  ppPushResolve(aid, false);
  return true;
}

/* Called on every News entry (hooked in enterNewsOrTicks): sets the
   listeners up, consumes a waiting push tap through the entry
   already in flight (PP_NEWS_AFTER is consumed by ppNewsConsume,
   and survives the first-time ticks screen), then asks permission
   at most once per session and registers when granted. */
function ppPushNewsEntry(){
  ppPushSetup();
  if (PP_PUSH_PENDING !== null && S) {
    var aid = PP_PUSH_PENDING; PP_PUSH_PENDING = null;
    ppPushResolve(aid, true);
    return;
  }
  if (PP_PUSH_ASKED || !S) return;
  var PN = ppPushPlugin();
  if (!PN) return;
  PP_PUSH_ASKED = true;
  try {
    PN.checkPermissions().then(function(st){
      var p = st && st.receive;
      if (p === 'granted') { PN.register(); return; }
      if (p === 'prompt' || p === 'prompt-with-rationale') {
        PN.requestPermissions().then(function(r){
          if (r && r.receive === 'granted') PN.register();
        }).catch(function(){});
      }
    }).catch(function(){});
  } catch (e) {}
}
ppPushSetup();
</script>

<script>
/* EMAIL GATE — MEMBERS NEVER SEE IT (2026-12-21, owner: "This is supposed
 * to come just one time but I put my email before but it came again").
 * A signed-in member already gave us their email, but the article runs in
 * a profilopolitics.com iframe that cannot read this app origin's
 * localStorage, so the gate kept asking again. The app now plants the
 * gate's subscribed cookie on the shared .profilopolitics.com domain
 * whenever a member email is present (on load, after sign-in, and before
 * taps), and the framed article honours it before ever showing the card. */
(function(){
  function plant(){
    try {
      if (localStorage.getItem('pp_email')) {
        document.cookie = 'pp_gate_subscribed=1; Domain=.profilopolitics.com; Path=/; Max-Age=157680000; SameSite=Lax; Secure';
      }
    } catch(e){}
  }
  plant();
  document.addEventListener('click', plant, true);
  setInterval(plant, 5000);
})();
</script>
</body>
</html>
