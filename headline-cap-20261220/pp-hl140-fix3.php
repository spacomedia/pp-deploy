<?php
if (php_sapi_name() !== 'cli') { http_response_code(404); exit; }
$jsPath = '/home/u335020501/domains/profilopolitics.com/public_html/backend/public/assets/pp-headlines-admin.js';
function fail($m) { echo "FAIL: $m\n"; exit(1); }
$js = @file_get_contents($jsPath);
if ($js === false) fail('cannot read JS');
echo 'JS before size=' . strlen($js) . ' md5=' . md5($js) . "\n";
if (strlen($js) !== 19661) fail('JS size changed');
$pairs = array(
  array("      if (id && lineText === plainLine) { o.content_html = origHtml; }\n      else if (lineLen > 140", "      var unchangedLine = !!(id && lineText === plainLine);\n      if (!unchangedLine && (lineLen > 140"),
  array("|| /[\\r\\n]/.test(lineText)) {", "|| /[\\r\\n]/.test(lineText))) {"),
  array("        o.content_html = lineText;", "        o.content_html = unchangedLine ? origHtml : lineText;"),
  array("  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', route); else route();", "  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', route); else route();\n  [1000, 3000, 6000].forEach(function (ms) { setTimeout(function () { if (/^\\/admin\\/headlines/.test(location.pathname) && !document.getElementById('pp-headlines-admin')) route(); }, ms); });")
);
foreach ($pairs as $i => $p) {
  if (substr_count($js, $p[0]) !== 1) fail('anchor ' . $i . ' count ' . substr_count($js, $p[0]));
  $js = str_replace($p[0], $p[1], $js);
  echo 'ok ' . $i . "\n";
}
$bak = $jsPath . '.bak-hl140fix3-20261220';
if (file_exists($bak)) fail('fix3 backup exists');
if (!copy($jsPath, $bak)) fail('backup failed');
echo 'backup size=' . filesize($bak) . ' md5=' . md5_file($bak) . "\n";
$tmp = $jsPath . '.tmp-hl140fix3';
if (file_put_contents($tmp, $js) === false) fail('temp write failed');
if (!rename($tmp, $jsPath)) fail('rename failed');
@chmod($jsPath, 0644);
echo 'JS after size=' . filesize($jsPath) . ' md5=' . md5_file($jsPath) . "\n";
echo "DONE hl140 fix3\n";
