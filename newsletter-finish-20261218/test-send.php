<?php
// One-time test issue. CLI only, never reachable over the web (it lives
// in pp-newsletter-app/, outside the web root). It broadcasts the FROZEN
// stories in test-issue-stories.json to the TEST segment only, through
// the real template and the real Resend Broadcast route, so the headers
// we inspect are the headers readers will get. It never touches the
// ledger, readers.json, or the paid segment, and it refuses to run
// twice unless the marker file is removed by hand.
//
// Usage: php test-send.php --confirm

declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/templates.php';

if (!in_array('--confirm', $argv ?? [], true)) { echo "pass --confirm\n"; exit(1); }
$cfg = ppn_config();
$segment = (string) ($cfg['mail_test_segment_id'] ?? '');
if ($segment === '' || $segment === (string) ($cfg['mail_segment_id'] ?? '')) {
    echo "refused: mail_test_segment_id missing or equal to the paid segment\n"; exit(1);
}
if (empty($cfg['mail_api_key'])) { echo "refused: no mail key\n"; exit(1); }
$marker = ppn_data_dir() . '/test-issue-sent.json';
if (is_file($marker)) { echo "refused: test already sent; see $marker\n"; exit(1); }

$data = json_decode((string) file_get_contents(__DIR__ . '/test-issue-stories.json'), true);
$stories = $data['stories'] ?? [];
if (count($stories) !== 10) { echo "refused: expected 10 frozen stories\n"; exit(1); }
$issue = ['id' => 'test-night-20261218', 'type' => 'night',
          'created_at' => '2026-12-19T03:30:00Z',   // 22:30 Toronto, Dec 18
          'article_ids' => array_map(fn($r) => (int) $r['id'], $stories)];
[$subject, $html, $text] = ppn_issue_email($issue, $stories,
    'reader@example.com', '{{{RESEND_UNSUBSCRIBE_URL}}}');

$r = ppn_resend_api('POST', '/broadcasts', [
    'segment_id' => $segment, 'from' => $cfg['mail_from'],
    'subject' => $subject, 'html' => $html, 'text' => $text,
    'name' => 'TEST night issue 2026-12-18', 'send' => true,
]);
echo json_encode(['code' => $r['code'], 'broadcast_id' => $r['data']['id'] ?? null,
                  'error' => $r['code'] >= 300 ? $r['raw'] : null]) . "\n";
if ($r['code'] >= 200 && $r['code'] < 300) {
    file_put_contents($marker, json_encode(['at' => ppn_iso(ppn_now()),
        'broadcast_id' => $r['data']['id'] ?? null, 'subject' => $subject], JSON_PRETTY_PRINT));
}
