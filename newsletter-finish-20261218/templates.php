<?php
// Email templates, in the site's voice. Short plain sentences, straight talk.
// No story is dressed up with a number we don't have: the night issue says
// "the ten most read", and that's exactly true at any scale.

declare(strict_types=1);
require_once __DIR__ . '/lib.php';

function ppn_e(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

function ppn_email_shell(string $kick, string $heading, string $introHtml, string $bodyHtml, string $email, ?string $unsubOverride = null): string {
    $unsub = $unsubOverride !== null ? $unsubOverride : ppn_e(ppn_unsub_url($email));
    return '<!doctype html><html lang="en"><head><meta charset="utf-8">'
      . '<meta name="viewport" content="width=device-width,initial-scale=1"></head>'
      . '<body style="margin:0;background:#f1f4f8;font-family:Inter,-apple-system,Segoe UI,Arial,sans-serif;color:#102038">'
      . '<div style="max-width:640px;margin:0 auto;padding:24px 16px 40px">'
      . '<div style="background:#071120;color:#fff;padding:18px 24px;border-radius:14px 14px 0 0">'
      . '<div style="font-family:Georgia,serif;font-size:24px;font-weight:800">Profilo<em style="color:#e11d2e">Politics</em></div>'
      . '<div style="font-size:10px;letter-spacing:1.6px;color:#c7d2e4;font-weight:700;margin-top:4px">ONE MAN, ONE VOTE. EACH VOTE COUNTS.</div></div>'
      . '<div style="background:#fff;padding:28px 24px;border-radius:0 0 14px 14px">'
      . '<div style="color:#c8102e;font-weight:900;letter-spacing:2px;font-size:12px">' . ppn_e($kick) . '</div>'
      . '<h1 style="font-family:Georgia,serif;font-size:30px;line-height:1.15;color:#0b1e3a;margin:10px 0 12px">' . ppn_e($heading) . '</h1>'
      . $introHtml . $bodyHtml
      . '<p style="border-top:1px solid #d8e0ee;margin-top:28px;padding-top:16px;font-size:13px;color:#64748b;line-height:1.6">'
      . 'ProfiloPolitics is an independent news media. We are conservative, and we support Trump. We support great leadership.</p>'
      . '<p style="font-size:12px;color:#94a3b8;line-height:1.6">You get this because you pay for the ProfiloPolitics Newsletter, '
      . ppn_e(PPN_PRICE_LABEL) . '. <a href="' . $unsub . '" style="color:#64748b">Stop these emails</a>'
      . (($portal = (string) (ppn_config()['stripe_portal_link'] ?? ''))
          ? ' · <a href="' . ppn_e($portal) . '" style="color:#64748b">Manage or cancel your payment in Stripe</a>'
          : '')
      . '. Stopping the emails doesn\'t cancel the payment.</p>'
      . '</div></div></body></html>';
}

function ppn_story_html(array $r, int $n, bool $showViews): string {
    $img = $r['image']
        ? '<a href="' . ppn_e($r['url']) . '"><img src="' . ppn_e($r['image']) . '" alt="" width="592" '
        . 'style="width:100%;height:auto;border-radius:10px;display:block;margin:12px 0 4px"></a>' : '';
    $views = $showViews ? '<div style="font-size:12px;color:#94a3b8;font-weight:700;letter-spacing:1px">NO. ' . $n . ' MOST READ</div>' : '';
    $ex = $r['excerpt'] !== ''
        ? '<p style="font-size:15px;line-height:1.6;color:#475569;margin:8px 0 0">' . ppn_e($r['excerpt']) . '</p>' : '';
    return '<div style="padding:20px 0;border-top:1px solid #d8e0ee">' . $views
      . '<h2 style="font-family:Georgia,serif;font-size:21px;line-height:1.3;margin:6px 0 0">'
      . '<a href="' . ppn_e($r['url']) . '" style="color:#0b1e3a;text-decoration:none">' . ppn_e($r['title']) . '</a></h2>'
      . $img . $ex
      . '<p style="margin:10px 0 0"><a href="' . ppn_e($r['url']) . '" style="color:#c8102e;font-weight:800;font-size:14px">Read the full story</a></p></div>';
}

function ppn_story_text(array $r, int $n): string {
    $t = $n . '. ' . $r['title'] . "\n";
    if ($r['excerpt'] !== '') $t .= $r['excerpt'] . "\n";
    return $t . $r['url'] . "\n\n";
}

/** Returns [subject, html, text]. */
function ppn_issue_email(array $issue, array $stories, string $email, ?string $unsubOverride = null): array {
    $toronto = (ppn_parse($issue['created_at']) ?: ppn_now())->setTimezone(new DateTimeZone(PPN_TZ));
    $day = $toronto->format('l, F j');
    if ($issue['type'] === 'breaking') {
        $subject = 'Breaking: ten stories, and the count starts again';
        $kick = 'BREAKING ISSUE';
        $heading = 'Ten breaking stories. Here they are.';
        $intro = '<p style="font-size:16px;line-height:1.6;color:#475569">The count reached ten, so this issue came to you at once. '
               . 'We didn\'t wait for a calendar, because breaking news doesn\'t. The count has already started again.</p>';
        $textIntro = "The count reached ten, so this issue came to you at once.\n\n";
    } else {
        $subject = 'Tonight: the ten most read that didn\'t make it';
        $kick = 'THE NIGHT ISSUE · ' . strtoupper($day);
        $heading = 'What readers actually read today.';
        $intro = '<p style="font-size:16px;line-height:1.6;color:#475569">At the end of every night we rank the day\'s remaining stories by real views. '
               . 'These are the ten most read that didn\'t make a breaking issue. No editor\'s guess — the readers picked them.</p>';
        $textIntro = "The ten most read today that didn't make a breaking issue.\n\n";
    }
    $html = ''; $text = strtoupper($kick) . "\n" . $heading . "\n\n" . $textIntro;
    foreach ($stories as $i => $r) {
        $html .= ppn_story_html($r, $i + 1, $issue['type'] === 'night');
        $text .= ppn_story_text($r, $i + 1);
    }
    $text .= "ProfiloPolitics is an independent news media. We are conservative, and we support Trump. We support great leadership.\n"
           . "Stop these emails: " . ($unsubOverride ?? ppn_unsub_url($email)) . "\n"
           . (($portal = (string) (ppn_config()['stripe_portal_link'] ?? '')) ? "Manage or cancel your payment in Stripe: $portal\n" : '')
           . "Stopping the emails doesn't cancel the payment.\n";
    return [$subject, ppn_email_shell($kick, $heading, $intro, $html, $email, $unsubOverride), $text];
}

/** Welcome, sent the moment Stripe confirms payment. */
function ppn_welcome_email(string $email, ?array $latestIssue, array $latestStories): array {
    $body = '<p style="font-size:16px;line-height:1.6;color:#475569">You paid, and you\'re in. There\'s no account to set up and nothing else to do. '
          . 'This email address is your subscription.</p>'
          . '<p style="font-size:16px;line-height:1.6;color:#475569">Two issues come to you, and no story sits in both. '
          . 'When the stories we mark as breaking news reach ten, that issue goes out at once and the count starts again. '
          . 'Then, at 10:30 p.m. Eastern every night, you get the ten most-read stories that didn\'t make it. '
          . 'Tonight\'s issue is already yours in full, including the stories from before you joined.</p>'
          . '<p style="font-size:16px;line-height:1.6;color:#475569">One thing worth knowing: breaking issues don\'t follow a schedule. '
          . 'A heavy news day can bring more than one, and a quiet stretch can bring none for a few days. '
          . 'That isn\'t us going quiet. That\'s the count doing its job.</p>'
          . '<p style="font-size:16px;line-height:1.6;color:#475569">Your ' . ppn_e(PPN_PRICE_LABEL) . ' renews through Stripe. '
          . 'Cancel anytime and you keep the newsletter to the end of the month you paid for.</p>';
    $text = "You're in. There's no account to set up. This email address is your subscription.\n\n"
          . "When breaking news reaches ten, that issue goes out at once. At 10:30 p.m. Eastern every night you get the ten most read that didn't make it. Tonight's issue is already yours in full.\n\n";
    if ($latestIssue && $latestStories) {
        $body .= '<h2 style="font-family:Georgia,serif;font-size:22px;color:#0b1e3a;margin:26px 0 0">The latest issue, so you don\'t start empty</h2>';
        $text .= "The latest issue, so you don't start empty:\n\n";
        foreach ($latestStories as $i => $r) {
            $body .= ppn_story_html($r, $i + 1, false);
            $text .= ppn_story_text($r, $i + 1);
        }
    }
    $text .= "Stop these emails: " . ppn_unsub_url($email) . "\n"
           . (($portal = (string) (ppn_config()['stripe_portal_link'] ?? '')) ? "Manage or cancel your payment in Stripe: $portal\n" : '')
           . "Stopping the emails doesn't cancel the payment.\n";
    return ['You\'re in — the ProfiloPolitics Newsletter',
            ppn_email_shell('WELCOME', 'You\'re in.', '', $body, $email), $text];
}
