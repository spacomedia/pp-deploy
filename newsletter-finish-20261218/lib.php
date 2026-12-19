<?php
// ProfiloPolitics paid newsletter — core library.
// Settled rules (Dec 18, 2026): $4.99 US/month, separate from the app.
// Breaking issue when the is_breaking count reaches 10; night issue at
// 10:30 p.m. Toronto with the ten most-read that didn't make it.
// One ledger across both issues, so nothing ever goes out twice.
// The kill switch pauses sending, never counting.
//
// This file never holds a secret. config.php (outside the web root)
// carries the Stripe webhook secret, the mail API key and the owner token.

declare(strict_types=1);

const PPN_TZ = 'America/Toronto';
const PPN_API = 'https://profilopolitics.com/backend/public/api/articles';
const PPN_SITE = 'https://profilopolitics.com';
const PPN_BREAKING_AT = 10;
const PPN_NIGHT_TAKE = 10;
const PPN_NIGHT_HOUR = 22;
const PPN_NIGHT_MIN = 30;
const PPN_SCAN_PAGES = 6;          // 600 newest articles per checker run
const PPN_PRICE_LABEL = '$4.99 US a month';

/* ---------------- config & storage ---------------- */

function ppn_data_dir(): string {
    $d = getenv('PPN_DATA_DIR');
    if ($d) return rtrim($d, '/');
    // Server layout: pp-newsletter-app/ sits beside storage/ under backend/
    return dirname(__DIR__) . '/storage/app/pp-newsletter';
}

function ppn_config(): array {
    static $c = null;
    if ($c !== null) return $c;
    $f = getenv('PPN_CONFIG') ?: ppn_data_dir() . '/config.php';
    $c = is_file($f) ? (array) require $f : [];
    return $c = $c + [
        'stripe_webhook_secret' => '',
        'stripe_payment_link'   => '',
        'mail_driver'           => 'none',   // none | resend | resend_broadcast
        'mail_segment_id'       => '',
        'mail_api_key'          => '',
        'mail_from'             => 'ProfiloPolitics <newsletter@news.profilopolitics.com>',
        'mail_reply_to'         => '',
        'owner_token'           => '',
        'stripe_portal_link'    => '',
        'unsubscribe_secret'    => '',
    ];
}

function ppn_read_json(string $name, $default) {
    $f = ppn_data_dir() . '/' . $name;
    if (!is_file($f)) return $default;
    $v = json_decode((string) file_get_contents($f), true);
    return $v === null ? $default : $v;
}

function ppn_write_json(string $name, $value): void {
    $dir = ppn_data_dir();
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $f = $dir . '/' . $name;
    $tmp = $f . '.tmp-' . getmypid();
    file_put_contents($tmp, json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
    rename($tmp, $f);   // atomic: a crashed run never leaves half a ledger
}

function ppn_lock() {
    $dir = ppn_data_dir();
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $h = fopen($dir . '/.lock', 'c');
    flock($h, LOCK_EX);
    return $h;
}

function ppn_state(): array {
    return [
        'ledger'   => ppn_read_json('ledger.json', ['articles' => [], 'issues' => []]),
        'settings' => ppn_read_json('settings.json', [
            'sending_enabled' => false,   // launch switch: off until Profilo says go
            'started_at'      => null,    // nothing published before this ever counts
            'last_night_cutoff' => null,
        ]),
        'readers'  => ppn_read_json('readers.json', []),
    ];
}

function ppn_save(array $s): void {
    ppn_write_json('ledger.json', $s['ledger']);
    ppn_write_json('settings.json', $s['settings']);
    ppn_write_json('readers.json', $s['readers']);
}

/* ---------------- time ---------------- */

function ppn_now(): DateTimeImmutable { return new DateTimeImmutable('now', new DateTimeZone('UTC')); }
function ppn_iso(DateTimeImmutable $d): string { return $d->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'); }
function ppn_parse(?string $s): ?DateTimeImmutable {
    if (!$s) return null;
    try { return (new DateTimeImmutable($s))->setTimezone(new DateTimeZone('UTC')); }
    catch (Exception $e) { return null; }
}

/** The 10:30 p.m. Toronto cutoff on the Toronto date of $ref (UTC in, UTC out). */
function ppn_cutoff_for(DateTimeImmutable $ref): DateTimeImmutable {
    $t = $ref->setTimezone(new DateTimeZone(PPN_TZ));
    $c = $t->setTime(PPN_NIGHT_HOUR, PPN_NIGHT_MIN, 0);
    return $c->setTimezone(new DateTimeZone('UTC'));
}

/** Most recent cutoff at or before $now. */
function ppn_last_cutoff(DateTimeImmutable $now): DateTimeImmutable {
    $c = ppn_cutoff_for($now);
    return $c <= $now ? $c : ppn_cutoff_for($now->modify('-1 day'));
}

/* ---------------- blog API ---------------- */

function ppn_fetch_articles(int $pages = PPN_SCAN_PAGES): array {
    $out = [];
    for ($p = 1; $p <= $pages; $p++) {
        $url = PPN_API . '?per_page=100&page=' . $p;
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_USERAGENT => 'ProfiloPolitics-Newsletter/1.0']);
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($raw === false || $code !== 200) break;
        $d = json_decode($raw, true);
        if (!is_array($d) || empty($d['data'])) break;
        foreach ($d['data'] as $a) $out[(int) $a['id']] = $a;
        if ($p >= (int) ($d['last_page'] ?? $p)) break;
    }
    return $out;
}

