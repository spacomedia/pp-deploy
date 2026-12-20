<?php
if (php_sapi_name() !== 'cli') { http_response_code(404); exit; }
$jsPath = '/home/u335020501/domains/profilopolitics.com/public_html/backend/public/assets/pp-headlines-admin.js';
function fail($m) { echo "FAIL: $m\n"; exit(1); }
$js = @file_get_contents($jsPath);
if ($js === false) fail('cannot read JS');
echo 'JS before size=' . strlen($js) . ' md5=' . md5($js) . "\n";
if (strlen($js) !== 19655) fail('JS size changed since fix');
$old = "});\n  }\n\n  function route() {";
$new = "}\n    });\n  }\n\n  function route() {";
if (substr_count($js, $old) !== 1) fail('route anchor count');
$js = str_replace($old, $new, $js);
$bak = $jsPath . '.bak-hl140fix2-20261220';
if (file_exists($bak)) fail('fix2 backup exists');
if (!copy($jsPath, $bak)) fail('backup failed');
echo 'backup size=' . filesize($bak) . ' md5=' . md5_file($bak) . "\n";
$tmp = $jsPath . '.tmp-hl140fix2';
if (file_put_contents($tmp, $js) === false) fail('temp write failed');
if (!rename($tmp, $jsPath)) fail('rename failed');
@chmod($jsPath, 0644);
echo 'JS after size=' . filesize($jsPath) . ' md5=' . md5_file($jsPath) . "\n";
echo "DONE hl140 brace fix\n";
