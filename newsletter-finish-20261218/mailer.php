<?php
// Sending. Default driver is 'none': every message lands in outbox.jsonl and
// nothing leaves the server. That's deliberate — no sending service exists
// until Profilo picks one, and the system must be safe before that day.
//
// The 'resend' driver below is the recommended service's API form. Switching
// providers later means adding one function here and changing one config line.

declare(strict_types=1);
require_once __DIR__ . '/lib.php';

function ppn_send_mail(string $to, string $subject, string $html, string $text, array $meta = []): array {
    $cfg = ppn_config();
    $driver = $cfg['mail_driver'] ?? 'none';
    if ($driver === 'none' || empty($cfg['mail_api_key'])) {
        $dir = ppn_data_dir();
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        file_put_contents($dir . '/outbox.jsonl', json_encode(
            ['at' => ppn_iso(ppn_now()), 'to' => $to, 'subject' => $subject] + $meta,
            JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX);
        return ['ok' => false, 'queued' => true, 'error' => 'no sending service configured'];
    }
    // Issues ride Broadcasts; one-to-one mail (the welcome) always rides
    // the transactional endpoint. Without this line the welcome would
    // fail as "unknown mail driver" the moment broadcasts turn on.
    if ($driver === 'resend' || $driver === 'resend_broadcast') return ppn_send_resend($to, $subject, $html, $text);
    return ['ok' => false, 'queued' => false, 'error' => 'unknown mail driver'];
}

function ppn_send_resend(string $to, string $subject, string $html, string $text): array {
    $cfg = ppn_config();
    $payload = [
        'from' => $cfg['mail_from'], 'to' => [$to], 'subject' => $subject,
        'html' => $html, 'text' => $text,
        'headers' => [
            'List-Unsubscribe' => '<' . ppn_unsub_url($to) . '>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ],
    ];
    if (!empty($cfg['mail_reply_to'])) $payload['reply_to'] = $cfg['mail_reply_to'];
    $ch = curl_init('https://api.resend.com/emails');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 30,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $cfg['mail_api_key'],
            'Content-Type: application/json',
            'Expect:',   // Hostinger drops bodies sent with Expect: 100-continue
        ],
    ]);
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    $d = json_decode((string) $raw, true);
    if ($code >= 200 && $code < 300) return ['ok' => true, 'id' => $d['id'] ?? null];
    return ['ok' => false, 'queued' => false, 'error' => "resend $code: " . substr((string) $raw, 0, 300)];
}

/**
 * Mail one built issue to every active reader who hasn't had it.
 * Deliveries are recorded per reader, so a partway failure resumes where it
 * stopped instead of mailing anybody twice.
 */
function ppn_deliver_issue(array &$s, string $issueId, DateTimeImmutable $now): array {
    require_once __DIR__ . '/templates.php';
    $issue = ppn_issue($s, $issueId);
    if (!$issue) return ['error' => 'no such issue'];
    if (($issue['status'] ?? '') === 'held') return ['held' => true];
    $stories = ppn_issue_stories($s, $issue);
    $readers = ppn_active_readers($s, $now);
    if (!$readers) {
        ppn_set_issue($s, $issueId, ['status' => 'no-readers']);
        return ['sent' => 0, 'readers' => 0];
    }
    $deliveries = $issue['deliveries'] ?? [];
    $sent = 0; $failed = 0;
    foreach ($readers as $r) {
        $email = strtolower($r['email']);
        if (($deliveries[$email]['ok'] ?? false) === true) continue;
        [$subject, $html, $text] = ppn_issue_email($issue, $stories, $email);
        $res = ppn_send_mail($email, $subject, $html, $text, ['issue' => $issueId]);
        $deliveries[$email] = $res + ['at' => ppn_iso($now)];
        $res['ok'] ? $sent++ : $failed++;
    }
    $done = count(array_filter($deliveries, fn($d) => !empty($d['ok'])));
    ppn_set_issue($s, $issueId, [
        'deliveries' => $deliveries,
        'status' => $done >= count($readers) ? 'sent' : 'partial',
    ]);
    return ['sent' => $sent, 'failed' => $failed, 'readers' => count($readers)];
}

