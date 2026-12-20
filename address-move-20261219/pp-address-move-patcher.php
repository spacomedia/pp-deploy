<?php
// Breaking News Headlines address move: /questions/ -> /breaking-news-headlines/
// Profilo's order, Dec 19, 2026. Token check is injected on the server while
// staged in private storage; this file carries no secret.
// op=audit (read-only) / op=deploy (once).
//
// REVISED after the first live audit (Dec 19, 2026). That audit proved the
// section is a real directory at public_html/questions, with NO
// backend/public/questions symlink and no questions lines in
// backend/public/.htaccess, and the old patcher correctly refused. The
// routing question therefore lives one level up: public_html/.htaccess, and
// whether public_html itself is the document root. This version audits that
// file whole, works out which of its rules could swallow either prefix, and
// refuses to deploy unless it can prove that BOTH /questions/ (which must
// keep reaching the redirect directory) and /breaking-news-headlines/ stay
// out of the app. Deploy backs up every file it edits, rolls back on any
// failure, and deletes itself on success.
header('Content-Type: application/json');
function out($a){ echo json_encode($a, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES); exit; }
$op = $_GET['op'] ?? '';
if (!in_array($op, ['audit','deploy'], true)) { http_response_code(404); exit('Not found'); }

$public  = __DIR__;                 // backend/public, where this file is staged
$backend = dirname($public);        // backend
$root    = dirname($backend);      // public_html
$oldDir  = $root . '/questions';                // section now, redirect after
$newDir  = $root . '/breaking-news-headlines';
$pubOld  = $public . '/questions';
$pubNew  = $public . '/breaking-news-headlines';
$rootHtPath = $root . '/.htaccess';
$BAK = '.bak-addressmove-20261219';
$REDIR_MARKER = '# pp-address-move-20261219 redirect directory';

// The one condition that keeps both prefixes out of any swallowing root rule.
// Both names stay in it on purpose: replacing "questions" with the new name
// in an existing exemption would hand /questions/ to the app, and the 301
// directory would never be reached.
$EXCL = 'RewriteCond %{REQUEST_URI} !^/(questions|breaking-news-headlines)(/|$)';
$REDIR = $REDIR_MARKER . "\n"
       . "RewriteEngine On\n"
       . "RewriteRule ^(.*)$ https://profilopolitics.com/breaking-news-headlines/$1 [R=301,L]\n";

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

