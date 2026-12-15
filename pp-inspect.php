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
echo 'bad mode';
