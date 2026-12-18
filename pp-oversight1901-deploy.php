<?php
header('Content-Type: application/json');
if (!hash_equals('3f1ae41c7676d3707d5d31a90adb9a39', $_GET['t'] ?? '')) { http_response_code(403); echo json_encode(['ok'=>false]); exit; }
$exp = json_decode('{"n2054-comment1.jpg": {"size": 41115, "md5": "75bab8045d139f72b9678dd0f2bc0989"}, "n2054-comment2.jpg": {"size": 50361, "md5": "32a66e45bf572a3fb59fc5698f60f578"}, "n2054-comment3.jpg": {"size": 83816, "md5": "d26d6df48070ea75ddc3eeede38497b9"}, "n2055-comment1.jpg": {"size": 19653, "md5": "171528aaa9911d8869f45a7caba8c928"}, "n2055-comment2.jpg": {"size": 51952, "md5": "01576cb2fbb8a7b8ff3cf521faf43d63"}, "n2055-comment3.jpg": {"size": 20284, "md5": "fe440b7add9ea78761dc311a259576fb"}, "n2056-comment1.jpg": {"size": 44031, "md5": "5316a98da67b70cfedbd40de8fba27a2"}, "n2056-comment2.jpg": {"size": 63539, "md5": "581be9b652026a9c58df6f3ac658364b"}, "n2056-comment3.jpg": {"size": 29178, "md5": "dd9c8c3540ae8a04af3ce3937ae957be"}, "n2057-comment1.jpg": {"size": 24897, "md5": "1b8a47ee8b9ddb964bb2e150ca065c1c"}, "n2057-comment2.jpg": {"size": 26182, "md5": "281feb5e7e8843a45f4a4a5cd8bdc2ae"}, "n2057-comment3.jpg": {"size": 27786, "md5": "d8867e53bf384a41c82a4a0619668b1b"}, "n2058-comment1.jpg": {"size": 22764, "md5": "8ac95fac7cf4e255ac4a30985643fcaf"}, "n2058-comment2.jpg": {"size": 30513, "md5": "81af6dae61f225b692c2d79ad4645f1e"}, "n2058-comment3.jpg": {"size": 99553, "md5": "fe84fc73dde0197f934b87ebfaaa73ce"}, "n2059-comment1.jpg": {"size": 21536, "md5": "fc1f4a69925680956460294fd1194d06"}, "n2059-comment2.jpg": {"size": 27452, "md5": "90e1a94adcd7afcef9f5ad30998c3450"}, "n2059-comment3.jpg": {"size": 42870, "md5": "735b2d891b128b6eb824b73340fdc909"}, "n2060-comment1.jpg": {"size": 29745, "md5": "864ce799e05deac43803d740f201c8db"}, "n2060-comment2.jpg": {"size": 30136, "md5": "78492825ce6c5fb7aa81cfa84d76805a"}, "n2060-comment3.jpg": {"size": 34496, "md5": "c6fa7c3ed15cf2f1449cb4cd49f908e4"}}', true);
$tar = __DIR__.'/oversight1901-assets.tar.gz';
$data = @file_get_contents('https://raw.githubusercontent.com/spacomedia/pp-deploy/refs/heads/main/oversight1901-assets.tar.gz');
if ($data === false || strlen($data) < 1000) { echo json_encode(['ok'=>false,'error'=>'download']); exit; }
file_put_contents($tar, $data);
$tmp = __DIR__.'/oversight1901_tmp'; @mkdir($tmp, 0755, true);
try { $p = new PharData($tar); $p->extractTo($tmp, null, true); } catch (Exception $e) { echo json_encode(['ok'=>false,'error'=>'extract','m'=>$e->getMessage()]); exit; }
$out = [];
foreach ($exp as $f => $m) {
  $s = $tmp.'/'.$f;
  if (!is_file($s) || md5_file($s) !== $m['md5']) { $out[$f]='bad'; continue; }
  copy($s, __DIR__.'/assets/'.$f);
  $out[$f] = (md5_file(__DIR__.'/assets/'.$f) === $m['md5']) ? 'ok' : 'copybad';
  @unlink($s);
}
@rmdir($tmp); @unlink($tar);
echo json_encode(['ok'=>!in_array('bad',$out)&&!in_array('copybad',$out),'files'=>$out]);
@unlink(__FILE__);
