<?php
/***** Profilo Community — server library *****
 * PHP/MySQL port of the Profilo Member News Apps Script server (Code.gs).
 * Behaviour is ported, not redesigned: same actions, same payload fields,
 * same response shapes, same error strings, same business rules
 * (PORT_SPEC.md is the contract; Code.gs is the source of truth).
 *
 * Members choose their news (marks) and earn credit by sharing.
 * Rules (set by Profilo, 2026-10-27; credit scope changed 2026-11-14):
 *  - New member starts with 3 free days of credit.
 *  - Share to 1 platform = +1 day. Share to ALL 6 platforms in a day = 1 WEEK
 *    (7 days total that day).
 *  - Credit is earned by the share itself; views do not matter.
 *  - One share sends ALL the member's news at once.
 *  - Credit bank is capped at 7 days.
 *  - NEWS IS FREE (2026-11-14): the news never charges and never locks —
 *    the news is what sends readers to the blog, and the blog is where
 *    the money is made. The old pay-or-share news lock is retired.
 *  - Credit keys Party and Event Centers ONLY (2026-11-14):
 *    1 credit per function on the first use of that function in a day
 *    (pp_fn_enter). Paid members never spend. All charging starts
 *    2026-11-30 (PP_FREE_UNTIL); before then everything runs as before.
 */

/* ---------------- Constants (Code.gs header, verbatim values) ------------- */
define('PP_TZ', 'America/Toronto');
define('PP_BLOG_API', 'https://profilopolitics.com/backend/public/api/articles?per_page=100');
define('PP_SITE', 'https://profilopolitics.com');
define('PP_STARTER_DAYS', 3);
define('PP_CREDIT_CAP', 7);
define('PP_FREE_UNTIL', '2026-11-30'); /* until this date nothing charges; from it, Party / Event Centers charge 1 credit per function per day News is free forever (owner, 2026-11-14) */
define('PP_ALL_PLATFORMS_TOTAL', 7);
define('PP_PLATFORMS', ['X', 'Facebook', 'WhatsApp', 'Telegram', 'Email', 'Copy link']);
define('PP_EV_W', ['open' => 1, 'contact' => 2, 'interested' => 3]); /* event interaction weights */
define('PP_CT_MIN_PHOTOS', 10);

/* Event Centers fixed vocabularies — copied verbatim from Code.gs. */
define('PP_CT_TYPES', ['Event hall','Conference center','Church hall','Hotel hall','Community hall',
  'Party house','Private house / villa','Mansion','Penthouse / apartment','Loft','Rooftop',
  'Garden / backyard','Farm / barn','Pool house','Converted garage','Warehouse',
  'Large grounds / field','Tent','Other']);
define('PP_CT_HOUSE_TYPES', ['Party house','Private house / villa','Mansion','Penthouse / apartment']);
define('PP_CT_OUTDOOR_TYPES', ['Garden / backyard','Large grounds / field','Rooftop','Farm / barn','Tent']);
define('PP_CT_HAS', ['Indoor hall','Outdoor space','Stage','Dance floor','Getting-ready rooms','Parking',
  'Air conditioning','Heating','Kitchen','Bar area','Restrooms','Sound system','Microphones',
  'Projector / screens','Lighting','Generator backup','Security / CCTV','Wi-Fi','Wheelchair accessible']);
define('PP_CT_PROVIDES', ['DJ','Lighting','Chairs','Tables','Sound system','Setup & decoration',
  'Cleaning after','Event staff','MC','In-house catering','Photography space','Security staff']);
define('PP_CT_ALLOW', ['Alcohol','Outside food / catering','Your own DJ','Early setup','Children',
  'Smoking area','Overnight stay']);
define('PP_CT_DONT', ['Smoking inside','Alcohol','Fireworks','Events past midnight',
  'Loud music after a set hour — neighbours']);
define('PP_CT_SUITS', ['Wedding','Birthday','Church programme','Conference','Concert','Party',
  'Photo / film shoot','Sports','Funeral / memorial','School event','Other']);
define('PP_CT_AREAS', ['Inside','Outside & entrance','Stage','Set up for an event','Kitchen',
  'Restrooms','Parking','Other']);

date_default_timezone_set(PP_TZ);

/* ---------------- Config / DB / small infrastructure --------------------- */

function pp_config() {
  static $cfg = null;
  static $loaded = false;
  if (!$loaded) {
    $loaded = true;
    $path = __DIR__ . '/config.php'; /* created at deploy time from config.sample.php */
    if (is_file($path)) {
      $c = require $path;
      if (is_array($c)) $cfg = $c;
    }
  }
  return $cfg;
}

function pp_db() {
  static $pdo = null;
  if ($pdo instanceof PDO) return $pdo;
  $cfg = pp_config();
  if (!$cfg || empty($cfg['db'])) {
    throw new RuntimeException('Profilo Community is not configured (config.php missing).');
  }
  $db = $cfg['db'];
  $dsn = !empty($db['dsn']) ? $db['dsn']
    : 'mysql:host=' . ($db['host'] ?? 'localhost') . ';dbname=' . ($db['name'] ?? '') . ';charset=utf8mb4';
  $pdo = new PDO($dsn, $db['user'] ?? null, $db['pass'] ?? null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
  ]);
  return $pdo;
}

/* Run a prepared statement and return it. ALL SQL in this file goes through
   here or an equivalent prepare() — no string-built values, ever. */
function pp_q($sql, $params = []) {
  $st = pp_db()->prepare($sql);
  $st->execute($params);
  return $st;
}

/* File cache — the port of CacheService. Same keys, same TTLs; only
   successful/non-empty results are ever put (callers enforce that). */
function pp_cache_dir() {
  $cfg = pp_config();
  $dir = ($cfg && !empty($cfg['cache_dir'])) ? $cfg['cache_dir'] : (__DIR__ . '/cache');
  if (!is_dir($dir)) @mkdir($dir, 0775, true);
  return $dir;
}
function pp_cache_get($key) {
  $f = pp_cache_dir() . '/' . md5($key) . '.json';
  if (!is_file($f)) return null;
  $raw = @file_get_contents($f);
  if ($raw === false) return null;
  $env = json_decode($raw, true);
  if (!is_array($env) || !isset($env['exp']) || $env['exp'] < time()) return null;
  return $env['val'] ?? null;
}
function pp_cache_put($key, $val, $ttlSeconds) {
  $f = pp_cache_dir() . '/' . md5($key) . '.json';
  @file_put_contents($f, json_encode(['exp' => time() + $ttlSeconds, 'val' => $val]), LOCK_EX);
}

/* Minimal HTTP GET (cURL when present, streams otherwise). Returns
   [httpCode, bodyString]. Never throws — mirrors UrlFetchApp with
   muteHttpExceptions for the blog API, and the geocoder's fail-soft path. */
function pp_http_get($url, $headers = [], $timeout = 15) {
  if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_FOLLOWLOCATION => true,
      CURLOPT_MAXREDIRS => 5,
      CURLOPT_TIMEOUT => $timeout,
      CURLOPT_HTTPHEADER => $headers,
    ]);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return [$code, $body === false ? '' : $body];
  }
  $ctx = stream_context_create(['http' => [
    'method' => 'GET',
    'header' => implode("\r\n", $headers),
    'timeout' => $timeout,
    'ignore_errors' => true,
  ]]);
  $body = @file_get_contents($url, false, $ctx);
  $code = 0;
  if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $mm)) $code = (int) $mm[1];
  return [$code, $body === false ? '' : $body];
}

/* ---------------- JS-semantics helpers -----------------------------------
   The original is JavaScript; these keep its exact coercions. */

/* String(p.x || '') — falsy values become ''. */
function pp_s($v) {
  if ($v === null || $v === false || $v === '' || $v === 0 || $v === 0.0) return '';
  if (is_bool($v)) return $v ? 'true' : '';
  if (is_array($v) || is_object($v)) return '';
  return (string) $v;
}
/* JS slice(0, n) on strings — character-based (mb) like JS UTF-16 counting. */
function pp_slice($s, $n) {
  $s = (string) $s;
  if (function_exists('mb_substr')) return mb_substr($s, 0, $n, 'UTF-8');
  return substr($s, 0, $n);
}
function pp_trim_slice($v, $n) { return pp_slice(trim(pp_s($v)), $n); }
/* Number(v || 0), with NaN folded to 0. */
function pp_n0($v) {
  if ($v === null || $v === false || $v === '' ) return 0;
  return is_numeric($v) ? $v + 0 : 0;
}
/* Numbers leave the API as JSON numbers, formatted the way JSON.stringify
   formats them (120, not 120.0). */
function pp_num($v) {
  if ($v === null || $v === '') return null;
  $n = is_numeric($v) ? $v + 0 : null;
  if ($n === null) return null;
  if (is_float($n) && floor($n) === $n && abs($n) < 1e15) return (int) $n;
  return $n;
}
/* JSON parse with the original's fallback (ctParseJson_ / try-parse pattern). */
function pp_parse_json($s, $fallback) {
  if ($s === null || $s === '') return $fallback;
  $v = json_decode((string) $s, true);
  return ($v === null) ? $fallback : $v;
}
/* JSON-encode an assoc that must stay an object even when empty ({} not []). */
function pp_obj($a) {
  if (is_array($a) && count($a) === 0) return new stdClass();
  return $a;
}
/* JS `a < b ? -1 : 1` string comparison (byte order, never 0). */
function pp_lt1($a, $b) { return strcmp((string) $a, (string) $b) < 0 ? -1 : 1; }

/* ---------------- Toronto date helpers ------------------------------------ */
function pp_today() { return date('Y-m-d'); }
function pp_now() { return date('Y-m-d H:i'); }
function pp_now_ms() { return (int) round(microtime(true) * 1000); }
/* A stored DATE comes back 'yyyy-MM-dd'; empty stays ''. */
function pp_dstr($v) {
  if ($v === null || $v === '') return '';
  return substr((string) $v, 0, 10);
}
function pp_date_or_null($s) { return ($s === '' || $s === null) ? null : $s; }

/* ---------------- Settings ------------------------------------------------ */
function pp_settings() {
  $out = ['managerPin' => '', 'payLink' => ''];
  try {
    $rows = pp_q('SELECT `key`, `value` FROM settings')->fetchAll();
    foreach ($rows as $r) { if ($r['key'] !== '') $out[$r['key']] = (string) ($r['value'] ?? ''); }
  } catch (Throwable $e) { /* table not installed yet — defaults stand */ }
  return $out;
}
function pp_set_setting($key, $value) {
  $st = pp_q('UPDATE settings SET `value` = ? WHERE `key` = ?', [(string) $value, $key]);
  if ($st->rowCount() === 0) {
    pp_q('INSERT INTO settings (`key`, `value`) VALUES (?, ?)', [$key, (string) $value]);
  }
}
/* The manager PIN: config.php wins when set there (the port's hardening —
   spec §4.6), otherwise the settings-table value, exactly like the original. */
function pp_manager_pin() {
  $cfg = pp_config();
  if ($cfg && isset($cfg['manager_pin']) && (string) $cfg['manager_pin'] !== '') {
    return (string) $cfg['manager_pin'];
  }
  $s = pp_settings();
  return (string) ($s['managerPin'] ?? '');
}

/* ---------------- Credit log ---------------------------------------------- */
function pp_log($email, $delta, $reason, $balance) {
  pp_q('INSERT INTO credit_log (ts, email, delta, reason, balance) VALUES (?, ?, ?, ?, ?)',
    [pp_now(), (string) $email, (int) $delta, (string) $reason, (int) $balance]);
}

/* ---------------- Members ---------------------------------------------------
   Split-write discipline (spec §2.1): pp_save_member writes name..active
   ONLY. event_taste_json and postal_code have their own single-column
   writers so a stale in-memory member can never clobber them. */

function pp_member_from_row($r) {
  if (!$r) return null;
  return [
    'email' => (string) $r['email'],
    'name' => (string) ($r['name'] ?? ''),
    'pin' => (string) ($r['pin'] ?? ''),
    'joined' => pp_dstr($r['joined'] ?? null),
    'credit_days' => pp_n0($r['credit_days'] ?? 0),
    'paid_until' => pp_dstr($r['paid_until'] ?? null),
    'marks_json' => (($r['marks_json'] ?? '') === '' || ($r['marks_json'] ?? null) === null) ? '{}' : (string) $r['marks_json'],
    'learned_json' => (($r['learned_json'] ?? '') === '' || ($r['learned_json'] ?? null) === null) ? '{}' : (string) $r['learned_json'],
    'last_spend' => pp_dstr($r['last_spend'] ?? null),
    'share_date' => pp_dstr($r['share_date'] ?? null),
    'share_platforms' => (string) ($r['share_platforms'] ?? ''),
    'share_grant_today' => pp_n0($r['share_grant_today'] ?? 0),
    'active' => (($r['active'] ?? '') === '' || ($r['active'] ?? null) === null) ? 'yes' : (string) $r['active'],
    'event_taste_json' => (string) ($r['event_taste_json'] ?? ''),
    'postal_code' => (string) ($r['postal_code'] ?? ''),
    'id_verified' => pp_n0($r['id_verified'] ?? 0),
    'phone' => (string) ($r['phone'] ?? ''),
    'reg_ip' => (string) ($r['reg_ip'] ?? ''),
    'last_ip' => (string) ($r['last_ip'] ?? ''),
    'device_id' => (string) ($r['device_id'] ?? ''),
  ];
}

function pp_find_member($email) {
  $email = strtolower(trim((string) ($email ?? '')));
  if ($email === '') return null;
  $row = pp_q('SELECT * FROM members WHERE email = ?', [$email])->fetch();
  return pp_member_from_row($row ?: null);
}

function pp_save_member($m) {
  pp_q('UPDATE members SET name = ?, pin = ?, joined = ?, credit_days = ?, paid_until = ?, '
     . 'marks_json = ?, learned_json = ?, last_spend = ?, share_date = ?, share_platforms = ?, '
     . 'share_grant_today = ?, active = ? WHERE email = ?',
    [$m['name'], $m['pin'], pp_date_or_null($m['joined']), $m['credit_days'],
     pp_date_or_null($m['paid_until']), $m['marks_json'], $m['learned_json'],
     pp_date_or_null($m['last_spend']), pp_date_or_null($m['share_date']),
     $m['share_platforms'], $m['share_grant_today'], $m['active'], $m['email']]);
}

/* Event taste lives in its own column — written separately so the main
   member save never clobbers it. */
function pp_save_event_taste($m) {
  pp_q('UPDATE members SET event_taste_json = ? WHERE email = ?', [$m['event_taste_json'] ?? '', $m['email']]);
}

/* Postal code lives in its own column — same separate-write pattern. */
function pp_save_postal($m) {
  pp_q('UPDATE members SET postal_code = ? WHERE email = ?', [$m['postal_code'] ?? '', $m['email']]);
}

function pp_is_paid($m) { return $m['paid_until'] !== '' && $m['paid_until'] >= pp_today(); }
function pp_free_now() { return pp_today() < PP_FREE_UNTIL; }
/* NEWS IS FREE (owner's ruling, 2026-11-14): the news never charges and
   never locks, so the feed mode is always 'full' and the old pay-or-share
   lock can never fire again. Credit lives on Party and Event
   Centers only — see pp_fn_enter() below. */
function pp_mode($m) { return 'full'; }
function pp_is_locked($m) { return false; }

function pp_spend_daily(&$m) {
  /* Kept for its callers (join / login / PIN reset): it used to take the
     daily news credit. News is free now, so it only stamps the day —
     no credit ever leaves a member here again. */
  $m['last_spend'] = pp_today();
}

/* ---------------- Per-function daily credit (owner, 2026-11-14) ---------
   Party and Event Centers each cost 1 credit on the FIRST use
   of that function in a Toronto day — using all three in one day costs
   3. News never costs anything and never comes through here. Nothing is
   charged before PP_FREE_UNTIL (2026-11-30): until then every function
   opens exactly as it did. Paid members are never charged. A member
   with no credit is refused, and the client shows the share-or-pay gate
   for that function. Use is recorded per member + function + day in
   member_fn_use, created lazily like member_doors. */