function ppn_article_url(array $a): string {
    return PPN_SITE . '/article/' . $a['slug'];
}

function ppn_article_image(array $a): ?string {
    $i = $a['featured_image'] ?? null;
    if (!$i) return null;
    return str_starts_with($i, 'http') ? $i : PPN_SITE . '/' . ltrim($i, '/');
}

/**
 * Deck for the email, taken from the story's own opening paragraph.
 * The API excerpt can't be trusted: most new articles have none, and a
 * republished article often keeps the OLD story's excerpt (checked
 * Dec 18, 2026 — three of tonight's top ten carried a previous version's
 * deck). First sentences of the real opening, up to about 360 characters.
 */
function ppn_deck(array $a): string {
    $c = (string) ($a['content_html'] ?? '');
    $c = preg_replace('#<style.*?</style>#is', '', $c);
    $c = preg_replace('#<script.*?</script>#is', '', $c);
    if (!preg_match_all('#<p[^>]*>(.*?)</p>#is', $c, $m)) return '';
    foreach ($m[1] as $p) {
        $x = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($p), ENT_QUOTES, 'UTF-8')));
        if (mb_strlen($x) <= 60 || str_contains($x, 'First posted on Instagram')) continue;
        $sentences = preg_split('/(?<=[a-z0-9][.!?])\s+(?=[A-Z"])/u', $x) ?: [$x];
        $out = '';
        foreach ($sentences as $s) {
            if ($out !== '' && mb_strlen($out . ' ' . $s) > 360) break;
            $out = $out === '' ? $s : $out . ' ' . $s;
        }
        return $out;
    }
    return '';
}

function ppn_snapshot(array $a): array {
    return [
        'id' => (int) $a['id'], 'title' => (string) $a['title'], 'slug' => (string) $a['slug'],
        'excerpt' => ppn_deck($a),
        'image' => ppn_article_image($a), 'url' => ppn_article_url($a),
        'views' => (int) ($a['views'] ?? 0), 'published_at' => (string) $a['published_at'],
        'is_breaking' => !empty($a['is_breaking']),
    ];
}

/* ---------------- ledger logic (pure; the tests drive these) ---------------- */

/**
 * Fold a fresh API scan into the counting ledger.
 * - New breaking stories published after started_at join the count.
 * - A counting story unmarked before its issue sends leaves the count.
 * - A counting story deleted/unpublished (absent from a scan that covers
 *   its publish time) leaves the count. We never mail a dead link.
 * - Anything sent or held is final, whatever later flag changes say.
 */
