<?php
header('Content-Type: application/json');
if (!isset($_GET['t']) || $_GET['t'] !== 'r7f4c9a2e6b84d1f0a5c3e9b27d46f81') { http_response_code(403); echo json_encode(['ok'=>false,'error'=>'token']); exit; }
$f = '/home/u335020501/domains/profilopolitics.com/2nd-amendment-chat/views/layout.php';
$b = $f . '.bak-roomfooter-20261220';
$s = file_get_contents($f);
$out = ['ok'=>false,'file'=>$f,'md5_before'=>md5($s),'bytes_before'=>strlen($s)];
$old1 = 'href="/blog#subscribe"';
$new1 = 'href="https://profilopolitics.com/newsletter/?utm_source=room-footer&utm_medium=promotion&utm_campaign=newsletter-launch"';
$old2 = 'Join Free Newsletter';
$new2 = 'Join Newsletter';
$out['count_href'] = substr_count($s, $old1);
$out['count_label'] = substr_count($s, $old2);
if ($out['count_href'] === 1 && $out['count_label'] === 1) {
  if (!file_exists($b)) { copy($f, $b); }
  $out['backup'] = $b;
  $out['backup_md5'] = md5_file($b);
  $s2 = str_replace([$old1, $old2], [$new1, $new2], $s);
  $out['written'] = file_put_contents($f, $s2);
  $out['md5_after'] = md5_file($f);
  $out['bytes_after'] = filesize($f);
  $out['ok'] = ($out['written'] === strlen($s2));
}
echo json_encode($out);