function pp_fn_tables() {
  static $done = false;
  if ($done) return;
  $done = true;
  pp_q("CREATE TABLE IF NOT EXISTS member_fn_use (
    email VARCHAR(190) NOT NULL,
    fn    VARCHAR(20)  NOT NULL,
    day   VARCHAR(10)  NOT NULL,
    PRIMARY KEY (email, fn, day)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}
function pp_fn_used_today($m) {
  pp_fn_tables();
  $out = ['party' => false, 'centers' => false];
  $rows = pp_q('SELECT fn FROM member_fn_use WHERE email = ? AND day = ?',
    [$m['email'], pp_today()])->fetchAll();
  foreach ($rows as $r) { if (isset($out[$r['fn']])) $out[$r['fn']] = true; }
  return $out;
}
function pp_fn_record($m, $fn) {
  pp_fn_tables();
  pp_q('INSERT IGNORE INTO member_fn_use (email, fn, day) VALUES (?, ?, ?)',
    [$m['email'], $fn, pp_today()]);
}
/* Enter one gated function. Returns ['allowed' => bool, 'charged' => bool].
   On a charge the member row is saved inside, before the use is recorded,
   so a crash can never record a use that was not paid for. */
function pp_fn_enter(&$m, $fn) {
  if (!in_array($fn, ['party', 'centers'], true)) return ['allowed' => true, 'charged' => false];
  if (pp_free_now()) return ['allowed' => true, 'charged' => false];
  if (pp_is_paid($m)) { pp_fn_record($m, $fn); return ['allowed' => true, 'charged' => false]; }
  $used = pp_fn_used_today($m);
  if (!empty($used[$fn])) return ['allowed' => true, 'charged' => false];
  if (pp_n0($m['credit_days']) > 0) {
    $m['credit_days'] = pp_n0($m['credit_days']) - 1;
    pp_log($m['email'], -1, 'daily use: ' . $fn, $m['credit_days']);
    pp_save_member($m);
    pp_fn_record($m, $fn);
    return ['allowed' => true, 'charged' => true];
  }
  return ['allowed' => false, 'charged' => false];
}

/* auth_ — exact semantics: no account / inactive / PIN claim on first login
   (an empty stored PIN is claimed by the first valid 4-digit PIN offered) /
   wrong PIN. No sessions: every call carries email + pin. */
function pp_auth($email, $pin) {
  $m = pp_find_member($email);
  if (!$m) return ['err' => 'No account with that email. Join first.'];
  if ($m['active'] !== 'yes') return ['err' => 'This account is not active.'];
  $pin = trim(pp_s($pin));
  if ($m['pin'] === '') {
    if (!preg_match('/^\d{4}$/', $pin)) return ['err' => 'First time here: choose a 4-digit PIN to claim your account.'];
    $m['pin'] = $pin;
    pp_save_member($m);
    return ['m' => $m];
  }
  if ($m['pin'] !== $pin) return ['err' => 'Wrong PIN.'];
  return ['m' => $m];
}

/* ---------------- SHARE-TO-OPEN gate (owner's design, 2026-12-21) -------
   After the member's first 7 free days, the app opens for the day only
   after one share of the trending news of the moment (any platform).
   The owner's own account and the Apple review demo account are never
   gated, so review and testing always get in. */
function pp_share_gate_exempt($m) {
  $e = strtolower(trim((string) ($m['email'] ?? '')));
  return $e === 'spacomedia@gmail.com' || $e === 'spacomedia+applereview2026@gmail.com';
}
function pp_free_days_left($m) {
  /* Free days run from the join day: joined + 7 days, not counting today
     once it passes. Empty joined date = joined long ago = no free days. */
  $j = (string) ($m['joined'] ?? '');
  if ($j === '') return 0;
  $left = (strtotime(substr($j, 0, 10) . ' +7 days') - strtotime(pp_today())) / 86400;
  return $left > 0 ? (int) $left : 0;
}
function pp_share_gate_on() {
  /* SHARE-TO-OPEN master switch (owner's order, 2026-12-22): the gate
     stays OFF until the switch is turned on, so the app developer can
     test the app freely. The gate turns on when the file
     sharegate-on.flag exists one level above the web root; deleting
     that file turns the gate off again. */
  return file_exists(dirname(__DIR__) . '/sharegate-on.flag');
}
function pp_share_gate($m) {
  if (!pp_share_gate_on()) return false;
  if (pp_share_gate_exempt($m)) return false;
  if (pp_free_days_left($m) > 0) return false;
  if (($m['share_date'] ?? '') === pp_today()) return false;
  return true;
}
function pp_trending_list() {
  /* The trending stories of the moment — the site's own definition
     (owner's order, 2026-12-05): published in the last 24 hours,
     ranked by views. The gate offers the first; the member can pass
     to the next one. Falls back to the most-viewed overall. */
  $arts = pp_articles();
  $cut = time() - 86400;
  $pool = [];
  foreach ($arts as $a) { if (pp_art_ts($a) >= $cut) $pool[] = $a; }
  if (!count($pool)) $pool = $arts;
  usort($pool, function ($x, $y) { return pp_n0($y['views'] ?? 0) <=> pp_n0($x['views'] ?? 0); });
  $out = [];
  foreach (array_slice($pool, 0, 10) as $a) {
    $out[] = ['title' => (string) ($a['title'] ?? ''), 'url' => (string) ($a['url'] ?? '')];
  }
  return $out;
}
function pp_trending() {
  $list = pp_trending_list();
  return count($list) ? $list[0] : null;
}

function pp_state($m) {
  $marks = pp_parse_json($m['marks_json'] ?? '{}', []);
  if (!is_array($marks)) $marks = [];
  $plats = pp_parse_json($m['share_platforms'] ?? '', []);
  if (!is_array($plats)) $plats = [];
  if ($m['share_date'] !== pp_today()) $plats = [];
  $st = pp_settings();
  return [
    'email' => $m['email'],
    'name' => $m['name'],
    'credit' => pp_n0($m['credit_days']),
    'paid' => pp_is_paid($m),
    'paidUntil' => $m['paid_until'],
    'mode' => pp_mode($m),
    'locked' => pp_is_locked($m),
    'marks' => pp_obj($marks),
    'eventTaste' => pp_taste_out(pp_parse_ev_taste($m['event_taste_json'] ?? '')),
    'savedEvents' => pp_ev_saved_ids($m['email']), /* package 4: the member's durable event saves — every state response carries them, so any device the member signs in on gets them */
    'postalCode' => $m['postal_code'] ?? '',
    'doors' => pp_doors_for($m),
    'fnUsed' => pp_fn_used_today($m), /* per-function credit (2026-11-14): which gated functions were already entered today */
    'fnDay' => pp_today(), /* the Toronto day fnUsed belongs to, so the client never trusts a stale day */
    'verified' => !empty($m['id_verified']),
    'verifyStatus' => pp_verify_status($m),
    'verifyAttempts' => pp_verify_attempts($m),
    'sharedToday' => array_values($plats),
    'shareGate' => pp_share_gate($m), /* SHARE-TO-OPEN: true when this member must share today's trending news before the app opens */
    'freeDaysLeft' => pp_free_days_left($m), /* days left of the first-7-days free window (0 once it has passed) */
    'trend' => pp_trending(), /* the trending news of the moment — the one story the daily share carries */
    'trends' => pp_trending_list(), /* the trending list behind 'trend' — the gate's Next button walks it */
    'platforms' => PP_PLATFORMS,
    'freeUntil' => PP_FREE_UNTIL,
    'freeNow' => pp_free_now(),
  ];
}

/* ---------------- Blog articles (UrlFetchApp → cURL) ---------------------- */
function pp_fetch_articles($url) {
  list($code, $txt) = pp_http_get($url, [
    'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36',
    'Accept: application/json',
  ]);
  $arts = [];
  if ($code === 200) {
    $parsed = json_decode($txt, true);
    if (!is_array($parsed)) {
      return ['code' => $code, 'arts' => [], 'snippet' => 'PARSE: ' . json_last_error_msg() . ' || ' . pp_slice($txt, 150)];
    }
    $data = (isset($parsed['data']) && is_array($parsed['data'])) ? $parsed['data'] : [];
    foreach ($data as $a) {
      if (!is_array($a)) continue;
      $img = pp_s($a['featured_image'] ?? '');
      if ($img !== '' && $img[0] === '/') $img = PP_SITE . $img;
      $catName = '';
      if (isset($a['category']) && $a['category'] !== null && $a['category'] !== '') {
        /* category arrives as an OBJECT — read category.name */
        $catName = is_array($a['category']) ? pp_s($a['category']['name'] ?? '') : pp_s($a['category']);
      }
      $pubRaw = pp_s(($a['published_at'] ?? '') !== '' ? $a['published_at'] : ($a['created_at'] ?? ''));
      $pubTs = $pubRaw !== '' ? strtotime($pubRaw) : false;
      $arts[] = [
        'id' => $a['id'] ?? null,
        'title' => $a['title'] ?? '',
        'url' => PP_SITE . '/article/' . ($a['slug'] ?? '') . '?utm_source=memberapp',
        'cat' => $catName,
        'views' => pp_n0($a['views'] ?? 0),
        'img' => $img,
        'date' => pp_slice($pubRaw, 10),
        'ts' => $pubTs ? $pubTs : 0,
        'excerpt' => pp_slice(pp_s($a['excerpt'] ?? ''), 180),
        'vid' => !empty($a['video_url']) ? 1 : 0,
      ];
    }
  }
  return ['code' => $code, 'arts' => $arts, 'snippet' => pp_slice($txt, 200)];
}

function pp_articles() {
  $hit = pp_cache_get('pp_articles_v1');
  if (is_array($hit)) return $hit;
  $out = pp_fetch_articles(PP_BLOG_API)['arts'];
  if (!count($out)) $out = pp_fetch_articles(str_replace('per_page=100', 'per_page=25', PP_BLOG_API))['arts'];
  if (count($out)) pp_cache_put('pp_articles_v1', $out, 15); /* 15-second TTL (owner, 2026-11-16: blog news must reflect in the app within 20 seconds), non-empty only */
  if (count($out)) pp_push_on_refresh($out); /* phone push trigger (2026-11-20): fresh fetches only — a cache hit returns above and never reaches here; best-effort inside, can never break this response */
  return $out;
}

/* One page of the blog pool by number (feed pagination, 2026-11-07):
   the News feed used to stop at page 1 — pp_articles() above keeps its
   exact page-1 behaviour; this fetches page N with the same 15-second,
   non-empty-only cache rule, under its own per-page key. */
function pp_articles_page($n) {
  $n = (int) $n;
  if ($n < 1) $n = 1;
  $key = 'pp_articles_p' . $n;
  $hit = pp_cache_get($key);
  if (is_array($hit)) return $hit;
  $out = pp_fetch_articles(PP_BLOG_API . '&page=' . $n)['arts'];
  if (count($out)) pp_cache_put($key, $out, 15); /* 15-second TTL (owner, 2026-11-16), non-empty only */
  return $out;
}

/* Every category on the blog, whether or not the current pool holds a
   story in it (owner, 2026-11-23: the categories he asked for — Business
   & Markets, Sports — were created on the blog but never showed in the
   app, because the tab list was built from the pool alone and an empty
   category never entered it). The tab strip carries the full list; a
   category with no stories yet simply opens empty for now. */
function pp_blog_categories() {
  $hit = pp_cache_get('pp_blog_cats_v1');
  if (is_array($hit)) return $hit;
  list($code, $txt) = pp_http_get('https://profilopolitics.com/backend/public/api/categories', [
    'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36',
    'Accept: application/json',
  ]);
  $names = [];
  if ($code === 200) {
    $parsed = json_decode($txt, true);
    if (is_array($parsed) && isset($parsed['categories']) && is_array($parsed['categories'])) {
      foreach ($parsed['categories'] as $c) {
        if (is_array($c) && ($c['name'] ?? '') !== '') $names[] = pp_s($c['name']);
      }
    }
  }
  if (count($names)) pp_cache_put('pp_blog_cats_v1', $names, 60);
  return $names;
}

/* ---------------- Phone push (owner's ruling, 2026-11-16; built
   2026-11-20) ----------------------------------------------------
   A notification means a real PUSH on the member's phone when a
   story matching his ticks lands — lock-screen form, from our own
   app (design: app-store-ios/push/PUSH-BUILD14-DESIGN.md). The
   in-app record (the pushLog action) is the record of pushes
   actually sent, never a live count of feed matches.

   Pieces: member_push_tokens (one live token per member + platform,
   written by the shell through the pushToken action) and
   member_push_log (one row per APNs-accepted send), created lazily
   like the other member tables. pp_apns_send is the sender;
   pp_push_on_refresh is the trigger, hooked into pp_articles()
   above: when a fresh blog fetch sees article ids newer than the
   stored last-seen id (settings key 'pushLastSeenId'), the new
   stories are matched against members' door ticks
   (member_news_ticks) and learned pref weights (member_pref) and
   pushed. Volume guard v1: at most 1 push per member per 10
   minutes, at most 6 per member per day, one push per member per
   article; when several stories land together the biggest matching
   story wins. Known limit (per the design): sends are triggered by
   app-server activity — if no app is open anywhere, a send waits
   for the next feed poll. Push is BEST-EFFORT throughout: every
   failure is swallowed, so a push problem can never break the feed
   or any other response. */

define('PP_APNS_KEY_PATH', dirname(__DIR__) . '/pp-apns/AuthKey_K29NP9RF57.p8'); /* the APNs key lives OUTSIDE public_html (lib.php sits in the web root, so the key sits in a private folder in the site home dir) — never inside the web root, never in git */
define('PP_APNS_KEY_ID', 'K29NP9RF57');
define('PP_APNS_TEAM_ID', 'KRGZBUN982'); /* the host team the key belongs to */
define('PP_APNS_TOPIC', 'com.profilopolitics.community');

function pp_push_tables() {
  static $done = false;
  if ($done) return;
  $done = true;
  pp_q("CREATE TABLE IF NOT EXISTS member_push_tokens (
    member_email VARCHAR(190) NOT NULL,
    platform     VARCHAR(20)  NOT NULL DEFAULT 'ios',
    token        VARCHAR(255) NOT NULL DEFAULT '',
    updated_at   VARCHAR(19)  NOT NULL DEFAULT '',
    PRIMARY KEY (member_email, platform)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
  pp_q("CREATE TABLE IF NOT EXISTS member_push_log (
    id           BIGINT NOT NULL AUTO_INCREMENT,
    member_email VARCHAR(190) NOT NULL,
    article_id   BIGINT NOT NULL DEFAULT 0,
    title        VARCHAR(300) NOT NULL DEFAULT '',
    sent_at      VARCHAR(19)  NOT NULL DEFAULT '',
    PRIMARY KEY (id),
    KEY member_sent (member_email, sent_at)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
  /* Push kind (2026-11-21): 'breaking' or 'normal', so the daily
     caps can be counted per kind. Old rows keep ''. */
  $hasKind = pp_q("SHOW COLUMNS FROM member_push_log LIKE 'kind'")->fetch();
  if (!$hasKind) pp_q("ALTER TABLE member_push_log ADD COLUMN kind VARCHAR(10) NOT NULL DEFAULT ''");
}

/* base64url without padding — the JWS encoding. */
function pp_apns_b64url($bin) {
  return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
}

/* DER-encoded ECDSA signature (what openssl_sign returns for an EC
   key) to the raw R||S form JWS ES256 requires. Returns '' when the
   DER does not parse. */
function pp_apns_der_to_raw($der) {
  $len = strlen($der);
  if ($len < 8 || ord($der[0]) !== 0x30) return '';
  $off = 2;
  if (ord($der[1]) & 0x80) $off += ord($der[1]) & 0x7f; /* long-form length */
  $parts = [];
  for ($i = 0; $i < 2; $i++) {
    if ($off + 2 > $len || ord($der[$off]) !== 0x02) return '';
    $n = ord($der[$off + 1]);
    $off += 2;
    if ($off + $n > $len) return '';
    $v = substr($der, $off, $n);
    $off += $n;
    $v = ltrim($v, "\x00");
    if (strlen($v) > 32) return '';
    $parts[] = str_pad($v, 32, "\x00", STR_PAD_LEFT);
  }
  return $parts[0] . $parts[1];
}

/* The APNs provider token (ES256 JWT), cached ~40 minutes in a file
   beside the key (APNs allows reuse up to 60). Returns '' when the
   key is missing or unreadable — callers treat that as a failed
   send, never an error. */
function pp_apns_jwt() {
  $cacheFile = dirname(PP_APNS_KEY_PATH) . '/pp-apns-jwt.json';
  if (is_file($cacheFile)) {
    $env = json_decode((string) @file_get_contents($cacheFile), true);
    if (is_array($env) && !empty($env['jwt']) && (int) ($env['exp'] ?? 0) > time() + 60) {
      return (string) $env['jwt'];
    }
  }
  if (!is_file(PP_APNS_KEY_PATH)) return '';
  $pem = @file_get_contents(PP_APNS_KEY_PATH);
  if ($pem === false || $pem === '') return '';
  $key = openssl_pkey_get_private($pem);
  if ($key === false) return '';
  $head = pp_apns_b64url(json_encode(['alg' => 'ES256', 'kid' => PP_APNS_KEY_ID]));
  $claims = pp_apns_b64url(json_encode(['iss' => PP_APNS_TEAM_ID, 'iat' => time()]));
  $data = $head . '.' . $claims;
  $sig = '';
  if (!openssl_sign($data, $sig, $key, OPENSSL_ALGO_SHA256)) return '';
  $raw = pp_apns_der_to_raw($sig);
  if ($raw === '') return '';
  $jwt = $data . '.' . pp_apns_b64url($raw);
  @file_put_contents($cacheFile, json_encode(['exp' => time() + 2400, 'jwt' => $jwt]), LOCK_EX);
  return $jwt;
}

/* Send ONE push through APNs. Returns ['ok' => bool, 'status' => int,
   'reason' => string] — ok only when APNs accepted (HTTP 200). A
   token APNs says is gone (HTTP 410, or reason BadDeviceToken /
   Unregistered) is deleted from member_push_tokens here, so dead
   tokens clean themselves up. Never throws. */
function pp_apns_send($token, $title, $body, $article_id, $image_url = '') {
  $fail = ['ok' => false, 'status' => 0, 'reason' => ''];
  $token = trim(pp_s($token));
  if ($token === '') { $fail['reason'] = 'empty token'; return $fail; }
  if (!function_exists('curl_init')) { $fail['reason'] = 'no curl'; return $fail; }
  $jwt = pp_apns_jwt();
  if ($jwt === '') { $fail['reason'] = 'APNs key unavailable'; return $fail; }
  /* Headline-only form (owner's pick, 2026-11-20): callers pass the
     headline as title and '' as body; the story's photo rides as a
     top-level 'image' URL and 'mutable-content' lets the app's
     ProfiloPushExtension download it and show it as the small
     thumbnail at the right of the banner (Telegram-style). Builds
     without the extension simply show the headline. */
  $data = [
    'aps' => ['alert' => ['title' => (string) $title, 'body' => (string) $body], 'sound' => 'default', 'mutable-content' => 1],
    'article_id' => (int) $article_id,
  ];
  $img = trim(pp_s($image_url));
  if ($img !== '') $data['image'] = $img;
  $payload = json_encode($data);
  $ch = curl_init('https://api.push.apple.com/3/device/' . $token);
  curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_2_0,
    CURLOPT_HTTPHEADER => [
      'authorization: bearer ' . $jwt,
      'apns-topic: ' . PP_APNS_TOPIC,
      'apns-push-type: alert',
      'apns-priority: 10',
      'content-type: application/json',
    ],
  ]);
  $resp = curl_exec($ch);
  $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
  $cerr = (string) curl_error($ch);
  curl_close($ch);
  if ($resp === false) { $fail['reason'] = 'curl: ' . $cerr; return $fail; }
  $reason = '';
  if (is_string($resp) && $resp !== '') {
    $j = json_decode($resp, true);
    if (is_array($j) && isset($j['reason'])) $reason = (string) $j['reason'];
  }
  if ($status === 410 || $reason === 'BadDeviceToken' || $reason === 'Unregistered') {
    try {
      pp_push_tables();
      pp_q('DELETE FROM member_push_tokens WHERE token = ?', [$token]);
    } catch (Throwable $e) {}
  }
  return ['ok' => $status === 200, 'status' => $status, 'reason' => $reason];
}

/* Does this article match this member? The topic is the same one the
   preference questions use (pp_pref_topic_of): a match when the
   member ticked that topic at the News door, or his learned pref
   weight for it is > 0. A member who ticked 'biggest' matches the
   batch's biggest story (most views) whatever its topic — the same
   treatment the client's ME alerts give it (the day's top story). */
function pp_push_match($ticks, $weights, $topic, $isBiggest) {
  if ($topic !== '' && (!empty($ticks[$topic]) || pp_n0($weights[$topic] ?? 0) > 0)) return true;
  if ($isBiggest && !empty($ticks['biggest'])) return true;
  return false;
}

/* ---------------- Breaking or normal — the app decides
   (owner's rule, 2026-11-21): news is grouped into breaking and
   normal, and THE APP makes that decision itself, from the story.
   Breaking = something just happened, or something just new, or
   something really very important that people should see (his
   examples: a war starting; the FBI hack coming to light).
   Normal = talk, previews, look-backs and statements about
   situations already known (his test: Bessent giving his view of
   Iran's leadership is normal; the hack investigation is breaking).
   Judged on the headline, the story's face: hard events (death,
   force, signings, rulings, votes, filings, disasters) count even
   beside a speech verb; soft developments (a probe opening, new
   material surfacing) lose to a speech verb — a man TALKING about
   a report is talk. Push is the only consumer today. */
function pp_news_is_breaking($a) {
  $t = (string) ($a['title'] ?? '');
  if ($t === '') return false;
  if (preg_match('#\bremember\b|\bone year since\b|\ba year ago\b|\banniversary\b|\blook back\b#i', $t)) return false;
  $speech = (bool) preg_match('#\b(says|said|saying|warns|warned|warning|slams|slammed|blasts|blasted|mocks|mocked|taunts|claims|claimed|accuses|accusing|accused of|criticizes|criticised|praises|praised|calls|called|calls for|called for|urges|urged|demands|demanded|vows|vowed|pledges|pledged|promises|promised|threatens|threatened|predicts|predicted|predicting|expects|hints|suggests|suggested|doubles down|fires back|fired back|hits back|hit back|pushes back|defends|defended|explains|explained|tells|told|reacts|reacted|weighs in|weighed in|sounds off|rips|ripped|torches|torched|attacks|attacked|questions|questioned|questioning|challenges|challenged|draws a line|drew a line|pressing|presses|lobbying|touting|hailing|dismissing|will veto|will be|will speak|to speak at|plans to|plan to|considering|could\b|may\b|might\b|would\b)#i', $t);
  $hardPats = [
    '\b(killed|kills|killing|dead|dies|died|death toll|fatally)\b',
    '\b(shooting|shot dead|shot and|gunman|gunfire|stabbing|stabbed)\b',
    '\b(arrested|arrest|arrests|indicted|indictment|indicts|charged with|convicted|convicts|sentenced|sentencing|acquitted|pleads guilty|pleaded guilty|verdict|manhunt|fugitive|escaped|escape|surrendered|surrenders|captured|captures|detained|detains)\b',
    '\b(resigns|resigned|resignation|steps down|stepping down|ousted|removed from office)\b',
    '\b(signs|signed|signing)\b[^.]{0,60}\b(bill|law|executive order|order|deal|treaty|agreement|pardon|ban|end of)\b',
    '\b(proclaims|proclaimed|vetoes|vetoed|pardons|pardoned)\b',
    '\b(airstrike|airstrikes|bombed|bombing|invasion|invades|invaded|ceasefire|hostage|hostages|drone strike|troops enter|declares war|war begins|war starts)\b',
    '\bmissile\b[^.]{0,30}\b(lands|landed|hits|hit|strikes|struck|fired|launched|reaches|reached)\b',
    '\b(raid|raided|seized|seizes|bust|busts|busted)\b',
    '\b(rules|ruled|ruling|blocks|blocked|overturns|overturned|upholds|upheld|strikes down|struck down)\b[^.]{0,50}\b(court|judge|justice|justices|law|bill|ban|order|policy|rule|emails|plan|program)\b',
    '\b(judge|court|justices|supreme court)\b[^.]{0,40}\b(rules|ruled|orders|ordered|blocks|blocked|overturns|upholds|allows|rejects|moves|struck)\b',
    '\b(votes|voted|vote)\b[^.]{0,30}\b\d+\s*[-–]\s*\d+\b',
    '(?<![-\w])(confirms|confirmed|advances|advanced|passes|passed|approves|approved|rejects|rejected)\b[^.]{0,60}\b(vote|senate|house|nominee|bill|judge)\b',
    '\b(senate|house|congress|committee)\b[^.]{0,40}\b(confirms|passes|approves|rejects|votes)\b',
    '\b(explosion|explodes|earthquake|hurricane|tornado|wildfire|collapses|collapsed|crash|crashed|derail|outbreak|pandemic|mass shooting|terror attack|assassination|assassinated|nuclear test|nuclear strike|nuclear attack)\b',
    '\b(declares|declared)\b[^.]{0,40}\b(critical incident|emergency|disaster|state of emergency|martial law)\b',
    '\b(takes effect|took effect|goes into effect|now in effect|shuts down|shutdown begins|halts|halted)\b',
    '\bsanctioning\b',
    '\b(imposes|imposed|imposing|hits|hit|slaps|slapped)\b[^.]{0,30}\bsanctions\b',
    '\bsanctions\b[^.]{0,30}\b(on|against)\b',
    '\b(sue|sues|sued)\b',
    '\b(files|filed)\b[^.]{0,50}\b(suit|lawsuit|charges|charge|appeal|court)\b',
    '\b(takes|took)\b[^.]{0,40}\bto\b[^.]{0,30}\b(supreme court|court)\b',
    '\b(asks|petitions|appeals)\b[^.]{0,30}\bsupreme court\b',
    '\b(moves to drop|drops|dropped|withdraws|withdrew|withdrawn)\b[^.]{0,40}\b(lawsuit|suit|case|appeal|bid|charges)\b',
    '\b(restricts|restricted|bars|barred|bans|banned)\b',
    '\b(investigating|investigates|investigation|probe)\b[^.]{0,60}\b(hack|accounting|fraud|database|records|company|official|officer|secretary|governor|senator|mayor)\b',
    '\bhack\b|\bhacked\b|\bbreach\b',
    '\b(picks|picked|appoints|appointed|replaces|replaced|taps|tapped)\b',
    '\b(delays|delayed|postpones|postponed|cancels|cancelled)\b[^.]{0,40}\b(detonation|launch|vote|trial|hearing|release|deportation|strike|operation|opening|start|delivery of|sentencing|execution)\b',
    '\b(evacuat\w+)\b',
    '\b(disbands|disbanded|disbanding|dismantles|dismantled)\b',
    '\b(locked out|locks out|knocked offline|went down)\b',
    '\btook\b[^.]{0,30}\bdown\b',
    '\b(scraps|scrapped|scrapping|repeals|repealed)\b[^.]{0,50}\b(rule|rules|policy|regulation|regulations)\b',
    '\b(marked|marks|purges|purged|removes|removed)\b[^.]{0,40}\b(voters|voter rolls|ballots)\b',
  ];
  $hard = false;
  foreach ($hardPats as $re) { if (preg_match('#' . $re . '#i', $t)) { $hard = true; break; } }
  if ($hard) {
    /* A speech headline whose hard words sit in a before/after or
       since-<year> recap clause is talk about the past, not news. */
    if ($speech && preg_match('#\b(before|after|ignored|years ago|months ago|last year)\b|\bsince \d{4}\b#i', $t)) return false;
    return true;
  }
  $impPats = [
    '\bimpeach',
    '\bstate of emergency\b',
    '\bmartial law\b',
    '\bcivil war\b',
    '\bworld war\b',
  ];
  foreach ($impPats as $re) { if (preg_match('#' . $re . '#i', $t)) return true; }
  if (!$speech) {
    $softPats = [
    '\b(opens|opened|opening)\b[^.]{0,40}\b(investigation|probe|inquiry|case)\b',
    '\b(unveils|unveiled|introduces|introduced|rolls out|rolled out)\b[^.]{0,50}\b(plan|policy|rule|rules|program|bill|order|deal|system|platform)\b',
    '\b(announces|announced)\b[^.]{0,50}\b(new|plan|policy|program|deal|rule|rules|order|investigation|charges|indictment)\b',
    '\b(reveals|revealed|leaked)\b[^.]{0,50}\b(memo|documents|document|video|photos|evidence|files|files link)\b',
    '\b(records show|documents show|filings show|court filings)\b',
    '\b(released|releases)\b[^.]{0,40}\b(hostage|hostages|prisoner|prisoners|detainee|detainees)\b',
    '\b(plunge|plunges|plunged|soars|soared|surges|surged|spikes|spiked|tumbles|tumbled)\b[^.]{0,40}\b(shares|stocks|market|prices|price|value|oil|gold)\b',
    '\b(launches|launched)\b[^.]{0,40}\b(investigation|operation|strikes|strike|offensive|probe|manhunt)\b',
    ];
    foreach ($softPats as $re) { if (preg_match('#' . $re . '#i', $t)) return true; }
  }
  return false;
}

/* ---------------- More-push marks (owner's rule, 2026-11-21):
   the member's OWN extra-push topics, marked deliberately in his
   profile — never the sign-up ticks (those shape his feed only).
   Breaking news pushes to every member by default; a normal story
   pushes only to a member who marked its topic here. Stored apart
   from member_news_ticks so the two can never be confused. */
const PP_PUSH_TOPIC_KEYS = ['whitehouse', 'elections', 'immigration',
                            'courts', 'economy', 'states', 'amendment'];

function pp_push_topics_tables() {
  static $done = false;
  if ($done) return;
  $done = true;
  pp_q("CREATE TABLE IF NOT EXISTS member_push_topics (
    email   VARCHAR(190) NOT NULL,
    topics  TEXT NOT NULL,
    updated VARCHAR(16) NOT NULL DEFAULT '',
    PRIMARY KEY (email)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

/* Every known key as a boolean; no row yet = nothing marked. */
function pp_push_topics_for($m) {
  pp_push_topics_tables();
  $row = pp_q('SELECT topics FROM member_push_topics WHERE email = ?', [$m['email']])->fetch();
  $saved = $row ? pp_parse_json($row['topics'] ?? '', []) : [];
  if (!is_array($saved)) $saved = [];
  $out = [];
  foreach (PP_PUSH_TOPIC_KEYS as $k) $out[$k] = !empty($saved[$k]);
  return $out;
}

function pp_push_topics_set($m, $topics) {
  pp_push_topics_tables();
  $clean = [];
  foreach (PP_PUSH_TOPIC_KEYS as $k) $clean[$k] = !empty($topics[$k]);
  pp_q("INSERT INTO member_push_topics (email, topics, updated) VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE topics = VALUES(topics), updated = VALUES(updated)",
    [$m['email'], json_encode($clean), pp_now()]);
  return $clean;
}

/* The trigger. pp_articles() calls this ONLY on a fresh fetch (a
   cache hit never reaches it), with the fresh page-1 pool in API
   order (newest first). The very first run only plants the last-seen
   id — the whole current pool is history, and nobody gets blasted
   with old stories. Best-effort: the whole body sits in a try/catch
   so no push failure can ever break the response it rode in on. */
function pp_push_on_refresh($arts) {
  try {
    if (!is_array($arts) || !count($arts)) return;
    $maxId = 0;
    foreach ($arts as $a) { $id = (int) ($a['id'] ?? 0); if ($id > $maxId) $maxId = $id; }
    if ($maxId <= 0) return;
    $st = pp_settings();
    $lastSeen = (int) ($st['pushLastSeenId'] ?? 0);
    if ($lastSeen <= 0) { pp_set_setting('pushLastSeenId', (string) $maxId); return; }
    if ($maxId <= $lastSeen) return;
    /* Advance FIRST: a crash mid-batch must never re-send the batch
       on the next poll. A push missed in a crash is simply missed —
       the volume guards below make a duplicate the worse failure. */
    pp_set_setting('pushLastSeenId', (string) $maxId);
    $new = [];
    foreach ($arts as $a) { if ((int) ($a['id'] ?? 0) > $lastSeen) $new[] = $a; }
    usort($new, function ($x, $y) { return (int) ($y['id'] ?? 0) <=> (int) ($x['id'] ?? 0); }); /* newest first */
    $batch = array_slice($new, 0, 3); /* cap the batch per refresh */
    if (!count($batch)) return;
    /* The app's own decision (owner's rule, 2026-11-21): every
       story in the batch is breaking or normal before any member
       is considered. */
    $brk = [];
    foreach ($batch as $a) $brk[(int) ($a['id'] ?? 0)] = pp_news_is_breaking($a);
    pp_push_tables();
    $toks = pp_q('SELECT member_email, platform, token FROM member_push_tokens WHERE token <> ?', [''])->fetchAll();
    if (!count($toks)) return;
    $now = time();
    $todayStart = pp_today() . ' 00:00:00';
    foreach ($toks as $tk) {
      $email = (string) $tk['member_email'];
      /* Volume guards, read from the log of accepted sends. */
      $last = pp_q('SELECT sent_at FROM member_push_log WHERE member_email = ? ORDER BY id DESC LIMIT 1', [$email])->fetch();
      if ($last && strtotime((string) $last['sent_at']) > $now - 600) continue; /* at most 1 per 10 minutes */
      $dayRows = pp_q('SELECT kind, COUNT(*) AS c FROM member_push_log WHERE member_email = ? AND sent_at >= ? GROUP BY kind', [$email, $todayStart])->fetchAll();
      $sentBreaking = 0; $sentNormal = 0;
      foreach ($dayRows as $dr) { if (($dr['kind'] ?? '') === 'breaking') $sentBreaking = (int) $dr['c']; else $sentNormal += (int) $dr['c']; }
      if ($sentBreaking >= 10 && $sentNormal >= 6) continue; /* both daily caps full: breaking at most 10/day, normal at most 6/day */
      $mm = pp_find_member($email);
      if (!$mm || ($mm['active'] ?? '') !== 'yes') continue;
      /* Push inputs (owner's rule, 2026-11-21): breaking goes to
         every member; normal goes only on the member's own profile
         marks. Sign-up ticks and learned weights no longer push. */
      $marks = pp_push_topics_for($mm);
      /* The member's best story in this batch: a breaking story
         always beats a normal one; within a kind the biggest
         (most views) wins, a tie goes to the newest. */
      $best = null; $bestBreaking = false;
      foreach ($batch as $a) {
        $isBrk = !empty($brk[(int) ($a['id'] ?? 0)]);
        if ($isBrk) { if ($sentBreaking >= 10) continue; }
        else {
          $topic = pp_pref_topic_of($a);
          if ($topic === '' || empty($marks[$topic])) continue;
          if ($sentNormal >= 6) continue;
        }
        if ($best === null
          || ($isBrk && !$bestBreaking)
          || ($isBrk === $bestBreaking && pp_n0($a['views'] ?? 0) > pp_n0($best['views'] ?? 0))
          || ($isBrk === $bestBreaking && pp_n0($a['views'] ?? 0) === pp_n0($best['views'] ?? 0) && (int) ($a['id'] ?? 0) > (int) ($best['id'] ?? 0))) {
          $best = $a; $bestBreaking = $isBrk;
        }
      }
      if ($best === null) continue;
      $bestKind = $bestBreaking ? 'breaking' : 'normal';
      /* One push per member per article, ever. */
      $dupe = pp_q('SELECT id FROM member_push_log WHERE member_email = ? AND article_id = ? LIMIT 1', [$email, (int) $best['id']])->fetch();
      if ($dupe) continue;
      $headline = (string) ($best['title'] ?? '');
      /* All Football form (owner's pick, 2026-11-20): the bold title
         line is the app name; the body gives the reader the story's
         INFORMATION — the headline, then the article's deck (its
         summary line) under it — so the reader can tell from the
         notification itself whether to open it. Regular-size
         letters, never the old multi-line excerpt slab. The story's
         photo rides as the small thumbnail at the right.
         $best['img'] is the article's featured_image already
         absolutised by pp_fetch_articles. */
      $imgUrl = trim((string) ($best['img'] ?? ''));
      $deck = trim((string) ($best['excerpt'] ?? ''));
      $bodyTxt = ($deck !== '' && $deck !== $headline) ? $headline . "\n" . $deck : $headline;
      /* Never more than 3 lines of body (owner's cap, 2026-11-20):
         ~120 characters wraps to 3 lines on a phone. The headline
         keeps its room first; the deck takes what is left, cut at a
         word boundary. */
      if (strlen($bodyTxt) > 120) {
        $cut = substr($bodyTxt, 0, 120);
        $sp = strrpos($cut, ' ');
        if ($sp !== false && $sp > 60) $cut = substr($cut, 0, $sp);
        $bodyTxt = rtrim($cut, " \t\n.,;:");
      }
      $r = pp_apns_send($tk['token'], 'ProfiloPolitics', $bodyTxt, (int) $best['id'], $imgUrl);
      if (!empty($r['ok'])) {
        pp_q('INSERT INTO member_push_log (member_email, article_id, title, sent_at, kind) VALUES (?, ?, ?, ?, ?)',
          [$email, (int) $best['id'], pp_slice($headline, 300), date('Y-m-d H:i:s'), $bestKind]);
      }
    }
  } catch (Throwable $e) {
    /* Push is best-effort — never break the feed. */
  }
}

/* pushToken (authed): the shell registers its APNs token after the
   member grants permission. A fresh registration replaces the old
   token for that member + platform. */
function pp_push_token_set($m, $p) {
  $token = trim(pp_s($p['token'] ?? ''));
  if ($token === '') return ['ok' => false, 'msg' => 'No token sent.'];
  $platform = pp_slice(strtolower(trim(pp_s($p['platform'] ?? 'ios'))), 20);
  if ($platform === '') $platform = 'ios';
  pp_push_tables();
  pp_q("INSERT INTO member_push_tokens (member_email, platform, token, updated_at) VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE token = VALUES(token), updated_at = VALUES(updated_at)",
    [$m['email'], $platform, pp_slice($token, 255), date('Y-m-d H:i:s')]);
  return ['ok' => true];
}

/* pushLog (authed): the member's record of pushes actually sent —
   the in-app Notifications list reads this, nothing else. */
function pp_push_log_for($m) {
  pp_push_tables();
  $rows = pp_q('SELECT article_id, title, sent_at FROM member_push_log WHERE member_email = ? ORDER BY id DESC LIMIT 50', [$m['email']])->fetchAll();
  $out = [];
  foreach ($rows as $r) {
    $out[] = ['article_id' => (int) $r['article_id'], 'title' => (string) $r['title'], 'sent_at' => (string) $r['sent_at']];
  }
  return ['ok' => true, 'pushes' => $out];
}

/* pushTest (manager PIN, gated in pp_api): send one push by hand to
   the token registered for a member email — the end-to-end proof
   that delivery works, run from tooling before any real story
   relies on it. An accepted send is logged like any other, with
   article_id 0. */
function pp_push_test($p) {
  $email = strtolower(trim(pp_s($p['email'] ?? '')));
  if ($email === '') return ['ok' => false, 'msg' => 'No member email sent.'];
  /* Optional 'title' + 'image' reproduce the exact news form
     (headline only, empty body, photo thumbnail) for a test push.
     When 'title' is given the body defaults to '' (the news form);
     an explicit 'body' still wins. With neither field sent, the
     original behaviour stands: title 'Profilo Community' and the
     given/default body text. */
  $tTitle = pp_slice(trim(pp_s($p['title'] ?? '')), 300);
  $imgUrl = trim(pp_s($p['image'] ?? ''));
  if ($tTitle !== '') {
    $title = $tTitle;
    $bodyTxt = array_key_exists('body', $p) ? pp_slice(trim(pp_s($p['body'])), 300) : '';
  } else {
    $title = 'Profilo Community';
    $bodyTxt = pp_slice(trim(pp_s($p['body'] ?? '')), 300);
    if ($bodyTxt === '') $bodyTxt = 'This is a test push from Profilo Community.';
  }
  pp_push_tables();
  $row = pp_q('SELECT token FROM member_push_tokens WHERE member_email = ? ORDER BY updated_at DESC LIMIT 1', [$email])->fetch();
  if (!$row || (string) ($row['token'] ?? '') === '') {
    return ['ok' => false, 'msg' => 'No push token registered for ' . $email . ' — the member has not granted push permission in the app yet.'];
  }
  $r = pp_apns_send($row['token'], $title, $bodyTxt, 0, $imgUrl);
  if (empty($r['ok'])) {
    return ['ok' => false, 'msg' => 'APNs did not accept the push (HTTP ' . (int) ($r['status'] ?? 0) . (($r['reason'] ?? '') !== '' ? ', ' . $r['reason'] : '') . ').'];
  }
  pp_q('INSERT INTO member_push_log (member_email, article_id, title, sent_at) VALUES (?, ?, ?, ?)',
    [$email, 0, pp_slice($title, 300), date('Y-m-d H:i:s')]);
  return ['ok' => true, 'msg' => 'Push accepted by APNs for ' . $email . '.'];
}

/* pushTick (manager PIN, gated in pp_api): the server-side heartbeat
   for phone push (owner's ruling, 2026-11-20: "It should come not
   wait till you open the app"). pp_push_on_refresh normally rides on
   a member's fresh feed fetch; this action runs the same trigger on
   demand — a fresh blog fetch, cache bypassed — so a background
   caller every few minutes makes new stories push on their own.
   Every guard (topic match, 1 per 10 minutes, 6 per day, one push
   per member per article) lives inside pp_push_on_refresh and
   applies unchanged. */
function pp_push_tick() {
  $before = (int) (pp_settings()['pushLastSeenId'] ?? 0);
  $out = pp_fetch_articles(PP_BLOG_API)['arts'];
  if (!count($out)) $out = pp_fetch_articles(str_replace('per_page=100', 'per_page=25', PP_BLOG_API))['arts'];
  if (!count($out)) return ['ok' => false, 'msg' => 'Blog fetch returned no articles.'];
  pp_push_on_refresh($out);
  $after = (int) (pp_settings()['pushLastSeenId'] ?? 0);
  return ['ok' => true, 'before' => $before, 'after' => $after, 'pool' => count($out)];
}

/* diag_ — ported as-is: it is behind the manager PIN, same as the original,
   and intentionally exposes the same internals for the same test member. */
function pp_diag() {
  $a = pp_fetch_articles(PP_BLOG_API);
  $b = pp_fetch_articles(str_replace('per_page=100', 'per_page=25', PP_BLOG_API));
  $hit = pp_cache_get('pp_articles_v1');
  $cachedCount = -1;
  if (is_array($hit)) $cachedCount = count($hit);
  $arts = pp_articles();
  $out = [
    'full' => ['code' => $a['code'], 'count' => count($a['arts']), 'snippet' => $a['snippet']],
    'small' => ['code' => $b['code'], 'count' => count($b['arts']), 'snippet' => $b['snippet']],
    'cachedCount' => $cachedCount,
    'articlesCount' => count($arts),
    'firstTitle' => count($arts) ? (string) $arts[0]['title'] : '',
  ];
  $tm = pp_find_member('profilopolitics7@gmail.com');
  if ($tm) {
    $f = pp_feed_for($tm);
    $out['feedTop'] = count($f['top']);
    $out['feedMine'] = count($f['mine']);
    $out['feedCats'] = $f['categories'];
    $out['feedFirst'] = count($f['top']) ? (string) $f['top'][0]['title'] : '';
    $out['rawRow'] = [
      'joined' => $tm['joined'], 'last_spend' => $tm['last_spend'], 'share_date' => $tm['share_date'],
      'share_platforms' => $tm['share_platforms'], 'share_grant_today' => (string) $tm['share_grant_today'],
      'credit' => (string) $tm['credit_days'],
    ];
    $lines = [];
    $rows = pp_q('SELECT ts, email, delta, reason, balance FROM credit_log ORDER BY id DESC LIMIT 8')->fetchAll();
    foreach (array_reverse($rows) as $r) {
      $lines[] = implode(' | ', [$r['ts'], $r['email'], $r['delta'], $r['reason'], $r['balance']]);
    }
    $out['logTail'] = $lines;
  }
  return $out;
}

/* ---------------- Cases ---------------------------------------------------- */
function pp_cases_list() {
  $rows = pp_q('SELECT * FROM cases')->fetchAll();
  $out = [];
  foreach ($rows as $r) {
    if (($r['id'] ?? '') === '' || $r['id'] === null) continue;
    $out[] = [
      'id' => (string) $r['id'], 'title' => (string) $r['title'], 'status' => (string) $r['status'],
      'opened' => pp_dstr($r['opened'] ?? null), 'updated' => pp_dstr($r['updated'] ?? null),
      'update_text' => (string) ($r['update_text'] ?? ''), 'link' => (string) $r['link'],
    ];
  }
  usort($out, function ($x, $y) { return pp_lt1($x['updated'], $y['updated']) === -1 ? 1 : -1; });
  return array_slice($out, 0, 20);
}

/* ---------------- PIN reset (email a 6-digit code) -------------------------
   One active code per email, 15-minute expiry, max 5 wrong tries. The
   request answers neutrally whether or not the email is registered. */
function pp_pin_reset_request($p) {
  $email = strtolower(trim(pp_s($p['email'] ?? '')));
  $neutral = ['ok' => true, 'msg' => 'If that email is registered, a reset code is on its way to it.'];
  $m = pp_find_member($email);
  if (!$m || $m['active'] !== 'yes') return $neutral;
  $code = (string) random_int(100000, 999999);
  pp_q('DELETE FROM pin_resets WHERE email = ?', [$email]);
  pp_q('INSERT INTO pin_resets (email, code, expires_ms, attempts, created) VALUES (?, ?, ?, 0, ?)',
    [$email, $code, pp_now_ms() + 15 * 60 * 1000, pp_now()]);
  $sent = pp_mail($email, 'Your ProfiloPolitics Member News PIN reset code',
    'Your PIN reset code is: ' . $code . "\n\n" .
    'Enter it in the app within 15 minutes to choose a new PIN.' . "\n" .
    'If you did not ask for this, ignore this email — your PIN has not changed.');
  if (!$sent) {
    /* The original inserts the code row BEFORE sending and leaves it in
       place on send failure — preserved deliberately (spec §1.1). */
    return ['ok' => false, 'msg' => 'Could not send the email just now — try again shortly.'];
  }
  return $neutral;
}

/* Change PIN while signed in — VERIFIED (owner, 2026-11-17: "Change
   pin should be verified with email and phone number so people don't
   steal other people account"). Two steps: (1) pinChangeStart — the
   member types the phone number on the account; only if it matches is
   a 6-digit code EMAILED to the account email (the pin_resets table —
   15 minutes, max 5 wrong tries, the reset discipline). (2) pinChange
   — the code must check out before the new PIN is saved. A held phone
   or a watched PIN alone can no longer lock the owner out. */
function pp_pin_change_start($m, $p) {
  $typed = pp_norm_phone($p['phone'] ?? '');
  $onFile = pp_norm_phone($m['phone'] ?? '');
  if ($onFile === '') return ['ok' => false, 'msg' => 'There is no phone number on this account, so this change cannot be verified.'];
  if ($typed === '' || $typed !== $onFile) return ['ok' => false, 'msg' => 'That phone number does not match this account.'];
  $code = (string) random_int(100000, 999999);
  pp_q('DELETE FROM pin_resets WHERE email = ?', [$m['email']]);
  pp_q('INSERT INTO pin_resets (email, code, expires_ms, attempts, created) VALUES (?, ?, ?, 0, ?)',
    [$m['email'], $code, pp_now_ms() + 15 * 60 * 1000, pp_now()]);
  $sent = pp_mail($m['email'], 'Your Profilo Community PIN change code',
    'Your code to change your PIN is: ' . $code . "\n\n" .
    'Enter it in the app within 15 minutes, together with your new PIN.' . "\n" .
    'If you did not ask for this, ignore this email — your PIN has not changed.');
  if (!$sent) return ['ok' => false, 'msg' => 'Could not send the email just now — try again shortly.'];
  return ['ok' => true, 'msg' => 'A 6-digit code is on its way to your email.'];
}

function pp_pin_change($m, $p) {
  $newPin = trim(pp_s($p['newPin'] ?? ''));
  $code = trim(pp_s($p['code'] ?? ''));
  if (!preg_match('/^\d{4}$/', $newPin)) return ['ok' => false, 'msg' => 'Choose a 4-digit PIN.'];
  if (!preg_match('/^\d{6}$/', $code)) return ['ok' => false, 'msg' => 'Enter the 6-digit code from the email.'];
  if ((string) ($m['pin'] ?? '') === $newPin) return ['ok' => false, 'msg' => 'That is already your PIN — choose a different one.'];
  $row = pp_q('SELECT * FROM pin_resets WHERE email = ?', [$m['email']])->fetch();
  if (!$row) return ['ok' => false, 'msg' => 'No code is waiting — tap "Send code to my email" first.'];
  $exp = (int) $row['expires_ms'];
  $att = (int) $row['attempts'];
  if (pp_now_ms() > $exp) {
    pp_q('DELETE FROM pin_resets WHERE email = ?', [$m['email']]);
    return ['ok' => false, 'msg' => 'That code has expired — send a new one.'];
  }
  if ($att >= 5) {
    pp_q('DELETE FROM pin_resets WHERE email = ?', [$m['email']]);
    return ['ok' => false, 'msg' => 'Too many wrong tries — send a new code.'];
  }
  if ((string) $row['code'] !== $code) {
    pp_q('UPDATE pin_resets SET attempts = ? WHERE email = ?', [$att + 1, $m['email']]);
    return ['ok' => false, 'msg' => 'Wrong code — check the email and try again.'];
  }
  pp_q('DELETE FROM pin_resets WHERE email = ?', [$m['email']]);
  $m['pin'] = $newPin;
  pp_save_member($m);
  return ['ok' => true, 'state' => pp_state($m), 'msg' => 'Your PIN is changed.'];
}

function pp_pin_reset_confirm($p) {
  $email = strtolower(trim(pp_s($p['email'] ?? '')));
  $code = trim(pp_s($p['code'] ?? ''));
  $newPin = trim(pp_s($p['newPin'] ?? ''));
  if (!preg_match('/^\d{4}$/', $newPin)) return ['ok' => false, 'msg' => 'Choose a 4-digit PIN.'];
  if (!preg_match('/^\d{6}$/', $code)) return ['ok' => false, 'msg' => 'Enter the 6-digit code from the email.'];
  $m = pp_find_member($email);
  if (!$m) return ['ok' => false, 'msg' => 'No account with that email.'];
  $row = pp_q('SELECT * FROM pin_resets WHERE email = ?', [$email])->fetch();
  if (!$row) return ['ok' => false, 'msg' => 'No reset code is waiting for that email — request one first.'];
  $exp = (int) $row['expires_ms'];
  $att = (int) $row['attempts'];
  if (pp_now_ms() > $exp) {
    pp_q('DELETE FROM pin_resets WHERE email = ?', [$email]);
    return ['ok' => false, 'msg' => 'That code has expired — request a new one.'];
  }
  if ($att >= 5) {
    pp_q('DELETE FROM pin_resets WHERE email = ?', [$email]);
    return ['ok' => false, 'msg' => 'Too many wrong tries — request a new code.'];
  }
  if ((string) $row['code'] !== $code) {
    pp_q('UPDATE pin_resets SET attempts = ? WHERE email = ?', [$att + 1, $email]);
    return ['ok' => false, 'msg' => 'Wrong code — check the email and try again.'];
  }
  pp_q('DELETE FROM pin_resets WHERE email = ?', [$email]);
  $m['pin'] = $newPin;
  pp_spend_daily($m);
  pp_save_member($m);
  return ['ok' => true, 'state' => pp_state($m), 'feed' => pp_feed_for($m)];
}

/* ---------------- Geocoding -------------------------------------------------
   The original used Google Maps server-side (Maps.newGeocoder). The port
   makes a configurable server-side HTTP call (config 'geocode' endpoint
   template + key). Failure → null (no coordinates) — never a fabricated
   position, never a false distance. */
/* Canonical form for a lookup: collapsed spaces, and a Canadian postal
   code always in upper case with its space (M2R1N9 / m2r1n9 → "M2R 1N9") —
   the user's rule, 2026-10-30: small or large letters, the postal code
   should work. */
function pp_geocode_normalize($q) {
  $q = trim(preg_replace('/\s+/', ' ', pp_s($q)));
  if (preg_match('/^([A-Za-z]\d[A-Za-z])\s?(\d[A-Za-z]\d)$/', $q, $m)) {
    return strtoupper($m[1]) . ' ' . strtoupper($m[2]);
  }
  return $q;
}

function pp_geocode($q) {
  $q = pp_geocode_normalize($q);
  if ($q === '') return null;
  /* Primary: ArcGIS World Geocoding, no key needed — exact on Canadian
     postal codes in any case, US ZIPs and city names. (The previous sole
     source, Nominatim, refuses this server's requests entirely, which is
     why every place lookup failed — even "Toronto".) */
  $url = 'https://geocode.arcgis.com/arcgis/rest/services/World/GeocodeServer/findAddressCandidates?f=json&maxLocations=1&SingleLine=' . urlencode($q);
  list($code, $txt) = pp_http_get($url, ['User-Agent: ProfiloCommunity/1.0 (geocoding)'], 10);
  if ($code === 200 && $txt !== '') {
    $data = json_decode($txt, true);
    $loc = (is_array($data) && isset($data['candidates'][0]['location'])) ? $data['candidates'][0]['location'] : null;
    if (is_array($loc) && is_numeric($loc['x'] ?? null) && is_numeric($loc['y'] ?? null)) {
      return ['lat' => $loc['y'] + 0, 'lng' => $loc['x'] + 0];
    }
  }
  /* Fallback: the configured endpoint (Google / Nominatim shapes below). */
  $cfg = pp_config();
  $endpoint = ($cfg && isset($cfg['geocode']['endpoint'])) ? (string) $cfg['geocode']['endpoint'] : '';
  if ($endpoint === '') return null; /* geocoding not configured */
  $key = ($cfg && isset($cfg['geocode']['key'])) ? (string) $cfg['geocode']['key'] : '';
  $url = strtr($endpoint, ['{query}' => urlencode($q), '{key}' => urlencode($key)]);
  list($code, $txt) = pp_http_get($url, ['User-Agent: ProfiloCommunity/1.0 (geocoding)'], 10);
  if ($code !== 200 || $txt === '') return null;
  $data = json_decode($txt, true);
  if (!is_array($data)) return null;
  /* Google Geocoding API shape. */
  if (($data['status'] ?? '') === 'OK' && !empty($data['results'][0]['geometry']['location'])) {
    $loc = $data['results'][0]['geometry']['location'];
    if (is_numeric($loc['lat'] ?? null) && is_numeric($loc['lng'] ?? null)) {
      return ['lat' => $loc['lat'] + 0, 'lng' => $loc['lng'] + 0];
    }
    return null;
  }
  /* Nominatim-style shape: a JSON list whose first item has lat/lon. */
  if (isset($data[0]) && is_array($data[0]) && is_numeric($data[0]['lat'] ?? null) && is_numeric($data[0]['lon'] ?? null)) {
    return ['lat' => $data[0]['lat'] + 0, 'lng' => $data[0]['lon'] + 0];
  }
  return null;
}

/* Reverse: a phone position (lat/lng) -> the postal / ZIP code of that
   place, via the same ArcGIS service as pp_geocode. The door takes the
   member's area EITHER as a typed postal code OR as the phone's location
   (the user's rule, 2026-11-16 — "his postal code or allow location from
   phone"); both end as the one postal_code on the
   profile that Party and Event Centers share. Failure -> '' (the door
   then asks him to type it) — never a fabricated code. */
function pp_reverse_postal($lat, $lng) {
  if (!is_numeric($lat) || !is_numeric($lng)) return '';
  $url = 'https://geocode.arcgis.com/arcgis/rest/services/World/GeocodeServer/reverseGeocode?f=json&location=' . urlencode($lng . ',' . $lat);
  list($code, $txt) = pp_http_get($url, ['User-Agent: ProfiloCommunity/1.0 (geocoding)'], 10);
  if ($code !== 200 || $txt === '') return '';
  $data = json_decode($txt, true);
  $addr = (is_array($data) && isset($data['address']) && is_array($data['address'])) ? $data['address'] : null;
  if (!$addr) return '';
  /* Canadian reverse results carry only the FSA (M2N) in Postal — the
     full code rides in Match_addr; take the full code when it is there. */
  $ma = pp_s($addr['Match_addr'] ?? '');
  if (preg_match('/[A-Z]\d[A-Z][ ]?\d[A-Z]\d/i', $ma, $mm)) return pp_norm_postal($mm[0]);
  return pp_norm_postal(pp_s($addr['Postal'] ?? ''));
}

/* ctGeo_ — the CACHED geocode used by the center flows (6-hour TTL, only
   successes cached). Event geocodes and geocodePlace stay uncached. */
function pp_ct_geo($q) {
  $q = trim(pp_s($q));
  if ($q === '') return null;
  $key = 'ctgeo_' . pp_slice(preg_replace('/[^a-z0-9]+/', '_', strtolower($q)), 80);
  $hit = pp_cache_get($key);
  if (is_array($hit) && isset($hit['lat']) && is_finite((float) $hit['lat'])) return $hit;
  $geo = pp_geocode($q);
  if ($geo) pp_cache_put($key, $geo, 21600);
  return $geo;
}

function pp_hav_mi($la1, $ln1, $la2, $ln2) {
  $R = 3958.8; $rad = M_PI / 180;
  $dLa = ($la2 - $la1) * $rad; $dLn = ($ln2 - $ln1) * $rad;
  $a = sin($dLa / 2) * sin($dLa / 2) + cos($la1 * $rad) * cos($la2 * $rad) * sin($dLn / 2) * sin($dLn / 2);
  return 2 * $R * asin(sqrt($a));
}

/* ---------------- Events ---------------------------------------------------- */
function pp_row_to_event($v) {
  return [
    'id' => (string) $v['id'], 'title' => (string) $v['title'], 'description' => (string) ($v['description'] ?? ''),
    'type' => (string) $v['type'], 'date' => pp_dstr($v['date'] ?? null), 'time' => (string) ($v['time'] ?? ''),
    'address' => (string) $v['address'], 'city' => (string) $v['city'], 'region' => (string) $v['region'],
    'country' => (string) $v['country'],
    'lat' => pp_num($v['lat'] ?? null), 'lng' => pp_num($v['lng'] ?? null),
    'price_type' => (string) $v['price_type'], 'price_text' => (string) $v['price_text'],
    'flyer_url' => (string) $v['flyer_url'], 'organizer_name' => (string) $v['organizer_name'],
    'organizer_contact' => (string) $v['organizer_contact'], 'posted_by' => (string) $v['posted_by'],
    'verified' => (string) $v['verified'], 'status' => (string) $v['status'],
    'created_at' => (string) $v['created_at'], 'video_url' => (string) ($v['video_url'] ?? ''),
  ];
}

function pp_events_list($all) {
  $rows = pp_q('SELECT * FROM events')->fetchAll();
  $out = [];
  $t = pp_today();
  foreach ($rows as $r) {
    if (($r['id'] ?? '') === '' || $r['id'] === null) continue;
    $ev = pp_row_to_event($r);
    if (!$all) {
      if ($ev['status'] !== 'live') continue;
      if ($ev['date'] !== '' && $ev['date'] < $t) continue;
    }
    $out[] = $ev;
  }
  usort($out, function ($a, $b) {
    if ($a['date'] === $b['date']) return pp_lt1($a['title'], $b['title']);
    return pp_lt1($a['date'], $b['date']);
  });
  return $out;
}

function pp_past_events_list() {
  $rows = pp_q('SELECT * FROM events')->fetchAll();
  $out = [];
  $t = pp_today();
  foreach ($rows as $r) {
    if (($r['id'] ?? '') === '' || $r['id'] === null) continue;
    $ev = pp_row_to_event($r);
    if ($ev['status'] !== 'live') continue;
    if ($ev['date'] === '' || $ev['date'] >= $t) continue;
    $out[] = $ev;
  }
  usort($out, function ($a, $b) {
    if ($a['date'] === $b['date']) return pp_lt1($a['title'], $b['title']);
    return pp_lt1($a['date'], $b['date']) === -1 ? 1 : -1; /* most recent first */
  });
  return array_slice($out, 0, 60);
}

function pp_get_event($id) {
  $row = pp_q('SELECT * FROM events WHERE id = ?', [(string) $id])->fetch();
  return $row ? pp_row_to_event($row) : null;
}

/* The organizer's missing-video set: past, live, video-less events matched
   by organizer name OR contact (case-insensitive), oldest first. */
function pp_organizer_missing_videos($name, $contact) {
  $nm = strtolower(trim(pp_s($name)));
  $ct = strtolower(trim(pp_s($contact)));
  if ($nm === '' && $ct === '') return [];
  $rows = pp_q('SELECT * FROM events')->fetchAll();
  $out = [];
  $t = pp_today();
  foreach ($rows as $r) {
    if (($r['id'] ?? '') === '' || $r['id'] === null) continue;
    $ev = pp_row_to_event($r);
    if ($ev['status'] !== 'live' || $ev['date'] === '' || $ev['date'] >= $t || $ev['video_url'] !== '') continue;
    $sameName = $nm !== '' && strtolower(trim($ev['organizer_name'])) === $nm;
    $sameContact = $ct !== '' && strtolower(trim($ev['organizer_contact'])) === $ct;
    if ($sameName || $sameContact) $out[] = $ev;
  }
  usort($out, function ($a, $b) { return pp_lt1($a['date'], $b['date']); });
  return $out;
}

function pp_add_event($p) {
  pp_verify_schema();
  /* Owner's model (2026-11-07): events are a service the team provides for
     the people — nobody uploads an event. Only the ProfiloPolitics manager
     path (posted_by=profilopolitics + manager PIN) can add one. */
  if (pp_s($p['posted_by'] ?? '') !== 'profilopolitics' || pp_s($p['managerPin'] ?? '') !== pp_manager_pin()) {
    return ['ok' => false, 'msg' => 'Events are added by the ProfiloPolitics team — event uploads are not open.'];
  }
  $title = pp_trim_slice($p['title'] ?? '', 160);
  $date = pp_slice(trim(pp_s($p['date'] ?? '')), 10);
  if ($title === '') return ['ok' => false, 'msg' => 'Give the event a title.'];
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return ['ok' => false, 'msg' => 'Pick the event date.'];
  $postedBy = pp_s($p['posted_by'] ?? 'organizer') === 'profilopolitics' ? 'profilopolitics' : 'organizer';
  if ($postedBy === 'profilopolitics' && pp_s($p['managerPin'] ?? '') !== pp_manager_pin()) {
    return ['ok' => false, 'msg' => 'Posting as ProfiloPolitics needs the manager PIN.'];
  }
  $posterMember = null; $posterVerified = false;
  if ($postedBy === 'organizer') {
    /* Owner's model (2026-11-03): posting takes a registered member. */
    $a = pp_auth($p['email'] ?? '', $p['pin'] ?? '');
    if (isset($a['err'])) return ['ok' => false, 'msg' => 'Join or log in first — only registered members can post a party or event.'];
    $posterMember = $a['m'];
    $posterVerified = !empty($posterMember['id_verified']);
  }
  if ($postedBy === 'organizer') {
    /* VIDEO LADDER GATE: >= 3 past events without a video pauses posting. */
    $missing = pp_organizer_missing_videos($p['organizer_name'] ?? '', $p['organizer_contact'] ?? '');
    if (count($missing) >= 3) {
      $who = trim(pp_s($p['organizer_name'] ?? ''));
      return ['ok' => false, 'msg' => 'Posting is paused for ' . ($who !== '' ? $who : 'your organizer name') .
        ': ' . count($missing) . ' of your past events are still missing their video (oldest: "' . $missing[0]['title'] . '"). ' .
        'Add the video of your past event in the Events section — so people can see how your events used to be — and posting opens again.'];
    }
  }
  $address = pp_trim_slice($p['address'] ?? '', 200);
  $city = pp_trim_slice($p['city'] ?? '', 80);
  $region = pp_trim_slice($p['region'] ?? '', 80);
  $country = pp_trim_slice($p['country'] ?? '', 40);
  $typeIn = trim(pp_s($p['type'] ?? ''));
  $typeOut = $typeIn !== '' ? pp_slice($typeIn, 40) : 'other';
  $parts = array_filter([$address, $city, $region, $country], function ($x) { return $x !== ''; });
  $geo = pp_geocode(implode(', ', $parts));
  if (!$geo && $city !== '') {
    $parts2 = array_filter([$city, $region, $country], function ($x) { return $x !== ''; });
    $geo = pp_geocode(implode(', ', $parts2));
  }
  $id = 'EV' . pp_now_ms();
  $flyer = pp_trim_slice($p['flyer_url'] ?? '', 400);
  if ($flyer === '') $flyer = 'https://app.profilopolitics.com/banner.php?id=' . $id;
  pp_q('INSERT INTO events (id, title, description, type, date, time, address, city, region, country, '
     . 'lat, lng, price_type, price_text, flyer_url, organizer_name, organizer_contact, posted_by, '
     . 'verified, status, created_at, video_url, submitter_email) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
    [$id, $title, pp_trim_slice($p['description'] ?? '', 1000), $typeOut,
     $date, pp_trim_slice($p['time'] ?? '', 20), $address, $city, $region, $country,
     $geo ? $geo['lat'] : null, $geo ? $geo['lng'] : null,
     pp_s($p['price_type'] ?? 'Free') === 'Paid' ? 'Paid' : 'Free',
     pp_trim_slice($p['price_text'] ?? '', 80), $flyer,
     pp_trim_slice($p['organizer_name'] ?? '', 120), pp_trim_slice($p['organizer_contact'] ?? '', 200),
     $postedBy, $posterVerified ? 'yes' : 'no',
     ($postedBy === 'profilopolitics' || $posterVerified) ? 'live' : 'pending',
     pp_now(), '', $posterMember ? $posterMember['email'] : '']);
  $evStatus = ($postedBy === 'profilopolitics' || $posterVerified) ? 'live' : 'pending';
  if ($postedBy === 'organizer' && $posterMember) {
    pp_notify_upload('Profilo Community — new party/event ' . ($evStatus === 'live' ? 'posted (live)' : 'posted (waiting for verification)'),
      $title . ' — ' . $date . ' — ' . implode(', ', array_filter([$city, $region, $country])) . "
" .
      'Posted by ' . $posterMember['name'] . ' (' . $posterMember['email'] . ')' .
      ($posterVerified ? ' — verified member, live at once.' : ' — not verified yet; it goes live when the member is verified.'));
  }
  return ['ok' => true, 'id' => $id, 'geocoded' => !!$geo, 'status' => $evStatus,
    'needsVerification' => ($postedBy === 'organizer' && !$posterVerified),
    'events' => pp_events_list(false)];
}

function pp_add_event_video($p) {
  $id = pp_s($p['id'] ?? '');
  $url = pp_slice(trim(pp_s($p['video_url'] ?? '')), 500);
  if (!preg_match('/^https?:\/\/\S+$/i', $url)) return ['ok' => false, 'msg' => 'Paste a full video link (YouTube, TikTok or Instagram).'];
  $ev = pp_get_event($id);
  if (!$ev) return ['ok' => false, 'msg' => 'Event not found.'];
  if ($ev['status'] !== 'live') return ['ok' => false, 'msg' => 'That event is no longer listed.'];
  if ($ev['date'] === '' || $ev['date'] >= pp_today()) return ['ok' => false, 'msg' => 'Videos can be added once the event has happened.'];
  $isManager = pp_s($p['managerPin'] ?? '') === pp_manager_pin();
  $givenName = strtolower(trim(pp_s($p['organizer_name'] ?? '')));
  $nameOk = $givenName !== '' && $givenName === strtolower(trim($ev['organizer_name']));
  if (!$isManager && !$nameOk) return ['ok' => false, 'msg' => 'Enter the organizer name exactly as it appears on the event.'];
  if ($ev['video_url'] !== '' && !$isManager) return ['ok' => false, 'msg' => 'This event already has a video — ask the ProfiloPolitics team to change it.'];
  pp_q('UPDATE events SET video_url = ? WHERE id = ?', [$url, $id]);
  return ['ok' => true, 'pastEvents' => pp_past_events_list()];
}

/* ---------------- Event taste (personalization) ---------------------------- */
function pp_empty_ev_taste() { return ['learned' => ['types' => [], 'prices' => []], 'manual' => ['types' => [], 'prices' => []]]; }

function pp_norm_ev_taste($t) {
  $out = pp_empty_ev_taste();
  if (!is_array($t)) return $out;
  foreach (['types', 'prices'] as $k) {
    $src = (isset($t['learned'][$k]) && is_array($t['learned'][$k])) ? $t['learned'][$k] : [];
    foreach ($src as $key => $val) {
      $n = pp_n0($val);
      if ($n > 0) $out['learned'][$k][pp_slice((string) $key, 40)] = min($n, 999);
    }
    $msrc = (isset($t['manual'][$k]) && is_array($t['manual'][$k])) ? $t['manual'][$k] : [];
    foreach ($msrc as $mkey => $mval) {
      if ($mval === 'boost' || $mval === 'mute') $out['manual'][$k][pp_slice((string) $mkey, 40)] = $mval;
    }
  }
  return $out;
}

function pp_parse_ev_taste($json) {
  $t = null;
  if (is_string($json) && $json !== '') { $d = json_decode($json, true); if (is_array($d)) $t = $d; }
  return pp_norm_ev_taste($t);
}

/* Taste maps must serialize as JSON objects ({}) even when empty, exactly as
   JSON.stringify did — used for both API output and the stored JSON. */
function pp_taste_out($t) {
  foreach (['learned', 'manual'] as $sec) {
    foreach (['types', 'prices'] as $k) {
      if (isset($t[$sec][$k]) && is_array($t[$sec][$k]) && count($t[$sec][$k]) === 0) $t[$sec][$k] = new stdClass();
    }
  }
  return $t;
}

/* Light PIN check for best-effort calls — never claims a PIN, never errors. */
function pp_ev_member($p) {
  $m = pp_find_member($p['email'] ?? '');
  if (!$m || $m['pin'] === '' || $m['pin'] !== pp_s($p['pin'] ?? '')) return null;
  if ($m['active'] !== 'yes') return null;
  return $m;
}

/* ---------------- Event saves (package 4) ----------------------------------
   A save is per-member-per-event state, so it lives in its own table (the
   buddy_* split), not in the taste JSON — taste stays taste. Every helper
   calls pp_verify_schema() first (static-guarded, so after the first call
   it costs one flag check) so the first save after deploy cannot hit a
   missing table. No event snapshot is stored: readers join the live
   events row, so a rescheduled event is reminded on its NEW date and a
   removed event is never reminded about. */
function pp_ev_saved_ids($email) {
  pp_verify_schema();
  $rows = pp_q('SELECT event_id FROM event_saves WHERE email = ? ORDER BY saved_at, event_id', [$email])->fetchAll();
  $out = [];
  foreach ($rows as $r) $out[] = (string) $r['event_id'];
  return $out;
}

function pp_ev_save_add($email, $eventId) {
  $eventId = pp_slice(pp_s($eventId), 40);
  if ($eventId === '') return;
  pp_verify_schema();
  pp_q('INSERT IGNORE INTO event_saves (email, event_id, saved_at) VALUES (?, ?, ?)', [$email, $eventId, pp_now()]);
}

function pp_ev_save_remove($email, $eventId) {
  $eventId = pp_slice(pp_s($eventId), 40);
  if ($eventId === '') return;
  pp_verify_schema();
  pp_q('DELETE FROM event_saves WHERE email = ? AND event_id = ?', [$email, $eventId]);
}

/* Union-merge ONLY (the evSavedSet migration lift): INSERT IGNORE each id —
   this can add a save, never remove one, so a stale device can never wipe
   saves made on another device. Returns the member's full server list. */
function pp_ev_saved_union($email, $ids) {
  if (!is_array($ids)) $ids = [];
  $seen = [];
  $n = 0;
  foreach ($ids as $id) {
    $id = pp_slice(pp_s($id), 40);
    if ($id === '' || isset($seen[$id])) continue;
    $seen[$id] = true;
    if (++$n > 500) break; /* cap: a member's real saves number in the dozens */
    pp_ev_save_add($email, $id);
  }
  return pp_ev_saved_ids($email);
}

function pp_ev_interact($p) {
  $action = pp_slice(pp_s($p['action'] ?? ''), 20);
  if (!in_array($action, ['open', 'contact', 'interested', 'uninterested'], true)) return ['ok' => true, 'logged' => false];
  $type = pp_slice(pp_s($p['type'] ?? ''), 40);
  $price = pp_s($p['price_type'] ?? '') === 'Paid' ? 'Paid' : 'Free';
  $email = pp_slice(strtolower(trim(pp_s($p['email'] ?? ''))), 120);
  try {
    pp_q('INSERT INTO event_log (ts, email, event_id, action, type, price_type) VALUES (?, ?, ?, ?, ?, ?)',
      [pp_now(), $email, pp_slice(pp_s($p['event_id'] ?? ''), 40), $action, $type, $price]);
  } catch (Throwable $e) { /* log failures are swallowed, as in the original */ }
  $m = pp_ev_member($p);
  /* Package 4: the same taps now persist the save itself in event_saves.
     The gate is member-resolved + Party door — deliberately WITHOUT the
     taste-weight term used in the block below: PP_EV_W has no
     'uninterested' entry ($w = 0 there), so a write inside that block
     could never run for an unsave and the DELETE would be dead code.
     Best-effort like the log insert above: a save-write failure must
     never break the tap. Guests and non-activated members resolve no
     member row (or no door), so nothing is written — as with taste. */
  if ($m && pp_door_on($m, 'party')) {
    try {
      if ($action === 'interested') pp_ev_save_add($m['email'], $p['event_id'] ?? '');
      else if ($action === 'uninterested') pp_ev_save_remove($m['email'], $p['event_id'] ?? '');
    } catch (Throwable $e) { /* swallowed — best-effort path */ }
  }
  $w = PP_EV_W[$action] ?? 0;
  if ($m && $w && pp_door_on($m, 'party')) { /* taste learning is Party's — quiet until Party is activated */
    $taste = pp_parse_ev_taste($m['event_taste_json']);
    if ($type !== '') $taste['learned']['types'][$type] = min(999, ($taste['learned']['types'][$type] ?? 0) + $w);
    $taste['learned']['prices'][$price] = min(999, ($taste['learned']['prices'][$price] ?? 0) + $w);
    $taste = pp_taste_out($taste);
    $m['event_taste_json'] = json_encode($taste);
    pp_save_event_taste($m);
    return ['ok' => true, 'logged' => true, 'member' => true, 'eventTaste' => $taste];
  }
  return ['ok' => true, 'logged' => true, 'member' => !!$m];
}

/* ---------------- Event save reminders (package 4) --------------------------
   The reminder before the day that the Interested button earns. Selection
   (Toronto time throughout — PP_TZ is set at load): saves whose event is
   live and dated TOMORROW, member active, reminded_on still NULL. One
   digest email per member per day via pp_mail (never one per event);
   reminded_on is set only after pp_mail accepts that member's digest, so
   a re-run the same day sends nothing twice and a failed send is retried
   on the next run instead of being marked done. Options: 'dryRun' =>
   true computes and returns the digests without sending or marking;
   'email' => '<addr>' restricts the run to one member (deploy testing).
   Returns the summary reminders.php prints. */
function pp_ev_reminders_run($opts = []) {
  pp_verify_schema();
  $dry = !empty($opts['dryRun']);
  $only = strtolower(trim(pp_s($opts['email'] ?? '')));
  $tomorrow = date('Y-m-d', strtotime('tomorrow'));
  $sql = "SELECT s.email AS email, m.name AS name, s.event_id AS event_id,
                 e.title AS title, e.time AS etime, e.city AS city, e.address AS address
          FROM event_saves s
          JOIN events e ON e.id = s.event_id
          JOIN members m ON m.email = s.email
          WHERE s.reminded_on IS NULL AND e.status = 'live' AND e.date = ? AND m.active = 'yes'";
  $params = [$tomorrow];
  if ($only !== '') { $sql .= ' AND s.email = ?'; $params[] = $only; }
  $sql .= ' ORDER BY s.email, e.title';
  $rows = pp_q($sql, $params)->fetchAll();
  $byMember = [];
  foreach ($rows as $r) $byMember[(string) $r['email']][] = $r;
  $sent = 0;
  $digests = [];
  foreach ($byMember as $email => $evs) {
    $name = trim((string) ($evs[0]['name'] ?? ''));
    $multi = count($evs) > 1;
    $subject = $multi ? 'Your saved events — tomorrow'
      : 'Tomorrow: ' . (string) $evs[0]['title'];
    $dayLabel = date('l, F j', strtotime($tomorrow));
    $lines = [];
    $lines[] = 'Hi' . ($name !== '' ? ' ' . $name : '') . ',';
    $lines[] = '';
    $lines[] = $multi
      ? 'You saved these in Profilo Community Party — they are on tomorrow, ' . $dayLabel . ':'
      : 'You saved this in Profilo Community Party — it is on tomorrow, ' . $dayLabel . ':';
    foreach ($evs as $ev) {
      $lines[] = '';
      $lines[] = (string) $ev['title'];
      $bits = [$dayLabel];
      if (trim((string) $ev['etime']) !== '') $bits[] = trim((string) $ev['etime']);
      if (trim((string) $ev['city']) !== '') $bits[] = trim((string) $ev['city']);
      $lines[] = implode(' · ', $bits);
      if (trim((string) $ev['address']) !== '') $lines[] = trim((string) $ev['address']);
    }
    $lines[] = '';
    $lines[] = 'Open Profilo Community: https://app.profilopolitics.com';
    $lines[] = '';
    $lines[] = '— ProfiloPolitics';
    $body = implode("\n", $lines);
    $digests[] = ['to' => $email, 'subject' => $subject, 'body' => $body, 'events' => count($evs)];
    if ($dry) continue;
    if (pp_mail($email, $subject, $body)) {
      foreach ($evs as $ev) {
        pp_q('UPDATE event_saves SET reminded_on = ? WHERE email = ? AND event_id = ?',
          [pp_today(), $email, (string) $ev['event_id']]);
      }
      $sent++;
    }
  }
  return ['ok' => true, 'date' => $tomorrow, 'dryRun' => $dry,
          'members' => count($byMember), 'sent' => $sent, 'digests' => $digests];
}

/* ---------------- Feed + share ---------------------------------------------- */
/* Publish time of a pooled article (seconds). New pool entries carry
   'ts' from pp_fetch_articles; older cached entries fall back to the
   publish DATE at midnight — only until the 10-minute pool cache
   refreshes after a deploy. */
function pp_art_ts($a) {
  if (!empty($a['ts'])) return (int) $a['ts'];
  $t = isset($a['date']) ? strtotime((string) $a['date']) : false;
  return $t ? $t : 0;
}

function pp_breaking_headlines() {
  /* BREAKING NEWS HEADLINES (owner's order, 2026-12-22): the wire from
     profilopolitics.com/breaking-news-headlines/ rides the feed as
     F.breaking for the app's Breaking News Headlines tab, which
     replaces the old Hot tab. The wire page is server-rendered, so its
     cards are read out of the page HTML; cached 5 minutes so the feed
     stays fast. Any failure simply means no breaking content. */
  $cache = __DIR__ . '/breaking-cache.json';
  if (is_file($cache) && (time() - filemtime($cache) < 300)) {
    $j = json_decode((string) file_get_contents($cache), true);
    if (is_array($j)) return $j;
  }
  $out = [];
  $seenHl = [];
  try {
    /* The wire paginates at 20 cards a page (?wire=2, ?wire=3, ...).
       Page 1 alone left the tab stopping at 20 (owner, 2026-12-23:
       "when you are going down it didn't show all"), so walk the
       pages until one adds no new card — the pager clamps to its
       last page, so a repeat page is the stop signal. */
    for ($pg = 1; $pg <= 12; $pg++) {
      $url = 'https://profilopolitics.com/breaking-news-headlines/' . ($pg > 1 ? '?wire=' . $pg : '');
      list($code, $html) = pp_http_get($url, ['User-Agent: Mozilla/5.0']);
      if ($code !== 200 || !$html) break;
      if (!preg_match_all('/<article class="pp-hl" id="(h-[0-9]+)">\s*<img src="([^"]*)"[^>]*>\s*<div class="pp-hl-body">.*?<h3>(.*?)<\/h3>\s*<div class="pp-hl-text"><p>(.*?)<\/p><\/div>/s', $html, $mm, PREG_SET_ORDER)) break;
      $added = 0;
      foreach ($mm as $c) {
        if (isset($seenHl[$c[1]])) continue;
        $seenHl[$c[1]] = true;
        $added++;
        $img = $c[2];
        if ($img !== '' && $img[0] === '/') $img = 'https://profilopolitics.com' . $img;
        $out[] = [
          'id' => $c[1],
          /* The card id is h-<milliseconds>: the headline's posting
             time, so the app can show "2 min ago" (owner, 2026-12-23). */
          'ts' => (int) round(((int) substr($c[1], 2)) / 1000),
          'img' => $img,
          'title' => trim(html_entity_decode(strip_tags($c[3]), ENT_QUOTES, 'UTF-8')),
          'line' => trim(html_entity_decode(strip_tags($c[4]), ENT_QUOTES, 'UTF-8')),
        ];
        if (count($out) >= 200) break;
      }
      if (!$added || count($out) >= 200) break;
    }
  } catch (Throwable $e) { $out = []; }
  if (count($out)) { @file_put_contents($cache, json_encode($out)); }
  return $out;
}

function pp_feed_for($m) {
  $arts = pp_articles();
  $marks = pp_parse_json($m['marks_json'] ?? '{}', []);
  if (!is_array($marks)) $marks = [];
  $learned = pp_parse_json($m['learned_json'] ?? '{}', []);
  if (!is_array($learned)) $learned = [];
  $topics = (!empty($marks['topics']) && is_array($marks['topics'])) ? $marks['topics']
    : array_values(array_filter(array_keys($learned), function ($k) use ($learned) { return pp_n0($learned[$k]) >= 2; }));
  $mode = pp_mode($m);
  $locked = pp_is_locked($m);
  $topAll = $arts;
  usort($topAll, function ($a, $b) { return pp_n0($b['views']) <=> pp_n0($a['views']); });
  $topIds = [];
  foreach (array_slice($topAll, 0, 10) as $t) $topIds[$t['id']] = true;
  /* Trending is the last 24 hours (the owner's order, 2026-12-05):
     only stories published inside the window, ranked by views.
     topAll keeps the all-time ranking for the deep-feed block. */
  $cut = time() - 86400;
  $top = array_values(array_filter($topAll, function ($a) use ($cut) { return pp_art_ts($a) >= $cut; }));
  $top = array_slice($top, 0, 10);
  $topAll = array_slice($topAll, 0, 10);
  /* Server-side pay-or-share lock: a locked member's chosen-topic story that
     is NOT in the highly-viewed set comes back WITHOUT its URL, flagged
     locked:true. Highly viewed stories always keep their URL. */
  $present = function ($a) use ($locked, $topics, $topIds) {
    if ($locked && in_array($a['cat'], $topics, true) && !isset($topIds[$a['id']])) {
      return ['id' => $a['id'], 'title' => $a['title'], 'cat' => $a['cat'], 'views' => $a['views'],
        'img' => $a['img'], 'date' => $a['date'], 'excerpt' => $a['excerpt'], 'url' => '', 'locked' => true];
    }
    return $a;
  };
  $mine = array_slice(array_filter($arts, function ($a) use ($topics) { return in_array($a['cat'], $topics, true); }), 0, 15);
  $mine = array_map($present, $mine);
  /* Cases are a full-mode feature, gated on the member's case marks — in
     locked/random mode the cases card is not served at all (kept as-is). */
  $cases = [];
  if ($mode === 'full' && (!empty($marks['casesNew']) || !empty($marks['caseUpdates']))) $cases = pp_cases_list();
  $cats = [];
  foreach ($arts as $a) { if ($a['cat'] !== '' && !in_array($a['cat'], $cats, true)) $cats[] = $a['cat']; }
  /* ARCHIVE PICKS (owner's brief, 2026-11-22: "randomly bring very old
     articles"): a few random OLD stories ride along with every feed —
     a random deep page of the blog pool, shuffled, first 8. V6: the
     page must be one the feed itself never reaches (the feed stops at
     blog page 19) — pages 8-21 overlapped the feed, the client's
     dedupe filtered every pick out, and the section never showed; the
     pick now comes from the oldest pages, 20-22. The client
     shows them deep in the Headline feed under their own heading and
     dedupes them against everything already on screen. Best-effort:
     any failure simply means no archive section on this load. */
  $archive = [];
  try {
    $deep = pp_articles_page(random_int(20, 22));
    if (count($deep)) {
      $deep = array_values($deep);
      shuffle($deep);
      $deep = array_values(array_filter($deep, function($x){
        return !preg_match('/(terms & conditions|privacy policy)/i', (string)($x['title'] ?? ''));
      }));
      $archive = array_map($present, array_slice($deep, 0, 8));
    }
  } catch (Throwable $e) { $archive = []; }
  return [
    'mode' => $mode, 'locked' => $locked, 'mine' => array_values($mine), 'top' => $top, 'topAll' => $topAll,
    'latest' => array_map($present, array_slice($arts, 0, 40)),
    'cases' => $cases, 'topicsUsed' => array_values($topics), 'categories' => $cats,
    'allCats' => pp_blog_categories(),
    'archive' => array_values($archive),
    'breaking' => pp_breaking_headlines(), /* the Breaking News Headlines wire — the tab that replaced Hot (2026-12-22) */
  ];
}

/* Feed pagination (2026-11-07): the endless News feed's next slice.
   The client numbers its pages from the feed it already holds: its
   page 1 is the initial feed (pp_feed_for — the page-1 pool's first
   40 as latest, its top 10 by views), so client page 2 is the REST
   of the page-1 pool (items 41+ of pp_articles()) — NOT blog API
   page 2, or page 1's remaining stories would never reach the
   Headline list. From client page 3 on, client page N is blog API
   page N-1 via pp_articles_page(). latest = the slice's stories in
   API order; topMore = the slice's 20 most-viewed; end = for page 2,
   the remainder came back empty from a pool short of a full 100 (the
   blog simply has nothing more), and from page 3 on, the API page
   came back short (fewer than a full 100) or empty. The lock
   treatment is pp_feed_for's, computed the same way: topics from the
   member's marks/learned, and the global top-10 ids from the page-1
   pool sorted by views. */
function pp_feed_more($m, $page) {
  $page = (int) $page;
  if ($page < 2) $page = 2;
  if ($page === 2) {
    $pool1 = pp_articles();
    $arts = array_slice($pool1, 40);
    $end = count($arts) === 0 && count($pool1) < 100;
  } else {
    $arts = pp_articles_page($page - 1);
    $end = count($arts) < 100;
  }
  $marks = pp_parse_json($m['marks_json'] ?? '{}', []);
  if (!is_array($marks)) $marks = [];
  $learned = pp_parse_json($m['learned_json'] ?? '{}', []);
  if (!is_array($learned)) $learned = [];
  $topics = (!empty($marks['topics']) && is_array($marks['topics'])) ? $marks['topics']
    : array_values(array_filter(array_keys($learned), function ($k) use ($learned) { return pp_n0($learned[$k]) >= 2; }));
  $locked = pp_is_locked($m);
  $pool = pp_articles();
  usort($pool, function ($a, $b) { return pp_n0($b['views']) <=> pp_n0($a['views']); });
  $topIds = [];
  foreach (array_slice($pool, 0, 10) as $t) $topIds[$t['id']] = true;
  $present = function ($a) use ($locked, $topics, $topIds) {
    if ($locked && in_array($a['cat'], $topics, true) && !isset($topIds[$a['id']])) {
      return ['id' => $a['id'], 'title' => $a['title'], 'cat' => $a['cat'], 'views' => $a['views'],
        'img' => $a['img'], 'date' => $a['date'], 'excerpt' => $a['excerpt'], 'url' => '', 'locked' => true];
    }
    return $a;
  };
  $top = $arts;
  usort($top, function ($a, $b) { return pp_n0($b['views']) <=> pp_n0($a['views']); });
  $cut = time() - 86400;
  $top = array_values(array_filter($top, function ($a) use ($cut) { return pp_art_ts($a) >= $cut; }));
  return ['ok' => true, 'page' => $page,
    'latest' => array_values(array_map($present, $arts)),
    'topMore' => array_values(array_map($present, array_slice($top, 0, 20))),
    'end' => $end];
}

function pp_share(&$m, $platform) {
  if (!in_array($platform, PP_PLATFORMS, true)) return ['err' => 'Unknown platform.'];
  $t = pp_today();
  if ($m['share_date'] !== $t) { $m['share_date'] = $t; $m['share_platforms'] = '[]'; $m['share_grant_today'] = 0; }
  $plats = pp_parse_json($m['share_platforms'] ?? '[]', []);
  if (!is_array($plats)) $plats = [];
  if (!in_array($platform, $plats, true)) $plats[] = $platform;
  $grant = 0;
  if (pp_n0($m['share_grant_today']) === 0 && count($plats) >= 1) $grant = 1;
  if (count($plats) >= count(PP_PLATFORMS) && pp_n0($m['share_grant_today']) < PP_ALL_PLATFORMS_TOTAL) {
    $grant = max($grant, PP_ALL_PLATFORMS_TOTAL - pp_n0($m['share_grant_today']));
  }
  $actual = 0;
  if ($grant > 0) {
    $before = pp_n0($m['credit_days']);
    $m['credit_days'] = min(PP_CREDIT_CAP, $before + $grant);
    $actual = $m['credit_days'] - $before;
    /* share_grant_today rises by the NOMINAL grant even when the bank cap
       clipped the credited amount — preserved exactly. The log, though,
       records the amount actually credited, and only when it is > 0. */
    $m['share_grant_today'] = pp_n0($m['share_grant_today']) + $grant;
    if ($actual > 0) {
      pp_log($m['email'], $actual,
        'share: ' . $platform . (count($plats) >= count(PP_PLATFORMS) ? ' (all platforms)' : ''),
        $m['credit_days']);
    }
  }
  $m['share_platforms'] = json_encode(array_values($plats));
  pp_save_member($m);
  return ['ok' => true, 'credit' => $m['credit_days'], 'granted' => $actual, 'sharedToday' => array_values($plats)];
}

/* ---------------- Event Centers ---------------------------------------------
   Rentable event spaces listed by their owners. THE AIM: a member can know
   EVERYTHING about a space without coming to the location — owners declare
   everything, and nothing goes live until it passes the completeness check.
   Photos are LOCAL FILES under the uploads directory (the port removes the
   Google Drive dependency — and its never-granted permission — entirely). */

function pp_norm_postal($s) {
  $s = pp_slice(trim(preg_replace('/\s+/', ' ', strtoupper(pp_s($s)))), 12);
  if (preg_match('/^[A-Z]\d[A-Z][ ]?\d[A-Z]\d$/', $s)) return $s;   /* Canada */
  if (preg_match('/^\d{5}(-\d{4})?$/', $s)) return $s;              /* USA */
  if (preg_match('/^[A-Z0-9][A-Z0-9 -]{2,9}$/', $s)) return $s;    /* anywhere else, sane shape */
  return '';
}
function pp_postal_prefix($s) {
  /* FSA-style proximity key: first 3 chars of the compact code. */
  return pp_slice(preg_replace('/[^A-Z0-9]/', '', strtoupper(pp_s($s))), 3);
}

/* uploads store helpers */
function pp_uploads_dir() {
  $cfg = pp_config();
  $dir = ($cfg && !empty($cfg['uploads_dir'])) ? $cfg['uploads_dir'] : (__DIR__ . '/uploads/centers');
  if (!is_dir($dir)) @mkdir($dir, 0775, true);
  return $dir;
}
function pp_photo_url($id) {
  $cfg = pp_config();
  $base = ($cfg && !empty($cfg['uploads_url'])) ? rtrim((string) $cfg['uploads_url'], '/') : 'uploads/centers';
  return $base . '/' . $id;
}
/* A claimed photo id is verified the way the original verified Drive
   parentage: the file must actually exist in the centers photo store, and
   the id must be a plain storage key (no path tricks). */
function pp_photo_exists($id) {
  $id = (string) $id;
  if ($id === '' || basename($id) !== $id) return false;
  return is_file(pp_uploads_dir() . '/' . $id);
}

function pp_ct_num($v) {
  if ($v === '' || $v === null) return null;
  $s = preg_replace('/[^0-9.]/', '', (string) $v);
  if ($s === '' || $s === '.' || substr_count($s, '.') > 1) return null; /* Number('1.2.3') is NaN */
  return $s + 0;
}
function pp_ct_str_list($v, $allowed) {
  $out = [];
  if (is_array($v)) {
    foreach ($v as $item) {
      $s = pp_slice(pp_s($item), 60);
      if ($s !== '' && in_array($s, $allowed, true) && !in_array($s, $out, true)) $out[] = $s;
    }
  }
  return $out;
}

/* Photo ingest — the client reads each photo to base64 and calls this once
   per photo BEFORE submitting the form. In the port the file lands in the
   local uploads store under an unguessable name; the returned id is the
   storage key the form then attaches (with its area) to the submission. */
function pp_center_photo_upload($p) {
  $b64 = pp_s($p['dataB64'] ?? '');
  if ($b64 === '') return ['ok' => false, 'msg' => 'No photo data received.'];
  $mime = pp_s($p['mimeType'] ?? '');
  if (!preg_match('/^image\/(jpeg|png|webp|gif|heic|heif)$/i', $mime)) {
    return ['ok' => false, 'msg' => 'Photos must be image files (JPG, PNG, WebP or GIF).'];
  }
  $bytes = base64_decode($b64, true);
  if ($bytes === false) return ['ok' => false, 'msg' => 'That photo could not be read.'];
  if (strlen($bytes) === 0) return ['ok' => false, 'msg' => 'That photo is empty.'];
  if (strlen($bytes) > 10 * 1024 * 1024) return ['ok' => false, 'msg' => 'Photo is too large (max 10 MB) — pick a smaller copy.'];
  $name = pp_slice(preg_replace('/[^\w.\- ]/', '', pp_s($p['filename'] ?? 'center-photo')), 80);
  if ($name === '') $name = 'center-photo';
  $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
             'image/gif' => 'gif', 'image/heic' => 'heic', 'image/heif' => 'heif'];
  $ext = $extMap[strtolower($mime)] ?? 'img';
  $id = 'CTP' . pp_now_ms() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
  if (file_put_contents(pp_uploads_dir() . '/' . $id, $bytes, LOCK_EX) === false) {
    return ['ok' => false, 'msg' => 'That photo could not be saved — try again.'];
  }
  return ['ok' => true, 'id' => $id, 'url' => pp_photo_url($id)];
}

/* ---------------- ID verification (owner's model, 2026-11-03) -------------
   To post a party/event or a center you must be a registered member. The
   first time you post, the next screen asks for a photo ID and a selfie —
   once only. The manager checks them; approval turns on the member's
   green tick (members.id_verified) and releases the held post. A badged
   member's uploads go live at once, with no approval step. Every upload
   also emails the notification address. */
function pp_verify_schema() {
  static $done = false;
  if ($done) return;
  $done = true;
  try { pp_q("CREATE TABLE IF NOT EXISTS verifications (
    email VARCHAR(190) NOT NULL PRIMARY KEY,
    name VARCHAR(120) NOT NULL DEFAULT '',
    id_photo VARCHAR(120) NOT NULL DEFAULT '',
    selfie_photo VARCHAR(120) NOT NULL DEFAULT '',
    status VARCHAR(10) NOT NULL DEFAULT 'pending',
    submitted VARCHAR(40) NOT NULL DEFAULT '',
    decided VARCHAR(40) NOT NULL DEFAULT ''
  )"); } catch (Throwable $e) {}
  try { pp_q("ALTER TABLE members ADD COLUMN id_verified TINYINT NOT NULL DEFAULT 0"); } catch (Throwable $e) {}
  try { pp_q("ALTER TABLE verifications ADD COLUMN attempts INT NOT NULL DEFAULT 0"); } catch (Throwable $e) {}
  try { pp_q("ALTER TABLE verifications ADD COLUMN manual TINYINT NOT NULL DEFAULT 0"); } catch (Throwable $e) {}
  try { pp_q("ALTER TABLE verifications ADD COLUMN id_number VARCHAR(60) NOT NULL DEFAULT ''"); } catch (Throwable $e) {}
  try { pp_q("ALTER TABLE events ADD COLUMN submitter_email VARCHAR(190) NOT NULL DEFAULT ''"); } catch (Throwable $e) {}
  /* Package 4: per-member event saves (the Interested button's durable
     half) + the day-before reminder's bookkeeping. reminded_on is set
     once, when the reminder email for that save has been sent. */
  try { pp_q("CREATE TABLE IF NOT EXISTS event_saves (
    email VARCHAR(190) NOT NULL,
    event_id VARCHAR(40) NOT NULL,
    saved_at VARCHAR(16) NOT NULL DEFAULT '',
    reminded_on DATE NULL,
    PRIMARY KEY (email, event_id),
    KEY idx_event_saves_event (event_id)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"); } catch (Throwable $e) {}
}
function pp_notify_upload($subject, $body) {
  try {
    $st = pp_settings();
    $to = trim((string) ($st['notifyEmail'] ?? ''));
    if ($to === '') $to = 'spacomedia@gmail.com';
    pp_mail($to, $subject, $body);
  } catch (Throwable $e) {}
}
function pp_verify_dir() {
  $dir = __DIR__ . '/uploads/verify';
  if (!is_dir($dir)) @mkdir($dir, 0775, true);
  return $dir;
}
function pp_verify_url($id) {
  $cfg = pp_config();
  $base = ($cfg && !empty($cfg['uploads_url'])) ? rtrim((string) $cfg['uploads_url'], '/') : 'uploads/centers';
  $base = preg_replace('#/centers$#', '/verify', $base);
  return $base . '/' . $id;
}
function pp_verify_photo_upload($p) {
  $b64 = pp_s($p['dataB64'] ?? '');
  if ($b64 === '') return ['ok' => false, 'msg' => 'No photo data received.'];
  $mime = pp_s($p['mimeType'] ?? '');
  if (!preg_match('/^image\/(jpeg|png|webp|gif|heic|heif)$/i', $mime)) {
    return ['ok' => false, 'msg' => 'Photos must be image files (JPG, PNG, WebP or GIF).'];
  }
  $bytes = base64_decode($b64, true);
  if ($bytes === false || strlen($bytes) === 0) return ['ok' => false, 'msg' => 'That photo could not be read.'];
  if (strlen($bytes) > 10 * 1024 * 1024) return ['ok' => false, 'msg' => 'Photo is too large (max 10 MB) — pick a smaller copy.'];
  $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
             'image/gif' => 'gif', 'image/heic' => 'heic', 'image/heif' => 'heif'];
  $ext = $extMap[strtolower($mime)] ?? 'img';
  $id = 'VFP' . pp_now_ms() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
  if (file_put_contents(pp_verify_dir() . '/' . $id, $bytes, LOCK_EX) === false) {
    return ['ok' => false, 'msg' => 'That photo could not be saved — try again.'];
  }
  return ['ok' => true, 'id' => $id, 'url' => pp_verify_url($id)];
}
function pp_verify_photo_exists($id) {
  $id = (string) $id;
  if ($id === '' || basename($id) !== $id) return false;
  return is_file(pp_verify_dir() . '/' . $id);
}
function pp_submit_verification($m, $p) {
  pp_verify_schema();
  $idPhoto = pp_s($p['id_photo'] ?? '');
  $selfie = pp_s($p['selfie_photo'] ?? '');
  if (!pp_verify_photo_exists($idPhoto)) return ['ok' => false, 'msg' => 'Upload a photo of your ID first.'];
  if (!pp_verify_photo_exists($selfie)) return ['ok' => false, 'msg' => 'Upload a selfie of your face first.'];
  pp_q('INSERT INTO verifications (email, name, id_photo, selfie_photo, status, submitted, decided, manual)
        VALUES (?, ?, ?, ?, ?, ?, ?, 0) ON DUPLICATE KEY UPDATE
        name = VALUES(name), id_photo = VALUES(id_photo), selfie_photo = VALUES(selfie_photo),
        status = VALUES(status), submitted = VALUES(submitted), decided = VALUES(decided), manual = 0',
    [$m['email'], $m['name'], $idPhoto, $selfie, 'pending', pp_now(), '']);
  pp_notify_upload('Profilo Community — new verification sent in',
    $m['name'] . ' (' . $m['email'] . ") sent their ID and selfie. The AI check is running — it only reaches the Manager queue if the AI cannot decide or the member asks for a manual review.");
  pp_verify_bell();
  return ['ok' => true, 'msg' => 'Sent. Your documents are under review — your post goes live as soon as your verification is complete.'];
}
function pp_verifications_all() {
  pp_verify_schema();
  $rows = pp_q("SELECT * FROM verifications ORDER BY (status = 'pending') DESC, submitted DESC")->fetchAll();
  $out = [];
  foreach ($rows as $r) {
    $out[] = ['email' => (string) $r['email'], 'name' => (string) $r['name'],
      'id_url' => pp_verify_url((string) $r['id_photo']), 'selfie_url' => pp_verify_url((string) $r['selfie_photo']),
      'status' => (string) $r['status'], 'submitted' => (string) $r['submitted'],
      'decided' => (string) ($r['decided'] ?? ''),
      'attempts' => pp_n0($r['attempts'] ?? 0), 'manual' => pp_n0($r['manual'] ?? 0),
      'id_number' => (string) ($r['id_number'] ?? '')];
  }
  return $out;
}
function pp_verify_bell() {
  try { @file_put_contents(__DIR__ . '/verify-bell.txt', (string) time()); } catch (Throwable $e) {}
}
function pp_verify_row($email) {
  try {
    pp_verify_schema();
    $row = pp_q('SELECT * FROM verifications WHERE email = ?', [strtolower(trim((string) $email))])->fetch();
    return $row ?: null;
  } catch (Throwable $e) { return null; }
}
function pp_verify_status($m) {
  if (!empty($m['id_verified'])) return 'approved';
  $row = pp_verify_row($m['email'] ?? '');
  return $row ? (string) $row['status'] : 'none';
}
function pp_verify_attempts($m) {
  $row = pp_verify_row($m['email'] ?? '');
  return $row ? pp_n0($row['attempts'] ?? 0) : 0;
}
function pp_request_manual_review($m) {
  pp_verify_schema();
  $row = pp_verify_row($m['email']);
  if (!$row) return ['ok' => false, 'msg' => 'Send your ID and selfie first.'];
  if (pp_n0($row['attempts'] ?? 0) < 4) return ['ok' => false, 'msg' => 'Manual review opens after 4 tries — send a clearer ID photo and selfie and try again.'];
  pp_q("UPDATE verifications SET status = 'manual', manual = 1 WHERE email = ?", [$m['email']]);
  pp_notify_upload('Profilo Community — MANUAL review requested',
    $m['name'] . ' (' . $m['email'] . ") asked for a manual review after " . pp_n0($row['attempts'] ?? 0) . " failed AI tries.
Open the app Manager, then Verifications, and decide it there.");
  pp_verify_bell();
  return ['ok' => true, 'msg' => 'Sent — our team will check it by hand. Watch your email.'];
}
function pp_owner_verified($email) {
  static $cache = [];
  $email = strtolower(trim((string) $email));
  if ($email === '') return false;
  if (!array_key_exists($email, $cache)) {
    try {
      pp_verify_schema();
      $m = pp_find_member($email);
      $cache[$email] = $m && !empty($m['id_verified']);
    } catch (Throwable $e) { $cache[$email] = false; }
  }
  return $cache[$email];
}

/* The completeness gate — the single list of what a listing MUST declare
   before it can go live. Used three ways: addCenter refuses an incomplete
   submission and names what is missing; the manager queue shows this report
   for every pending listing; manager approval refuses while anything is
   missing. Photo AREA coverage is reported for the manager's eye — not an
   automatic fail. */
function pp_center_completeness($c) {
  $missing = [];
  $req = function ($cond, $label) use (&$missing) { if (!$cond) $missing[] = $label; };
  /* Normalize the list/object fields (stored rows hand back parsed JSON whose
     empty tent object may arrive as stdClass). */
  $tent = $c['tent'] ?? [];
  if (is_object($tent)) $tent = (array) $tent;
  if (!is_array($tent)) $tent = [];
  $hasL = is_array($c['has'] ?? null) ? $c['has'] : [];
  $provL = is_array($c['provides'] ?? null) ? $c['provides'] : [];
  $suitsL = is_array($c['suits'] ?? null) ? $c['suits'] : [];
  $photosL = is_array($c['photos'] ?? null) ? $c['photos'] : [];
  $req(($c['name'] ?? '') !== '', 'Center name');
  $req(in_array($c['type'] ?? '', PP_CT_TYPES, true), 'Type of center');
  $req(($c['address'] ?? '') !== '', 'Full address');
  $req(($c['city'] ?? '') !== '', 'City');
  $req(($c['region'] ?? '') !== '', 'State / Province');
  $req(pp_norm_postal($c['postal_code'] ?? '') !== '', 'Postal code');
  $req(($c['country'] ?? '') !== '', 'Country');
  $req(($c['owner_name'] ?? '') !== '', 'Owner / business name');
  $req(($c['phone'] ?? '') !== '', 'Phone');
  $req(($c['whatsapp'] ?? '') !== '', 'WhatsApp');
  $req(pp_ct_num($c['price'] ?? null) !== null && pp_ct_num($c['price']) > 0, 'Price (a real number — no "call for price")');
  $req(in_array($c['price_basis'] ?? '', ['per day', 'per hour', 'per event'], true), 'Price basis (per day / per hour / per event)');
  $req(($c['min_booking'] ?? '') !== '', 'Minimum booking');
  $req(pp_ct_num($c['cap_seated'] ?? null) !== null && pp_ct_num($c['cap_seated']) > 0, 'Capacity — guests seated');
  $req(pp_ct_num($c['parking_cars'] ?? null) !== null, 'Parking — number of cars');
  $req(pp_ct_num($c['deposit'] ?? null) !== null, 'Deposit amount (0 if none)');
  if (in_array($c['type'] ?? '', PP_CT_HOUSE_TYPES, true)) {
    $req(pp_ct_num($c['bedrooms_n'] ?? null) !== null, 'Bedrooms — how many (houses)');
    $req(pp_ct_num($c['bathrooms_n'] ?? null) !== null, 'Bathrooms — how many (houses)');
  }
  if (($c['type'] ?? '') === 'Tent') {
    $req(!empty($tent['size']), 'Tent size');
    $req(pp_ct_num($tent['capacity'] ?? null) !== null && pp_ct_num($tent['capacity']) > 0, 'Capacity under the tent');
    $req(!empty($tent['setup']), 'Tent setup / teardown — who does it');
  }
  $req(count($hasL) >= 1, 'What the center has — tick at least one');
  foreach ($provL as $prov) {
    if (($prov['n'] ?? '') === 'Chairs') $req(pp_ct_num($c['chairs_n'] ?? null) !== null, 'Chairs — how many (tick + count)');
    if (($prov['n'] ?? '') === 'Tables') $req(pp_ct_num($c['tables_n'] ?? null) !== null, 'Tables — how many (tick + count)');
  }
  $req(count($suitsL) >= 1, 'Suits these events — tick at least one');
  $req(($c['price_covers'] ?? '') !== '', 'What the price covers');
  if (in_array($c['type'] ?? '', PP_CT_OUTDOOR_TYPES, true) || in_array('Outdoor space', $hasL, true)) {
    $req(($c['rain_backup'] ?? '') !== '', 'Rain plan — indoor backup for outdoor spaces');
  }
  $req(($c['days_available'] ?? '') !== '', 'Days available');
  if (($c['open_24h'] ?? '') !== 'yes') {
    $req(($c['start_time'] ?? '') !== '', 'Start time');
    $req(($c['close_time'] ?? '') !== '', 'Close time');
  }
  $req(($c['cancellation'] ?? '') !== '', 'Cancellation policy');
  $req(trim((string) ($c['description'] ?? '')) !== '', 'Short description');
  $req(count($photosL) >= PP_CT_MIN_PHOTOS, 'Photos — at least ' . PP_CT_MIN_PHOTOS . ' (has ' . count($photosL) . ')');
  $areas = [];
  foreach ($photosL as $ph) { if (is_array($ph) && !empty($ph['area'])) $areas[$ph['area']] = true; }
  return ['ok' => count($missing) === 0, 'missing' => $missing,
          'photoCount' => count($photosL), 'areasCovered' => array_keys($areas)];
}

function pp_row_to_center($v) {
  $tent = pp_parse_json($v['tent_json'] ?? '', null);
  if (!is_array($tent)) $tent = [];
  return [
    'id' => (string) $v['id'], 'name' => (string) $v['name'], 'type' => (string) $v['type'],
    'address' => (string) $v['address'], 'city' => (string) $v['city'], 'region' => (string) $v['region'],
    'postal_code' => (string) $v['postal_code'], 'country' => (string) $v['country'],
    'owner_name' => (string) $v['owner_name'], 'phone' => (string) $v['phone'],
    'whatsapp' => (string) $v['whatsapp'], 'email' => (string) $v['email'],
    'price' => (string) $v['price'], 'price_basis' => (string) $v['price_basis'],
    'min_booking' => (string) $v['min_booking'],
    'cap_seated' => pp_num($v['cap_seated'] ?? null), 'cap_standing' => pp_num($v['cap_standing'] ?? null),
    'parking_cars' => pp_num($v['parking_cars'] ?? null), 'deposit' => (string) $v['deposit'],
    'size_text' => (string) $v['size_text'],
    'tables_n' => pp_num($v['tables_n'] ?? null), 'chairs_n' => pp_num($v['chairs_n'] ?? null),
    'restrooms_n' => pp_num($v['restrooms_n'] ?? null), 'bedrooms_n' => pp_num($v['bedrooms_n'] ?? null),
    'bathrooms_n' => pp_num($v['bathrooms_n'] ?? null),
    'tent' => pp_obj($tent),
    'has' => pp_parse_json($v['has_json'] ?? '', []), 'provides' => pp_parse_json($v['provides_json'] ?? '', []),
    'extras' => pp_parse_json($v['extras_json'] ?? '', []),
    'allow' => pp_parse_json($v['allow_json'] ?? '', []), 'dontallow' => pp_parse_json($v['dontallow_json'] ?? '', []),
    'other_rules' => (string) $v['other_rules'], 'suits' => pp_parse_json($v['suits_json'] ?? '', []),
    'price_covers' => (string) $v['price_covers'], 'rain_backup' => (string) $v['rain_backup'],
    'landmark' => (string) $v['landmark'], 'tour_url' => (string) $v['tour_url'],
    'video_url' => (string) $v['video_url'], 'days_available' => (string) $v['days_available'],
    'start_time' => (string) $v['start_time'], 'close_time' => (string) $v['close_time'],
    'open_24h' => (string) $v['open_24h'], 'blocked_dates' => (string) $v['blocked_dates'],
    'booking_how' => (string) $v['booking_how'], 'payment_methods' => (string) $v['payment_methods'],
    'cancellation' => (string) $v['cancellation'], 'description' => (string) ($v['description'] ?? ''),
    'photos' => pp_parse_json($v['photos_json'] ?? '', []),
    'uploaded_by' => (string) $v['uploaded_by'], 'status' => (string) $v['status'],
    'submitted' => (string) $v['submitted'], 'checked_date' => pp_dstr($v['checked_date'] ?? null),
    'lat' => pp_num($v['lat'] ?? null), 'lng' => pp_num($v['lng'] ?? null),
    'submitter_email' => (string) ($v['submitter_email'] ?? ''),
    'owner_verified' => pp_owner_verified($v['submitter_email'] ?? ''),
  ];
}

function pp_get_center($id) {
  $row = pp_q('SELECT * FROM centers WHERE id = ?', [(string) $id])->fetch();
  return $row ? pp_row_to_center($row) : null;
}

function pp_add_center($p) {
  /* Owner's model (2026-11-07): centers are a service the team provides for
     the people - nobody adds their own center. Only the ProfiloPolitics
     manager path (as=profilopolitics + manager PIN) can add one. */
  if (pp_s($p['as'] ?? '') !== 'profilopolitics' || pp_s($p['managerPin'] ?? '') !== pp_manager_pin()) {
    return ['ok' => false, 'msg' => 'Event centers are added by the ProfiloPolitics team - center uploads are not open.'];
  }
  $asTeam = pp_s($p['as'] ?? 'owner') === 'profilopolitics';
  if ($asTeam && pp_s($p['managerPin'] ?? '') !== pp_manager_pin()) {
    return ['ok' => false, 'msg' => 'Posting as ProfiloPolitics needs the manager PIN.'];
  }
  $ownerMember = null; $ownerVerified = false;
  if (!$asTeam) {
    /* Owner's model (2026-11-03): posting takes a registered member; the
       badge replaces the approval wait. */
    pp_verify_schema();
    $a = pp_auth($p['submitter_email'] ?? '', $p['pin'] ?? '');
    if (isset($a['err'])) return ['ok' => false, 'msg' => 'Join or log in first — only registered members can post an event center.'];
    $ownerMember = $a['m'];
    $ownerVerified = !empty($ownerMember['id_verified']);
  }
  $S = function ($k, $max = 200) use ($p) { return pp_trim_slice($p[$k] ?? '', $max); };
  $provides = [];
  $providesIn = (isset($p['provides']) && is_array($p['provides'])) ? $p['provides'] : [];
  foreach ($providesIn as $item) {
    if (!is_array($item)) continue;
    $nm = pp_slice(pp_s($item['n'] ?? ''), 60);
    if (in_array($nm, PP_CT_PROVIDES, true)) {
      $provides[] = ['n' => $nm, 'x' => pp_trim_slice($item['x'] ?? '', 40)];
    }
  }
  $extras = [];
  $extrasIn = (isset($p['extras']) && is_array($p['extras'])) ? $p['extras'] : [];
  foreach ($extrasIn as $item) {
    if (count($extras) >= 8) break;
    if (!is_array($item)) continue;
    $en = pp_trim_slice($item['name'] ?? '', 60);
    $ec = pp_trim_slice($item['cost'] ?? '', 40);
    if ($en !== '') $extras[] = ['name' => $en, 'cost' => $ec];
  }
  /* Photos are collected as claimed ids first; the completeness gate runs
     BEFORE any storage verification, so an incomplete submission always gets
     its missing-fields list. Verification (each id must be a real file in
     the uploads store, uploaded through the photo endpoint a moment ago —
     no hotlinked or invented photos) happens after, and the count is
     re-checked against what survives. */
  $photos = [];
  $seenIds = [];
  $photosIn = (isset($p['photos']) && is_array($p['photos'])) ? $p['photos'] : [];
  foreach ($photosIn as $item) {
    if (!is_array($item)) continue;
    $fid0 = pp_s($item['id'] ?? '');
    if ($fid0 === '' || isset($seenIds[$fid0])) continue;
    $seenIds[$fid0] = true;
    $area0 = pp_s($item['area'] ?? 'Other');
    if (!in_array($area0, PP_CT_AREAS, true)) $area0 = 'Other';
    $photos[] = ['id' => $fid0, 'area' => $area0, 'url' => pp_photo_url($fid0)];
  }
  $tentIn = (isset($p['tent']) && is_array($p['tent'])) ? $p['tent'] : [];
  $c = [
    'name' => $S('name', 160), 'type' => $S('type', 60), 'address' => $S('address', 200),
    'city' => $S('city', 80), 'region' => $S('region', 80), 'postal_code' => pp_norm_postal($p['postal_code'] ?? ''),
    'country' => $S('country', 40), 'owner_name' => $S('owner_name', 120), 'phone' => $S('phone', 60),
    'whatsapp' => $S('whatsapp', 60), 'email' => $S('email', 120), 'price' => $S('price', 20),
    'price_basis' => in_array(pp_s($p['price_basis'] ?? ''), ['per day', 'per hour', 'per event'], true) ? pp_s($p['price_basis']) : '',
    'min_booking' => $S('min_booking', 60),
    'cap_seated' => $p['cap_seated'] ?? null, 'cap_standing' => $p['cap_standing'] ?? null,
    'parking_cars' => $p['parking_cars'] ?? null, 'deposit' => $S('deposit', 20),
    'size_text' => $S('size_text', 60),
    'tables_n' => $p['tables_n'] ?? null, 'chairs_n' => $p['chairs_n'] ?? null,
    'restrooms_n' => $p['restrooms_n'] ?? null, 'bedrooms_n' => $p['bedrooms_n'] ?? null,
    'bathrooms_n' => $p['bathrooms_n'] ?? null,
    'tent' => ['size' => pp_trim_slice($tentIn['size'] ?? '', 60),
               'capacity' => $tentIn['capacity'] ?? null,
               'setup' => pp_trim_slice($tentIn['setup'] ?? '', 120)],
    'has' => pp_ct_str_list($p['has'] ?? null, PP_CT_HAS), 'provides' => $provides, 'extras' => $extras,
    'allow' => pp_ct_str_list($p['allow'] ?? null, PP_CT_ALLOW),
    'dontallow' => pp_ct_str_list($p['dontallow'] ?? null, PP_CT_DONT),
    'other_rules' => $S('other_rules', 300), 'suits' => pp_ct_str_list($p['suits'] ?? null, PP_CT_SUITS),
    'price_covers' => $S('price_covers', 500), 'rain_backup' => $S('rain_backup', 200),
    'landmark' => $S('landmark', 160), 'tour_url' => $S('tour_url', 400), 'video_url' => $S('video_url', 400),
    'days_available' => $S('days_available', 120),
    'start_time' => $S('start_time', 20), 'close_time' => $S('close_time', 20),
    'open_24h' => pp_s($p['open_24h'] ?? '') === 'yes' ? 'yes' : 'no',
    'blocked_dates' => $S('blocked_dates', 500), 'booking_how' => $S('booking_how', 300),
    'payment_methods' => $S('payment_methods', 200), 'cancellation' => $S('cancellation', 300),
    'description' => $S('description', 1000), 'photos' => $photos,
    'uploaded_by' => $asTeam ? 'ProfiloPolitics' : $S('owner_name', 120),
    'submitter_email' => pp_slice(strtolower(trim(pp_s($p['submitter_email'] ?? ''))), 120),
  ];
  /* The user's rule (2026-10-30): the full completeness gate is mandatory
     only when a CLIENT publishes. Team posts (as=profilopolitics) need only
     the core identity of the place; every other detail is included when it
     is known and left blank when it is not. */
  if ($asTeam) {
    $coreMissing = [];
    if ($c['name'] === '') $coreMissing[] = 'Center name';
    if (!in_array($c['type'], PP_CT_TYPES, true)) $coreMissing[] = 'Type of center';
    if ($c['address'] === '') $coreMissing[] = 'Full address';
    if ($c['city'] === '') $coreMissing[] = 'City';
    if ($c['region'] === '') $coreMissing[] = 'State / Province';
    if (pp_norm_postal($c['postal_code']) === '') $coreMissing[] = 'Postal code';
    if ($c['country'] === '') $coreMissing[] = 'Country';
    if ($coreMissing) {
      return ['ok' => false,
        'msg' => 'A team listing still needs the basics: ' . implode('; ', $coreMissing),
        'missing' => $coreMissing];
    }
  } else {
    $comp = pp_center_completeness($c);
    if (!$comp['ok']) {
      return ['ok' => false,
        'msg' => 'Your listing is not complete yet — the aim is that a member can know everything without coming to the location. Missing: ' . implode('; ', $comp['missing']),
        'missing' => $comp['missing']];
    }
  }
  $verifiedPhotos = [];
  foreach ($c['photos'] as $ph) { if (pp_photo_exists($ph['id'])) $verifiedPhotos[] = $ph; }
  $minPhotos = $asTeam ? 1 : PP_CT_MIN_PHOTOS;
  if (count($verifiedPhotos) < $minPhotos) {
    return ['ok' => false, 'msg' => 'Some of your photos could not be verified — please upload your photos again (at least ' . $minPhotos . ' must come through the photo uploader).'];
  }
  $c['photos'] = $verifiedPhotos;
  $geoQ1 = implode(', ', array_filter([$c['postal_code'], $c['city'], $c['region'], $c['country']], function ($x) { return $x !== ''; }));
  $geo = pp_ct_geo($geoQ1);
  if (!$geo) {
    $geoQ2 = implode(', ', array_filter([$c['address'], $c['city'], $c['region'], $c['country']], function ($x) { return $x !== ''; }));
    $geo = pp_ct_geo($geoQ2);
  }
  $id = 'CT' . pp_now_ms();
  $status = ($asTeam || $ownerVerified) ? 'live' : 'pending';
  /* Numeric columns are stored gate-normalized (pp_ct_num) so what is stored
     is exactly what the completeness gate validated. */
  $numOrNull = function ($v) { return pp_ct_num($v); };
  pp_q('INSERT INTO centers (id, name, type, address, city, region, postal_code, country, owner_name, '
     . 'phone, whatsapp, email, price, price_basis, min_booking, cap_seated, cap_standing, parking_cars, '
     . 'deposit, size_text, tables_n, chairs_n, restrooms_n, bedrooms_n, bathrooms_n, tent_json, has_json, '
     . 'provides_json, extras_json, allow_json, dontallow_json, other_rules, suits_json, price_covers, '
     . 'rain_backup, landmark, tour_url, video_url, days_available, start_time, close_time, open_24h, '
     . 'blocked_dates, booking_how, payment_methods, cancellation, description, photos_json, uploaded_by, '
     . 'status, submitted, checked_date, lat, lng, submitter_email) VALUES ('
     . implode(', ', array_fill(0, 55, '?')) . ')',
    [$id, $c['name'], $c['type'], $c['address'], $c['city'], $c['region'], $c['postal_code'], $c['country'],
     $c['owner_name'], $c['phone'], $c['whatsapp'], $c['email'], $c['price'], $c['price_basis'],
     $c['min_booking'], $numOrNull($c['cap_seated']), $numOrNull($c['cap_standing']), $numOrNull($c['parking_cars']),
     $c['deposit'], $c['size_text'], $numOrNull($c['tables_n']), $numOrNull($c['chairs_n']),
     $numOrNull($c['restrooms_n']), $numOrNull($c['bedrooms_n']), $numOrNull($c['bathrooms_n']),
     json_encode($c['tent']), json_encode($c['has']), json_encode($c['provides']), json_encode($c['extras']),
     json_encode($c['allow']), json_encode($c['dontallow']), $c['other_rules'], json_encode($c['suits']),
     $c['price_covers'], $c['rain_backup'], $c['landmark'], $c['tour_url'], $c['video_url'],
     $c['days_available'], $c['open_24h'] === 'yes' ? '' : $c['start_time'],
     $c['open_24h'] === 'yes' ? '' : $c['close_time'], $c['open_24h'], $c['blocked_dates'],
     $c['booking_how'], $c['payment_methods'], $c['cancellation'], $c['description'],
     json_encode($c['photos']), $c['uploaded_by'], $status, pp_now(),
     ($asTeam || $ownerVerified) ? pp_today() : null, $geo ? $geo['lat'] : null, $geo ? $geo['lng'] : null, $c['submitter_email']]);
  if (!$asTeam && $ownerMember) {
    pp_notify_upload('Profilo Community — new event center ' . ($status === 'live' ? 'posted (live)' : 'sent in (waiting)'),
      $c['name'] . ' — ' . $c['city'] . ', ' . $c['region'] . "\n" .
      'Posted by ' . $ownerMember['name'] . ' (' . $ownerMember['email'] . ')' .
      ($ownerVerified ? ' — verified member, live at once.' : ' — goes live when the member is verified (or on manager approval).'));
  }
  return ['ok' => true, 'id' => $id, 'status' => $status, 'geocoded' => !!$geo,
    'needsVerification' => (!$asTeam && !$ownerVerified),
    'msg' => $asTeam ? 'Your center is live.'
      : ($ownerVerified ? 'Your center is live.'
        : 'Sent. One more step — verify yourself once (next screen) and your center goes live.')];
}

/* Manager's all-centers list: every status, completeness attached, pending
   first (the checking queue), then newest-submitted first. */
function pp_centers_all() {
  $rows = pp_q('SELECT * FROM centers')->fetchAll();
  $out = [];
  foreach ($rows as $r) {
    if (($r['id'] ?? '') === '' || $r['id'] === null) continue;
    $c = pp_row_to_center($r);
    $c['completeness'] = pp_center_completeness($c);
    $out[] = $c;
  }
  usort($out, function ($a, $b) {
    $pa = $a['status'] === 'pending' ? 0 : 1;
    $pb = $b['status'] === 'pending' ? 0 : 1;
    if ($pa !== $pb) return $pa - $pb;
    return pp_lt1($a['submitted'], $b['submitted']) === -1 ? 1 : -1;
  });
  return $out;
}

/* Member browse — public like 'events'. Open to ALL members including
   credit-out (locked) members: browsing centers is not news access.
   Ordering: true distance when both sides are geocoded (nearest first);
   otherwise postal-prefix proximity — and distance stays null so a card
   never shows a false distance. */
function pp_centers_for($p) {
  $postal = pp_norm_postal($p['postal'] ?? '');
  $mGeo = null;
  if (isset($p['lat'], $p['lng']) && is_numeric($p['lat']) && is_numeric($p['lng'])) {
    $mGeo = ['lat' => $p['lat'] + 0, 'lng' => $p['lng'] + 0];
  } elseif ($postal !== '') {
    $mGeo = pp_ct_geo($postal);
  }
  $rows = pp_q('SELECT * FROM centers')->fetchAll();
  $live = [];
  foreach ($rows as $r) {
    if (($r['id'] ?? '') === '' || $r['id'] === null) continue;
    $c = pp_row_to_center($r);
    if ($c['status'] !== 'live') continue;
    unset($c['submitter_email']); /* never exposed to browsers */
    $c['dist'] = ($mGeo && $c['lat'] !== null && $c['lng'] !== null)
      ? round(pp_hav_mi($mGeo['lat'], $mGeo['lng'], $c['lat'], $c['lng']) * 10) / 10 : null;
    $live[] = $c;
  }
  $myPrefix = pp_postal_prefix($postal);
  usort($live, function ($a, $b) use ($myPrefix) {
    if ($a['dist'] !== null && $b['dist'] !== null) return $a['dist'] <=> $b['dist'];
    if ($a['dist'] !== null) return -1;
    if ($b['dist'] !== null) return 1;
    $pa = pp_postal_prefix($a['postal_code']); $pb = pp_postal_prefix($b['postal_code']);
    $sa = ($myPrefix !== '' && $pa === $myPrefix) ? 0 : (($myPrefix !== '' && $pa !== '' && $pa[0] === $myPrefix[0]) ? 1 : 2);
    $sb = ($myPrefix !== '' && $pb === $myPrefix) ? 0 : (($myPrefix !== '' && $pb !== '' && $pb[0] === $myPrefix[0]) ? 1 : 2);
    if ($sa !== $sb) return $sa - $sb;
    return pp_lt1($a['name'], $b['name']);
  });
  /* Light list (2026-11-16, on the owner's word): the browse list
     travels with only what the grid and the one-by-one feed paint —
     name, type, city, region, distance, the suits ticks the category
     chips count, and the photos. Every other detail (description,
     numbers, cost, ticks, contact, nearby events) rides the
     'centerDetail' action and loads when a member opens the center.
     The full list measured 5.29 MB and ~7.5 s for 2,235 centers; the
     light list is about a quarter of that weight. */
  $out = [];
  foreach ($live as $c) {
    $ph = [];
    foreach (($c['photos'] ?? []) as $pp) { $ph[] = ['url' => (string) ($pp['url'] ?? ''), 'area' => (string) ($pp['area'] ?? '')]; }
    $out[] = ['id' => $c['id'], 'name' => $c['name'], 'type' => $c['type'],
      'city' => $c['city'], 'region' => $c['region'], 'dist' => $c['dist'],
      'owner_verified' => $c['owner_verified'], 'suits' => $c['suits'], 'photos' => $ph];
  }
  return ['ok' => true, 'centers' => $out, 'memberGeo' => !!$mGeo, 'postal' => $postal];
}

/* Upcoming app Events near one center — same city (as written on
   both), or within 25 miles when both are mapped. Shared by the
   single-center detail below. */
function pp_center_nearby($c, $evs) {
  $near = [];
  foreach ($evs as $e) {
    if (count($near) >= 5) break;
    $sameCity = $c['city'] !== '' && $e['city'] !== '' &&
      strtolower(trim($e['city'])) === strtolower(trim($c['city']));
    $close = ($c['lat'] !== null && $c['lng'] !== null && $e['lat'] !== null && $e['lng'] !== null) &&
      pp_hav_mi($c['lat'], $c['lng'], $e['lat'], $e['lng']) <= 25;
    if ($sameCity || $close) {
      $near[] = ['id' => $e['id'], 'title' => $e['title'], 'date' => $e['date'],
                 'time' => $e['time'], 'city' => $e['city'], 'type' => $e['type']];
    }
  }
  return $near;
}

/* One center in full — the detail the light browse list leaves
   behind. Same shape the list used to carry: the full row with the
   submitter hidden, distance when it can be worked out, and the
   nearby events attached. */
function pp_center_detail_for($p) {
  $id = pp_s($p['id'] ?? '');
  if ($id === '') return ['ok' => false, 'msg' => 'Which center?'];
  $row = pp_q('SELECT * FROM centers WHERE id = ?', [$id])->fetch();
  if (!$row) return ['ok' => false, 'msg' => 'That center is not on the list anymore.'];
  $c = pp_row_to_center($row);
  if ($c['status'] !== 'live') return ['ok' => false, 'msg' => 'That center is not on the list anymore.'];
  unset($c['submitter_email']); /* never exposed to browsers */
  $postal = pp_norm_postal($p['postal'] ?? '');
  $mGeo = null;
  if (isset($p['lat'], $p['lng']) && is_numeric($p['lat']) && is_numeric($p['lng'])) {
    $mGeo = ['lat' => $p['lat'] + 0, 'lng' => $p['lng'] + 0];
  } elseif ($postal !== '') {
    $mGeo = pp_ct_geo($postal);
  }
  $c['dist'] = ($mGeo && $c['lat'] !== null && $c['lng'] !== null)
    ? round(pp_hav_mi($mGeo['lat'], $mGeo['lng'], $c['lat'], $c['lng']) * 10) / 10 : null;
  $c['nearbyEvents'] = pp_center_nearby($c, pp_events_list(false));
  return ['ok' => true, 'center' => $c];
}

/* ---------------- Manager (14 sub-actions) ----------------------------------
   The caller (pp_api / api.php) has already checked the manager PIN. */
function pp_manager($p) {
  $sub = pp_s($p['sub'] ?? '') !== '' ? pp_s($p['sub']) : 'stats';
  if ($sub === 'appFeedback') { return pp_app_feedback_list(); }
  if ($sub === 'stats') {
    $rows = pp_q('SELECT * FROM members ORDER BY seq ASC')->fetchAll();
    $members = [];
    foreach ($rows as $r) {
      if (($r['email'] ?? '') === '' || $r['email'] === null) continue;
      $members[] = ['email' => $r['email'], 'name' => $r['name'], 'credit' => pp_n0($r['credit_days']),
        'paid_until' => pp_dstr($r['paid_until'] ?? null), 'joined' => pp_dstr($r['joined'] ?? null)];
    }
    $st = pp_settings();
    return ['ok' => true, 'count' => count($members), 'members' => $members,
            'cases' => pp_cases_list()];
  }
  if ($sub === 'addCase') {
    $id = 'C' . pp_now_ms();
    $statusIn = pp_s($p['status'] ?? '');
    pp_q('INSERT INTO cases (id, title, status, opened, updated, update_text, link) VALUES (?, ?, ?, ?, ?, ?, ?)',
      [$id, pp_slice(pp_s($p['title'] ?? ''), 200),
       pp_slice($statusIn !== '' ? $statusIn : 'Open', 60),
       pp_today(), pp_today(), 'Case opened.', pp_slice(pp_s($p['link'] ?? ''), 300)]);
    return ['ok' => true, 'cases' => pp_cases_list()];
  }
  if ($sub === 'updateCase') {
    $row = pp_q('SELECT * FROM cases WHERE id = ?', [pp_s($p['id'] ?? '')])->fetch();
    if (!$row) return ['ok' => false, 'msg' => 'Case not found.'];
    $status = $row['status'];
    if (pp_s($p['status'] ?? '') !== '') $status = pp_slice(pp_s($p['status']), 60);
    $updateText = $row['update_text'];
    if (pp_s($p['update_text'] ?? '') !== '') $updateText = pp_slice(pp_s($p['update_text']), 500);
    pp_q('UPDATE cases SET status = ?, updated = ?, update_text = ? WHERE id = ?',
      [$status, pp_today(), $updateText, $row['id']]);
    return ['ok' => true, 'cases' => pp_cases_list()];
  }
  if ($sub === 'setPaid') {
    $mm = pp_find_member($p['email'] ?? '');
    if (!$mm) return ['ok' => false, 'msg' => 'Member not found.'];
    $dv = $p['days'] ?? null;
    $days = (is_numeric($dv) && (float) $dv != 0.0) ? (int) $dv : 30;
    $mm['paid_until'] = (new DateTime(pp_today()))->modify('+' . $days . ' days')->format('Y-m-d');
    pp_save_member($mm);
    pp_log($mm['email'], 0, 'marked paid until ' . $mm['paid_until'], $mm['credit_days']);
    return ['ok' => true];
  }
  if ($sub === 'banMember') { return pp_ban_member(pp_s($p['email'] ?? ''), pp_s($p['reason'] ?? '')); }
  if ($sub === 'bans') {
    pp_ban_tables();
    $rows = pp_q('SELECT kind, value, member_email, reason, created FROM pp_bans ORDER BY created DESC')->fetchAll();
    return ['ok' => true, 'bans' => $rows];
  }
  if ($sub === 'unban') {
    pp_ban_tables();
    pp_q('DELETE FROM pp_bans WHERE kind = ? AND value = ?', [pp_s($p['kind'] ?? ''), pp_s($p['value'] ?? '')]);
    return ['ok' => true];
  }
  if ($sub === 'events') { return ['ok' => true, 'events' => pp_events_list(true)]; }
  if ($sub === 'verifyEvent') {
    if (!pp_get_event($p['id'] ?? '')) return ['ok' => false, 'msg' => 'Event not found.'];
    pp_q('UPDATE events SET verified = ? WHERE id = ?', ['yes', pp_s($p['id'])]);
    return ['ok' => true, 'events' => pp_events_list(true)];
  }
  if ($sub === 'removeEvent') {
    if (!pp_get_event($p['id'] ?? '')) return ['ok' => false, 'msg' => 'Event not found.'];
    pp_q('UPDATE events SET status = ? WHERE id = ?', ['removed', pp_s($p['id'])]);
    return ['ok' => true, 'events' => pp_events_list(true)];
  }
  if ($sub === 'diag') { return ['ok' => true, 'diag' => pp_diag()]; }
  if ($sub === 'centers') { return ['ok' => true, 'centers' => pp_centers_all()]; }
  if ($sub === 'approveCenter') {
    $c = pp_get_center($p['id'] ?? '');
    if (!$c) return ['ok' => false, 'msg' => 'Center not found.'];
    $comp = pp_center_completeness($c); /* the gate re-runs on the stored row */
    if (!$comp['ok']) return ['ok' => false, 'msg' => 'This listing is not complete yet — missing: ' . implode('; ', $comp['missing'])];
    pp_q('UPDATE centers SET status = ?, checked_date = ? WHERE id = ?', ['live', pp_today(), $c['id']]);
    return ['ok' => true, 'centers' => pp_centers_all()];
  }
  if ($sub === 'rejectCenter') {
    if (!pp_get_center($p['id'] ?? '')) return ['ok' => false, 'msg' => 'Center not found.'];
    pp_q('UPDATE centers SET status = ? WHERE id = ?', ['rejected', pp_s($p['id'])]);
    return ['ok' => true, 'centers' => pp_centers_all()];
  }
  if ($sub === 'removeCenter') {
    if (!pp_get_center($p['id'] ?? '')) return ['ok' => false, 'msg' => 'Center not found.'];
    pp_q('UPDATE centers SET status = ? WHERE id = ?', ['removed', pp_s($p['id'])]);
    return ['ok' => true, 'centers' => pp_centers_all()];
  }
  if ($sub === 'deleteCenter') {
    $c = pp_get_center($p['id'] ?? '');
    if (!$c) return ['ok' => false, 'msg' => 'Center not found.'];
    foreach (($c['photos'] ?? []) as $ph) {
      if (is_array($ph) && !empty($ph['id']) && basename((string) $ph['id']) === (string) $ph['id']) {
        @unlink(pp_uploads_dir() . '/' . $ph['id']); /* the port of Drive trashing */
      }
    }
    pp_q('DELETE FROM centers WHERE id = ?', [$c['id']]);
    return ['ok' => true, 'centers' => pp_centers_all()];
  }
  if ($sub === 'verifications') { return ['ok' => true, 'verifications' => pp_verifications_all()]; }
  if ($sub === 'approveVerification') {
    pp_verify_schema();
    $email = strtolower(trim(pp_s($p['email'] ?? '')));
    $idNumber = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', pp_s($p['id_number'] ?? '')));
    if ($idNumber !== '') {
      $dupe = pp_q("SELECT email FROM verifications WHERE id_number = ? AND email <> ? AND status = 'approved'", [$idNumber, $email])->fetch();
      if ($dupe) return ['ok' => false, 'msg' => 'That official ID number is already verified on another account.'];
      pp_q('UPDATE verifications SET id_number = ? WHERE email = ?', [$idNumber, $email]);
    }
    if (!pp_find_member($email)) return ['ok' => false, 'msg' => 'Member not found.'];
    pp_q('UPDATE members SET id_verified = 1 WHERE email = ?', [$email]);
    pp_q('UPDATE verifications SET status = ?, decided = ?, manual = 0 WHERE email = ?', ['approved', pp_now(), $email]);
    /* Release everything the member has waiting, and light the tick. */
    pp_q("UPDATE events SET status = 'live', verified = 'yes' WHERE submitter_email = ? AND status = 'pending'", [$email]);
    $held = pp_q('SELECT * FROM centers WHERE submitter_email = ? AND status = ?', [$email, 'pending'])->fetchAll();
    foreach ($held as $row) {
      $hc = pp_row_to_center($row);
      $comp = pp_center_completeness($hc);
      if ($comp['ok']) pp_q('UPDATE centers SET status = ?, checked_date = ? WHERE id = ?', ['live', pp_today(), $hc['id']]);
    }
    try { pp_mail($email, 'You are verified on Profilo Community',
      "Good news — your ID check passed, so your green tick is on.\nYour waiting posts are now live, and from now on everything you post goes in straight away.\n\n— ProfiloPolitics"); } catch (Throwable $e) {}
    return ['ok' => true, 'verifications' => pp_verifications_all()];
  }
  if ($sub === 'rejectVerification') {
    pp_verify_schema();
    $email = strtolower(trim(pp_s($p['email'] ?? '')));
    pp_q('UPDATE verifications SET status = ?, decided = ? WHERE email = ?', ['rejected', pp_now(), $email]);
    try { pp_mail($email, 'Your Profilo Community verification',
      "We could not confirm your ID check this time.\nOpen the app and send a clearer photo of your ID and a selfie to try again — your posts go live once the check passes.\n\n— ProfiloPolitics"); } catch (Throwable $e) {}
    return ['ok' => true, 'verifications' => pp_verifications_all()];
  }
  if ($sub === 'aiRejectVerification') {
    pp_verify_schema();
    $email = strtolower(trim(pp_s($p['email'] ?? '')));
    $row = pp_verify_row($email);
    if (!$row) return ['ok' => false, 'msg' => 'No verification waiting for that member.'];
    $n = pp_n0($row['attempts'] ?? 0) + 1;
    pp_q('UPDATE verifications SET status = ?, decided = ?, attempts = ? WHERE email = ?', ['rejected', pp_now(), $n, $email]);
    try { pp_mail($email, 'Profilo Community — verification',
      "Hello " . ($row['name'] ?? 'member') . ",\n\nYou could not pass the verification at this time. Get the information right and try again.\n\n— ProfiloPolitics"); } catch (Throwable $e) {}
    return ['ok' => true, 'verifications' => pp_verifications_all()];
  }
  return ['ok' => false, 'msg' => 'Unknown manager action.'];
}

/* ---------------- api() — the dispatcher ------------------------------------
   Same dispatch order as Code.gs api(): public actions first (several carry
   their own checks), everything else falls through to member auth, and only
   a successfully-authenticated unknown action earns 'Unknown action.'. */
/* Signup bridge (added for the Hostinger cutover, 2026-10-30): every NEW
 * member is also registered in the legacy Google Sheet via the old app's
 * join endpoint, so the existing Zapier "new sheet row → Klaviyo" flow keeps
 * working unchanged. Best-effort: any failure is ignored — the member's real
 * account lives here in MySQL. */
function pp_bridge_join_($email, $name, $pin) {
  $url = 'https://script.google.com/macros/s/AKfycbyXEQV_DeyiOiS58bCe8qVa8hDJAdED70TnQPdNYX5HCXuUh_KH_1MAqVW3HCjAqzUqZg/exec';
  $body = json_encode(['action' => 'join', 'payload' => ['email' => $email, 'name' => $name, 'pin' => $pin]]);
  if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body,
      CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
      CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 6,
      CURLOPT_RETURNTRANSFER => true]);
    @curl_exec($ch);
    curl_close($ch);
  }
}

/* ---------------- Party Buddy (added 2026-10-30, the user's design) --------
   On an event's page a member can post an offer — "I am going, I need someone
   to go with" — with a short note. Another member asks to go together, and
   the owner accepts ONE of them (the user's one-buddy rule). v2 (the user's
   rules, 2026-10-30): NO contact details are shared anywhere — matched
   buddies talk in a chat INSIDE the app, on the event's page. A member may
   hold at most 2 OPEN buddy chats across ALL events; either side can tap
   "End chat", which closes the chat and frees both sides to match again.
   Tables are created lazily here so the feature needs no separate migration
   step on the live database. */

function pp_buddy_tables() {
  static $done = false;
  if ($done) return;
  $done = true;
  pp_q("CREATE TABLE IF NOT EXISTS buddy_offers (
    id           VARCHAR(40)  NOT NULL,
    event_id     VARCHAR(40)  NOT NULL,
    member_email VARCHAR(190) NOT NULL,
    name         VARCHAR(120) NOT NULL DEFAULT '',
    note         VARCHAR(300) NOT NULL DEFAULT '',
    wants        TINYINT      NOT NULL DEFAULT 1,
    contact      VARCHAR(190) NOT NULL DEFAULT '',
    status       VARCHAR(10)  NOT NULL DEFAULT 'open',
    created_at   VARCHAR(16)  NOT NULL DEFAULT '',
    PRIMARY KEY (id),
    KEY idx_buddy_offers_event (event_id, status),
    KEY idx_buddy_offers_member (member_email)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
  pp_q("CREATE TABLE IF NOT EXISTS buddy_requests (
    id              VARCHAR(40)  NOT NULL,
    offer_id        VARCHAR(40)  NOT NULL,
    requester_email VARCHAR(190) NOT NULL,
    name            VARCHAR(120) NOT NULL DEFAULT '',
    message         VARCHAR(300) NOT NULL DEFAULT '',
    contact         VARCHAR(190) NOT NULL DEFAULT '',
    status          VARCHAR(10)  NOT NULL DEFAULT 'pending',
    created_at      VARCHAR(16)  NOT NULL DEFAULT '',
    PRIMARY KEY (id),
    KEY idx_buddy_req_offer (offer_id, status),
    KEY idx_buddy_req_member (requester_email)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
  /* v2 (2026-10-30): chats — an accepted request carries chat_open while its
     in-app chat is live. Guarded adds so existing tables gain the columns. */
  try { pp_q("ALTER TABLE buddy_requests ADD COLUMN chat_open TINYINT NOT NULL DEFAULT 0"); } catch (Throwable $e) {}
  try { pp_q("ALTER TABLE buddy_requests ADD COLUMN chat_ended_by VARCHAR(190) NOT NULL DEFAULT ''"); } catch (Throwable $e) {}
  pp_q("CREATE TABLE IF NOT EXISTS buddy_messages (
    id            VARCHAR(40)   NOT NULL,
    request_id    VARCHAR(40)   NOT NULL,
    sender_email  VARCHAR(190)  NOT NULL,
    sender_name   VARCHAR(120)  NOT NULL DEFAULT '',
    text          VARCHAR(1000) NOT NULL DEFAULT '',
    created_at    VARCHAR(16)   NOT NULL DEFAULT '',
    PRIMARY KEY (id),
    KEY idx_buddy_msg_req (request_id, created_at)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

function pp_buddy_id($prefix) {
  return $prefix . pp_now_ms() . mt_rand(100, 999);
}

function pp_first_name($name) {
  $name = trim(pp_s($name));
  if ($name === '') return 'Member';
  $parts = preg_split('/\s+/', $name);
  return $parts[0];
}

function pp_buddy_event_open($eventId) {
  $ev = pp_get_event($eventId);
  if (!$ev || $ev['status'] !== 'live') return null;
  return $ev;
}

/* How many OPEN buddy chats this member currently holds, across all events
   (as the offer owner or as the accepted requester). The user's cap is 2. */
function pp_buddy_open_chats($email) {
  pp_buddy_tables();
  $row = pp_q("SELECT COUNT(*) AS c FROM buddy_requests r
               JOIN buddy_offers o ON o.id = r.offer_id
               WHERE r.status = 'accepted' AND r.chat_open = 1
                 AND (r.requester_email = ? OR o.member_email = ?)",
    [$email, $email])->fetch();
  return (int) ($row['c'] ?? 0);
}

/* The chat view of one accepted request, for one of its two participants. */
function pp_buddy_chat_out($req, $offer, $me) {
  $msgs = pp_q('SELECT * FROM buddy_messages WHERE request_id = ? ORDER BY created_at ASC, id ASC LIMIT 200',
    [(string) $req['id']])->fetchAll();
  $list = [];
  foreach ($msgs as $mm) {
    $list[] = ['mine' => $mm['sender_email'] === $me, 'name' => (string) $mm['sender_name'],
               'text' => (string) $mm['text'], 'at' => (string) $mm['created_at']];
  }
  $otherName = ($req['requester_email'] === $me) ? (string) $offer['name'] : (string) $req['name'];
  return ['requestId' => (string) $req['id'], 'otherName' => $otherName,
          'open' => ((int) ($req['chat_open'] ?? 0)) === 1 && $req['status'] === 'accepted',
          'messages' => $list];
}

/* The full per-viewer buddy payload for one event. NO contact details are
   ever included — matched members get an in-app chat, nothing else. */
function pp_buddy_payload($m, $eventId) {
  pp_buddy_tables();
  $ev = pp_buddy_event_open($eventId);
  if (!$ev) return ['ok' => false, 'msg' => 'That event is not available.'];
  $me = $m['email'];
  $offers = pp_q("SELECT * FROM buddy_offers WHERE event_id = ? AND status = 'open' ORDER BY created_at ASC, id ASC",
    [$eventId])->fetchAll();
  $out = [];
  foreach ($offers as $o) {
    $reqs = pp_q('SELECT * FROM buddy_requests WHERE offer_id = ? ORDER BY created_at ASC, id ASC',
      [$o['id']])->fetchAll();
    $accepted = 0;
    $myReq = null;
    foreach ($reqs as $r) {
      if ($r['status'] === 'accepted') $accepted++;
      if ($r['requester_email'] === $me && $r['status'] !== 'cancelled') $myReq = $r;
    }
    $item = [
      'id' => (string) $o['id'],
      'name' => (string) $o['name'],
      'note' => (string) $o['note'],
      'wants' => (int) $o['wants'],
      'accepted' => $accepted,
      'mine' => $o['member_email'] === $me,
    ];
    if ($item['mine']) {
      $list = [];
      foreach ($reqs as $r) {
        if ($r['status'] === 'cancelled') continue;
        $rq = [
          'id' => (string) $r['id'],
          'name' => (string) $r['name'],
          'message' => (string) $r['message'],
          'status' => (string) $r['status'],
        ];
        if ($r['status'] === 'accepted' || $r['status'] === 'ended') $rq['chat'] = pp_buddy_chat_out($r, $o, $me);
        $list[] = $rq;
      }
      $item['requests'] = $list;
    } elseif ($myReq) {
      $item['myStatus'] = (string) $myReq['status'];
      $item['myRequestId'] = (string) $myReq['id'];
      if ($myReq['status'] === 'accepted' || $myReq['status'] === 'ended') $item['chat'] = pp_buddy_chat_out($myReq, $o, $me);
    }
    $out[] = $item;
  }
  return ['ok' => true, 'eventDate' => $ev['date'], 'offers' => $out,
          'openChats' => pp_buddy_open_chats($me), 'chatCap' => 2];
}

function pp_buddy_get($m, $p) {
  return pp_buddy_payload($m, pp_s($p['event_id'] ?? ''));
}

function pp_buddy_offer($m, $p) {
  pp_buddy_tables();
  $eventId = pp_s($p['event_id'] ?? '');
  $ev = pp_buddy_event_open($eventId);
  if (!$ev) return ['ok' => false, 'msg' => 'That event is not available.'];
  if ($ev['date'] !== '' && $ev['date'] < pp_today()) return ['ok' => false, 'msg' => 'This event has already happened.'];
  $note = pp_trim_slice($p['note'] ?? '', 300);
  if ($note === '') return ['ok' => false, 'msg' => 'Write a short note — what kind of buddy are you looking for?'];
  if (pp_buddy_open_chats($m['email']) >= 2) return ['ok' => false, 'msg' => 'You already have 2 buddy chats open. End one of them before posting a new offer.'];
  /* The user's rule (2026-10-30): ONE buddy only — an offer takes a single
     accept and is then full. The wants column stays for shape, fixed at 1. */
  $wants = 1;
  $dupe = pp_q("SELECT id FROM buddy_offers WHERE event_id = ? AND member_email = ? AND status = 'open'",
    [$eventId, $m['email']])->fetch();
  if ($dupe) return ['ok' => false, 'msg' => 'You already have an offer on this event.'];
  pp_q('INSERT INTO buddy_offers (id, event_id, member_email, name, note, wants, contact, status, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
    [pp_buddy_id('BO'), $eventId, $m['email'], pp_first_name($m['name']), $note, $wants, '', 'open', pp_now()]);
  return pp_buddy_payload($m, $eventId);
}

function pp_buddy_request($m, $p) {
  pp_buddy_tables();
  $offerId = pp_s($p['offer_id'] ?? '');
  $offer = pp_q('SELECT * FROM buddy_offers WHERE id = ?', [$offerId])->fetch();
  if (!$offer || $offer['status'] !== 'open') return ['ok' => false, 'msg' => 'That offer is no longer open.'];
  if ($offer['member_email'] === $m['email']) return ['ok' => false, 'msg' => 'That is your own offer.'];
  $ev = pp_buddy_event_open((string) $offer['event_id']);
  if (!$ev) return ['ok' => false, 'msg' => 'That event is not available.'];
  if ($ev['date'] !== '' && $ev['date'] < pp_today()) return ['ok' => false, 'msg' => 'This event has already happened.'];
  $message = pp_trim_slice($p['message'] ?? '', 300);
  if (pp_buddy_open_chats($m['email']) >= 2) return ['ok' => false, 'msg' => 'You already have 2 buddy chats open. End one of them before asking another buddy.'];
  $existing = pp_q('SELECT * FROM buddy_requests WHERE offer_id = ? AND requester_email = ?',
    [$offerId, $m['email']])->fetchAll();
  foreach ($existing as $r) {
    if ($r['status'] === 'pending') return ['ok' => false, 'msg' => 'You already asked — wait for their answer.'];
    if ($r['status'] === 'accepted') return ['ok' => false, 'msg' => 'You are already matched on this offer.'];
  }
  foreach ($existing as $r) {
    /* A declined, cancelled or ended ask can be revived by asking again. */
    pp_q("UPDATE buddy_requests SET message = ?, contact = '', status = 'pending', chat_open = 0, chat_ended_by = '', name = ?, created_at = ? WHERE id = ?",
      [$message, pp_first_name($m['name']), pp_now(), $r['id']]);
    pp_buddy_mail((string) $offer['member_email'],
      'Someone wants to go with you — Profilo Community',
      pp_first_name($m['name']) . ' asked to go with you to "' . $ev['title'] . '"'
      . ($ev['date'] !== '' ? ' (' . $ev['date'] . ')' : '') . ".\n\n"
      . "Open the event page in Profilo Community to accept or say no thanks:\n"
      . "https://white-curlew-963569.hostingersite.com\n\n"
      . "No numbers are shared — if you accept, you chat inside the app.");
    return pp_buddy_payload($m, (string) $offer['event_id']);
  }
  pp_q('INSERT INTO buddy_requests (id, offer_id, requester_email, name, message, contact, status, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
    [pp_buddy_id('BR'), $offerId, $m['email'], pp_first_name($m['name']), $message, '', 'pending', pp_now()]);
  pp_buddy_mail((string) $offer['member_email'],
    'Someone wants to go with you — Profilo Community',
    pp_first_name($m['name']) . ' asked to go with you to "' . $ev['title'] . '"'
    . ($ev['date'] !== '' ? ' (' . $ev['date'] . ')' : '') . ".\n\n"
    . "Open the event page in Profilo Community to accept or say no thanks:\n"
    . "https://white-curlew-963569.hostingersite.com\n\n"
    . "No numbers are shared — if you accept, you chat inside the app.");
  return pp_buddy_payload($m, (string) $offer['event_id']);
}

function pp_buddy_respond($m, $p) {
  pp_buddy_tables();
  $reqId = pp_s($p['request_id'] ?? '');
  $req = pp_q('SELECT * FROM buddy_requests WHERE id = ?', [$reqId])->fetch();
  if (!$req) return ['ok' => false, 'msg' => 'That request is gone.'];
  $offer = pp_q('SELECT * FROM buddy_offers WHERE id = ?', [(string) $req['offer_id']])->fetch();
  if (!$offer || $offer['member_email'] !== $m['email']) return ['ok' => false, 'msg' => 'That is not your offer.'];
  if ($req['status'] !== 'pending') return ['ok' => false, 'msg' => 'You already answered that request.'];
  if (!empty($p['accept'])) {
    $accepted = (int) pp_q("SELECT COUNT(*) AS c FROM buddy_requests WHERE offer_id = ? AND status = 'accepted'",
      [(string) $offer['id']])->fetch()['c'];
    if ($accepted >= (int) $offer['wants']) return ['ok' => false, 'msg' => 'Your offer already has a buddy — end that chat first if you want someone else.'];
    /* The user's cap: at most 2 OPEN buddy chats per member, on EITHER side. */
    if (pp_buddy_open_chats($m['email']) >= 2) return ['ok' => false, 'msg' => 'You already have 2 buddy chats open. End one of them before accepting another buddy.'];
    if (pp_buddy_open_chats((string) $req['requester_email']) >= 2) return ['ok' => false, 'msg' => 'They already have 2 buddy chats open, so they cannot take another right now.'];
    pp_q("UPDATE buddy_requests SET status = 'accepted', chat_open = 1, chat_ended_by = '' WHERE id = ?", [$reqId]);
    $evA = pp_get_event((string) $offer['event_id']);
    pp_buddy_mail((string) $req['requester_email'],
      "You're matched — Party Buddy",
      pp_first_name($m['name']) . ' accepted your request for "'
      . ($evA ? $evA['title'] : 'the event') . '"'
      . ($evA && $evA['date'] !== '' ? ' (' . $evA['date'] . ')' : '') . ".\n\n"
      . "Your buddy chat is open — open the event page in Profilo Community to chat and plan where to meet:\n"
      . "https://white-curlew-963569.hostingersite.com\n\n"
      . "No numbers are shared — the chat stays inside the app.");
  } else {
    pp_q("UPDATE buddy_requests SET status = 'declined' WHERE id = ?", [$reqId]);
  }
  return pp_buddy_payload($m, (string) $offer['event_id']);
}

function pp_buddy_remove($m, $p) {
  pp_buddy_tables();
  $offerId = pp_s($p['offer_id'] ?? '');
  $offer = pp_q('SELECT * FROM buddy_offers WHERE id = ?', [$offerId])->fetch();
  if (!$offer || $offer['member_email'] !== $m['email']) return ['ok' => false, 'msg' => 'That is not your offer.'];
  pp_q("UPDATE buddy_requests SET status = 'ended', chat_open = 0 WHERE offer_id = ? AND status = 'accepted'", [$offerId]);
  pp_q("UPDATE buddy_offers SET status = 'closed' WHERE id = ?", [$offerId]);
  return pp_buddy_payload($m, (string) $offer['event_id']);
}

function pp_buddy_cancel($m, $p) {
  pp_buddy_tables();
  $reqId = pp_s($p['request_id'] ?? '');
  $req = pp_q('SELECT * FROM buddy_requests WHERE id = ?', [$reqId])->fetch();
  if (!$req || $req['requester_email'] !== $m['email']) return ['ok' => false, 'msg' => 'That is not your request.'];
  if ($req['status'] !== 'pending') return ['ok' => false, 'msg' => 'That request can no longer be cancelled.'];
  pp_q("UPDATE buddy_requests SET status = 'cancelled' WHERE id = ?", [$reqId]);
  $offer = pp_q('SELECT * FROM buddy_offers WHERE id = ?', [(string) $req['offer_id']])->fetch();
  return pp_buddy_payload($m, $offer ? (string) $offer['event_id'] : '');
}

/* Shared guard for chat actions: loads the request + its offer and checks
   the caller is one of the two participants. Returns [req, offer] or an
   error array. */
function pp_buddy_chat_guard($m, $p) {
  pp_buddy_tables();
  $reqId = pp_s($p['request_id'] ?? '');
  $req = pp_q('SELECT * FROM buddy_requests WHERE id = ?', [$reqId])->fetch();
  if (!$req) return ['ok' => false, 'msg' => 'That chat is gone.'];
  $offer = pp_q('SELECT * FROM buddy_offers WHERE id = ?', [(string) $req['offer_id']])->fetch();
  if (!$offer) return ['ok' => false, 'msg' => 'That chat is gone.'];
  if ($req['requester_email'] !== $m['email'] && $offer['member_email'] !== $m['email']) {
    return ['ok' => false, 'msg' => 'That is not your chat.'];
  }
  return [$req, $offer];
}

/* Send one message in an OPEN buddy chat. */
function pp_buddy_send($m, $p) {
  $g = pp_buddy_chat_guard($m, $p);
  if (isset($g['ok'])) return $g;
  list($req, $offer) = $g;
  if ($req['status'] !== 'accepted' || (int) ($req['chat_open'] ?? 0) !== 1) {
    return ['ok' => false, 'msg' => 'This chat has ended.'];
  }
  $text = pp_trim_slice($p['text'] ?? '', 1000);
  if ($text === '') return ['ok' => false, 'msg' => 'Write a message first.'];
  pp_q('INSERT INTO buddy_messages (id, request_id, sender_email, sender_name, text, created_at)
        VALUES (?, ?, ?, ?, ?, ?)',
    [pp_buddy_id('BM'), (string) $req['id'], $m['email'], pp_first_name($m['name']), $text, pp_now()]);
  return pp_buddy_payload($m, (string) $offer['event_id']);
}

/* End a buddy chat — EITHER side may tap it (the user's rule). The match
   dissolves, the history stays readable, and both sides free a chat slot. */
function pp_buddy_end($m, $p) {
  $g = pp_buddy_chat_guard($m, $p);
  if (isset($g['ok'])) return $g;
  list($req, $offer) = $g;
  if ($req['status'] === 'accepted') {
    pp_q("UPDATE buddy_requests SET status = 'ended', chat_open = 0, chat_ended_by = ? WHERE id = ?",
      [$m['email'], (string) $req['id']]);
  }
  return pp_buddy_payload($m, (string) $offer['event_id']);
}

function pp_buddy_mail($to, $subject, $body) {
  /* Alerts are a courtesy — a mail failure must never break a buddy action. */
  try { pp_mail($to, $subject, $body); } catch (Throwable $e) {}
}

/* "My Party Buddy" — everything of mine in one place: my open offers (with
   their requests and matches) and my requests (with their answers). */
function pp_buddy_mine($m) {
  pp_buddy_tables();
  $me = $m['email'];
  $today = pp_today();
  $offersOut = [];
  $myOffers = pp_q("SELECT * FROM buddy_offers WHERE member_email = ? AND status = 'open' ORDER BY created_at DESC, id DESC",
    [$me])->fetchAll();
  foreach ($myOffers as $o) {
    $ev = pp_get_event((string) $o['event_id']);
    if (!$ev) continue;
    if ($ev['date'] !== '' && $ev['date'] < $today) continue;
    $reqs = pp_q('SELECT * FROM buddy_requests WHERE offer_id = ? ORDER BY created_at ASC, id ASC',
      [(string) $o['id']])->fetchAll();
    $accepted = 0;
    $list = [];
    foreach ($reqs as $r) {
      if ($r['status'] === 'accepted') $accepted++;
      if ($r['status'] === 'cancelled') continue;
      $rq = ['id' => (string) $r['id'], 'name' => (string) $r['name'],
             'message' => (string) $r['message'], 'status' => (string) $r['status'],
             'chatOpen' => ((int) ($r['chat_open'] ?? 0)) === 1 && $r['status'] === 'accepted'];
      $list[] = $rq;
    }
    $offersOut[] = ['id' => (string) $o['id'], 'note' => (string) $o['note'],
      'wants' => (int) $o['wants'], 'accepted' => $accepted,
      'event' => ['id' => $ev['id'], 'title' => $ev['title'], 'date' => $ev['date'], 'city' => $ev['city']],
      'requests' => $list];
  }
  $reqsOut = [];
  $myReqs = pp_q('SELECT * FROM buddy_requests WHERE requester_email = ? ORDER BY created_at DESC, id DESC',
    [$me])->fetchAll();
  foreach ($myReqs as $r) {
    if ($r['status'] === 'cancelled') continue;
    $o = pp_q('SELECT * FROM buddy_offers WHERE id = ?', [(string) $r['offer_id']])->fetch();
    if (!$o) continue;
    $ev = pp_get_event((string) $o['event_id']);
    if (!$ev) continue;
    if ($ev['date'] !== '' && $ev['date'] < $today) continue;
    $item = ['id' => (string) $r['id'], 'status' => (string) $r['status'],
      'ownerName' => (string) $o['name'],
      'chatOpen' => ((int) ($r['chat_open'] ?? 0)) === 1 && $r['status'] === 'accepted',
      'event' => ['id' => $ev['id'], 'title' => $ev['title'], 'date' => $ev['date'], 'city' => $ev['city']]];
    $reqsOut[] = $item;
  }
  return ['ok' => true, 'offers' => $offersOut, 'requests' => $reqsOut];
}

/* ---------------- Function doors (app redesign phase 1, 2026-11-07) --------
   ONE app, three functions: News, Party, Event Centers.
   A member ACTIVATES only the functions he wants (one ACTIVATE action, no
   switches); the rest wait in his profile, completely quiet. Activation
   state lives in member_doors, created lazily like the buddy tables, so
   the live database needs no separate migration. No row = nothing
   activated yet (the member's registration moment). */

function pp_doors_tables() {
  static $done = false;
  if ($done) return;
  $done = true;
  pp_q("CREATE TABLE IF NOT EXISTS member_doors (
    email   VARCHAR(190) NOT NULL,
    news    TINYINT NOT NULL DEFAULT 0,
    party   TINYINT NOT NULL DEFAULT 0,
    centers TINYINT NOT NULL DEFAULT 0,
    updated VARCHAR(16) NOT NULL DEFAULT '',
    PRIMARY KEY (email)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

function pp_doors_for($m) {
  pp_doors_tables();
  $row = pp_q('SELECT * FROM member_doors WHERE email = ?', [$m['email']])->fetch();
  return [
    'news' => !empty($row['news']),
    'party' => !empty($row['party']),
    'centers' => !empty($row['centers']),
  ];
}

function pp_door_set($m, $fn, $on) {
  pp_doors_tables();
  if (!in_array($fn, ['news', 'party', 'centers'], true)) return pp_doors_for($m);
  pp_q("INSERT INTO member_doors (email, $fn, updated) VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE $fn = VALUES($fn), updated = VALUES(updated)",
    [$m['email'], $on ? 1 : 0, pp_now()]);
  return pp_doors_for($m);
}

function pp_door_on($m, $fn) {
  $d = pp_doors_for($m);
  return !empty($d[$fn]);
}

/* ---------------- News tick questions (app redesign phase 2, 2026-11-07) --
   The FIRST time a member opens News he ticks plain questions — what he
   ticks is what comes to him as alerts; what he leaves unticked simply
   waits in the feed. Ticks live in member_news_ticks, created lazily like
   member_doors, so the live database needs no separate migration. No row
   = he has not opened News yet (the first-open questions are still due). */

const PP_TICK_KEYS = ['whitehouse', 'elections', 'immigration', 'courts',
                      'economy', 'states', 'amendment', 'biggest'];

function pp_news_ticks_tables() {
  static $done = false;
  if ($done) return;
  $done = true;
  pp_q("CREATE TABLE IF NOT EXISTS member_news_ticks (
    email   VARCHAR(190) NOT NULL,
    ticks   TEXT NOT NULL,
    updated VARCHAR(16) NOT NULL DEFAULT '',
    PRIMARY KEY (email)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

/* Returns null when the member has never saved ticks, else an object with
   every known key as a boolean. */
function pp_news_ticks_for($m) {
  pp_news_ticks_tables();
  $row = pp_q('SELECT ticks FROM member_news_ticks WHERE email = ?', [$m['email']])->fetch();
  if (!$row) return null;
  $saved = pp_parse_json($row['ticks'] ?? '', []);
  if (!is_array($saved)) $saved = [];
  $out = [];
  foreach (PP_TICK_KEYS as $k) $out[$k] = !empty($saved[$k]);
  return $out;
}

function pp_news_ticks_set($m, $ticks) {
  pp_news_ticks_tables();
  $clean = [];
  foreach (PP_TICK_KEYS as $k) $clean[$k] = !empty($ticks[$k]);
  pp_q("INSERT INTO member_news_ticks (email, ticks, updated) VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE ticks = VALUES(ticks), updated = VALUES(updated)",
    [$m['email'], json_encode($clean), pp_now()]);
  return $clean;
}

/* ---------------- Preference questions — choose between two (owner's
   ruling, 2026-11-16): the app keeps asking, one question at a time,
   and learns what the member will likely like. Answers build a weight
   per tick topic; a story answer also feeds learned_json, which the
   For You feed already reads. The ticks the member set at the door are
   NEVER changed by an answer. The first answer of each day earns
   1 credit — answering earns credit — paid into the same credit_days
   bank as every other grant. */

function pp_pref_tables() {
  static $done = false;
  if ($done) return;
  $done = true;
  pp_q("CREATE TABLE IF NOT EXISTS member_pref (
    email      VARCHAR(190) NOT NULL,
    weights    TEXT NOT NULL,
    seen       TEXT NOT NULL,
    last_grant VARCHAR(10) NOT NULL DEFAULT '',
    updated    VARCHAR(16) NOT NULL DEFAULT '',
    PRIMARY KEY (email)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
  $hasConfirmed = pp_q("SHOW COLUMNS FROM member_pref LIKE 'confirmed'")->fetch();
  if (!$hasConfirmed) pp_q("ALTER TABLE member_pref ADD COLUMN confirmed VARCHAR(10) NOT NULL DEFAULT ''");
}

function pp_pref_for($m) {
  pp_pref_tables();
  $row = pp_q('SELECT weights, seen, last_grant, confirmed FROM member_pref WHERE email = ?', [$m['email']])->fetch();
  if (!$row) return ['weights' => [], 'seen' => [], 'last_grant' => '', 'confirmed' => ''];
  $w = pp_parse_json($row['weights'] ?? '', []);
  if (!is_array($w)) $w = [];
  $s = pp_parse_json($row['seen'] ?? '', []);
  if (!is_array($s)) $s = [];
  return ['weights' => $w, 'seen' => $s, 'last_grant' => (string) ($row['last_grant'] ?? ''), 'confirmed' => (string) ($row['confirmed'] ?? '')];
}

function pp_pref_save($m, $pf) {
  pp_pref_tables();
  pp_q("INSERT INTO member_pref (email, weights, seen, last_grant, confirmed, updated) VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE weights = VALUES(weights), seen = VALUES(seen),
          last_grant = VALUES(last_grant), confirmed = VALUES(confirmed), updated = VALUES(updated)",
    [$m['email'], json_encode($pf['weights']), json_encode(array_values($pf['seen'])), $pf['last_grant'], (string) ($pf['confirmed'] ?? ''), pp_now()]);
}

/* The topics his question answers taught the app (owner, 2026-11-17):
   a topic with weight >= 2 — he picked it at least once — counts as a
   lean. Returned to the client so the ME page can tell him the true
   understanding and his alerts can carry segments from his answers. */
function pp_pref_learned_topics($m) {
  $pf = pp_pref_for($m);
  $out = [];
  foreach ((array) ($pf['weights'] ?? []) as $k => $v) {
    if (pp_n0($v) >= 2) $out[$k] = (int) $v;
  }
  return $out;
}

/* The member judges the understanding (owner, 2026-11-17): "yes" stamps
   the confirmation — questions then come rarely; "no" clears it — the
   app keeps asking until it gets him right. */
function pp_pref_confirm($m, $p) {
  $pf = pp_pref_for($m);
  $pf['confirmed'] = (($p['ok'] ?? '') === 'yes') ? pp_today() : '';
  pp_pref_save($m, $pf);
  return ['ok' => true, 'confirmed' => $pf['confirmed']];
}

/* The tick topic a story belongs to — the same matching the client's
   TICK_MATCH uses for alerts. */
function pp_pref_topic_of($a) {
  $text = (string) ($a['title'] ?? '') . ' ' . (string) ($a['cat'] ?? '');
  $map = [
    'whitehouse'  => '/white house|trump|president|administration|oval office/i',
    'elections'   => '/election|vote|voting|ballot|campaign|primary|midterm|senate race|house race/i',
    'immigration' => '/immigra|border|deport|ice agent|migrant|asylum/i',
    'courts'      => '/court|judge|trial|verdict|lawsuit|crime|police|shooting|sentenc|indict/i',
    'economy'     => '/econom|tax|jobs|inflation|market|tariff|federal reserve|interest rate|gas price/i',
    'states'      => '/governor|legislature|state law|state house/i',
  ];
  foreach ($map as $k => $re) { if (preg_match($re, $text)) return $k; }
  if (preg_match('/amendment|gun/i', (string) ($a['cat'] ?? ''))) return 'amendment';
  return '';
}

/* The next question for the member: story pairs and topic pairs
   alternate, and a question he already answered never comes back. */
function pp_pref_next($m) {
  $pf = pp_pref_for($m);
  /* Confirmed understanding (owner, 2026-11-17): after a Yes, questions
     come rarely — none for 3 days — because the app now understands.
     A No (or no confirmation) keeps the normal asking going. */
  if (($pf['confirmed'] ?? '') !== '') {
    $days = (strtotime(pp_today()) - strtotime($pf['confirmed'])) / 86400;
    if ($days < 3) return null;
  }
  $seen = array_flip($pf['seen']);
  $byTopic = [];
  foreach (array_slice(pp_articles(), 0, 40) as $a) {
    $t = pp_pref_topic_of($a);
    if ($t !== '' && !isset($byTopic[$t])) $byTopic[$t] = $a;
  }
  $topics = array_keys($byTopic);
  $storyQ = null;
  for ($i = 0; $i < count($topics) && !$storyQ; $i++) {
    for ($j = $i + 1; $j < count($topics); $j++) {
      $a = $byTopic[$topics[$i]]; $b = $byTopic[$topics[$j]];
      $key = 's:' . min((int) $a['id'], (int) $b['id']) . ':' . max((int) $a['id'], (int) $b['id']);
      if (!isset($seen[$key])) {
        $storyQ = ['key' => $key, 'kind' => 'story',
          'a' => ['id' => (int) $a['id'], 'label' => (string) $a['title'], 'topic' => $topics[$i]],
          'b' => ['id' => (int) $b['id'], 'label' => (string) $b['title'], 'topic' => $topics[$j]]];
        break;
      }
    }
  }
  $topicQ = null;
  $keys = PP_TICK_KEYS;
  for ($i = 0; $i < count($keys) && !$topicQ; $i++) {
    for ($j = $i + 1; $j < count($keys); $j++) {
      $key = 't:' . $keys[$i] . ':' . $keys[$j];
      if (!isset($seen[$key])) {
        $topicQ = ['key' => $key, 'kind' => 'topic',
          'a' => ['id' => 0, 'label' => $keys[$i], 'topic' => $keys[$i]],
          'b' => ['id' => 0, 'label' => $keys[$j], 'topic' => $keys[$j]]];
        break;
      }
    }
  }
  if (count($pf['seen']) % 2 === 0) return $storyQ ?: $topicQ;
  return $topicQ ?: $storyQ;
}

function pp_pref_answer($m, $p) {
  $key = pp_s($p['key'] ?? '');
  $pick = pp_s($p['pick'] ?? '');
  if (!in_array($pick, ['a', 'b'], true)) return ['ok' => false, 'msg' => 'Pick one of the two.'];
  $q = pp_pref_next($m);
  if (!$q || $q['key'] !== $key) return ['ok' => false, 'msg' => 'That question has passed — the next one will come.'];
  $win = $q[$pick];
  $pf = pp_pref_for($m);
  $pf['weights'][$win['topic']] = min(999, (int) ($pf['weights'][$win['topic']] ?? 0) + 2);
  $pf['seen'][] = $key;
  if ($q['kind'] === 'story') {
    foreach (pp_articles() as $a) {
      if ((int) $a['id'] === (int) $win['id']) {
        $cat = (string) ($a['cat'] ?? '');
        if ($cat !== '') {
          $learned = pp_parse_json($m['learned_json'] ?? '{}', []);
          if (!is_array($learned)) $learned = [];
          $learned[$cat] = min(999, (int) ($learned[$cat] ?? 0) + 2);
          $m['learned_json'] = json_encode($learned);
          pp_save_member($m);
        }
        break;
      }
    }
  }
  $granted = 0;
  if ($pf['last_grant'] !== pp_today()) {
    $before = (int) $m['credit_days'];
    $m['credit_days'] = min(PP_CREDIT_CAP, $before + 1);
    $granted = (int) $m['credit_days'] - $before;
    if ($granted > 0) {
      pp_log($m['email'], $granted, 'answered a question', $m['credit_days']);
      $pf['last_grant'] = pp_today();
    }
    pp_save_member($m);
  }
  /* Answering after a confirmation refines the understanding, so the
     quiet period restarts from this answer. */
  if (($pf['confirmed'] ?? '') !== '') $pf['confirmed'] = pp_today();
  pp_pref_save($m, $pf);
  return ['ok' => true, 'granted' => $granted, 'weights' => $pf['weights']];
}

/* ------------- Blocking: the three gates (owner's ruling, 2026-11-16) --
   "in a situation that we block anyone we will block the peoples ip
   that phone can never register or join the platform again, email can
   only come in once, phone number can only come in once." Registration
   takes a phone number ("we will include phone number so we have
   enough gate") so the platform holds all three gates on every member:
   the IP the join came from, the email, the phone number. pp_bans
   holds one row per banned identifier; join refuses any identifier on
   the list, and each email / phone number can hold only ONE live
   account. Banning a member records all three of his identifiers,
   then removes his account (pp_delete_account). */

function pp_ban_tables() {
  static $done = false; if ($done) return; $done = true;
  try { pp_q("CREATE TABLE IF NOT EXISTS pp_bans (
    kind VARCHAR(10) NOT NULL DEFAULT '',
    value VARCHAR(190) NOT NULL DEFAULT '',
    member_email VARCHAR(190) NOT NULL DEFAULT '',
    reason VARCHAR(300) NOT NULL DEFAULT '',
    created VARCHAR(40) NOT NULL DEFAULT '',
    PRIMARY KEY (kind, value)
  )"); } catch (Throwable $e) {}
  try { pp_q("ALTER TABLE members ADD COLUMN phone VARCHAR(40) NOT NULL DEFAULT ''"); } catch (Throwable $e) {}
  try { pp_q("ALTER TABLE members ADD COLUMN reg_ip VARCHAR(64) NOT NULL DEFAULT ''"); } catch (Throwable $e) {}
  try { pp_q("ALTER TABLE members ADD COLUMN last_ip VARCHAR(64) NOT NULL DEFAULT ''"); } catch (Throwable $e) {}
  /* The FOURTH gate (owner, 2026-11-16 — "ban phone just like tinder"):
     the device itself. The app keeps a device id on the phone; every
     device a member is seen on is remembered, and a block bans them
     all. In the native shell Build 14 moves this id into the iOS
     Keychain, where it survives deleting and reinstalling the app. */
  try { pp_q("ALTER TABLE members ADD COLUMN device_id VARCHAR(80) NOT NULL DEFAULT ''"); } catch (Throwable $e) {}
  try { pp_q("CREATE TABLE IF NOT EXISTS member_devices (
    email VARCHAR(190) NOT NULL DEFAULT '',
    device_id VARCHAR(80) NOT NULL DEFAULT '',
    last_seen VARCHAR(40) NOT NULL DEFAULT '',
    PRIMARY KEY (email, device_id)
  )"); } catch (Throwable $e) {}
}
function pp_norm_device($raw) {
  $d = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $raw);
  return substr($d, 0, 80);
}
function pp_device_seen($email, $device) {
  if ($device === '' || $email === '') return;
  pp_ban_tables();
  try { pp_q('INSERT INTO member_devices (email, device_id, last_seen) VALUES (?, ?, ?) '
    . 'ON DUPLICATE KEY UPDATE last_seen = VALUES(last_seen)',
    [$email, $device, gmdate('Y-m-d H:i:s')]); } catch (Throwable $e) {}
}
function pp_client_ip() {
  $ip = '';
  if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) { $ip = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]); }
  if ($ip === '' && !empty($_SERVER['REMOTE_ADDR'])) { $ip = trim($_SERVER['REMOTE_ADDR']); }
  $ip = preg_replace('/[^0-9a-fA-F\.:]/', '', $ip);
  return substr($ip, 0, 64);
}
function pp_norm_phone($raw) {
  $d = preg_replace('/\D+/', '', (string) $raw);
  if (strlen($d) === 11 && $d[0] === '1') $d = substr($d, 1);
  return $d;
}
function pp_banned($kind, $value) {
  if ($value === '' || $value === null) return false;
  pp_ban_tables();
  try {
    $r = pp_q('SELECT kind FROM pp_bans WHERE kind = ? AND value = ?', [$kind, $value])->fetch();
    return $r ? true : false;
  } catch (Throwable $e) { return false; }
}
function pp_ban_add($kind, $value, $memberEmail, $reason) {
  if ($value === '' || $value === null) return;
  pp_ban_tables();
  try { pp_q('INSERT IGNORE INTO pp_bans (kind, value, member_email, reason, created) VALUES (?, ?, ?, ?, ?)',
    [$kind, $value, $memberEmail, pp_slice($reason, 300), gmdate('Y-m-d H:i:s')]); } catch (Throwable $e) {}
}
/* ---------------- Join code confirmation (owner, 2026-11-16) --------
   "It must confirm so everyone that comes in has to be verified
   starting from door." Joining is two steps: joinStart runs every
   check (bans, one-email-once, one-phone-once) and emails a 6-digit
   code; the account is created ONLY when that code comes back with
   the join. The plain join action itself demands the code too, so
   there is no side door. Same code discipline as the PIN reset:
   one active code per email, 15 minutes, max 5 wrong tries. */

function pp_join_tables() {
  static $done = false; if ($done) return; $done = true;
  try { pp_q("CREATE TABLE IF NOT EXISTS join_codes (
    email VARCHAR(190) NOT NULL DEFAULT '',
    code VARCHAR(10) NOT NULL DEFAULT '',
    expires_ms BIGINT NOT NULL DEFAULT 0,
    attempts INT NOT NULL DEFAULT 0,
    created VARCHAR(40) NOT NULL DEFAULT '',
    PRIMARY KEY (email)
  )"); } catch (Throwable $e) {}
}
function pp_join_validate($p) {
  $email = strtolower(trim(pp_s($p['email'] ?? '')));
  $pin = trim(pp_s($p['pin'] ?? ''));
  $name = trim(pp_s($p['name'] ?? ''));
  $phone = pp_norm_phone($p['phone'] ?? '');
  if ($name === '') $name = explode('@', $email)[0];
  if (strpos($email, '@') === false) return ['err' => ['ok' => false, 'msg' => 'Enter a valid email.']];
  if (!preg_match('/^\d{4}$/', $pin)) return ['err' => ['ok' => false, 'msg' => 'Choose a 4-digit PIN.']];
  if (strlen($phone) < 10 || strlen($phone) > 15) return ['err' => ['ok' => false, 'msg' => 'Enter your phone number with its country code — an email and a phone number can each only be used once.']];
  pp_ban_tables();
  $device = pp_norm_device($p['device_id'] ?? '');
  if (pp_banned('email', $email) || pp_banned('phone', $phone) || pp_banned('ip', pp_client_ip()) || pp_banned('device', $device)) return ['err' => ['ok' => false, 'msg' => 'This account cannot join the platform.']];
  if (pp_find_member($email)) return ['err' => ['ok' => false, 'msg' => 'This email is already registered — log in instead.']];
  try {
    $ph = pp_q('SELECT email FROM members WHERE phone = ?', [$phone])->fetch();
    if ($ph) return ['err' => ['ok' => false, 'msg' => 'This phone number is already registered — log in instead.']];
  } catch (Throwable $e) {}
  return ['f' => ['email' => $email, 'name' => $name, 'pin' => $pin, 'phone' => $phone, 'device' => $device]];
}
function pp_join_code_check($email, $code) {
  pp_join_tables();
  if (!preg_match('/^\d{6}$/', (string) $code)) return ['ok' => false, 'needCode' => true, 'msg' => 'Enter the 6-digit code we emailed you.'];
  $row = pp_q('SELECT * FROM join_codes WHERE email = ?', [$email])->fetch();
  if (!$row) return ['ok' => false, 'needCode' => true, 'msg' => 'No code is waiting for that email — tap Join to get one.'];
  if (pp_now_ms() > (int) $row['expires_ms']) {
    pp_q('DELETE FROM join_codes WHERE email = ?', [$email]);
    return ['ok' => false, 'needCode' => true, 'msg' => 'That code has expired — tap Join to get a new one.'];
  }
  if ((int) $row['attempts'] >= 5) {
    pp_q('DELETE FROM join_codes WHERE email = ?', [$email]);
    return ['ok' => false, 'needCode' => true, 'msg' => 'Too many wrong tries — tap Join to get a new code.'];
  }
  if ((string) $row['code'] !== (string) $code) {
    pp_q('UPDATE join_codes SET attempts = attempts + 1 WHERE email = ?', [$email]);
    return ['ok' => false, 'needCode' => true, 'msg' => 'That code is not right — check the email and try again.'];
  }
  pp_q('DELETE FROM join_codes WHERE email = ?', [$email]);
  return true;
}
function pp_create_member($f) {
  $ip = pp_client_ip();
  pp_q('INSERT INTO members (email, name, pin, joined, credit_days, paid_until, marks_json, '
     . 'learned_json, last_spend, share_date, share_platforms, share_grant_today, active, '
     . 'event_taste_json, postal_code, phone, reg_ip, last_ip, device_id) VALUES (?, ?, ?, ?, ?, NULL, ?, ?, NULL, NULL, ?, 0, ?, ?, ?, ?, ?, ?, ?)',
    [$f['email'], $f['name'], $f['pin'], pp_today(), PP_STARTER_DAYS,
     json_encode(['topics' => [], 'casesNew' => false, 'caseUpdates' => false, 'random' => true]),
     '{}', '', 'yes', '', '', $f['phone'], $ip, $ip, $f['device']]);
  pp_device_seen($f['email'], $f['device']);
  pp_log($f['email'], PP_STARTER_DAYS, 'starter 3 free days', PP_STARTER_DAYS);
  pp_bridge_join_($f['email'], $f['name'], $f['pin']);
  $nm = pp_find_member($f['email']);
  pp_spend_daily($nm);
  pp_save_member($nm);
  return ['ok' => true, 'state' => pp_state($nm), 'feed' => pp_feed_for($nm)];
}

function pp_ban_member($email, $reason) {
  $m = pp_find_member($email);
  if (!$m) return ['ok' => false, 'msg' => 'Member not found.'];
  pp_ban_add('email', $m['email'], $m['email'], $reason);
  pp_ban_add('phone', pp_norm_phone($m['phone'] ?? ''), $m['email'], $reason);
  pp_ban_add('ip', $m['reg_ip'] ?? '', $m['email'], $reason);
  pp_ban_add('ip', $m['last_ip'] ?? '', $m['email'], $reason);
  pp_ban_add('device', $m['device_id'] ?? '', $m['email'], $reason);
  try {
    $devs = pp_q('SELECT device_id FROM member_devices WHERE email = ?', [$m['email']])->fetchAll();
    foreach ($devs as $dv) pp_ban_add('device', $dv['device_id'] ?? '', $m['email'], $reason);
  } catch (Throwable $e) {}
  pp_delete_account($m);
  return ['ok' => true, 'msg' => 'Member blocked — email, phone, IP and device banned, account removed.'];
}

/* ---------------- Delete my account (owner's order, 2026-11-16) ------
   A member can delete his whole account from inside the app. Every row
   that belongs to him goes: the member row itself (last), his ticks,
   preference answers, doors, daily function use, saved events, PIN
   resets, verifications, credit log, Party Buddy rows, submitted
   centers, and every Dating table row (profile, photos, wallet, likes,
   passes, rejects, his sent messages, interests, feedback). Each table
   is attempted on its own — a table a build does not have yet can never
   block the rest. After this, the same email can register fresh. */

function pp_delete_account($m) {
  $e = $m['email'];
  $byEmail = ['member_pref', 'member_news_ticks', 'member_doors', 'member_fn_use',
    'event_saves', 'pin_resets', 'verifications', 'credit_log', 'member_devices',
    'dating_profiles', 'dating_photos', 'dating_wallets', 'dating_units_log',
    'dating_interests', 'dating_feedback'];
  foreach ($byEmail as $t) {
    try { pp_q("DELETE FROM $t WHERE email = ?", [$e]); } catch (Throwable $ex) {}
  }
  foreach (['dating_likes', 'dating_passes', 'dating_rejects', 'dating_reports'] as $t) {
    try { pp_q("DELETE FROM $t WHERE from_email = ? OR to_email = ?", [$e, $e]); } catch (Throwable $ex) {}
  }
  try { pp_q('DELETE FROM dating_messages WHERE from_email = ?', [$e]); } catch (Throwable $ex) {}
  try { pp_q('DELETE FROM buddy_offers WHERE member_email = ?', [$e]); } catch (Throwable $ex) {}
  try { pp_q('DELETE FROM buddy_requests WHERE requester_email = ?', [$e]); } catch (Throwable $ex) {}
  try { pp_q('DELETE FROM buddy_messages WHERE sender_email = ?', [$e]); } catch (Throwable $ex) {}
  try { pp_q('DELETE FROM member_push_tokens WHERE member_email = ?', [$e]); } catch (Throwable $ex) {}
  try { pp_q('DELETE FROM member_push_log WHERE member_email = ?', [$e]); } catch (Throwable $ex) {}
  try { pp_q('DELETE FROM centers WHERE submitter_email = ?', [$e]); } catch (Throwable $ex) {}
  pp_q('DELETE FROM members WHERE email = ?', [$e]);
  return ['ok' => true, 'msg' => 'Your account has been deleted.'];
}

function pp_api($action, $p) {
  if (!is_array($p)) $p = [];
  if ($action === 'joinStart') {
    $v = pp_join_validate($p);
    if (isset($v['err'])) return $v['err'];
    $f = $v['f'];
    pp_join_tables();
    $code = (string) random_int(100000, 999999);
    pp_q('DELETE FROM join_codes WHERE email = ?', [$f['email']]);
    pp_q('INSERT INTO join_codes (email, code, expires_ms, attempts, created) VALUES (?, ?, ?, 0, ?)',
      [$f['email'], $code, pp_now_ms() + 15 * 60 * 1000, pp_now()]);
    $sent = pp_mail($f['email'], 'Your Profilo Community join code',
      'Your join code is: ' . $code . "\n\n" .
      'Enter it in the app within 15 minutes to finish joining.' . "\n" .
      'If you did not try to join Profilo Community, ignore this email — no account will be created.');
    if (!$sent) return ['ok' => false, 'msg' => 'Could not send the email just now — try again shortly.'];
    return ['ok' => true, 'msg' => 'We emailed a 6-digit code to ' . $f['email'] . '.'];
  }
  if ($action === 'join') {
    $v = pp_join_validate($p);
    if (isset($v['err'])) return $v['err'];
    $gate = pp_join_code_check($v['f']['email'], pp_s($p['code'] ?? ''));
    if ($gate !== true) return $gate;
    return pp_create_member($v['f']);
  }
  if ($action === 'manager') {
    if (pp_s($p['pin'] ?? '') !== pp_manager_pin()) return ['ok' => false, 'msg' => 'Wrong manager PIN.'];
    return pp_manager($p);
  }
  if ($action === 'pushTest') {
    /* Manager-only push test (2026-11-20): one hand-sent push to the
       token a member's shell registered — the end-to-end delivery
       proof. Same PIN gate as the manager action above. */
    if (pp_s($p['pin'] ?? '') !== pp_manager_pin()) return ['ok' => false, 'msg' => 'Wrong manager PIN.'];
    return pp_push_test($p);
  }
  if ($action === 'pushTick') {
    /* Manager-only push heartbeat (2026-11-20): runs the push
       trigger without anyone opening the app, so new stories push
       on their own. Same PIN gate as pushTest above. */
    if (pp_s($p['pin'] ?? '') !== pp_manager_pin()) return ['ok' => false, 'msg' => 'Wrong manager PIN.'];
    return pp_push_tick();
  }
  if ($action === 'events') { return ['ok' => true, 'events' => pp_events_list(false)]; }
  if ($action === 'geocodePlace') {
    $gp = pp_geocode($p['query'] ?? '');
    if (!$gp) return ['ok' => false, 'msg' => 'Could not find that place — try city + state/province, or a ZIP/postal code.'];
    return ['ok' => true, 'lat' => $gp['lat'], 'lng' => $gp['lng']];
  }
  if ($action === 'addEvent') { return pp_add_event($p); }
  if ($action === 'pastEvents') { return ['ok' => true, 'events' => pp_past_events_list()]; }
  if ($action === 'addEventVideo') { return pp_add_event_video($p); }
  if ($action === 'evInteract') { return pp_ev_interact($p); }
  if ($action === 'pinResetRequest') { return pp_pin_reset_request($p); }
  if ($action === 'pinResetConfirm') { return pp_pin_reset_confirm($p); }
  if ($action === 'centers') {
    /* Door gate: a signed-in member who has not activated Event Centers is
       refused. Guests (no valid email+pin in the payload — the pre-login
       browse on the auth screen) keep the public list, as before. */
    $cm = pp_ev_member($p);
    /* The member's saved area drives the order (package 2b): when this
       request carries no postal code but the identified member has one
       on their profile, the profile's code is used — a load that arrives
       without a postal must never drop a member who HAS an area back to
       the name order with no distances in pp_centers_for. Guests (no
       identified member) are unchanged. */
    if ($cm && pp_norm_postal($p['postal'] ?? '') === '' && ($cm['postal_code'] ?? '') !== '') {
      $p['postal'] = $cm['postal_code'];
    }
    if ($cm && !pp_door_on($cm, 'centers')) return ['ok' => false, 'msg' => 'Activate Event Centers first — it is waiting in your profile.'];
    /* Per-function credit (2026-11-14): a signed-in member's centers list
       passes the daily entry charge for Event Centers. Guests (no member
       identified) keep the public list exactly as before. Idempotent —
       only the first entry of the day can charge. */
    if ($cm) {
      $ce = pp_fn_enter($cm, 'centers');
      if (!$ce['allowed']) return ['ok' => false, 'gate' => 'centers', 'msg' => 'Your credit is finished. Share the news to earn more.'];
    }
    return pp_centers_for($p);
  }
  if ($action === 'centerDetail') {
    /* The full details of ONE center, fetched when a member opens it —
       the browse list travels light (see pp_centers_for). Same door
       rule as the list for signed-in members, and the same saved-area
       fallback. No entry charge here: entering Event Centers is
       charged once, on the list. Guests keep the public detail, as
       they keep the public list. */
    $cm = pp_ev_member($p);
    if ($cm && pp_norm_postal($p['postal'] ?? '') === '' && ($cm['postal_code'] ?? '') !== '') {
      $p['postal'] = $cm['postal_code'];
    }
    if ($cm && !pp_door_on($cm, 'centers')) return ['ok' => false, 'msg' => 'Activate Event Centers first — it is waiting in your profile.'];
    return pp_center_detail_for($p);
  }
  if ($action === 'centerPhoto') { return pp_center_photo_upload($p); }
  if ($action === 'addCenter') { return pp_add_center($p); }
  if ($action === 'verifyPhoto') { return pp_verify_photo_upload($p); }
  if ($action === 'dating' || $action === 'datingHideSet') {
    /* Dating was removed from Profilo Community (owner, 2026-12-21).
       The feature and its code are gone from this app; an old cached
       page gets a plain answer instead of an error. */
    return ['ok' => false, 'msg' => 'That function is no longer in Profilo Community. Close and reopen the app to get the current version.'];
  }
  /* Everything below requires a member (auth carries email + pin per call). */
  $a = pp_auth($p['email'] ?? '', $p['pin'] ?? '');
  if (isset($a['err'])) return ['ok' => false, 'msg' => $a['err']];
  $m = $a['m'];
  /* The three gates hold on every signed-in call too (2026-11-16): a
     banned email or phone number cannot use the platform, and the
     member's current IP is kept on his record so a later block bans
     the phone he actually uses, not only the one he joined from. */
  if (pp_banned('email', $m['email']) || pp_banned('phone', pp_norm_phone($m['phone'] ?? ''))) return ['ok' => false, 'msg' => 'This account cannot use the platform.'];
  /* The device gate holds on every signed-in call too: a phone that
     was banned under any account is refused under every account, and
     the device the member is on now is kept on his record so a later
     block bans the phone he actually uses. */
  $dev = pp_norm_device($p['device_id'] ?? '');
  if ($dev !== '') {
    if (pp_banned('device', $dev)) return ['ok' => false, 'msg' => 'This account cannot use the platform.'];
    if (($m['device_id'] ?? '') !== $dev) {
      try { pp_q('UPDATE members SET device_id = ? WHERE email = ?', [$dev, $m['email']]); } catch (Throwable $e) {}
      $m['device_id'] = $dev;
    }
    pp_device_seen($m['email'], $dev);
  }
  $lip = pp_client_ip();
  if ($lip !== '' && ($m['last_ip'] ?? '') !== $lip) {
    try { pp_q('UPDATE members SET last_ip = ? WHERE email = ?', [$lip, $m['email']]); } catch (Throwable $e) {}
    $m['last_ip'] = $lip;
  }
  if ($action === 'login' || $action === 'feed') {
    pp_spend_daily($m);
    pp_save_member($m);
    return ['ok' => true, 'state' => pp_state($m), 'feed' => pp_feed_for($m)];
  }
  if ($action === 'feedMore') {
    /* Feed pagination (2026-11-07): pages 2+ of the blog pool for the
       endless News feed. The member is resolved by the same auth gate
       as 'feed' above; this does NOT spend the daily credit — it
       continues the feed the member already loaded, not a new visit. */
    return pp_feed_more($m, pp_n0($p['page'] ?? 2));
  }
  if ($action === 'fnEnter') {
    /* Per-function daily credit (2026-11-14): the client calls this when
       a member enters Party or Event Centers. Before Nov 30 and
       for paid members it simply allows; on/after Nov 30 the first entry
       of the day to each function takes 1 credit; with no credit the
       answer is allowed:false and the client shows the gate for that
       function. News never comes through here — it is free. */
    $fn = pp_s($p['fn'] ?? '');
    if (!in_array($fn, ['party', 'centers'], true)) return ['ok' => false, 'msg' => 'Unknown function.'];
    $fr = pp_fn_enter($m, $fn);
    return ['ok' => true, 'allowed' => $fr['allowed'], 'charged' => $fr['charged'], 'state' => pp_state($m)];
  }
  if ($action === 'doorSet') {
    /* Activate / deactivate one function door (phase 1, 2026-11-07).
       Party and Event Centers need the member's area: it is the postal
       code kept ON THE PROFILE (postal_code) — asked once, shared by
       both. If the profile has none and the call carries none, the client
       is told needArea and nothing is activated yet. */
    $fn = pp_s($p['fn'] ?? '');
    $on = !empty($p['on']);
    if (!in_array($fn, ['news', 'party', 'centers'], true)) return ['ok' => false, 'msg' => 'Unknown function.'];
    if ($on && ($fn === 'party' || $fn === 'centers') && ($m['postal_code'] ?? '') === '') {
      $area = pp_norm_postal($p['area'] ?? '');
      if ($area === '' && is_numeric($p['lat'] ?? null) && is_numeric($p['lng'] ?? null)) {
        $area = pp_reverse_postal($p['lat'] + 0, $p['lng'] + 0);
      }
      if ($area === '') {
        return ['ok' => true, 'needArea' => true, 'doors' => pp_doors_for($m), 'state' => pp_state($m),
                'msg' => 'Tell us your postal / ZIP code once — it stays on your profile and serves both Party and Event Centers.'];
      }
      $m['postal_code'] = $area;
      pp_save_postal($m);
    }
    $doors = pp_door_set($m, $fn, $on);
    return ['ok' => true, 'doors' => $doors, 'state' => pp_state($m)];
  }
  if ($action === 'newsTicks') {
    /* Read the member's News ticks (phase 2, 2026-11-07). ticks:null means
       he has not opened News for the first time yet — the client shows
       him the tick questions before the feed. */
    return ['ok' => true, 'ticks' => pp_news_ticks_for($m), 'learned' => pp_pref_learned_topics($m), 'prefConfirmed' => (string) (pp_pref_for($m)['confirmed'] ?? '')];
  }
  if ($action === 'newsTicksSave') {
    /* Save the member's News ticks: only the eight known questions are
       kept, each coerced to a boolean (an all-unticked save is valid —
       what he leaves unticked simply waits in his feed). */
    $in = (isset($p['ticks']) && is_array($p['ticks'])) ? $p['ticks'] : [];
    return ['ok' => true, 'ticks' => pp_news_ticks_set($m, $in)];
  }
  if ($action === 'pushToken') { return pp_push_token_set($m, $p); }
  if ($action === 'pushTopics') { return ['ok' => true, 'topics' => pp_push_topics_for($m)]; }
  if ($action === 'pushTopicsSave') {
    /* Save the member's more-push marks: only the seven topic keys
       are kept, each coerced to a boolean (an all-unmarked save is
       valid — it returns the member to breaking-only push). */
    $in = (isset($p['topics']) && is_array($p['topics'])) ? $p['topics'] : [];
    return ['ok' => true, 'topics' => pp_push_topics_set($m, $in)];
  }
  if ($action === 'pushLog') { return pp_push_log_for($m); }
  if ($action === 'pinChange') { return pp_pin_change($m, $p); }
  if ($action === 'pinChangeStart') { return pp_pin_change_start($m, $p); }
  if ($action === 'prefNext') {
    /* The next choose-between-two question for this member (owner's
       ruling, 2026-11-16), or q:null when every question is answered. */
    return ['ok' => true, 'q' => pp_pref_next($m)];
  }
  if ($action === 'prefAnswer') { return pp_pref_answer($m, $p); }
  if ($action === 'prefConfirm') { return pp_pref_confirm($m, $p); }
  if ($action === 'appFeedback') { return pp_app_feedback($m, $p); }
  if ($action === 'deleteAccount') { return pp_delete_account($m); }
  if ($action === 'submitVerification') { return pp_submit_verification($m, $p); }
  if ($action === 'requestManualReview') { return pp_request_manual_review($m); }
  if ($action === 'marks') {
    $mk = (isset($p['marks']) && is_array($p['marks'])) ? $p['marks'] : [];
    $clean = ['topics' => [], 'casesNew' => !empty($mk['casesNew']),
              'caseUpdates' => !empty($mk['caseUpdates']),
              'random' => !(isset($mk['random']) && $mk['random'] === false)];
    if (!empty($mk['topics']) && is_array($mk['topics'])) {
      foreach ($mk['topics'] as $t) $clean['topics'][] = pp_slice(pp_s($t), 60);
    }
    $m['marks_json'] = json_encode($clean);
    pp_save_member($m);
    return ['ok' => true, 'state' => pp_state($m), 'feed' => pp_feed_for($m)];
  }
  if ($action === 'setPostal') {
    $m['postal_code'] = pp_norm_postal($p['postal'] ?? '');
    if ($m['postal_code'] === '') return ['ok' => false, 'msg' => 'Enter a valid postal / ZIP code.'];
    pp_save_postal($m);
    return ['ok' => true, 'postalCode' => $m['postal_code'], 'state' => pp_state($m)];
  }
  if ($action === 'evTasteSet') {
    /* Learned counts merge by max (a stale device can never lower them);
       manual marks are last-writer-wins, like the news marks. */
    $incoming = pp_norm_ev_taste($p['taste'] ?? null);
    $current = pp_parse_ev_taste($m['event_taste_json']);
    foreach (['types', 'prices'] as $k) {
      foreach ($incoming['learned'][$k] as $key => $val) {
        $current['learned'][$k][$key] = max($current['learned'][$k][$key] ?? 0, $val);
      }
    }
    $current['manual'] = $incoming['manual'];
    /* The ported taste goes back out (and into storage) with empty maps as
       JSON objects, as JSON.stringify produced. */
    $out = pp_taste_out($current);
    $m['event_taste_json'] = json_encode($out);
    pp_save_event_taste($m);
    return ['ok' => true, 'eventTaste' => $out];
  }
  if ($action === 'evSavedSet') {
    /* Package 4 migration lift: a device sends the saves it holds locally
       and the server UNION-merges them (INSERT IGNORE — add only, never
       delete; removals happen only through the evInteract 'uninterested'
       tap, so a stale device can never wipe saves). Returns the member's
       full server list so the device can re-floor its cache from the
       durable copy. */
    $in = (isset($p['saved']) && is_array($p['saved'])) ? $p['saved'] : [];
    return ['ok' => true, 'savedEvents' => pp_ev_saved_union($m['email'], $in)];
  }
  if (strpos($action, 'buddy') === 0 && !pp_door_on($m, 'party')) {
    return ['ok' => false, 'msg' => 'Activate Party first — it is waiting in your profile.'];
  }
  /* Per-function credit (2026-11-14): Party Buddy calls pass the daily
     entry charge for Party. Idempotent — only the first entry of the
     day can charge; the events list itself stays public as before. */
  if (strpos($action, 'buddy') === 0) {
    $be = pp_fn_enter($m, 'party');
    if (!$be['allowed']) return ['ok' => false, 'gate' => 'party', 'msg' => 'Your credit is finished. Share the news to earn more.'];
  }
  if ($action === 'buddyGet') { return pp_buddy_get($m, $p); }
  if ($action === 'buddyMine') { return pp_buddy_mine($m); }
  if ($action === 'buddyOffer') { return pp_buddy_offer($m, $p); }
  if ($action === 'buddyRequest') { return pp_buddy_request($m, $p); }
  if ($action === 'buddyRespond') { return pp_buddy_respond($m, $p); }
  if ($action === 'buddyRemove') { return pp_buddy_remove($m, $p); }
  if ($action === 'buddyCancel') { return pp_buddy_cancel($m, $p); }
  if ($action === 'buddySend') { return pp_buddy_send($m, $p); }
  if ($action === 'buddyEnd') { return pp_buddy_end($m, $p); }
  if ($action === 'read') {
    $learned = pp_parse_json($m['learned_json'] ?? '{}', []);
    if (!is_array($learned)) $learned = [];
    $cat = pp_slice(pp_s($p['category'] ?? ''), 60);
    if ($cat !== '') {
      $learned[$cat] = pp_n0($learned[$cat] ?? 0) + 1;
      $m['learned_json'] = json_encode($learned);
      pp_save_member($m);
    }
    return ['ok' => true];
  }
  if ($action === 'share') {
    $r = pp_share($m, pp_s($p['platform'] ?? ''));
    if (isset($r['err'])) return ['ok' => false, 'msg' => $r['err']];
    $r['state'] = pp_state($m);
    return $r;
  }
  return ['ok' => false, 'msg' => 'Unknown action.'];
}

/* Member feedback (the ask lives in News > Me). Stored in its own
   table and emailed at once, like every waiting item. */
function pp_app_feedback_tables() {
  static $done = false;
  if ($done) return;
  $done = true;
  pp_q("CREATE TABLE IF NOT EXISTS app_feedback (
    id VARCHAR(40) NOT NULL, email VARCHAR(190) NOT NULL,
    scope VARCHAR(20) NOT NULL DEFAULT 'app', body TEXT,
    created VARCHAR(16) NOT NULL DEFAULT '', PRIMARY KEY (id)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}
function pp_app_feedback($m, $p) {
  pp_app_feedback_tables();
  $body = pp_trim_slice($p['body'] ?? '', 1500);
  if ($body === '') return ['ok' => false, 'msg' => 'Write your feedback first.'];
  pp_q('INSERT INTO app_feedback (id, email, scope, body, created) VALUES (?, ?, ?, ?, ?)',
    ['FB' . pp_now_ms() . '_' . bin2hex(random_bytes(4)), $m['email'], 'app', $body, pp_now()]);
  pp_notify_upload('Profilo Community — FEEDBACK',
    "A member sent feedback about the whole app.\n\n" .
    'From: ' . (string) ($m['name'] ?? '') . ' <' . $m['email'] . ">\n\n" . $body);
  return ['ok' => true, 'msg' => 'Thank you — we read every answer.'];
}
function pp_app_feedback_list() {
  pp_app_feedback_tables();
  $rows = pp_q('SELECT * FROM app_feedback ORDER BY created DESC LIMIT 100')->fetchAll();
  $out = [];
  foreach ($rows as $r) $out[] = ['scope' => $r['scope'], 'email' => $r['email'], 'body' => $r['body'], 'created' => $r['created']];
  return ['ok' => true, 'feedback' => $out];
}
