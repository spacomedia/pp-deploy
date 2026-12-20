<?php
// PayPal subscription webhook — mirrors webhook.php (Stripe) exactly:
// verified event -> same readers.json paid list -> same Resend segment sync
// -> same welcome email. Credentials live only in config.php outside the
// web root: paypal_client_id, paypal_client_secret, paypal_webhook_id.
// An unverified or unconfigured POST changes nothing.
declare(strict_types=1);
if (!getenv('PPN_PAYPAL_LIB_ONLY')) {
    require_once __DIR__ . '/../../pp-newsletter-app/lib.php';
    require_once __DIR__ . '/../../pp-newsletter-app/mailer.php';
    require_once __DIR__ . '/../../pp-newsletter-app/templates.php';
}
const PPN_PAYPAL_PLAN = 'P-7LH1751413957071LNMUGJOY';

function ppn_paypal_api(string $method, string $path, ?array $body, string $auth, bool $form=false): array {
    $ch = curl_init('https://api-m.paypal.com' . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>25,
        CURLOPT_CUSTOMREQUEST=>$method,
        CURLOPT_POSTFIELDS=>$form ? http_build_query($body ?? []) : json_encode($body),
        CURLOPT_HTTPHEADER=>['Authorization: '.$auth,
            'Content-Type: '.($form?'application/x-www-form-urlencoded':'application/json'), 'Expect:']]);
    $raw = curl_exec($ch); $code=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE); curl_close($ch);
    return [$code, is_string($raw)?(json_decode($raw,true) ?: []):[]];
}
/** Ask PayPal itself whether it signed this exact event. */
function ppn_paypal_verify(array $event, array $cfg): bool {
    foreach (['paypal_client_id','paypal_client_secret','paypal_webhook_id'] as $k)
        if (empty($cfg[$k])) return false;
    $h = fn($n)=>$_SERVER['HTTP_'.strtoupper(str_replace('-','_',$n))] ?? '';
    if (!$h('paypal-transmission-id') || !$h('paypal-transmission-sig')) return false;
    [$c,$tok]=ppn_paypal_api('POST','/v1/oauth2/token',['grant_type'=>'client_credentials'],
        'Basic '.base64_encode($cfg['paypal_client_id'].':'.$cfg['paypal_client_secret']), true);
    if ($c!==200 || empty($tok['access_token'])) return false;
    [$c,$v]=ppn_paypal_api('POST','/v1/notifications/verify-webhook-signature',[
        'auth_algo'=>$h('paypal-auth-algo'),'cert_url'=>$h('paypal-cert-url'),
        'transmission_id'=>$h('paypal-transmission-id'),
        'transmission_sig'=>$h('paypal-transmission-sig'),
        'transmission_time'=>$h('paypal-transmission-time'),
        'webhook_id'=>$cfg['paypal_webhook_id'],'webhook_event'=>$event],
        'Bearer '.$tok['access_token']);
    return $c===200 && ($v['verification_status'] ?? '')==='SUCCESS';
}
function ppn_paypal_find(array $s, ?string $sub): ?string {
    if (!$sub) return null;
    foreach ($s['readers'] as $email=>$r)
        if (($r['paypal_subscription'] ?? '')===$sub) return $email;
    return null;
}
/** Pure state transition (tests drive this). Returns [welcomeEmail|null, [[email,activeBool],...]] */
function ppn_paypal_apply(array &$s, array $event, DateTimeImmutable $now): array {
    $type=$event['event_type'] ?? ''; $r=$event['resource'] ?? []; $sync=[]; $welcome=null;
    // Sale events name the subscription as billing_agreement_id; the rest use id.
    $sub=$r['billing_agreement_id'] ?? ($r['id'] ?? null);
    $periodEnd = $r['billing_info']['next_billing_time'] ?? null;
    if ($type==='BILLING.SUBSCRIPTION.ACTIVATED') {
        if (($r['plan_id'] ?? '')!==PPN_PAYPAL_PLAN) return [null,[]]; // only our newsletter plan
        // custom_id is the email the reader typed on our page; fall back to PayPal's.
        $email=strtolower(trim((string)($r['custom_id'] ?? '')));
        if (!filter_var($email,FILTER_VALIDATE_EMAIL))
            $email=strtolower(trim((string)($r['subscriber']['email_address'] ?? '')));
        if (!filter_var($email,FILTER_VALIDATE_EMAIL) || !$sub) return [null,[]];
        $isNew=!isset($s['readers'][$email]) || ($s['readers'][$email]['status'] ?? '')==='ended';
        $s['readers'][$email]=array_merge($s['readers'][$email] ?? [],[
            'email'=>$email,'status'=>'active','paypal_subscription'=>$sub,
            'paypal_payer_id'=>$r['subscriber']['payer_id'] ?? null,'emails_paused'=>false,
            'current_period_end'=>$periodEnd,
            'source'=>$s['readers'][$email]['source'] ?? 'paypal',
            'created_at'=>$s['readers'][$email]['created_at'] ?? ppn_iso($now),
            'updated_at'=>ppn_iso($now)]);
        $sync[]=[$email,true]; if($isNew)$welcome=$email;
    } elseif (in_array($type,['BILLING.SUBSCRIPTION.CANCELLED','BILLING.SUBSCRIPTION.EXPIRED','BILLING.SUBSCRIPTION.SUSPENDED'],true)) {
        $email=ppn_paypal_find($s,$sub);
        if ($email) {
            // Same grace as Stripe: they keep the month they paid for.
            $end=$periodEnd ?: ($s['readers'][$email]['current_period_end'] ?? null);
            $s['readers'][$email]['current_period_end']=$end;
            $s['readers'][$email]['status']=($type!=='BILLING.SUBSCRIPTION.EXPIRED' && $end && ppn_parse($end)>$now)
                ? 'canceled_until' : 'ended';
            $s['readers'][$email]['canceled_at']=ppn_iso($now);
            $s['readers'][$email]['updated_at']=ppn_iso($now);
            if ($s['readers'][$email]['status']==='ended') $sync[]=[$email,false];
        }
    } elseif ($type==='BILLING.SUBSCRIPTION.PAYMENT.FAILED') {
        $email=ppn_paypal_find($s,$sub);
        if ($email && ($s['readers'][$email]['status'] ?? '')==='active')
            $s['readers'][$email]['status']='past_due'; // retries get grace, like Stripe
    } elseif (in_array($type,['PAYMENT.SALE.COMPLETED','BILLING.SUBSCRIPTION.RE-ACTIVATED'],true)) {
        $email=ppn_paypal_find($s,$sub);
        if ($email) {
            if ($periodEnd) $s['readers'][$email]['current_period_end']=$periodEnd;
            if (in_array($s['readers'][$email]['status'] ?? '',['past_due','canceled_until','ended'],true)
                && $type==='BILLING.SUBSCRIPTION.RE-ACTIVATED') {
                $s['readers'][$email]['status']='active'; $sync[]=[$email,true];
            } elseif (($s['readers'][$email]['status'] ?? '')==='past_due') {
                $s['readers'][$email]['status']='active'; $sync[]=[$email,true];
            }
            $s['readers'][$email]['updated_at']=ppn_iso($now);
        }
    }
    return [$welcome,$sync];
}
if (getenv('PPN_PAYPAL_LIB_ONLY')) return;

