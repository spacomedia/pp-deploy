<?php
if (($_GET['k'] ?? '') !== 'ppdu7x9k2') { http_response_code(404); exit; }
$base = $_GET['p'] ?? '';
if ($base === '' || !is_dir($base)) { echo 'BADPATH'; exit; }
function dsize($p) {
  if (is_file($p)) { $s = @filesize($p); return $s === false ? 0 : $s; }
  $t = 0;
  try {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($p, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) { if ($f->isFile()) { $s = @$f->getSize(); if ($s) $t += $s; } }
  } catch (Exception $e) {}
  return $t;
}
$rows = array(); $total = 0;
foreach (scandir($base) as $e) {
  if ($e === '.' || $e === '..') continue;
  $s = dsize($base . '/' . $e);
  $rows[$e] = $s; $total += $s;
}
arsort($rows);
header('Content-Type: text/plain');
printf("TOTAL %s %.2f GB\n", $base, $total / 1073741824);
foreach ($rows as $e => $s) printf("%10.1f MB  %s\n", $s / 1048576, $e);
