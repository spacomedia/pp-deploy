<?php
// Owner view, behind a token from config.php. Profilo never has to guess
// whether an issue is close: "7 of 10" with the headlines under it,
// tonight's window as it stands, paid readers, and the kill switch.

declare(strict_types=1);
require_once __DIR__ . '/../../pp-newsletter-app/lib.php';
require_once __DIR__ . '/../../pp-newsletter-app/mailer.php';

$token = (string) ($_GET['t'] ?? $_POST['t'] ?? '');
$expected = (string) ppn_config()['owner_token'];
if ($expected === '' || !hash_equals($expected, $token)) { http_response_code(404); exit('Not found'); }

$now = ppn_now();
$lock = ppn_lock();
$s = ppn_state();
$note = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'toggle') {
        $s['settings']['sending_enabled'] = empty($s['settings']['sending_enabled']);
        if ($s['settings']['sending_enabled'] && count(ppn_counting($s)) >= PPN_BREAKING_AT)
            $s['settings']['await_owner'] = true;   // no automatic backlog blast
        $note = $s['settings']['sending_enabled']
            ? 'Sending is ON. A waiting backlog does not blast out by itself — send the next ten below when you want it.'
            : 'Sending is OFF. Counting continues.';
    } elseif ($action === 'send_next_ten') {
        $made = ppn_breaking_issues($s, $now, true);
        if (count(ppn_counting($s)) < PPN_BREAKING_AT) $s['settings']['await_owner'] = false;
        ppn_save($s);
        $note = $made ? 'Issue built: ' . json_encode(ppn_deliver($s, $made[0], $now)) : 'The count is under ten, so there is no issue to send.';
    } elseif ($action === 'clear_count') {
        $c = ppn_counting($s);
        if ($c) { $i = ppn_new_issue($s, 'cleared', $c, $now); ppn_mark($s, $c, 'held', $i['id']);
                  ppn_set_issue($s, $i['id'], ['status' => 'held']); }
        $s['settings']['await_owner'] = false;
        $note = count($c) . ' counting stories cleared into the ledger. They will never resurface.';
    } elseif ($action === 'send_held' && !empty($_POST['issue'])) {
        $id = (string) $_POST['issue']; $is = ppn_issue($s, $id);
        if ($is && ($is['status'] ?? '') === 'held' && $is['type'] !== 'cleared') {
            ppn_set_issue($s, $id, ['status' => 'built']);
            ppn_save($s);
            $note = 'Held issue: ' . json_encode(ppn_deliver($s, $id, $now));
        }
    }
    ppn_save($s);
    $s = ppn_state();
}

$scan = ppn_fetch_articles(3);
$counting = ppn_counting($s);
$from = ppn_parse($s['settings']['last_night_cutoff'] ?? null) ?: ppn_last_cutoff($now);
$to = $from->setTimezone(new DateTimeZone(PPN_TZ))->modify('+1 day')
           ->setTime(PPN_NIGHT_HOUR, PPN_NIGHT_MIN, 0)->setTimezone(new DateTimeZone('UTC'));