// ---- root routing analysis -------------------------------------------------
// Test paths are per-directory paths (no leading slash), because that's what
// a RewriteRule in public_html/.htaccess actually matches against.
function test_paths(){
    $out = [];
    foreach (['questions', 'breaking-news-headlines'] as $p)
        foreach (['/', '/sitemap.xml', '/sample-slug', '/data/headlines.json', '/uploads/sample.jpg', '/api.php'] as $s)
            $out[] = $p . $s;
    return $out;
}
function pattern_matches($pattern, $paths){
    $p = trim($pattern, "\"'");
    $re = '#' . str_replace('#', '\\#', $p) . '#';
    $hit = [];
    foreach ($paths as $t) {
        $r = @preg_match($re, $t);
        if ($r === false) return null;      // not a pattern we can reason about
        if ($r) $hit[] = $t;
    }
    return $hit;
}
function analyze_root($ht, $docrootReal, $rootReal, $sectionHt, $EXCL){
    $a = ['classification' => null, 'document_root_is_public_html' => false,
          'root_htaccess_present' => $ht !== null, 'rules' => [],
          'swallowing_rules' => [], 'blockers' => [], 'notes' => [],
          'planned_change' => null, 'proposed_root_htaccess' => null];
    if ($docrootReal && $rootReal && $docrootReal === $rootReal) {
        $a['document_root_is_public_html'] = true;
    } else {
        $a['blockers'][] = 'DOCUMENT_ROOT is not public_html (' . var_export($docrootReal, true)
            . ' vs ' . var_export($rootReal, true) . '), so server-level aliasing we cannot see '
            . 'may be what serves /questions/ — refusing rather than guessing';
    }
    // The section's own .htaccess rides along with the directory. A RewriteBase
    // naming the old prefix is a known, fixable form; anything else naming
    // questions is a human decision.
    if ($sectionHt !== null && strpos($sectionHt, 'questions') !== false) {
        $stripped = preg_replace('/^\s*RewriteBase\s+\/questions\/?\s*$/mi', '', $sectionHt);
        if (strpos($stripped, 'questions') !== false)
            $a['blockers'][] = 'section .htaccess names questions outside a RewriteBase line';
        else $a['notes'][] = 'section .htaccess has a RewriteBase for /questions/; deploy will point it at the new prefix';
    }
    if ($ht === null) {
        $a['classification'] = $a['blockers'] ? 'unrecognised' : 'docroot_root_no_root_htaccess';
        $a['planned_change'] = 'none: with public_html as document root and no root rules, both real directories are served as themselves';
        return $a;
    }
    $safe = ['options','directoryindex','adddefaultcharset','addhandler','addtype','removetype',
        'php_value','php_flag','header','expiresactive','expiresbytype','expiresdefault','fileetag',
        'setenvif','setenv','require','allow','deny','order','satisfy','errordocument',
        'limitrequestbody','serversignature','indexoptions','defaulttype','addoutputfilterbytype',
        'addoutputfilter','setoutputfilter','browsermatch','traceenable','authtype','authname',
        'authuserfile','authgroupfile','allowoverride','setenvifnocase','requestheader',
        'cacheenable','cachedisable','cacheheader','cacheignoreheaders','cacheignorequerystring'];
    $lines = explode("\n", $ht);
    $pending = []; $rules = []; $engineOn = false;
    foreach ($lines as $i => $raw) {
        $t = trim(rtrim($raw, "\r"));
        if ($t === '' || $t[0] === '#') continue;
        // Caching and header wrappers are common on Hostinger and don't route
        // anything; their contents still go through the same checks below.
        if (preg_match('/^<\/?(IfModule|FilesMatch|Files)\b/i', $t)) continue;
        if ($t[0] === '<') { $a['blockers'][] = 'line ' . ($i+1) . ': container we do not model: ' . $t; continue; }
        if (!preg_match('/^(\S+)\s*(.*)$/', $t, $m)) { $a['blockers'][] = 'line ' . ($i+1) . ' unparseable'; continue; }
        $d = strtolower($m[1]); $rest = trim($m[2]);
        if ($d === 'rewritecond') { $pending[] = ['line' => $i+1, 'text' => $t]; continue; }
        if ($d === 'rewriterule') {
            $parts = preg_split('/\s+/', $rest);
            if (count($parts) < 2) { $a['blockers'][] = 'line ' . ($i+1) . ': RewriteRule without pattern and substitution'; $pending = []; continue; }
            $rules[] = ['line' => $i+1, 'index' => $i, 'text' => $t, 'pattern' => $parts[0],
                        'substitution' => $parts[1], 'flags' => $parts[2] ?? '', 'conditions' => $pending];
            $pending = []; continue;
        }
        if ($pending) { $a['blockers'][] = 'RewriteCond lines before line ' . ($i+1) . ' are not attached to a rule'; $pending = []; }
        if ($d === 'rewriteengine') {
            if (strtolower($rest) === 'on') $engineOn = true;
            else $a['blockers'][] = 'line ' . ($i+1) . ': RewriteEngine is not On';
            continue;
        }
        if ($d === 'rewritebase') {
            if ($rest !== '/' && $rest !== '') $a['blockers'][] = 'line ' . ($i+1) . ': RewriteBase ' . $rest . ' is not the site root';
            continue;
        }
        if (in_array($d, ['redirect','redirectpermanent','redirecttemp','redirectmatch'], true)) {
            $parts = preg_split('/\s+/', $rest);
            if (isset($parts[0]) && preg_match('/^(\d{3}|permanent|temp|seeother|gone)$/i', $parts[0])) array_shift($parts);
            $from = $parts[0] ?? '';
            $urls = ['/questions/','/questions/sample-slug','/breaking-news-headlines/','/breaking-news-headlines/sample-slug'];
            if ($d === 'redirectmatch') {
                $hit = pattern_matches($from, $urls);
                if ($hit === null) $a['blockers'][] = 'line ' . ($i+1) . ': RedirectMatch pattern we cannot evaluate';
                elseif ($hit) $a['blockers'][] = 'line ' . ($i+1) . ': root RedirectMatch already claims ' . implode(', ', $hit);
            } else {
                foreach (['/questions','/breaking-news-headlines'] as $base)
                    if ($from === '/' || strpos($base . '/', $from) === 0 || strpos($from, $base) === 0)
                        $a['blockers'][] = 'line ' . ($i+1) . ': root Redirect ' . $from . ' overlaps ' . $base;
            }
            continue;
        }
        if (in_array($d, $safe, true)) continue;
        $a['blockers'][] = 'line ' . ($i+1) . ': directive we do not model (' . $m[1] . ') — a human should read it before this deploy runs';
    }
    if ($pending) $a['blockers'][] = 'trailing RewriteCond lines with no rule';
    if ($rules && !$engineOn) $a['blockers'][] = 'root RewriteRules exist but RewriteEngine On was never seen';

    foreach ($rules as $r) {
        $hit = pattern_matches($r['pattern'], test_paths());
        $flags = array_map('strtoupper', explode(',', trim($r['flags'], '[]')));
        $r['matches_section_paths'] = $hit;
        if ($hit === null) {
            $r['verdict'] = 'blocker';
            $a['blockers'][] = 'line ' . $r['line'] . ': pattern we cannot evaluate: ' . $r['pattern'];
        } elseif (!$hit) {
            $r['verdict'] = 'cannot reach either prefix';
        } elseif ($r['substitution'] === '-' && !array_intersect($flags, ['F','G'])
                  && !array_filter($flags, fn($f) => $f !== '' && $f[0] === 'R')) {
            $r['verdict'] = 'pass-through, left alone';
        } elseif ($r['substitution'] === '-') {
            $r['verdict'] = 'blocker';
            $a['blockers'][] = 'line ' . $r['line'] . ': rule blocks or redirects section paths in place (' . $r['text'] . '); the new prefix may need the same treatment, so this is a human call';
        } elseif (preg_match('#^https?://#', $r['substitution'])
                  && (strpos($r['substitution'], '$1') !== false || strpos($r['substitution'], 'REQUEST_URI') !== false)
                  && $r['conditions']
                  && !array_filter($r['conditions'], fn($c) => !preg_match('/HTTPS|HTTP_HOST|SERVER_PORT|REQUEST_SCHEME|Forwarded-Proto/i', $c['text']))) {
            $r['verdict'] = 'host/scheme canonical redirect that preserves the path, left alone';
        } else {
            // Anything else that can match a section path gets the exemption.
            // Adding one AND condition is safe whatever the existing conditions
            // say, which is why we do not have to model !-d/!-f or allowlists.
            $r['verdict'] = 'swallowing: deploy adds the both-prefix exemption to this rule';
            foreach ($r['conditions'] as $c)
                if (preg_match('/\[[^\]]*\bOR\b[^\]]*\]/i', $c['text'])) {
                    $r['verdict'] = 'blocker';
                    $a['blockers'][] = 'line ' . $r['line'] . ': swallowing rule has an [OR] condition, so an added AND condition would not mean what it looks like';
                }
            if ($r['verdict'] !== 'blocker') $a['swallowing_rules'][] = $r;
        }
        unset($r['index']);
        $a['rules'][] = $r;
    }
    if ($a['blockers']) { $a['classification'] = 'unrecognised'; return $a; }
    if (!$a['swallowing_rules']) {
        $a['classification'] = 'docroot_root_no_swallowing_rule';
        $a['planned_change'] = 'none: no root rule can reach either prefix';
        return $a;
    }
    $toBackend = array_filter($a['swallowing_rules'], fn($r) => strpos($r['substitution'], 'backend/public') !== false);
    $a['classification'] = $toBackend ? 'docroot_root_catchall_to_backend' : 'docroot_root_other_swallowing_rules';
    // Build the proposed file now, in the audit, so a human reads the exact
    // bytes before anyone runs deploy. Insertions go immediately above each
    // swallowing rule, which makes the exemption its last condition.
    $insertBefore = [];
    foreach ($a['swallowing_rules'] as $r) {
        $already = array_filter($r['conditions'], fn($c) => preg_replace('/\s+/', ' ', $c['text']) === $EXCL);
        if (!$already) $insertBefore[$r['line'] - 1] = true;
    }
    if (!$insertBefore) {
        $a['planned_change'] = 'none: every swallowing rule already carries the both-prefix exemption';
        return $a;
    }
    $new = [];
    foreach ($lines as $i => $raw) {
        if (isset($insertBefore[$i])) $new[] = $EXCL;
        $new[] = $raw;
    }
    $a['proposed_root_htaccess'] = implode("\n", $new);
    $a['planned_change'] = 'insert "' . $EXCL . '" above root rule line(s) '
        . implode(', ', array_map(fn($i) => $i + 1, array_keys($insertBefore)))
        . '; nothing is replaced, because /questions/ must keep reaching the redirect directory';
    return $a;
}

