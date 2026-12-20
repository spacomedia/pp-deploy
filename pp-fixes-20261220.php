<?php
header('Content-Type: application/json');
if (!isset($_GET['t']) || $_GET['t'] !== 'ppf-8c2e91a47bd305f6c1e9a72d4b85f03a') { http_response_code(403); echo json_encode(['ok'=>false]); exit; }
$B = '/home/u335020501/domains/profilopolitics.com/public_html/';
$A = $B . 'backend/public/assets/';
$out = [];
function sub($file, $old, $new, $label, &$out) {
  $c = file_get_contents($file);
  if ($c === false) { $out[$label] = ['ok'=>false,'err'=>'read']; return; }
  $n = substr_count($c, $old);
  if ($n !== 1) { $out[$label] = ['ok'=>false,'count'=>$n]; return; }
  $c2 = str_replace($old, $new, $c);
  $w = file_put_contents($file, $c2);
  $out[$label] = ['ok'=>($w !== false),'count'=>1,'md5'=>md5($c2),'bytes'=>strlen($c2)];
}
function cnt($file, $needle, $label, &$out) {
  $c = file_get_contents($file);
  $out[$label] = ($c === false) ? ['ok'=>false,'err'=>'read'] : ['count'=>substr_count($c,$needle),'md5'=>md5($c),'bytes'=>strlen($c)];
}
$staging = $A . 'pp-newsletter-link-v3-staging.js';
$live = $A . 'pp-newsletter-link.js';
$sc = file_get_contents($staging);
if ($sc !== false && substr_count($sc, 'blog-article-membernews') === 1) {
  $ok = rename($staging, $live);
  $out['newsletter_v3_swap'] = ['ok'=>$ok,'md5'=>md5($sc),'bytes'=>strlen($sc)];
} else { $out['newsletter_v3_swap'] = ['ok'=>false,'err'=>'staging check']; }
$nav = $A . 'pp-nav-menu.js';
sub($nav, "['Blog', '/blog', 'pp-bloglink'],", "['Blog', '/blog', 'pp-bloglink'],\n    ['Breaking News', '/breaking-news-headlines/'],", 'nav_bar_insert', $out);
sub($nav, "['App', 'https://app.profilopolitics.com'],\n    ['Contact', '/contact'],\n    ['Careers', '/careers']", "['App', 'https://app.profilopolitics.com']", 'nav_bar_remove', $out);
sub($nav, "['Breaking News Headlines', '/breaking-news-headlines/'],\n    ['Our Mission'", "['Our Mission'", 'nav_home_remove', $out);
sub($nav, "['Company', '/company']\n  ];\n  var BAR_LINKS", "['Company', '/company'],\n    ['Contact', '/contact'],\n    ['Careers', '/careers']\n  ];\n  var BAR_LINKS", 'nav_home_add', $out);
$join = $B . 'backend/public/join/index.html';
sub($join, 'the ProfiloPolitics newsletter free and share to earn credit, or go paid', 'ProfiloPolitics free in the app, or get our newsletter', 'join_meta', $out);
sub($join, 'Full access with no sharing needed. Everything open, all month. Cancel anytime.', 'Our newsletter sends you the big stories as they happen and the ten most-read every night. Cancel anytime.', 'join_desc', $out);
sub($join, 'https://buy.stripe.com/cNi4gA2mxdzj9UabQd6AM00', 'https://profilopolitics.com/newsletter/?utm_source=join-page&utm_medium=promotion&utm_campaign=newsletter-launch', 'join_href', $out);
sub($join, "Go paid \u{2014} \$4.99/month", "Join the newsletter \u{2014} \$4.99/month", 'join_label', $out);
$lib = $B . 'breaking-news-headlines/lib.php';
sub($lib, "echo '<a class=\"qs-tag\" href=\"https://profilopolitics.com/events/\">America\\'s Next Big Events</a>';\n", '', 'headlines_pill', $out);
$idx = $B . 'backend/public/index.html';
sub($idx, 'pp-nav-menu.js?v=13', 'pp-nav-menu.js?v=14', 'tag_nav', $out);
sub($idx, 'pp-email-gate.js?v=1', 'pp-email-gate.js?v=2', 'tag_gate', $out);
sub($idx, 'pp-newsletter-link.js?v=20261220', 'pp-newsletter-link.js?v=20261220b', 'tag_newsletter', $out);
cnt($A . 'pp-email-gate.js', 'var FREE = 1,', 'check_gate_free', $out);
cnt($A . 'pp-email-gate.js', 'Enter your email to keep reading.</p>', 'check_gate_sentence', $out);
cnt($A . 'pp-email-gate.js', 'morning headlines', 'check_gate_old_sentence', $out);
cnt('/home/u335020501/domains/profilopolitics.com/2nd-amendment-chat/views/layout.php', 'utm_source=room-footer', 'check_room', $out);
cnt('/home/u335020501/domains/profilopolitics.com/2nd-amendment-chat/views/layout.php', 'Join Free Newsletter', 'check_room_old', $out);
cnt('/home/u335020501/domains/white-curlew-963569.hostingersite.com/public_html/index.php', 'utm_source=app', 'check_app', $out);
cnt($lib, 'qs-tag', 'check_lib_qstag_left', $out);
cnt($idx, 'pp-member-box.js?v=5', 'check_memberbox_tag', $out);
echo json_encode(['ok'=>true,'results'=>$out], JSON_PRETTY_PRINT);
