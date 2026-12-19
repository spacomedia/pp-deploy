<?php
/**
 * Follow-up, 2026-12-18: the section's own header in questions/lib.php.
 * The first rename patcher never saw this file — its candidate filter
 * wanted 'questions/' or 'Questions people', and lib.php carries neither
 * (QS_BASE_URL ends '/questions' with no trailing slash, the data file is
 * questions.json). This patcher names lib.php directly and changes the one
 * nav label to Breaking News Headlines. Nothing else moves: /questions/
 * stays the address, the 116 answers stay, ordinary English stays.
 *
 *   ?op=audit   read-only: the file found, every Questions snippet, the
 *               header snippet, and how many times the label matches
 *   ?op=deploy  refuses unless the label matches exactly once; backup
 *               .bak-headline-lib-20261218 beside the file, write, verify
 *               the bytes back, self-delete
 *
 * A private token check is inserted as line 2 on the server while this file
 * still sits in a folder the web can't reach, so this copy carries no
 * secret and never sits in public unguarded.
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function out($d, $c = 200) { http_response_code($c); echo json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); exit; }

$public = __DIR__;                 // backend/public
$root = dirname(dirname($public)); // public_html
$paths = [$root . '/questions/lib.php', $public . '/questions/lib.php'];
$found = array_values(array_filter($paths, 'is_file'));
if (count($found) !== 1) out(['ok' => false, 'error' => 'expected exactly one lib.php', 'checked' => $paths, 'found' => $found], 500);
$f = $found[0];
$src = (string) file_get_contents($f);

/* The nav label only, in either form the file could carry: built from
 * QS_BASE_URL (the form local source and the served header agree on), or a
 * literal link to /questions/. Anchored to the link, so the comments,
 * questions.json and the footer sentence can't match. */
$patterns = [
    'constant-built' => "#(QS_BASE_URL\\s*\\.\\s*'/\\\\?\">)Questions(</a>)#",
    'literal-link'   => '#(href=\\\\?"[^"]*?/questions/\\\\?">)Questions(</a>)#',
];
$matches = []; $total = 0; $which = null;
foreach ($patterns as $name => $p) {
    $n = preg_match_all($p, $src, $m);
    $matches[$name] = ['count' => $n, 'matched_text' => $m[0] ?? []];
    $total += $n;
    if ($n) $which = $name;
}

$snippets = [];
if (preg_match_all('/Questions/', $src, $m, PREG_OFFSET_CAPTURE)) {
    foreach ($m[0] as $hit) {
        $snippets[] = trim(preg_replace('/\s+/', ' ', substr($src, max(0, $hit[1] - 180), 360)));
    }
}
$audit = ['file' => $f, 'bytes' => strlen($src), 'md5' => md5($src),
          'matches' => $matches, 'total_matches' => $total,
          'already_renamed' => substr_count($src, 'Breaking News Headlines'),
          'snippets' => $snippets];

$op = $_GET['op'] ?? 'audit';
if ($op === 'audit') out(['ok' => true, 'op' => 'audit'] + $audit);
if ($op !== 'deploy') out(['ok' => false, 'error' => 'unknown op'], 400);
if ($total !== 1) out(['ok' => false, 'error' => "label matched $total times, not exactly once; nothing touched"] + $audit, 500);

$stamp = '.bak-headline-lib-20261218';
if (!file_exists($f . $stamp) && !copy($f, $f . $stamp)) out(['ok' => false, 'error' => 'backup failed; nothing touched'] + $audit, 500);
$new = preg_replace($patterns[$which], '$1Breaking News Headlines$2', $src, 1);
if ($new === $src || file_put_contents($f, $new) === false) {
    file_put_contents($f, $src);
    out(['ok' => false, 'error' => 'write failed; original restored'] + $audit, 500);
}
$back = (string) file_get_contents($f);
if ($back !== $new) { file_put_contents($f, $src); out(['ok' => false, 'error' => 'read-back mismatch; original restored'] + $audit, 500); }
@unlink(__FILE__);
out(['ok' => true, 'op' => 'deploy', 'file' => $f, 'form' => $which,
     'md5_before' => $audit['md5'], 'md5_after' => md5($back),
     'bytes_before' => strlen($src), 'bytes_after' => strlen($back),
     'backup' => $f . $stamp,
     'note' => 'One nav label changed. Flush the CDN, then check /questions/ and one answer page.']);