function ppn_resend_api(string $method, string $path, ?array $payload = null): array {
    $cfg = ppn_config();
    $ch = curl_init('https://api.resend.com' . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $cfg['mail_api_key'],
            'Content-Type: application/json', 'Expect:'],
    ]);
    if ($payload !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return ['code' => $code, 'data' => json_decode((string) $raw, true), 'raw' => substr((string) $raw, 0, 300)];
}

/** Keep the Resend segment matching our paid list. Our readers.json stays the truth. */
function ppn_sync_contact(string $email, bool $active): void {
    $cfg = ppn_config();
    if (($cfg['mail_driver'] ?? '') !== 'resend_broadcast' || empty($cfg['mail_api_key']) || empty($cfg['mail_segment_id'])) return;
    $email = strtolower($email);
    if ($active) {
        ppn_resend_api('POST', '/contacts', ['email' => $email, 'unsubscribed' => false,
            'segments' => [['id' => $cfg['mail_segment_id']]]]);
        ppn_resend_api('POST', '/contacts/' . rawurlencode($email) . '/segments/' . $cfg['mail_segment_id']);
    } else {
        ppn_resend_api('DELETE', '/contacts/' . rawurlencode($email) . '/segments/' . $cfg['mail_segment_id']);
    }
}

/**
 * Issue delivery through Resend Broadcasts: priced by contacts, not sends,
 * so 40 issues a month stay free to 1,000 contacts. Resend adds the
 * one-click unsubscribe headers itself when the placeholder is present.
 * Unsubscribing there does not cancel Stripe billing, which is why the
 * footer also carries our own manage/cancel link in the per-reader form
 * and the welcome email explains it plainly.
 */
function ppn_broadcast_issue(array &$s, string $issueId, DateTimeImmutable $now): array {
    require_once __DIR__ . '/templates.php';
    $cfg = ppn_config();
    $issue = ppn_issue($s, $issueId);
    if (!$issue) return ['error' => 'no such issue'];
    if (!empty($issue['broadcast_id'])) return ['already' => true];   // never twice
    if (!ppn_active_readers($s, $now)) {   // an empty paid list isn't a failed send
        ppn_set_issue($s, $issueId, ['status' => 'no-readers']);
        return ['sent' => 0, 'readers' => 0];
    }
    [$subject, $html, $text] = ppn_issue_email($issue, ppn_issue_stories($s, $issue),
        'reader@example.com', '{{{RESEND_UNSUBSCRIBE_URL}}}');
    $r = ppn_resend_api('POST', '/broadcasts', [
        'segment_id' => $cfg['mail_segment_id'], 'from' => $cfg['mail_from'],
        'subject' => $subject, 'html' => $html, 'text' => $text,
        'name' => $issueId, 'send' => true,
    ]);
    if ($r['code'] >= 200 && $r['code'] < 300) {
        ppn_set_issue($s, $issueId, ['status' => 'sent', 'broadcast_id' => $r['data']['id'] ?? 'sent',
            'sent_at' => ppn_iso($now)]);
        return ['sent' => true, 'broadcast_id' => $r['data']['id'] ?? null];
    }
    ppn_set_issue($s, $issueId, ['status' => 'partial', 'last_error' => $r['code'] . ': ' . $r['raw']]);
    return ['error' => $r['code'] . ': ' . $r['raw']];
}

function ppn_deliver(array &$s, string $issueId, DateTimeImmutable $now): array {
    $cfg = ppn_config();
    $issue = ppn_issue($s, $issueId);
    if (!$issue || ($issue['status'] ?? '') === 'held') return ['held' => true];
    if (($cfg['mail_driver'] ?? 'none') === 'resend_broadcast' && !empty($cfg['mail_api_key']))
        return ppn_broadcast_issue($s, $issueId, $now);
    return ppn_deliver_issue($s, $issueId, $now);
}