// ---- audit -----------------------------------------------------------------
$docroot = $_SERVER['DOCUMENT_ROOT'] ?? null;
$rootHt = is_file($rootHtPath) ? file_get_contents($rootHtPath) : null;
$sectionHt = is_file($oldDir.'/.htaccess') ? file_get_contents($oldDir.'/.htaccess') : null;
$routing = analyze_root($rootHt, $docroot ? realpath($docroot) : null, realpath($root), $sectionHt, $EXCL);

$rootEntries = ['directories' => [], 'files' => []];
foreach (scandir($root) ?: [] as $e) {
    if ($e === '.' || $e === '..') continue;
    $rootEntries[is_dir($root.'/'.$e) ? 'directories' : 'files'][] = $e;
}
$rootIndex = [];
foreach (['index.php','index.html'] as $n) {
    $f = $root.'/'.$n;
    if (!is_file($f)) { $rootIndex[$n] = null; continue; }
    $keep = [];
    foreach (explode("\n", file_get_contents($f)) as $l)
        if (preg_match('/backend|questions|require|include|Location/i', $l) && count($keep) < 20)
            $keep[] = substr(trim($l), 0, 200);
    $rootIndex[$n] = ['size' => filesize($f), 'routing_lines' => $keep];
}
$sectionCode = [];
foreach (glob($oldDir.'/*.php') ?: [] as $f) {
    $n = link_hits(file_get_contents($f));
    if ($n) $sectionCode[basename($f)] = $n;
}
$audit = [
  'server' => [
      'document_root' => $docroot,
      'document_root_realpath' => $docroot ? realpath($docroot) : null,
      'script_filename' => $_SERVER['SCRIPT_FILENAME'] ?? null,
      'script_name' => $_SERVER['SCRIPT_NAME'] ?? null,
      // Path only. The query string carries the token and never goes in a report.
      'request_uri_path' => parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH),
      'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? null,
      'http_host' => $_SERVER['HTTP_HOST'] ?? null,
  ],
  'paths' => ['public' => $public, 'backend' => $backend, 'root' => $root,
              'root_realpath' => realpath($root)],
  'root_htaccess' => $rootHt,          // whole, on purpose
  'root_htaccess_md5' => $rootHt !== null ? md5($rootHt) : null,
  'backend_htaccess' => is_file($backend.'/.htaccess') ? file_get_contents($backend.'/.htaccess') : null,
  'public_htaccess' => is_file($public.'/.htaccess') ? file_get_contents($public.'/.htaccess') : null,
  'root_entries' => $rootEntries,
  'root_index' => $rootIndex,
  'routing' => $routing,
  'root_questions_is_dir' => is_dir($oldDir),
  'root_new_exists' => file_exists($newDir),
  'public_questions' => is_link($pubOld) ? ['symlink' => readlink($pubOld)]
                        : (is_dir($pubOld) ? 'real_dir' : (file_exists($pubOld) ? 'file' : 'absent')),
  'public_new_exists' => file_exists($pubNew),
  'section_htaccess' => $sectionHt,
  'section_code_hardcoded_links' => $sectionCode,
  'qs_base_url' => is_file($oldDir.'/lib.php') && preg_match("/define\('QS_BASE_URL'[^;]+;/", file_get_contents($oldDir.'/lib.php'), $m) ? $m[0] : null,
  'answers' => is_file($oldDir.'/data/questions.json') ? count(json_decode(file_get_contents($oldDir.'/data/questions.json'), true) ?: []) : null,
  'answers_md5' => is_file($oldDir.'/data/questions.json') ? md5_file($oldDir.'/data/questions.json') : null,
  'headlines_md5' => is_file($oldDir.'/data/headlines.json') ? md5_file($oldDir.'/data/headlines.json') : null,
  'headlines_count' => is_file($oldDir.'/data/headlines.json') ? count(json_decode(file_get_contents($oldDir.'/data/headlines.json'), true) ?: []) : null,
  // Upload URLs already stored in the data keep the old address and ride the
  // 301. The data files themselves are never rewritten by this move.
  'data_old_url_mentions' => [
      'questions.json' => is_file($oldDir.'/data/questions.json') ? substr_count(file_get_contents($oldDir.'/data/questions.json'), '/questions/') : null,
      'headlines.json' => is_file($oldDir.'/data/headlines.json') ? substr_count(file_get_contents($oldDir.'/data/headlines.json'), '/questions/') : null,
  ],
  'controller_path_line' => null,
  'link_files' => [],
];
$ctl = $backend . '/app/Http/Controllers/Api/HeadlineController.php';
if (is_file($ctl) && preg_match('/.*headlines\.json.*/', file_get_contents($ctl), $m)) $audit['controller_path_line'] = trim($m[0]);
foreach (candidates($public,$backend,$root) as $f) {
    $n = link_hits(file_get_contents($f));
    if ($n) $audit['link_files'][$f] = $n;
}
$pre = $routing['blockers'];
if (!$audit['root_questions_is_dir']) $pre[] = 'public_html/questions is not a directory';
if ($audit['root_new_exists'] || $audit['public_new_exists']) $pre[] = 'breaking-news-headlines already exists';
if ($audit['answers'] !== 116) $pre[] = 'answer count is not 116';
if ($audit['public_questions'] !== 'absent')
    $pre[] = 'backend/public/questions is no longer absent (' . json_encode($audit['public_questions']) . '), so the layout has changed since the Dec 19 audit';
