<?php
// One-time patcher 2026-12-20: 140-char cap on the line under the headline.
// CLI only. Verifies original sizes, backs up, exact replacements only.
if (php_sapi_name() !== 'cli') { http_response_code(404); exit; }
$base = '/home/u335020501/domains/profilopolitics.com/public_html';
$jsPath = $base . '/backend/public/assets/pp-headlines-admin.js';
$ctlPath = $base . '/backend/app/Http/Controllers/Api/HeadlineController.php';
function fail($m) { echo "FAIL: $m\n"; exit(1); }
function rep(&$s, $old, $new, $label) {
$n = substr_count($s, $old);
if ($n !== 1) fail("$label anchor count=$n");
$s = str_replace($old, $new, $s);
echo "ok: $label\n";
}
$js = @file_get_contents($jsPath);
$ctl = @file_get_contents($ctlPath);
if ($js === false) fail('cannot read JS');
if ($ctl === false) fail('cannot read controller');
echo 'JS before size=' . strlen($js) . ' md5=' . md5($js) . "\n";
echo 'CTL before size=' . strlen($ctl) . ' md5=' . md5($ctl) . "\n";
if (strpos($js, 'hl140count') !== false) fail('JS already patched');
if (strlen($js) !== 14507) fail('JS size changed since read');
if (strlen($ctl) !== 3973) fail('controller size changed since read');
// JS: subtitle
rep($js, 'Same as an article, only shorter ' . "\u{2014}" . ' the headline, what happened, and the photo. No publish code here.', 'Photo, long headline, one very short line (140 characters max). No publish code here.', 'subtitle');
// JS: plain-line vars after the when line
$anchorWhen = "var when = (r.published_at || '').slice(0, 16);";
$vars = $anchorWhen . "\n" . <<<'JSCODE'
var origHtml = r.content_html || '';
var plainLine = origHtml.replace(/<br\s*\/?>/gi, ' ').replace(/<\/p>\s*<p[^>]*>/gi, ' ').replace(/<[^>]+>/g, '');
var taEl = document.createElement('textarea'); taEl.innerHTML = plainLine;
plainLine = taEl.value.replace(/\s+/g, ' ').trim();
var lineCount = [...plainLine].length;
var lineOver = lineCount > 140;
JSCODE;
rep($js, $anchorWhen, $vars, 'plain line vars');
// JS: label, helper, field
rep($js, '<div class="form-group"><label class="form-label">What Happened (HTML / Text) *</label>', '<div class="form-group"><label class="form-label">One very short line under the headline (140 characters max) *</label>', 'label');
rep($js, '<p style="font-size:.78rem;color:#64748b;margin-bottom:6px">A few lines is enough. Plain text works, and so does the same HTML you use in articles.</p>', '<p style="font-size:.78rem;color:#64748b;margin-bottom:6px">Photo, long headline, one very short line. One line only, 140 characters max. The headline stays long.</p>', 'helper');
$oldTextarea = <<<'JSCODE'
'<textarea name="content_html" required class="form-textarea" style="height:320px;min-height:260px;font-family:monospace;font-size:.9rem" placeholder="Write what happened here...">' + esc(r.content_html) + '</textarea></div>'
JSCODE;
$newInput = <<<'JSCODE'
'<input name="content_html" required class="form-input" ' + (lineOver ? '' : 'maxlength="140" ') + 'placeholder="One very short line (140 characters max)" value="' + esc(plainLine) + '">' + '<div style="display:flex;justify-content:space-between;gap:10px;margin-top:4px"><span style="font-size:.75rem;color:#c92a2a">' + (lineOver ? 'This older card is over the new 140-character limit and keeps displaying in full. Leave its line untouched to save other changes, or shorten it to 140 characters or fewer.' : '') + '</span><span id="hl140count" style="font-size:.78rem;font-weight:600;white-space:nowrap;color:' + (lineOver ? '#c92a2a' : '#64748b') + '">' + lineCount + ' / 140</span></div></div>'
JSCODE;
rep($js, trim($oldTextarea), trim($newInput), 'single-line field');
// JS: counter listener before submit handler
$anchorSubmit = "document.getElementById('f').addEventListener('submit', function (e) {";
$counter = <<<'JSCODE'
var lineInput = document.querySelector('[name=content_html]');
function hlCount() { var n = [...lineInput.value.trim()].length; var c = document.getElementById('hl140count'); if (c) { c.textContent = n + ' / 140'; c.style.color = n > 140 ? '#c92a2a' : '#64748b'; } }
if (lineInput) { lineInput.addEventListener('input', hlCount); hlCount(); }
JSCODE;
rep($js, $anchorSubmit, $counter . "\n" . $anchorSubmit, 'counter listener');
// JS: submit validation after bring_to_top line
$anchorForm = 'o.bring_to_top = !!o.bring_to_top;';
$validation = $anchorForm . "\n" . <<<'JSCODE'
var lineText = String(o.content_html || '').trim();
var lineLen = [...lineText].length;
if (id && lineText === plainLine) { o.content_html = origHtml; }
else if (lineLen > 140 || /[\r\n]/.test(lineText)) {
document.getElementById('msg').innerHTML = '<div class="alert alert-error">The line under the headline must be one very short line of 140 characters or fewer (this one is ' + lineLen + ' characters). Nothing was saved.</div>';
b.disabled = false; b.textContent = id ? 'Update Headline' : 'Publish Headline'; return;
} else { o.content_html = lineText; }
JSCODE;
rep($js, $anchorForm, $validation, 'submit validation');
// Controller: import, signature
rep($ctl, 'use Illuminate\\Http\\Request;', "use Illuminate\\Http\\Request;\nuse Illuminate\\Validation\\ValidationException;", 'validation import');
rep($ctl, 'private function clean(Request $r): array {', 'private function clean(Request $r, $existingHtml = null): array {', 'clean signature');
// Controller: server cap before final status line in clean()
$capCode = <<<'PHPCODE'
$visible = html_entity_decode(strip_tags(preg_replace('#<br\s*/?>#i', "\n", preg_replace('#</p>\s*<p#i', "\n<p", $v['content_html']))), ENT_QUOTES | ENT_HTML5, 'UTF-8');
$visibleTrim = trim($visible);
$lineLen = mb_strlen($visibleTrim, 'UTF-8');
if ($lineLen > 140 || preg_match('/\r|\n/', $visibleTrim)) {
throw ValidationException::withMessages(['content_html' => 'The line under the headline must be one very short line of 140 characters or fewer (this one is ' . $lineLen . ' characters). Nothing was saved. Older cards keep displaying in full; shorten the line before saving a change to it.']);
}
PHPCODE;
$statusAnchor = "\$v['status'] = \$v['status'] ?? 'published';";
if (substr_count($ctl, $statusAnchor) !== 1) fail('status anchor count');
rep($ctl, $statusAnchor, $capCode . "\n" . $statusAnchor, 'server cap');
// Controller: grandfather unchanged body
rep($ctl, '// Same body box as articles, minus anything that can run code.', "// One very short line under the headline (140 max), minus anything that can run code.\nif (\$existingHtml !== null && \$v['content_html'] === \$existingHtml) { \$v['status'] = \$v['status'] ?? 'published'; return \$v; }", 'grandfather unchanged');
// Controller: update() passes existing body
$oldUpdate = '$v=$this->clean($r); $rows=$this->load(); $found=null;';
$newUpdate = <<<'PHPCODE'
$rows=$this->load(); $existingHtml=null;
foreach ($rows as $x0) if ((string)$x0['id']===(string)$id) $existingHtml=$x0['content_html']??null;
$v=$this->clean($r,$existingHtml); $found=null;
PHPCODE;
rep($ctl, $oldUpdate, trim($newUpdate), 'update passes existing');
try { token_get_all($ctl, TOKEN_PARSE); echo "ok: controller syntax\n"; }
catch (Throwable $e) { fail('controller syntax: ' . $e->getMessage()); }
if (strpos($js, 'maxlength="140"') === false) fail('JS maxlength marker missing');
if (strpos($js, 'What Happened') !== false) fail('old label still present');
foreach ([[$jsPath, 'JS'], [$ctlPath, 'CTL']] as $pair) {
$bak = $pair[0] . '.bak-hl140-20261220';
if (file_exists($bak)) fail($pair[1] . ' backup already exists');
if (!copy($pair[0], $bak)) fail($pair[1] . ' backup copy failed');
echo $pair[1] . ' backup size=' . filesize($bak) . ' md5=' . md5_file($bak) . "\n";
}
foreach ([[$jsPath, $js, 'JS'], [$ctlPath, $ctl, 'CTL']] as $pair) {
$tmp = $pair[0] . '.tmp-hl140';
if (file_put_contents($tmp, $pair[1]) === false) fail($pair[2] . ' temp write failed');
if (!rename($tmp, $pair[0])) fail($pair[2] . ' rename failed');
@chmod($pair[0], 0644);
echo $pair[2] . ' after size=' . filesize($pair[0]) . ' md5=' . md5_file($pair[0]) . "\n";
}
@unlink($base . '/backend/public/hl140-controller-20261220.txt');
@unlink($base . '/hl140-controller-20261220.txt');
echo "DONE hl140 patch applied\n";