$payload=(string)file_get_contents('php://input');
$event=json_decode($payload,true);
if (!is_array($event) || !ppn_paypal_verify($event, ppn_config())) {
    http_response_code(400); echo 'bad signature'; exit;
}
$now=ppn_now(); $lock=ppn_lock();
$seen=ppn_read_json('paypal-events.json',[]);
if (isset($seen[$event['id'] ?? ''])) { echo 'already handled'; exit; }
$seen[$event['id'] ?? bin2hex(random_bytes(6))]=ppn_iso($now);
if (count($seen)>2000) $seen=array_slice($seen,-2000,null,true);
ppn_write_json('paypal-events.json',$seen);
$s=ppn_state();
[$welcome,$sync]=ppn_paypal_apply($s,$event,$now);
ppn_save($s);
foreach ($sync as [$e,$on]) ppn_sync_contact($e,$on);
if ($welcome) {
    $sent=array_values(array_filter($s['ledger']['issues'],fn($i)=>($i['status'] ?? '')==='sent'));
    $latest=$sent?end($sent):null;
    [$subject,$html,$text]=ppn_welcome_email($welcome,$latest?:null,
        $latest?ppn_issue_stories($s,$latest):[]);
    $res=ppn_send_mail($welcome,$subject,$html,$text,['welcome'=>true]);
    if (empty($res['ok']) && empty($res['queued'])) {
        $s=ppn_state(); $s['readers'][$welcome]['undeliverable']=$res['error'] ?? 'welcome failed'; ppn_save($s);
    }
}
http_response_code(200); echo 'ok';