if (strpos((string)$audit['qs_base_url'], "'https://profilopolitics.com/questions'") === false) $pre[] = 'QS_BASE_URL is not in the expected form';
if (strpos((string)$audit['controller_path_line'], '/questions/data/headlines.json') === false) $pre[] = 'HeadlineController data path is not in the expected form';
if ($sectionCode) $pre[] = 'section PHP hard-codes section links outside QS_BASE_URL: ' . json_encode($sectionCode);
$audit['preflight_blockers'] = $pre;
$audit['deploy_allowed'] = !$pre;
if ($op === 'audit') out(['ok'=>true,'audit'=>$audit]);

// ---- deploy ----------------------------------------------------------------
if ($pre) out(['ok'=>false,'error'=>'preflight refused this layout','blockers'=>$pre,'audit'=>$audit]);

$done = []; $backups = [];
$rollback = function($msg) use (&$backups,$oldDir,$newDir,$REDIR_MARKER){
    // The redirect directory now sits where the section has to go back to, so
    // it comes out first, and only if it's provably ours.
    if (is_dir($oldDir) && is_file($oldDir.'/.htaccess')
        && strpos(file_get_contents($oldDir.'/.htaccess'), $REDIR_MARKER) === 0
        && count(array_diff(scandir($oldDir), ['.','..','.htaccess'])) === 0) {
        unlink($oldDir.'/.htaccess'); @rmdir($oldDir);
    }
    foreach ($backups as $f=>$b) if (is_file($b)) copy($b,$f);
    if (is_dir($newDir) && !file_exists($oldDir)) rename($newDir,$oldDir);
    out(['ok'=>false,'error'=>$msg,'rolled_back'=>true,
         'state'=>['questions_exists'=>file_exists($oldDir),'new_exists'=>file_exists($newDir)]]);
};
$edit = function($f, $fn) use (&$backups,$BAK,$rollback){
    $orig = file_get_contents($f); $new = $fn($orig);
    if ($new === $orig) return false;
    // Back up once per file. index.html gets edited twice (links, then ?v=),
    // and a second backup would overwrite the true original.
    if (!isset($backups[$f])) {
        if (!copy($f, $f.$BAK)) $rollback("backup failed: $f");
        $backups[$f] = $f.$BAK;
    }
    if (file_put_contents($f,$new,LOCK_EX) === false || file_get_contents($f) !== $new) $rollback("write failed: $f");
    return true;
};

