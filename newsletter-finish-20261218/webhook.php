<?php
// Stripe webhook. Stripe tells this endpoint a payment succeeded, we verify
// the signature, the reader joins the paid list, and the welcome email goes
// out in that same moment. The signing secret lives in config.php outside
// the web root — never here, never in chat, never in memory.
//
// Newsletter only. This creates no app account and touches no units or credit.

declare(strict_types=1);
require_once __DIR__ . '/../../pp-newsletter-app/lib.php';
require_once __DIR__ . '/../../pp-newsletter-app/mailer.php';
require_once __DIR__ . '/../../pp-newsletter-app/templates.php';

function ppn_stripe_verify(string $payload, string $header, string $secret, int $tolerance = 300): bool {
    if ($secret === '' || $header === '') return false;
    $t = null; $sigs = [];
    foreach (explode(',', $header) as $part) {
        [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
        if ($k === 't') $t = (int) $v;
        if ($k === 'v1') $sigs[] = $v;
    }
    if (!$t || !$sigs || abs(time() - $t) > $tolerance) return false;
    $expected = hash_hmac('sha256', $t . '.' . $payload, $secret);
    foreach ($sigs as $sig) if (hash_equals($expected, $sig)) return true;
    return false;
}

// When the tests include this file they only want the verifier above.
if (getenv('PPN_WEBHOOK_LIB_ONLY')) return;

$payload = (string) file_get_contents('php://input');
$sig = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
if (!ppn_stripe_verify($payload, $sig, (string) ppn_config()['stripe_webhook_secret'])) {
    http_response_code(400); echo 'bad signature'; exit;
}
$event = json_decode($payload, true);
$type = $event['type'] ?? '';
$obj = $event['data']['object'] ?? [];
$now = ppn_now();
$lock = ppn_lock();
$s = ppn_state();

// Stripe retries. The same event id never acts twice.
$seen = ppn_read_json('stripe-events.json', []);
if (isset($seen[$event['id'] ?? ''])) { echo 'already handled'; exit; }
$seen[$event['id'] ?? bin2hex(random_bytes(6))] = ppn_iso($now);
if (count($seen) > 2000) $seen = array_slice($seen, -2000, null, true);
ppn_write_json('stripe-events.json', $seen);

function ppn_find_by_customer(array $s, ?string $customer, ?string $sub): ?string {
    foreach ($s['readers'] as $email => $r) {
        if ($sub && ($r['subscription'] ?? '') === $sub) return $email;
        if ($customer && ($r['stripe_customer'] ?? '') === $customer) return $email;
    }
    return null;
}

$welcome = null;
if ($type === 'checkout.session.completed' && ($obj['payment_status'] ?? '') === 'paid') {
    $email = strtolower(trim($obj['customer_details']['email'] ?? $obj['customer_email'] ?? ''));
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $isNew = !isset($s['readers'][$email]) || ($s['readers'][$email]['status'] ?? '') === 'ended';
        $s['readers'][$email] = array_merge($s['readers'][$email] ?? [], [
            'email' => $email, 'status' => 'active',
            'stripe_customer' => $obj['customer'] ?? null,
            'subscription' => $obj['subscription'] ?? null,
            'emails_paused' => false,
            // Where this reader came from, e.g. telegram-channel__promotion__newsletter-launch.
            // First touch wins: a later renewal checkout never rewrites it.
            'source' => $s['readers'][$email]['source']
                ?? (preg_match('/^[A-Za-z0-9_-]{1,200}$/', (string) ($obj['client_reference_id'] ?? ''))
                    ? (string) $obj['client_reference_id'] : 'direct'),
            'created_at' => $s['readers'][$email]['created_at'] ?? ppn_iso($now),
            'updated_at' => ppn_iso($now),
        ]);
        ppn_sync_contact($email, true);
        if ($isNew) $welcome = $email;
    }
} elseif (in_array($type, ['customer.subscription.updated', 'customer.subscription.deleted'], true)) {
    $email = ppn_find_by_customer($s, $obj['customer'] ?? null, $obj['id'] ?? null);
    if ($email) {
        $end = !empty($obj['current_period_end'])
            ? ppn_iso(new DateTimeImmutable('@' . (int) $obj['current_period_end'])) : null;
        $s['readers'][$email]['current_period_end'] = $end;
        $s['readers'][$email]['updated_at'] = ppn_iso($now);
        if ($type === 'customer.subscription.deleted' || ($obj['status'] ?? '') === 'canceled') {
            // They keep what they paid for, to the end of the paid month.
            $s['readers'][$email]['status'] = ($end && ppn_parse($end) > $now) ? 'canceled_until' : 'ended';
            $s['readers'][$email]['canceled_at'] = ppn_iso($now);
            if ($s['readers'][$email]['status'] === 'ended') ppn_sync_contact($email, false);
        } elseif (!empty($obj['cancel_at_period_end'])) {
            $s['readers'][$email]['status'] = 'canceled_until';
            $s['readers'][$email]['canceled_at'] = ppn_iso($now);
        } elseif (in_array($obj['status'] ?? '', ['active', 'trialing'], true)) {
            $s['readers'][$email]['status'] = 'active'; ppn_sync_contact($email, true);
        } elseif (in_array($obj['status'] ?? '', ['past_due', 'unpaid'], true)) {
            // Stripe's retries get their grace. We don't cut a reader off
            // over one failed card attempt.
            $s['readers'][$email]['status'] = 'past_due';
        }
    }
} elseif ($type === 'invoice.payment_failed') {
    $email = ppn_find_by_customer($s, $obj['customer'] ?? null, $obj['subscription'] ?? null);
    if ($email && ($s['readers'][$email]['status'] ?? '') === 'active') $s['readers'][$email]['status'] = 'past_due';
} elseif ($type === 'invoice.payment_succeeded') {
    $email = ppn_find_by_customer($s, $obj['customer'] ?? null, $obj['subscription'] ?? null);
    if ($email && ($s['readers'][$email]['status'] ?? '') === 'past_due') {
        $s['readers'][$email]['status'] = 'active'; ppn_sync_contact($email, true);
    }
}
ppn_save($s);

if ($welcome) {
    $sent = array_values(array_filter($s['ledger']['issues'], fn($i) => ($i['status'] ?? '') === 'sent'));
    $latest = $sent ? end($sent) : null;
    [$subject, $html, $text] = ppn_welcome_email($welcome, $latest ?: null,
        $latest ? ppn_issue_stories($s, $latest) : []);
    $res = ppn_send_mail($welcome, $subject, $html, $text, ['welcome' => true]);
    if (empty($res['ok']) && empty($res['queued'])) {
        // Flag it, never delete it. A bounced welcome is a problem to see.
        $s = ppn_state();
        $s['readers'][$welcome]['undeliverable'] = $res['error'] ?? 'welcome failed';
        ppn_save($s);
    }
}
http_response_code(200);
echo 'ok';
