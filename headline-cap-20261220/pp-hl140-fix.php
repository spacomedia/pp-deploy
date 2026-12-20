<?php
if (php_sapi_name() !== 'cli') { http_response_code(404); exit; }
$jsPath = '/home/u335020501/domains/profilopolitics.com/public_html/backend/public/assets/pp-headlines-admin.js';
function fail($m) { echo "FAIL: $m\n"; exit(1); }
$js = @file_get_contents($jsPath);
if ($js === false) fail('cannot read JS');
echo 'JS before size=' . strlen($js) . ' md5=' . md5($js) . "\n";
if (strlen($js) !== 19631) fail('JS size changed since patch');
$vars = <<<'JSCODE'
var origHtml = r.content_html || '';
var plainLine = origHtml.replace(/<br\s*\/?>/gi, ' ').replace(/<\/p>\s*<p[^>]*>/gi, ' ').replace(/<[^>]+>/g, '');
var taEl = document.createElement('textarea'); taEl.innerHTML = plainLine;
plainLine = taEl.value.replace(/\s+/g, ' ').trim();
var lineCount = [...plainLine].length;
var lineOver = lineCount > 140;
JSCODE;
$oldBlock = '    ' . $vars . "\n" . 'd.innerHTML = shell(html);';
if (substr_count($js, $oldBlock) !== 1) fail('vars block count');
$js = str_replace($oldBlock, '    d.innerHTML = shell(html);', $js);
$when = "var when = r.published_at ? String(r.published_at).substring(0,16) : '';";
if (substr_count($js, $when) !== 1) fail('when anchor count');
$js = str_replace($when, $when . "\n    " . str_replace("\n", "\n    ", $vars), $js);
$bak = $jsPath . '.bak-hl140fix-20261220';
if (file_exists($bak)) fail('fix backup exists');
if (!copy($jsPath, $bak)) fail('backup failed');
echo 'backup size=' . filesize($bak) . ' md5=' . md5_file($bak) . "\n";
$tmp = $jsPath . '.tmp-hl140fix';
if (file_put_contents($tmp, $js) === false) fail('temp write failed');
if (!rename($tmp, $jsPath)) fail('rename failed');
@chmod($jsPath, 0644);
echo 'JS after size=' . filesize($jsPath) . ' md5=' . md5_file($jsPath) . "\n";
echo "DONE hl140 vars order fix\n";