function ppn_sync_counting(array &$s, array $scan, DateTimeImmutable $now): array {
    $log = ['added' => [], 'dropped' => []];
    $started = ppn_parse($s['settings']['started_at'] ?? null);
    $articles = &$s['ledger']['articles'];

    $oldest = null;
    foreach ($scan as $a) {
        $p = ppn_parse($a['published_at'] ?? null);
        if ($p && ($oldest === null || $p < $oldest)) $oldest = $p;
    }

    foreach ($scan as $id => $a) {
        if (($a['status'] ?? 'published') !== 'published') continue;
        $pub = ppn_parse($a['published_at'] ?? null);
        if (!$pub || $pub > $now) continue;
        $key = (string) $id;
        $cur = $articles[$key] ?? null;
        if ($cur && $cur['state'] !== 'counting') continue;   // sent/held: final
        if (!empty($a['is_breaking'])) {
            if ($started && $pub <= $started) continue;       // before launch: never counts
            if (!$cur) {
                $articles[$key] = ppn_snapshot($a) + ['state' => 'counting', 'issue_id' => null];
                $log['added'][] = (int) $id;
            } else {
                // keep headline/views fresh while it waits
                $articles[$key] = ppn_snapshot($a) + ['state' => 'counting', 'issue_id' => null];
            }
        } elseif ($cur) {
            unset($articles[$key]);                            // unmarked in time
            $log['dropped'][] = (int) $id;
        }
    }
    foreach ($articles as $key => $r) {
        if ($r['state'] !== 'counting') continue;
        if (isset($scan[(int) $key])) continue;
        $pub = ppn_parse($r['published_at']);
        if ($oldest && $pub && $pub >= $oldest) {              // scan covers it, it's gone
            unset($articles[$key]);
            $log['dropped'][] = (int) $key;
        }
    }
    return $log;
}

/** Counting stories in publish order, oldest first. */
function ppn_counting(array $s): array {
    $c = array_values(array_filter($s['ledger']['articles'], fn($r) => $r['state'] === 'counting'));
    usort($c, fn($x, $y) => [$x['published_at'], $x['id']] <=> [$y['published_at'], $y['id']]);
    return $c;
}

function ppn_new_issue(array &$s, string $type, array $stories, DateTimeImmutable $now, array $extra = []): array {
    $issue = $extra + [
        'id' => $type . '-' . $now->format('YmdHis') . '-' . substr(bin2hex(random_bytes(3)), 0, 6),
        'type' => $type,
        'created_at' => ppn_iso($now),
        'article_ids' => array_map(fn($r) => (int) $r['id'], $stories),
        'status' => 'built',          // built | held | sent | partial | no-readers
        'deliveries' => [],
    ];
    $s['ledger']['issues'][] = $issue;
    return $issue;
}

function ppn_mark(array &$s, array $stories, string $state, string $issueId): void {
    foreach ($stories as $r) {
        $key = (string) $r['id'];
        $s['ledger']['articles'][$key] = ($s['ledger']['articles'][$key] ?? $r);
        $s['ledger']['articles'][$key]['state'] = $state;
        $s['ledger']['articles'][$key]['issue_id'] = $issueId;
    }
}

/**
 * Breaking trigger. While sending is on and the count holds ten or more,
 * the oldest ten become an issue and the rest open the next count — a burst
 * from 8 to 13 sends ten and leaves three, and twenty queues two issues in
 * order rather than racing them. Ids move to sent-breaking in the ledger
 * BEFORE any mail goes out, so a retry can't mail the same issue twice.
 * While the kill switch is off the count simply keeps rising.
 */
function ppn_breaking_issues(array &$s, DateTimeImmutable $now, bool $forceOne = false): array {
    $made = [];
    while (true) {
        $c = ppn_counting($s);
        if (count($c) < PPN_BREAKING_AT) break;
        if (empty($s['settings']['sending_enabled']) && !$forceOne) break;
        if (!empty($s['settings']['await_owner']) && !$forceOne) break;  // backlog waits for Profilo
        $ten = array_slice($c, 0, PPN_BREAKING_AT);
        $issue = ppn_new_issue($s, 'breaking', $ten, $now);
        ppn_mark($s, $ten, 'sent-breaking', $issue['id']);
        $made[] = $issue['id'];
        if ($forceOne) break;
    }
    return $made;
}

