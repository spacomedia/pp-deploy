<?php
// One-time room code inspector (token-gated). Remove after use.
if (($_GET['t'] ?? '') !== 'ppinsp7x2k') { http_response_code(403); exit('no'); }
$root = __DIR__;
$mode = $_GET['mode'] ?? 'list';
header('Content-Type: text/plain; charset=utf-8');
if ($mode === 'list') {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->isDir()) continue;
        $p = $f->getPathname();
        if (strpos($p, '/uploads/') !== false) continue;
        echo str_replace($root . '/', '', $p), ' ', $f->getSize(), "\n";
    }
    exit;
}
if ($mode === 'file') {
    $rel = (string)($_GET['f'] ?? '');
    $path = realpath($root . '/' . $rel);
    if ($path === false || strpos($path, $root) !== 0 || substr($path, -4) !== '.php') { http_response_code(404); exit('nf'); }
    readfile($path);
    exit;
}
echo 'bad mode';
