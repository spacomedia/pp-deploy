#!/usr/bin/env python3
"""Remove Dating from live lib.php. Usage: remove_dating_server.py IN OUT
Anchor-checked: stops if an anchor isn't exactly as expected. Account
deletion keeps cleaning old dating_* rows (a member deleting his account
should still get everything deleted) — that is data hygiene, not a feature."""
import re,sys
s=open(sys.argv[1]).read()
if 'function pp_app_feedback(' in s and "require_once __DIR__ . '/dating.php'" not in s:
    open(sys.argv[2],'w').write(s); print('already patched - copied unchanged'); raise SystemExit(0)
def rep(a,b,n=1):
    global s
    assert s.count(a)==n,(s.count(a),a[:110]); s=s.replace(a,b)
def cut(start,end):
    global s; i=s.index(start); j=s.index(end,i); s=s[:i]+s[j:]

# state / doors
rep("    'datingHidden' => pp_dating_hidden_for($m), /* Dating home-screen hide (2026-11-22) */\n","")
rep("    'dating' => !empty($row['dating']),\n","")
rep("$out = ['dating' => false, 'party' => false, 'centers' => false];","$out = ['party' => false, 'centers' => false];")
# whitelists (door_set, doorSet action share form; fnEnter separate)
assert s.count("['news', 'dating', 'party', 'centers']")==2
s=s.replace("['news', 'dating', 'party', 'centers']","['news', 'party', 'centers']")
rep("['dating', 'party', 'centers']","['party', 'centers']")
# hide functions
cut("/* Dating home-screen hide (owner's ask, 2026-11-22)","/* ---------------- News tick questions")
# manager subs -> app feedback
rep("  if (in_array($sub, ['datingQueue', 'datingDecide', 'datingFeedback'], true)) { return dt_manager($p); }",
    "  if ($sub === 'appFeedback') { return pp_app_feedback_list(); }")
# dating action hard-refuses (old cached pages get a plain answer, no crash)
i=s.index("  if ($action === 'dating') {")
j=s.index("\n  /* Everything below requires a member",i)
s=s[:i]+"""  if ($action === 'dating' || $action === 'datingHideSet') {
    /* Dating was removed from Profilo Community (owner, 2026-12-21).
       The feature and its code are gone from this app; an old cached
       page gets a plain answer instead of an error. */
    return ['ok' => false, 'msg' => 'That function is no longer in Profilo Community. Close and reopen the app to get the current version.'];
  }"""+s[j:]
# datingHideSet block (authenticated section)
if "$action === 'datingHideSet') {\n    /* Show/hide" in s:
    cut("  if ($action === 'datingHideSet') {\n    /* Show/hide","  if ($action === 'pushLog')")
# app feedback action before deleteAccount
rep("  if ($action === 'deleteAccount')",
    "  if ($action === 'appFeedback') { return pp_app_feedback($m, $p); }\n  if ($action === 'deleteAccount')")
# require + feedback functions
rep("""/* Profilo dating section (2026-11-06) */
require_once __DIR__ . '/dating.php';""",
'''/* Member feedback (the ask lives in News > Me). Stored in its own
   table and emailed at once, like every waiting item. */
function pp_app_feedback_tables() {
  static $done = false;
  if ($done) return;
  $done = true;
  pp_q("CREATE TABLE IF NOT EXISTS app_feedback (
    id VARCHAR(40) NOT NULL, email VARCHAR(190) NOT NULL,
    scope VARCHAR(20) NOT NULL DEFAULT 'app', body TEXT,
    created VARCHAR(16) NOT NULL DEFAULT '', PRIMARY KEY (id)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}
function pp_app_feedback($m, $p) {
  pp_app_feedback_tables();
  $body = pp_trim_slice($p['body'] ?? '', 1500);
  if ($body === '') return ['ok' => false, 'msg' => 'Write your feedback first.'];
  pp_q('INSERT INTO app_feedback (id, email, scope, body, created) VALUES (?, ?, ?, ?, ?)',
    ['FB' . pp_now_ms() . '_' . bin2hex(random_bytes(4)), $m['email'], 'app', $body, pp_now()]);
  pp_notify_upload('Profilo Community — FEEDBACK',
    "A member sent feedback about the whole app.\\n\\n" .
    'From: ' . (string) ($m['name'] ?? '') . ' <' . $m['email'] . ">\\n\\n" . $body);
  return ['ok' => true, 'msg' => 'Thank you — we read every answer.'];
}
function pp_app_feedback_list() {
  pp_app_feedback_tables();
  $rows = pp_q('SELECT * FROM app_feedback ORDER BY created DESC LIMIT 100')->fetchAll();
  $out = [];
  foreach ($rows as $r) $out[] = ['scope' => $r['scope'], 'email' => $r['email'], 'body' => $r['body'], 'created' => $r['created']];
  return ['ok' => true, 'feedback' => $out];
}''')
# comment hygiene
s=s.replace("ONE app, four functions: News, Dating (\"Profilo\"), Party, Event Centers.","ONE app, three functions: News, Party, Event Centers.")
s=s.replace(" /* Dating is FREE (owner's ruling, 2026-11-15): it is off the credit list, like News. */","")
s=s.replace("a member enters Dating, Party or Event Centers","a member enters Party or Event Centers")
s=re.sub(r" Activating Dating\n       only opens the door;.*?gates Dating itself\.","",s,flags=re.S)
s=s.replace("Credit keys Dating, Party and Event Centers ONLY","Credit keys Party and Event Centers ONLY")
s=s.replace("Dating, Party and Event\n","Party and Event\n")
s=s.replace("    dating  TINYINT NOT NULL DEFAULT 0,\n","")
s=re.sub(r"  \$hasHide = pp_q\(\"SHOW COLUMNS FROM member_doors LIKE 'dating_hidden'\"\).*?dating_hidden TINYINT NOT NULL DEFAULT 0\"\)\);\n","",s,flags=re.S)
s=s.replace(", or go premium.",".")
s=s.replace("Dating, Party and Event Centers each cost","Party and Event Centers each cost")
s=s.replace("(Dating is free) — ","")
s=s.replace('phone like the dating")','phone")')

s="".join(l for l in s.splitlines(True) if "dating_hidden" not in l)
open(sys.argv[2],'w').write(s)
print("dating refs left:")
for i,l in enumerate(s.splitlines(),1):
    if re.search(r'dating|Dating|dt_manager|pp_dating',l): print(i,l.strip()[:140])
