<?php
// Stop the emails, or cancel the payment. Those are two different things,
// and this page says so plainly — a reader who stops emails and keeps
// getting charged without knowing it is a chargeback waiting to happen.
declare(strict_types=1);
require_once __DIR__ . '/../../pp-newsletter-app/lib.php';
require_once __DIR__ . '/../../pp-newsletter-app/mailer.php';

$email = strtolower(trim($_GET['e'] ?? $_POST['e'] ?? ''));
$t = (string) ($_GET['t'] ?? $_POST['t'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !hash_equals(ppn_unsub_token($email), $t)) {
    http_response_code(404); exit('Not found');
}
$done = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    // Also answers mail clients' one-click List-Unsubscribe POST.
    $lock = ppn_lock(); $s = ppn_state();
    if (isset($s['readers'][$email])) {
        $resume = ($_POST['action'] ?? '') === 'resume';
        $s['readers'][$email]['emails_paused'] = !$resume;
        ppn_save($s);
        ppn_sync_contact($email, $resume);
        $done = $resume ? 'Your emails are back on.' : 'Done. The emails have stopped.';
    } else $done = 'Done. The emails have stopped.';
}
$portal = (string) (ppn_config()['stripe_portal_link'] ?? '');
$e = fn($x) => htmlspecialchars((string) $x, ENT_QUOTES, 'UTF-8');
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex"><title>Your newsletter</title><style>
body{font-family:Inter,-apple-system,Arial,sans-serif;background:#f1f4f8;color:#102038;margin:0}
.w{max-width:560px;margin:auto;padding:56px 20px}.card{background:#fff;border-radius:14px;padding:28px}
h1{font-family:Georgia,serif;color:#0b1e3a}p{line-height:1.6;color:#475569}
button,a.b{display:inline-block;background:#c8102e;color:#fff;border:0;border-radius:9px;padding:13px 20px;font-weight:800;cursor:pointer;text-decoration:none}
a.b{background:#0b1e3a}</style></head><body><div class="w"><div class="card">
<h1>Your newsletter</h1>
<?php if ($done): ?><p><b><?= $e($done) ?></b></p><?php endif ?>
<p>Stopping the emails doesn't cancel your payment. If you want to stop paying
<?= $e(PPN_PRICE_LABEL) ?>, cancel through Stripe as well — you keep the
newsletter to the end of the month you already paid for.</p>
<form method="post"><input type="hidden" name="e" value="<?= $e($email) ?>"><input type="hidden" name="t" value="<?= $e($t) ?>">
<button name="action" value="stop">Stop these emails</button>
<button name="action" value="resume" style="background:#64748b">Turn them back on</button></form>
<?php if ($portal): ?><p style="margin-top:22px"><a class="b" href="<?= $e($portal) ?>">Manage or cancel payment in Stripe</a></p>
<?php else: ?><p style="margin-top:22px">To cancel the payment itself, use the Stripe receipt email for your subscription.</p><?php endif ?>
</div></div></body></html>