// 1. Root routing first, while the section is still where readers expect it.
//    The exemption names both prefixes, so this step can't strand either one.
if ($routing['proposed_root_htaccess'] !== null) {
    $proposed = $routing['proposed_root_htaccess'];
    if (md5_file($rootHtPath) !== $audit['root_htaccess_md5']) $rollback('root .htaccess changed under us');
    $edit($rootHtPath, fn($s) => $proposed);
    $done[] = 'root .htaccess: ' . $routing['planned_change'];
} else {
    $done[] = 'root .htaccess unchanged (' . $routing['classification'] . ')';
}

// 2. Move the section itself. Content, data, uploads and its own .htaccess
//    ride along untouched.
if (!rename($oldDir,$newDir)) $rollback('rename of the section directory failed');
$done[] = 'directory moved to public_html/breaking-news-headlines';

// 3. The redirect, immediately, in a real directory at the old address.
//    RewriteRule rather than RedirectMatch: in a per-directory file the prefix
//    is already stripped, so ^(.*)$ is the sub-path itself. Anchors (#h-...)
//    never reach the server; the browser carries them across a 301, and the
//    anchor ids haven't changed.
if (!mkdir($oldDir,0755)) $rollback('could not create the redirect directory');
if (file_put_contents($oldDir.'/.htaccess',$REDIR) === false) $rollback('redirect .htaccess write failed');
$done[] = '301 redirect directory at public_html/questions';

