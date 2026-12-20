#!/usr/bin/env python3
import sys
s=open(sys.argv[1]).read()
assert "PayPal sends no end-of-paid-month" not in s, "sweep already in this checker - do not apply twice"
a="$log = ppn_sync_counting($s, $scan, $now);"
assert a in s, "checker anchor missing - inspect live bytes"
sweep="""// PayPal sends no end-of-paid-month event after a cancellation, so the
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
"""
open(sys.argv[2],'w').write(s.replace(a, sweep+a,1)); print('ok')