$night = ppn_night_pick($s, $scan, $from, min($to, $now));
$readers = $s['readers'];
$active = ppn_active_readers($s, $now);
$month = $now->format('Y-m');
$new = count(array_filter($readers, fn($r) => str_starts_with($r['created_at'] ?? '', $month)));
$canceled = count(array_filter($readers, fn($r) => in_array($r['status'] ?? '', ['canceled_until', 'ended'], true)));
$bad = array_filter($readers, fn($r) => !empty($r['undeliverable']));
$issues = array_reverse($s['ledger']['issues']);
$e = fn($x) => htmlspecialchars((string) $x, ENT_QUOTES, 'UTF-8');
$on = !empty($s['settings']['sending_enabled']);
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex"><title>Newsletter — owner</title><style>
body{font-family:Inter,-apple-system,Arial,sans-serif;background:#f1f4f8;color:#102038;margin:0}
.w{max-width:880px;margin:auto;padding:28px 18px 60px}h1{font-family:Georgia,serif;color:#0b1e3a}
.card{background:#fff;border-radius:14px;padding:22px;margin:16px 0} .big{font-family:Georgia,serif;font-size:52px;color:#c8102e}
li{margin:8px 0;line-height:1.45}.muted{color:#64748b}button{background:#0b1e3a;color:#fff;border:0;border-radius:9px;padding:12px 18px;font-weight:800;cursor:pointer}
button.red{background:#c8102e}.note{background:#fff7e6;border:1px solid #f2d49b;padding:14px;border-radius:10px}
.stats{display:flex;gap:26px;flex-wrap:wrap}.stats b{font-size:28px;display:block}</style></head><body><div class="w">
<h1>The newsletter</h1>
<?php if ($note): ?><p class="note"><?= $e($note) ?></p><?php endif ?>
<div class="card"><div class="big"><?= count($counting) ?> of 10</div>
<p class="muted">Breaking stories counting now. The issue goes out by itself at ten.</p>
<ol><?php foreach ($counting as $r): ?><li><?= $e($r['title']) ?> <span class="muted">#<?= (int)$r['id'] ?></span></li><?php endforeach ?>
<?php if (!$counting): ?><li class="muted">Nothing counting yet.</li><?php endif ?></ol>
<form method="post"><input type="hidden" name="t" value="<?= $e($token) ?>">
<button name="action" value="send_next_ten">Send the next ten now</button>
<button name="action" value="clear_count">Clear the count</button></form></div>

<div class="card"><h2>Sending is <?= $on ? 'ON' : 'OFF' ?></h2>
<p class="muted">The switch pauses sending, never counting. Turning it back on doesn't blast a backlog — you choose.</p>
<form method="post"><input type="hidden" name="t" value="<?= $e($token) ?>">
<button class="<?= $on ? 'red' : '' ?>" name="action" value="toggle"><?= $on ? 'Pause sending' : 'Turn sending on' ?></button></form></div>

<div class="card"><h2>Tonight, as it stands</h2>
<p class="muted"><?= (int)$night['competing'] ?> stories competing. Window closes 10:30 p.m. Toronto
(<?= $e($to->setTimezone(new DateTimeZone(PPN_TZ))->format('D M j, g:i a')) ?>).</p>
<ol><?php foreach ($night['ten'] as $r): ?><li><?= $e($r['title']) ?> <span class="muted"><?= (int)$r['views'] ?> views</span></li><?php endforeach ?></ol></div>

<div class="card"><h2>Readers</h2><div class="stats">
<div><b><?= count($active) ?></b>paid and receiving</div><div><b><?= $new ?></b>new this month</div>
<div><b><?= $canceled ?></b>canceled</div><div><b><?= count($bad) ?></b>undeliverable</div></div>
<?php foreach ($bad as $r): ?><p class="muted"><?= $e($r['email']) ?> — <?= $e($r['undeliverable']) ?></p><?php endforeach ?></div>

<div class="card"><h2>Issues</h2>
<?php foreach (array_slice($issues, 0, 12) as $is): ?>
<p><b><?= $e($is['type']) ?></b> · <?= $e($is['status']) ?> · <?= $e($is['created_at']) ?> · <?= count($is['article_ids']) ?> stories
<?php if (($is['status'] ?? '') === 'held' && $is['type'] !== 'cleared'): ?>
<form method="post" style="display:inline"><input type="hidden" name="t" value="<?= $e($token) ?>">
<input type="hidden" name="issue" value="<?= $e($is['id']) ?>"><button name="action" value="send_held">Send this held issue</button></form>
<?php endif ?></p>
<ul><?php foreach (ppn_issue_stories($s, $is) as $r): ?><li><?= $e($r['title']) ?></li><?php endforeach ?></ul>
<?php endforeach ?><?php if (!$issues): ?><p class="muted">No issue has gone out yet.</p><?php endif ?></div>
</div></body></html>
