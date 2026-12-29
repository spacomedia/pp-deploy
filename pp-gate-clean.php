<?php
// pp-gate-clean.php — one-time cleanup of the email-gate subscriber list.
// Token-gated by the same server-side token file as pp-subscribe.php count.
// GET ?t=<token>&mode=list  -> every row with a test flag (JSON)
// GET ?t=<token>&mode=clean -> backs up subscribers.jsonl inside the same
//   storage dir, rewrites it keeping only non-test rows, returns both lists.
// Test = our own addresses, example.com, or pp.test.* (same rule as
// gate-report.py). Delete this file from the server after use.
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

$base = dirname(__DIR__) . '/storage/app';
$dir  = $base . '/pp-subscribers';
$file = $dir . '/subscribers.jsonl';

function out($ok, $extra = [], $code = 200) {
    http_response_code($code);
    echo json_encode(array_merge(['ok' => $ok], $extra));
    exit;
}

$tokFile = $base . '/pp-gate-token.txt';
$tok = is_file($tokFile) ? trim((string) file_get_contents($tokFile)) : '';
if ($tok === '' || !hash_equals($tok, (string) ($_GET['t'] ?? ''))) out(false, [], 404);
if (!is_file($file)) out(false, ['error' => 'no subscriber file'], 404);

function isTest($email) {
    $own = ['spacomedia@gmail.com', 'profilopolitics@gmail.com',
            'profilomachinery@gmail.com', 'spacoconcept@gmail.com'];
    return strpos($email, 'example.com') !== false
        || in_array($email, $own, true)
        || strpos($email, 'pp.test.') === 0;
}

$rows = [];
foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    $r = json_decode($line, true);
    if (!is_array($r) || empty($r['email'])) continue;
    $r['_test'] = isTest(strtolower((string) $r['email']));
    $rows[] = $r;
}

$mode = $_GET['mode'] ?? '';
if ($mode === 'list') {
    out(true, ['total' => count($rows), 'rows' => array_map(function ($r) {
        return ['email' => $r['email'], 'at' => $r['at'] ?? null, 'test' => $r['_test']];
    }, $rows)]);
}

if ($mode === 'clean') {
    $keep = array_values(array_filter($rows, fn($r) => !$r['_test']));
    $drop = array_values(array_filter($rows, fn($r) => $r['_test']));
    $bak = $file . '.bak-clean-' . gmdate('YmdHis');
    if (!copy($file, $bak)) out(false, ['error' => 'backup failed'], 500);
    $h = fopen($file, 'c+');
    if (!$h) out(false, ['error' => 'open failed'], 500);
    flock($h, LOCK_EX);
    ftruncate($h, 0);
    rewind($h);
    foreach ($keep as $r) {
        unset($r['_test']);
        fwrite($h, json_encode($r) . "\n");
    }
    fflush($h);
    flock($h, LOCK_UN);
    fclose($h);
    @chmod($file, 0600);
    out(true, [
        'backup' => basename($bak),
        'kept'   => array_map(fn($r) => $r['email'], $keep),
        'removed' => array_map(fn($r) => $r['email'], $drop),
        'count_after' => count($keep),
    ]);
}

out(false, [], 404);
