<?php
// Breaking News Headlines address move: /questions/ -> /breaking-news-headlines/
// Profilo's order, Dec 19, 2026. Token check is injected on the server while
// staged in private storage; this file carries no secret.
// op=audit (read-only) / op=deploy (once). Deploy refuses any layout it does
// not recognise, backs up every file it edits, rolls back on any failure,
// and deletes itself on success.
header('Content-Type: application/json');
function out($a){ echo json_encode($a, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES); exit; }
$op = $_GET['op'] ?? '';
if (!in_array($op, ['audit','deploy'], true)) { http_response_code(404); exit('Not found'); }

$public  = __DIR__;                 // backend/public
$backend = dirname($public);        // backend
$root    = dirname($backend);       // public_html
$oldDir  = $root . '/questions';
$newDir  = $root . '/breaking-news-headlines';
$pubOld  = $public . '/questions';
$pubNew  = $public . '/breaking-news-headlines';
$BAK = '.bak-addressmove-20261219';

// Files whose section links must follow the move. Replacements are anchored:
// the full section URL and the quoted path '/questions/' only, so article
// slugs containing the word questions can never match.
function candidates($public,$backend,$root){
    $files = [];
    foreach ([$public.'/index.html', $public.'/robots.txt', $root.'/robots.txt'] as $f)
        if (is_file($f)) $files[] = $f;
    foreach (glob($public.'/assets/pp-*.js') ?: [] as $f) $files[] = $f;
    foreach ([$root.'/events', $backend.'/routes', $backend.'/app/Http'] as $d) {
        if (!is_dir($d)) continue;
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) if ($f->isFile() && preg_match('/\.(php|html)$/', $f->getFilename())) $files[] = $f->getPathname();
    }
    return array_values(array_unique($files));
}
function link_hits($s){
    return substr_count($s,'https://profilopolitics.com/questions/')
         + substr_count($s,"'/questions/'") + substr_count($s,'"/questions/"')
         + substr_count($s,"'/questions/#") + substr_count($s,'"/questions/#');
}
function fix_links($s){
    $s = str_replace('https://profilopolitics.com/questions/', 'https://profilopolitics.com/breaking-news-headlines/', $s);
    $s = str_replace(["'/questions/'",'"/questions/"',"'/questions/#",'"/questions/#'],
                     ["'/breaking-news-headlines/'",'"/breaking-news-headlines/"',"'/breaking-news-headlines/#",'"/breaking-news-headlines/#'], $s);
    return $s;
}
function bump_versions($html, $scripts){
    foreach ($scripts as $name) {
        $html = preg_replace_callback('/(' . preg_quote($name,'/') . '\?v=)(\d+)/',
            fn($m) => $m[1] . ((int)$m[2] + 1), $html, 1);
    }
    return $html;
}

$audit = [
  'public' => $public,
  'root_questions_is_dir' => is_dir($oldDir),
  'root_new_exists' => file_exists($newDir),
  'public_questions' => is_link($pubOld) ? ['symlink' => readlink($pubOld)]
                        : (is_dir($pubOld) ? 'real_dir' : (file_exists($pubOld) ? 'file' : 'absent')),
  'public_new_exists' => file_exists($pubNew),
  'public_htaccess_questions_lines' => is_file($public.'/.htaccess')
      ? array_values(array_filter(explode("\n", file_get_contents($public.'/.htaccess')), fn($l)=>stripos($l,'questions')!==false)) : null,
  'section_htaccess' => is_file($oldDir.'/.htaccess') ? file_get_contents($oldDir.'/.htaccess') : null,
  'qs_base_url' => is_file($oldDir.'/lib.php') && preg_match("/define\('QS_BASE_URL'[^;]+;/", file_get_contents($oldDir.'/lib.php'), $m) ? $m[0] : null,
  'answers' => is_file($oldDir.'/data/questions.json') ? count(json_decode(file_get_contents($oldDir.'/data/questions.json'), true) ?: []) : null,
  'answers_md5' => is_file($oldDir.'/data/questions.json') ? md5_file($oldDir.'/data/questions.json') : null,
  'headlines_md5' => is_file($oldDir.'/data/headlines.json') ? md5_file($oldDir.'/data/headlines.json') : null,
  'headlines_count' => is_file($oldDir.'/data/headlines.json') ? count(json_decode(file_get_contents($oldDir.'/data/headlines.json'), true) ?: []) : null,
  'controller_path_line' => null,
  'link_files' => [],
];
$ctl = $backend . '/app/Http/Controllers/Api/HeadlineController.php';
if (is_file($ctl) && preg_match('/.*headlines\.json.*/', file_get_contents($ctl), $m)) $audit['controller_path_line'] = trim($m[0]);
foreach (candidates($public,$backend,$root) as $f) {
    $n = link_hits(file_get_contents($f));
    if ($n) $audit['link_files'][$f] = $n;
}
if ($op === 'audit') out(['ok'=>true,'audit'=>$audit]);

// ---- deploy ----
$fail = fn($msg) => out(['ok'=>false,'error'=>$msg,'audit'=>$audit]);
if (!$audit['root_questions_is_dir']) $fail('public_html/questions is not a directory');
if ($audit['root_new_exists'] || $audit['public_new_exists']) $fail('breaking-news-headlines already exists');
if ($audit['answers'] !== 116) $fail('answer count is not 116');
if (!is_array($audit['public_questions']) && $audit['public_questions'] !== 'absent')
    $fail('public/questions layout not recognised: ' . json_encode($audit['public_questions']));
