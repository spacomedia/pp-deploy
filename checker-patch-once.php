<?php
// One-time, idempotent checker patch. Contains no secret and deletes itself.
header('Content-Type: application/json');
$f='/home/u335020501/domains/profilopolitics.com/public_html/backend/pp-newsletter-app/checker.php';
$s=@file_get_contents($f);
if($s===false){ echo json_encode(['ok'=>false,'error'=>'checker unreadable']); exit; }
$anchor='$log = ppn_sync_counting($s, $scan, $now);';
if(strpos($s,'PayPal sends no end-of-paid-month')!==false){
  echo json_encode(['ok'=>true,'state'=>'already patched','bytes'=>strlen($s),'md5'=>md5($s)]);
  @unlink(__FILE__); exit;
}
if(substr_count($s,$anchor)!==1){ echo json_encode(['ok'=>false,'error'=>'anchor count not 1']); exit; }
$sweep=<<<'PHP'
// PayPal sends no end-of-paid-month event after a cancellation, so the
// checker closes canceled_until readers itself (Stripe readers too).
foreach ($s['readers'] as $e => $r) {
    if (($r['status'] ?? '') === 'canceled_until') {
        $end = ppn_parse($r['current_period_end'] ?? null);
        if (!$end || $end <= $now) {
            $s['readers'][$e]['status'] = 'ended';
            if (!$dry) ppn_sync_contact($e, false);
        }
    }
}
PHP;
$sweep.="\n";
$new=str_replace($anchor,$sweep.$anchor,$s);
if(file_put_contents($f,$new,LOCK_EX)===false){ echo json_encode(['ok'=>false,'error'=>'write failed']); exit; }
$back=file_get_contents($f);
$ok=($back===$new && substr_count($back,'PayPal sends no end-of-paid-month')===1);
echo json_encode(['ok'=>$ok,'state'=>'patched','before_bytes'=>strlen($s),'before_md5'=>md5($s),'bytes'=>strlen($back),'md5'=>md5($back)]);
if($ok) @unlink(__FILE__);