/** Eligible night stories for a cutoff-to-cutoff window, most read first. */
function ppn_night_pick(array $s, array $scan, DateTimeImmutable $from, DateTimeImmutable $to): array {
    $eligible = [];
    foreach ($scan as $id => $a) {
        if (($a['status'] ?? 'published') !== 'published') continue;
        if (isset($s['ledger']['articles'][(string) $id])) continue;  // counting, sent or held
        if (!empty($a['is_breaking'])) continue;                       // breaking never competes at night
        $pub = ppn_parse($a['published_at'] ?? null);
        if (!$pub || $pub <= $from || $pub > $to) continue;
        $eligible[] = ppn_snapshot($a);
    }
    // Raw views, highest first. Ties go to the newer story.
    usort($eligible, fn($x, $y) => [$y['views'], $y['published_at'], $y['id']] <=> [$x['views'], $x['published_at'], $x['id']]);
    return ['competing' => count($eligible), 'ten' => array_slice($eligible, 0, PPN_NIGHT_TAKE)];
}

/**
 * Close every night window whose cutoff has passed and hasn't closed yet.
 * Normally that's one. After downtime it's each missed window in order,
 * recorded held rather than mailed late — only the window that closed in
 * the last two hours counts as tonight and can actually send.
 */
function ppn_close_nights(array &$s, array $scan, DateTimeImmutable $now): array {
    $made = [];
    $last = ppn_parse($s['settings']['last_night_cutoff'] ?? null);
    if (!$last) return $made;    // set at launch; no guessing about the past
    while (true) {
        // step by Toronto date, so daylight saving never moves the cutoff:
        $t = $last->setTimezone(new DateTimeZone(PPN_TZ))->modify('+1 day');
        $next = $t->setTime(PPN_NIGHT_HOUR, PPN_NIGHT_MIN, 0)->setTimezone(new DateTimeZone('UTC'));
        if ($next > $now) break;
        $pick = ppn_night_pick($s, $scan, $last, $next);
        $fresh = ($now->getTimestamp() - $next->getTimestamp()) <= 7200;
        if ($pick['ten']) {
            $issue = ppn_new_issue($s, 'night', $pick['ten'], $now, [
                'window_from' => ppn_iso($last), 'window_to' => ppn_iso($next),
                'competing' => $pick['competing'],
            ]);
            $send = $fresh && !empty($s['settings']['sending_enabled']);
            ppn_mark($s, $pick['ten'], $send ? 'sent-night' : 'held', $issue['id']);
            if (!$send) ppn_set_issue($s, $issue['id'], ['status' => 'held']);
            $made[] = $issue['id'];
        }
        $s['settings']['last_night_cutoff'] = ppn_iso($next);
        $last = $next;
    }
    return $made;
}

function ppn_set_issue(array &$s, string $id, array $patch): void {
    foreach ($s['ledger']['issues'] as $i => $is) {
        if ($is['id'] === $id) { $s['ledger']['issues'][$i] = $patch + $is; return; }
    }
}

function ppn_issue(array $s, string $id): ?array {
    foreach ($s['ledger']['issues'] as $is) if ($is['id'] === $id) return $is;
    return null;
}

function ppn_issue_stories(array $s, array $issue): array {
    $out = [];
    foreach ($issue['article_ids'] as $id) {
        $r = $s['ledger']['articles'][(string) $id] ?? null;
        if ($r) $out[] = $r;
    }
    if ($issue['type'] === 'breaking') {   // newest first in the email
        usort($out, fn($x, $y) => [$y['published_at'], $y['id']] <=> [$x['published_at'], $x['id']]);
    }
    return $out;                            // night keeps most-read order
}

/* ---------------- readers ---------------- */

function ppn_active_readers(array $s, DateTimeImmutable $now): array {
    $out = [];
    foreach ($s['readers'] as $r) {
        if (!empty($r['emails_paused'])) continue;
        $st = $r['status'] ?? '';
        if ($st === 'active' || $st === 'past_due') { $out[] = $r; continue; }
        if ($st === 'canceled_until') {   // paid month still running
            $end = ppn_parse($r['current_period_end'] ?? null);
            if ($end && $end > $now) $out[] = $r;
        }
    }
    return $out;
}

function ppn_unsub_token(string $email): string {
    $secret = (ppn_config()['unsubscribe_secret'] ?? '') ?: 'unset';
    return hash_hmac('sha256', strtolower($email), $secret);
}

function ppn_unsub_url(string $email): string {
    return PPN_SITE . '/newsletter/unsubscribe.php?e=' . rawurlencode(strtolower($email))
         . '&t=' . ppn_unsub_token($email);
}
