<?php
if (php_sapi_name() !== 'cli') { http_response_code(404); exit; }
$jsPath = '/home/u335020501/domains/profilopolitics.com/public_html/backend/public/assets/pp-headlines-admin.js';
function fail($m) { echo "FAIL: $m\n"; exit(1); }
$js = @file_get_contents($jsPath);
if ($js === false) fail('cannot read JS');
echo 'JS before size=' . strlen($js) . ' md5=' . md5($js) . "\n";
if (strlen($js) !== 19882) fail('JS size changed');
$sp = chr(32);
$old = str_repeat($sp, 6) . "}\n" . str_repeat($sp, 4) . "});\n" . str_repeat($sp, 2) . "}";
$new = str_repeat($sp, 4) . "});\n" . str_repeat($sp, 2) . "}";
if (substr_count($js, $old) !== 1) fail('anchor count ' . substr_count($js, $old));
$js = str_replace($old, $new, $js);
$bak = $jsPath . '.bak-hl140fix4-20261220';
if (file_exists($bak)) fail('fix4 backup exists');
if (!copy($jsPath, $bak)) fail('backup failed');
echo 'backup size=' . filesize($bak) . ' md5=' . md5_file($bak) . "\n";
$tmp = $jsPath . '.tmp-hl140fix4';
if (file_put_contents($tmp, $js) === false) fail('temp write failed');
if (!rename($tmp, $jsPath)) fail('rename failed');
@chmod($jsPath, 0644);
echo 'JS after size=' . filesize($jsPath) . ' md5=' . md5_file($jsPath) . "\n";
echo "DONE hl140 fix4\n";