if ($audit['public_questions'] === 'absent' && !$audit['public_htaccess_questions_lines'])
    $fail('no symlink and no .htaccess rule explains /questions/ — stop and look');

$done = []; $backups = [];
$rollback = function($msg) use (&$backups,$oldDir,$newDir,$pubOld,$pubNew,$audit){
    foreach ($backups as $f=>$b) if (is_file($b)) copy($b,$f);
    if (is_link($pubNew)) unlink($pubNew);
    if (is_dir($pubOld) && is_file($pubOld.'/.htaccess') && strpos(file_get_contents($pubOld.'/.htaccess'),'breaking-news-headlines')!==false) { unlink($pubOld.'/.htaccess'); @rmdir($pubOld); }
    if (is_dir($newDir) && !is_dir($oldDir)) rename($newDir,$oldDir);
    if (is_array($audit['public_questions']) && !file_exists($pubOld)) symlink($audit['public_questions']['symlink'], $pubOld);
    out(['ok'=>false,'error'=>$msg,'rolled_back'=>true]);
};
$edit = function($f, $fn) use (&$backups,$BAK,$rollback){
    $orig = file_get_contents($f); $new = $fn($orig);
    if ($new === $orig) return false;
    if (!copy($f, $f.$BAK)) $rollback("backup failed: $f");
    $backups[$f] = $f.$BAK;
    if (file_put_contents($f,$new,LOCK_EX) === false || file_get_contents($f) !== $new) $rollback("write failed: $f");
    return true;
};

// 1. Move the section itself. Content, data and .htaccess ride along untouched.
if (!rename($oldDir,$newDir)) $fail('rename of the section directory failed');
$done[] = 'directory moved';

// 2. The one constant that drives canonicals, og:url, answer links and sitemap.
if (!$edit($newDir.'/lib.php', fn($s)=>str_replace(
      "define('QS_BASE_URL', 'https://profilopolitics.com/questions')",
      "define('QS_BASE_URL', 'https://profilopolitics.com/breaking-news-headlines')", $s)))
    $rollback('QS_BASE_URL not found in the expected form');
$done[] = 'QS_BASE_URL updated';

// 3. Headline admin data path.
if (is_file($ctl)) {
    $edit($ctl, fn($s)=>str_replace("'/questions/data/headlines.json'", "'/breaking-news-headlines/data/headlines.json'", $s));
    $done[] = 'HeadlineController data path updated';
}

// 4. Public routing + permanent redirect for every old address.
//    Anchors (#h-...) never reach the server; the browser carries them
//    across a 301, and the anchor ids are unchanged on the new page.
if (is_link($pubOld)) {
    $target = readlink($pubOld);
    unlink($pubOld);
    $newTarget = str_replace('questions','breaking-news-headlines',$target);
    if (!symlink($newTarget,$pubNew)) $rollback('new symlink failed');
    $done[] = "symlink $newTarget";
} elseif ($audit['public_htaccess_questions_lines']) {
    $edit($public.'/.htaccess', fn($s)=>str_replace('questions','breaking-news-headlines',$s));
    $done[] = 'public .htaccess rule updated (read it back in the live test)';
}
if (!mkdir($pubOld,0755)) $rollback('could not create the redirect directory');
$redir = "RedirectMatch 301 ^/questions/?$ https://profilopolitics.com/breaking-news-headlines/\n"
       . "RedirectMatch 301 ^/questions/(.+)$ https://profilopolitics.com/breaking-news-headlines/$1\n";
if (file_put_contents($pubOld.'/.htaccess',$redir) === false) $rollback('redirect .htaccess write failed');
$done[] = '301 redirect in place';

// 5. Every link we control, then bump the changed scripts' ?v= in index.html.
$changedScripts = [];
foreach (array_keys($audit['link_files']) as $f) {
    if ($edit($f,'fix_links') && preg_match('/(pp-[a-z-]+\.js)$/',$f,$m)) $changedScripts[] = $m[1];
}
if ($changedScripts && is_file($public.'/index.html'))
    $edit($public.'/index.html', fn($s)=>bump_versions($s,$changedScripts));
$done[] = 'links updated: ' . implode(', ', array_keys($audit['link_files']));

$verify = [
  'answers_md5_same' => md5_file($newDir.'/data/questions.json') === $audit['answers_md5'],
  'headlines_md5_same' => md5_file($newDir.'/data/headlines.json') === $audit['headlines_md5'],
  'qs_base_url_now' => preg_match("/define\('QS_BASE_URL'[^;]+;/", file_get_contents($newDir.'/lib.php'), $m) ? $m[0] : null,
  'redirect_file' => file_get_contents($pubOld.'/.htaccess'),
  'backups' => array_values($backups),
];
if (!$verify['answers_md5_same'] || !$verify['headlines_md5_same']) $rollback('data changed during the move');
$result = ['ok'=>true,'done'=>$done,'verify'=>$verify,'audit'=>$audit];
@unlink(__FILE__);
out($result);