// 4. The one constant that drives canonicals, og:url, answer links and sitemap.
if (!$edit($newDir.'/lib.php', fn($s)=>str_replace(
      "define('QS_BASE_URL', 'https://profilopolitics.com/questions')",
      "define('QS_BASE_URL', 'https://profilopolitics.com/breaking-news-headlines')", $s)))
    $rollback('QS_BASE_URL not found in the expected form');
$done[] = 'QS_BASE_URL updated';
if ($sectionHt !== null && preg_match('/^\s*RewriteBase\s+\/questions\/?\s*$/mi', $sectionHt)) {
    $edit($newDir.'/.htaccess', fn($s)=>preg_replace('/^(\s*RewriteBase\s+)\/questions(\/?)\s*$/mi', '$1/breaking-news-headlines$2', $s));
    $done[] = 'section RewriteBase updated';
}

// 5. Headline admin data path.
if (!$edit($ctl, fn($s)=>str_replace("'/questions/data/headlines.json'", "'/breaking-news-headlines/data/headlines.json'", $s)))
    $rollback('HeadlineController data path not found in the expected form');
$done[] = 'HeadlineController data path updated';

// 6. Every link we control, then bump the changed scripts' ?v= in index.html.
$changedScripts = [];
foreach (array_keys($audit['link_files']) as $f) {
    if ($edit($f,'fix_links') && preg_match('/(pp-[a-z-]+\.js)$/',$f,$m)) $changedScripts[] = $m[1];
}
if ($changedScripts && is_file($public.'/index.html'))
    $edit($public.'/index.html', fn($s)=>bump_versions($s,$changedScripts));
$done[] = 'links updated: ' . implode(', ', array_keys($audit['link_files']));

$linksLeft = [];
foreach (array_keys($audit['link_files']) as $f) {
    $n = link_hits(file_get_contents($f));
    if ($n) $linksLeft[$f] = $n;
}
$verify = [
  'answers_md5_same' => md5_file($newDir.'/data/questions.json') === $audit['answers_md5'],
  'headlines_md5_same' => md5_file($newDir.'/data/headlines.json') === $audit['headlines_md5'],
  'qs_base_url_now' => preg_match("/define\('QS_BASE_URL'[^;]+;/", file_get_contents($newDir.'/lib.php'), $m) ? $m[0] : null,
  'controller_now' => preg_match('/.*headlines\.json.*/', file_get_contents($ctl), $m) ? trim($m[0]) : null,
  'redirect_file' => file_get_contents($oldDir.'/.htaccess'),
  'root_htaccess_now' => is_file($rootHtPath) ? file_get_contents($rootHtPath) : null,
  'link_hits_remaining' => $linksLeft,
  'backups' => array_values($backups),
];
if (!$verify['answers_md5_same'] || !$verify['headlines_md5_same']) $rollback('data changed during the move');
if ($verify['redirect_file'] !== $REDIR) $rollback('redirect file is not what we wrote');
if ($linksLeft) $rollback('section links remain in: ' . implode(', ', array_keys($linksLeft)));
$result = ['ok'=>true,'done'=>$done,'verify'=>$verify,'audit'=>$audit];
@unlink(__FILE__);
out($result);
