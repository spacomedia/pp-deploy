<?php
// The one cron. Runs every five minutes and decides everything itself:
// sync the breaking count, fire breaking issues at ten, and close the
// night window once 10:30 p.m. Toronto has passed. One job in UTC means
// daylight saving can never move the night issue by an hour.
//
// Usage: php checker.php [--dry-run] [--init]

declare(strict_types=1);
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/mailer.php';

$dry = in_array('--dry-run', $argv ?? [], true);
$now = ppn_now();
$lock = $dry ? null : ppn_lock();
$s = ppn_state();

if (in_array('--init', $argv ?? [], true)) {
    // Launch day, run once by hand. Nothing published before this moment
    // ever counts, and tonight's window starts at the last cutoff.
    if (empty($s['settings']['started_at'])) {
        $s['settings']['started_at'] = ppn_iso($now);
        $s['settings']['last_night_cutoff'] = ppn_iso(ppn_last_cutoff($now));
        ppn_save($s);
        echo "initialized at " . $s['settings']['started_at'] . ", sending still OFF\n";
    } else echo "already initialized; nothing changed\n";
    exit(0);
}

if (empty($s['settings']['started_at'])) { echo "not initialized; run --init first\n"; exit(0); }

$scan = ppn_fetch_articles();
if (!$scan) { echo "blog API unreachable; ledger untouched\n"; exit(0); }

$log = ppn_sync_counting($s, $scan, $now);
$breaking = ppn_breaking_issues($s, $now);
$nights = ppn_close_nights($s, $scan, $now);

// Ledger first, mail second. A crash between the two leaves a built issue
// the next run can deliver, never a mailed issue the ledger forgot.
if (!$dry) ppn_save($s);

$results = [];
foreach (array_merge($breaking, $nights) as $id) {
    $results[$id] = $dry ? ['dry-run' => true] : ppn_deliver($s, $id, $now);
}
// Retry anything built or partial from an earlier run, oldest first.
if (!$dry && !empty($s['settings']['sending_enabled'])) {
    foreach ($s['ledger']['issues'] as $is) {
        if (in_array($is['status'] ?? '', ['built', 'partial'], true) && !isset($results[$is['id']])) {
            $results[$is['id']] = ppn_deliver($s, $is['id'], $now);
        }
    }
    ppn_save($s);
}

printf("%s scan=%d added=%d dropped=%d count=%d/10 sending=%s breaking=%s night=%s %s\n",
    ppn_iso($now), count($scan), count($log['added']), count($log['dropped']),
    count(ppn_counting($s)), !empty($s['settings']['sending_enabled']) ? 'on' : 'OFF',
    json_encode($breaking), json_encode($nights), json_encode($results));
