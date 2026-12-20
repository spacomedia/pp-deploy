<?php
$out=[];
$base='/home/u335020501/domains/profilopolitics.com/public_html';
$backend=$base.'/backend';
try{
require $backend.'/vendor/autoload.php';
$app=require $backend.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$c=new App\Http\Controllers\Api\HeadlineController();
$m=new ReflectionMethod($c,'clean');
$m->setAccessible(true);
$long=str_repeat('x',141);
$req=Illuminate\Http\Request::create('/','POST',['title'=>'Server cap test','content_html'=>$long,'status'=>'draft']);
try{$m->invoke($c,$req);$out[]='SERVER_OVERLONG_NOT_REFUSED';}catch(Illuminate\Validation\ValidationException $e){$out[]='SERVER_OVERLONG_REFUSED: '.implode(' ',$e->validator->errors()->all());}
$old='<p>'.str_repeat('y',200).'</p>';
$req2=Illuminate\Http\Request::create('/','POST',['title'=>'Old card test','content_html'=>$old,'status'=>'published']);
try{$v=$m->invoke($c,$req2,$old);$out[]='SERVER_GRANDFATHER_OK: '.($v['content_html']===$old?'identical':'changed');}catch(Throwable $e){$out[]='SERVER_GRANDFATHER_FAIL: '.$e->getMessage();}
$req3=Illuminate\Http\Request::create('/','POST',['title'=>'Short test','content_html'=>'Short line.','status'=>'draft']);
try{$v=$m->invoke($c,$req3);$out[]='SERVER_SHORT_OK';}catch(Throwable $e){$out[]='SERVER_SHORT_FAIL: '.$e->getMessage();}
}catch(Throwable $e){$out[]='SERVER_TEST_ERROR: '.$e->getMessage();}
$f=$base.'/breaking-news-headlines/data/headlines.json';
$rows=json_decode((string)file_get_contents($f),true);
$before=is_array($rows)?count($rows):-1;
$kept=[];$removed=0;
foreach((array)$rows as $r){if((string)($r['id']??'')==='1797767538484' && strpos((string)($r['title']??''),'TEST DRAFT DELETE ME')===0){$removed++;continue;}$kept[]=$r;}
if($removed>0){copy($f,$f.'.bak-hl140draft-20261220');file_put_contents($f.'.tmp',json_encode(array_values($kept),JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE),LOCK_EX);rename($f.'.tmp',$f);}
$out[]='DRAFT_REMOVED='.$removed.' BEFORE='.$before.' AFTER='.count($kept);
foreach(glob($backend.'/public/hl140-*.txt')?:[] as $p){unlink($p);$out[]='DELETED '.basename($p);}
$dir='/home/u335020501/hl140-20261220';
if(is_dir($dir)){$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);foreach($it as $x){$x->isDir()?rmdir($x->getPathname()):unlink($x->getPathname());}rmdir($dir);$out[]='DELETED hl140-20261220 dir';}
file_put_contents($backend.'/public/hl140-final-20261220.txt',implode("\n",$out)."\n");
echo implode("\n",$out)."\n";
