<?php
// pp-subscribe.php v1 — email gate list, approved 2026-12-17.
// Lives in backend/public/. Emails are stored OUTSIDE the web root in
// backend/storage/app/pp-subscribers/ and are never returned by any mode.
// POST {email, website(honeypot), article} -> {"ok":true}
// GET ?mode=count&t=<token> -> {"ok":true,"count":N}   (count only)
// The token is read from backend/storage/app/pp-gate-token.txt, so no
// secret ever sits in this file or in any deploy repo. Count stays off
// until that file exists.
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');
$dir = dirname(__DIR__) . '/storage/app/pp-subscribers';
$file = $dir . '/subscribers.jsonl';

function out($ok, $extra = [], $code = 200) {
    http_response_code($code);
    echo json_encode(array_merge(['ok' => $ok], $extra));
    exit;
}

if (($_GET['mode'] ?? '') === 'count') {
    $tokFile = dirname(__DIR__) . '/storage/app/pp-gate-token.txt';
    $tok = is_file($tokFile) ? trim((string) file_get_contents($tokFile)) : '';
    if ($tok === '' || !hash_equals($tok, (string) ($_GET['t'] ?? ''))) out(false, [], 404);
    $n = 0;
    if (is_file($file)) { $h = fopen($file, 'r'); while (fgets($h) !== false) $n++; fclose($h); }
    out(true, ['count' => $n]);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') out(false, ['error' => 'POST only'], 405);
$in = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($in)) $in = $_POST;
if (!empty($in['website'])) out(true); // honeypot: pretend success, store nothing
$email = strtolower(trim((string) ($in['email'] ?? '')));
if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    out(false, ['error' => 'Please enter a valid email address.'], 422);
}
if (!is_dir($dir)) @mkdir($dir, 0700, true);
if (!is_dir($dir) || !is_writable($dir)) out(false, ['error' => 'Something went wrong. Please try again.'], 500);

// Rate limit: max 10 submissions per IP per hour (IP stored only as a hash).
$ipHash = hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
$rlFile = $dir . '/ratelimit.json';
$rl = is_file($rlFile) ? (json_decode((string) file_get_contents($rlFile), true) ?: []) : [];
$now = time();
foreach ($rl as $k => $v) { $rl[$k] = array_values(array_filter((array) $v, fn($t) => $t > $now - 3600)); if (!$rl[$k]) unset($rl[$k]); }
if (count($rl[$ipHash] ?? []) >= 10) out(false, ['error' => 'Too many tries. Please wait a little and try again.'], 429);
$rl[$ipHash][] = $now;
@file_put_contents($rlFile, json_encode($rl), LOCK_EX);

// Dedupe + append under one lock.
$h = fopen($file, 'c+');
if (!$h) out(false, ['error' => 'Something went wrong. Please try again.'], 500);
flock($h, LOCK_EX);
$found = false;
while (($line = fgets($h)) !== false) {
    $r = json_decode($line, true);
    if (($r['email'] ?? '') === $email) { $found = true; break; }
}
if (!$found) {
    fseek($h, 0, SEEK_END);
    fwrite($h, json_encode([
        'email' => $email,
        'at' => gmdate('c'),
        'article' => preg_replace('/[^a-z0-9\-]/', '', strtolower((string) ($in['article'] ?? ''))),
        'source' => 'email-gate-4th-article',
    ]) . "\n");
    @chmod($file, 0600);
}
flock($h, LOCK_UN);
fclose($h);
out(true, ['already' => $found]);
