<?php
// One-time R2 wiring patcher for AudioTtsService.php. Token-gated. Delete after use.
$TOKEN = '5700cd995d275d4cf22e9d03';
if (!isset($_GET['t']) || !hash_equals($TOKEN, (string) $_GET['t'])) {
    http_response_code(403);
    exit('no');
}
header('Content-Type: application/json');
$target = __DIR__ . '/backend/app/Services/AudioTtsService.php';
$backup = $target . '.bak-r2-20261223';
$BASE_MD5 = '948734f976716143df7a4094559bd3ff';
$NEW_MD5 = '283d7cea6dd27f865259f262ea59da3d';
$SRC = 'https://raw.githubusercontent.com/spacomedia/pp-deploy/main/AudioTtsService.php';
$STAGE = __DIR__ . '/atts.new';
$action = $_GET['a'] ?? 'check';

if ($action === 'check') {
    echo json_encode([
        'live_md5' => file_exists($target) ? md5_file($target) : null,
        'writable' => is_writable($target),
        'dir_writable' => is_writable(dirname($target)),
        'backup_exists' => file_exists($backup),
        'stage_exists' => file_exists($STAGE),
    ]);
} elseif ($action === 'swap') {
    $live = file_exists($target) ? md5_file($target) : null;
    if ($live !== $BASE_MD5) {
        echo json_encode(['ok' => false, 'error' => 'live md5 mismatch', 'live_md5' => $live]);
        exit;
    }
    if (file_exists($STAGE)) {
        $new = file_get_contents($STAGE);
    } else {
        $new = @file_get_contents($SRC);
    }
    if ($new === false || md5($new) !== $NEW_MD5) {
        echo json_encode(['ok' => false, 'error' => 'source fetch/md5 failed', 'got_md5' => $new === false ? null : md5($new)]);
        exit;
    }
    if (!copy($target, $backup)) {
        echo json_encode(['ok' => false, 'error' => 'backup failed']);
        exit;
    }
    $w = file_put_contents($target, $new);
    echo json_encode(['ok' => $w !== false, 'new_md5' => md5_file($target), 'backup_md5' => md5_file($backup)]);
} elseif ($action === 'rollback') {
    if (!file_exists($backup)) {
        echo json_encode(['ok' => false, 'error' => 'no backup']);
        exit;
    }
    copy($backup, $target);
    echo json_encode(['ok' => true, 'live_md5' => md5_file($target)]);
} elseif ($action === 'cleanup') {
    @unlink($STAGE);
    @unlink(__FILE__);
    echo json_encode(['ok' => true, 'gone' => !file_exists(__FILE__)]);
}
