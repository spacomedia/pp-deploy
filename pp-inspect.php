<?php
// One-time site code inspector (token-gated). Remove after use.
if (($_GET['t'] ?? '') !== 'ppinsp7x2k') { http_response_code(403); exit('no'); }
$webroot = dirname(__DIR__); // public_html
$mode = $_GET['mode'] ?? 'list';
header('Content-Type: text/plain; charset=utf-8');
if ($mode === 'list') {
    foreach (['app', 'views'] as $sub) {
        $base = $webroot . '/' . $sub;
        if (!is_dir($base)) { echo "$sub MISSING\n"; continue; }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isDir()) continue;
            echo str_replace($webroot . '/', '', $f->getPathname()), ' ', $f->getSize(), "\n";
        }
    }
    exit;
}
if ($mode === 'file') {
    $rel = (string)($_GET['f'] ?? '');
    $path = realpath($webroot . '/' . $rel);
    if ($path === false || strpos($path, $webroot) !== 0 || substr($path, -4) !== '.php') { http_response_code(404); exit('nf'); }
    readfile($path);
    exit;
}
if ($mode === 'apply') {
    // One-time apply: same-state-only CaseModel, staged + md5-verified.
    $src = __DIR__ . '/assets/CaseModel_new.txt';
    $dst = $webroot . '/app/Models/CaseModel.php';
    $want = 'c43652257aa71a3b6f8bc72c0a73440d';
    $out = [];
    $out['dst_writable'] = is_writable($dst) ? 'yes' : 'no';
    $out['dir_writable'] = is_writable(dirname($dst)) ? 'yes' : 'no';
    if (!is_file($src)) { $out['error'] = 'staged file missing'; echo json_encode($out); exit; }
    $out['src_md5'] = md5_file($src);
    if ($out['src_md5'] !== $want) { $out['error'] = 'staged md5 mismatch'; echo json_encode($out); exit; }
    $out['backup'] = copy($dst, $dst . '.bak-samestate-20261215') ? 'ok' : 'FAILED';
    $bytes = file_put_contents($dst, file_get_contents($src));
    $out['written'] = $bytes;
    $out['dst_md5_after'] = md5_file($dst);
    $out['ok'] = ($out['dst_md5_after'] === $want) ? 'yes' : 'no';
    echo json_encode($out);
    exit;
}
if ($mode === 'cleanup') {
    $gone = [];
    foreach (['assets/CaseModel_new.php', 'assets/CaseModel_new.txt', 'room_ls.txt'] as $rel) {
        $p = __DIR__ . '/' . $rel;
        if (is_file($p)) { $gone[$rel] = unlink($p) ? 'deleted' : 'FAILED'; } else { $gone[$rel] = 'absent'; }
    }
    echo json_encode($gone);
    @unlink(__FILE__);
    exit;
}
echo 'bad mode';
