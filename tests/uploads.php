<?php
// Blueprint uploads: file checks, storage, access and the two-way comment thread.
declare(strict_types=1);
require dirname(__DIR__).'/app/Auth.php';require dirname(__DIR__).'/app/Admin.php';require dirname(__DIR__).'/app/Projects.php';require dirname(__DIR__).'/app/Uploads.php';require dirname(__DIR__).'/app/migrate.php';
$checks=0;function check(bool $v,string $label):void{global $checks;if(!$v)throw new RuntimeException('FAIL: '.$label);$checks++;echo "PASS: $label\n";}
function denies(Closure $f,string $class,string $label):void{try{$f();}catch(Throwable $e){if($e instanceof $class){check(true,$label);return;}throw $e;}throw new RuntimeException('FAIL: '.$label);}
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);$db->exec('PRAGMA foreign_keys=ON');
$db->exec(file_get_contents(dirname(__DIR__).'/app/schema.sql'));migrateAccounts($db);
function seed(string $name,string $role):int{global $db;$db->prepare('INSERT INTO users(public_id,first_name,last_name,email,password_hash,role,verified_at,created_at) VALUES(?,?,?,?,?,?,?,?)')->execute([$name,$name,'Tester',$name.'@example.com','x',$role,time(),time()]);return (int)$db->lastInsertId();}
$admin=seed('Admin','admin');$sub=seed('Reviewer','sub_admin');$owner=seed('Owner','user');$other=seed('Other','user');
$root=sys_get_temp_dir().'/archi-uploads-test-'.bin2hex(random_bytes(4));
$s=new AdminService($db);$up=new Uploads($db,$s,$root);$trust=fn(string $p):bool=>true;
// Real file contents: a 1x1 PNG, a 1x1 JPEG, a minimal PDF, and a text file renamed to .png.
$tmp=function(string $bytes):string{$p=tempnam(sys_get_temp_dir(),'up');file_put_contents($p,$bytes);return $p;};
$png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
$jpg=base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');
$file=fn(string $name,string $bytes)=>['name'=>$name,'tmp_name'=>$tmp($bytes),'error'=>UPLOAD_ERR_OK,'size'=>strlen($bytes)];
check(Uploads::sniff($tmp($png))==='image/png' && Uploads::sniff($tmp($jpg))==='image/jpeg' && Uploads::sniff($tmp("%PDF-1.4\n%%EOF"))==='application/pdf','PNG, JPG and PDF recognised by content');
check(Uploads::sniff($tmp('<?php echo 1;'))===null && Uploads::sniff($tmp("\x89PNG\r\n\x1a\nnot really"))===null,'fake or broken files rejected');
$id=$up->create($owner,'Lot 12 house','House','Kitchen faces the garden.',6.9214,122.079,[$file('plan.png',$png),$file('photo.jpg',$jpg),$file('drawings.pdf',"%PDF-1.4\n%%EOF")],$trust);
$project=$s->project($owner,$id);
check(Uploads::isUpload($project) && $project['status']==='unassigned','upload enters the review queue as unassigned');
check(count($up->files($owner,$id))===3,'all three files stored');
[$row,$path]=$up->file($owner,$id,$up->files($owner,$id)[0]['public_id']);
check(is_file($path) && file_get_contents($path)===$png && $row['original_name']==='plan.png','stored file matches the upload');
check(json_decode($project['state_json'],true)['state']['rooms']===[],'empty design shape keeps studio-snapshot readers safe');
denies(fn()=>$up->create($owner,'Bad','House','',6.9214,122.079,[$file('evil.png','<?php echo 1;')],$trust),InvalidArgumentException::class,'non-image renamed to .png rejected');
denies(fn()=>$up->create($owner,'None','House','',6.9214,122.079,[],$trust),InvalidArgumentException::class,'upload without files rejected');
denies(fn()=>$up->create($owner,'Kind','Castle','',6.9214,122.079,[$file('a.png',$png)],$trust),InvalidArgumentException::class,'unknown building type rejected');
denies(fn()=>$up->create($owner,'Spoof','House','',6.9214,122.079,[$file('a.png',$png)],fn($p)=>false),InvalidArgumentException::class,'file not from a real HTTP upload rejected');
check((int)$db->query('SELECT count(*) FROM projects')->fetchColumn()===1,'failed uploads store nothing');
// Location is required; the Project NOAH site assessment is stored with the upload.
denies(fn()=>$up->create($owner,'No place','House','',NAN,NAN,[$file('a.png',$png)],$trust),InvalidArgumentException::class,'upload without a lot location rejected');
denies(fn()=>$up->create($owner,'Null island','House','',0.0,0.0,[$file('a.png',$png)],$trust),InvalidArgumentException::class,'0,0 is treated as no location');
$row=$db->query('SELECT lat,lng,site_json FROM projects WHERE id='.$id)->fetch(PDO::FETCH_ASSOC);$site=json_decode($row['site_json'],true);
check(abs($row['lat']-6.9214)<1e-6 && is_array($site) && isset($site['layers']['flood-100'],$site['floor'],$site['advice']),'lot location and NOAH assessment stored with the upload');
require_once dirname(__DIR__).'/app/Hazards.php';
if(is_file(dirname(__DIR__).'/hazard-data/flood-100/index.json')){
    check($site['covered']===true && is_int($site['readiness']) && $site['readiness']>=0 && $site['readiness']<=100,'Zamboanga lot is inside NOAH coverage and gets a readiness score');
    $far=siteAssessment(14.5995,120.9842);
    check($far['covered']===false && $far['readiness']===null && $far['floor']['min_m']===null,'a lot outside the installed NOAH data gets no score, only advice');
}
$noData=siteAssessment(6.9214,122.079,sys_get_temp_dir().'/no-hazard-data-here');
check($noData['covered']===false && str_contains($noData['floor']['foundation'],'0.3 m'),'missing hazard data falls back to safe advice, never "low hazard"');
check(hazardLayerRisk(['status'=>'matched','level'=>3,'rings'=>[['radius_m'=>100,'share'=>['none'=>0,'low'=>0,'medium'=>0,'high'=>100]]]])['risk']===100 && hazardLayerRisk(['status'=>'outside_area','level'=>null,'rings'=>null])===null,'layer risk follows the studio formula; outside data is unknown');
// Access: owner, any admin, and the assigned sub-admin only.
denies(fn()=>$up->files($other,$id),AccessDenied::class,'another user cannot see the files');
denies(fn()=>$up->files($sub,$id),AccessDenied::class,'unassigned sub-admin cannot see the files');
check(count($up->files($admin,$id))===3,'admin can see the files');
$db->prepare('UPDATE projects SET assigned_to=? WHERE id=?')->execute([$sub,$id]);
check(count($up->files($sub,$id))===3,'assigned sub-admin can see the files');
// Two-way thread.
$up->comment($owner,$id,'Can the stairs move to the left?');
$up->comment($sub,$id,'Yes, I will show an option.');
$thread=$up->comments($owner,$id);
check(count($thread)===2 && $thread[0]['author_role']==='user' && $thread[1]['author_role']==='sub_admin','owner and architect share one thread in order');
denies(fn()=>$up->comment($other,$id,'Hello'),AccessDenied::class,'outsider cannot comment');
denies(fn()=>$up->comment($owner,$id,'   '),InvalidArgumentException::class,'empty comment rejected');
denies(fn()=>$up->file($owner,$id,'../../config'),AccessDenied::class,'path tricks in file id rejected');
// Overall report: admin only, counts add up, 12 months, rows only when exporting.
$rep=$s->report($admin);
check($rep['projects']===1 && $rep['uploads']===1 && $rep['files']===3 && $rep['comments']===2,'report totals match the data');
check(count($rep['months'])===12 && array_sum($rep['months'])===1 && array_key_last($rep['months'])===gmdate('Y-m'),'report covers the last 12 months ending this month');
check(($rep['status']['unassigned']??0)===1 && !isset($rep['rows']),'status breakdown present; no per-project rows unless exporting');
check(count($s->report($admin,true)['rows'])===1,'export includes one row per project');
denies(fn()=>$s->report($sub),AccessDenied::class,'sub-admin cannot open the overall report');
denies(fn()=>$s->report($owner),AccessDenied::class,'owner cannot open the overall report');
// Delete removes rows (cascade) and files on disk.
$public=$project['public_id'];$db->prepare('DELETE FROM projects WHERE id=?')->execute([$id]);$up->purge($public);
check((int)$db->query('SELECT count(*) FROM project_files')->fetchColumn()===0 && (int)$db->query('SELECT count(*) FROM project_comments')->fetchColumn()===0 && !is_dir($root.'/'.$public),'deleting an upload removes its files and comments');

// Watermarked copies: kept apart from the originals, served to reviewers, removable on their own.
check(in_array('mark_status',array_column($db->query('PRAGMA table_info(project_files)')->fetchAll(PDO::FETCH_ASSOC),'name'),true),'migration adds project_files.mark_status');
$markRoot=$root.'-watermarked';
$img=function(string $type):string{$i=imagecreatetruecolor(400,300);imagefill($i,0,0,imagecolorallocate($i,250,250,245));imageline($i,20,20,380,280,imagecolorallocate($i,10,10,10));ob_start();$type==='png'?imagepng($i):imagejpeg($i,null,90);return ob_get_clean();};
$planPng=$img('png');$planJpg=$img('jpg');$pdf="%PDF-1.4\n%%EOF";
// Passes the type check but GD cannot decode it: a PNG header with no image data.
$chunk=fn(string $t,string $d):string=>pack('N',strlen($d)).$t.$d.pack('N',crc32($t.$d));
$broken="\x89PNG\r\n\x1a\n".$chunk('IHDR',pack('NNCCCCC',300,200,8,2,0,0,0)).$chunk('IDAT',gzcompress('')).$chunk('IEND','');
$wid=$up->create($owner,'Watermark test','House','',6.9214,122.079,[$file('plan.png',$planPng),$file('plan.jpg',$planJpg),$file('specs.pdf',$pdf),$file('broken.png',$broken)],$trust);
$wp=$s->project($owner,$wid)['public_id'];
$fs=array_column($up->files($owner,$wid),null,'original_name');
$orig=fn(string $n):string=>$root.'/'.$wp.'/'.$fs[$n]['public_id'].'.'.Uploads::EXT[$fs[$n]['mime']];
$copy=fn(string $n):string=>$markRoot.'/'.$wp.'/'.$fs[$n]['public_id'].'.'.Uploads::EXT[$fs[$n]['mime']];
check($fs['plan.png']['mark_status']==='ready' && $fs['plan.jpg']['mark_status']==='ready' && $fs['specs.pdf']['mark_status']==='none','upload makes watermarked copies of PNG and JPEG; PDFs are marked as having none');
check(is_file($copy('plan.png')) && is_file($copy('plan.jpg')) && !is_file($copy('specs.pdf')),'copies are stored in the separate watermarked folder');
check(file_get_contents($orig('plan.png'))===$planPng && file_get_contents($orig('plan.jpg'))===$planJpg,'originals are byte-for-byte unchanged');
check($fs['broken.png']['mark_status']==='failed' && file_get_contents($orig('broken.png'))===$broken,'a failed watermark keeps the upload and its original, and is recorded as failed');
[,$p,$m]=$up->file($owner,$wid,$fs['plan.png']['public_id']);
check($p===$orig('plan.png') && $m===false,'the owner is served the original');
[,$p,$m]=$up->file($admin,$wid,$fs['plan.png']['public_id']);
check($p===$copy('plan.png') && $m===true && file_get_contents($p)!==$planPng && getimagesize($p)[0]===400,'an admin is served the watermarked copy, same size as the original');
$db->prepare('UPDATE projects SET assigned_to=? WHERE id=?')->execute([$sub,$wid]);
[,$p]=$up->file($sub,$wid,$fs['plan.jpg']['public_id']);
check($p===$copy('plan.jpg'),'the assigned reviewer is served the watermarked copy');
[,$p,$m]=$up->file($sub,$wid,$fs['specs.pdf']['public_id']);
check($p===$orig('specs.pdf') && $m===false,'PDFs are served as stored');
denies(fn()=>$up->file($sub,$wid,$fs['broken.png']['public_id']),AccessDenied::class,'when no watermarked copy can be made, a reviewer never gets the original instead');
$db->prepare('UPDATE projects SET assigned_to=NULL WHERE id=?')->execute([$wid]);
// Removing only the watermarked copy.
denies(fn()=>$up->removeMark($owner,$wid,$fs['plan.png']['public_id']),AccessDenied::class,'an owner cannot remove a watermarked copy');
denies(fn()=>$up->removeMark($other,$wid,$fs['plan.png']['public_id']),AccessDenied::class,'an outsider cannot remove a watermarked copy');
denies(fn()=>$up->removeMark($admin,$wid,$fs['specs.pdf']['public_id']),DomainException::class,'a PDF has no watermarked copy to remove');
$up->removeMark($admin,$wid,$fs['plan.png']['public_id']);
$st=fn(string $n)=>$db->query("SELECT mark_status FROM project_files WHERE public_id='".$fs[$n]['public_id']."'")->fetchColumn();
check(!is_file($copy('plan.png')) && file_get_contents($orig('plan.png'))===$planPng && $st('plan.png')===null,'removing the watermarked copy keeps the original and clears its status');
check(is_file($copy('plan.jpg')),'other files keep their copies');
$up->file($admin,$wid,$fs['plan.png']['public_id']);
check(is_file($copy('plan.png')) && $st('plan.png')==='ready','a removed copy is remade the next time a reviewer opens the file');
// Older uploads (no status yet, no copy) get their copy on first use.
@unlink($copy('plan.jpg'));$db->prepare('UPDATE project_files SET mark_status=NULL WHERE public_id=?')->execute([$fs['plan.jpg']['public_id']]);
$up->file($admin,$wid,$fs['plan.jpg']['public_id']);
check(is_file($copy('plan.jpg')) && $st('plan.jpg')==='ready','an older upload without a copy gets one on first use');
// A missing original is never served, even if its copy exists.
$keep=file_get_contents($orig('plan.jpg'));unlink($orig('plan.jpg'));
denies(fn()=>$up->file($admin,$wid,$fs['plan.jpg']['public_id']),AccessDenied::class,'a file whose original is missing is unavailable');
file_put_contents($orig('plan.jpg'),$keep);
// Removing a whole file: owner only, while the upload can still be changed, original and copy together.
denies(fn()=>$up->removeFile($admin,$wid,$fs['broken.png']['public_id']),AccessDenied::class,'only the owner removes files');
$other2=$up->create($other,'Neighbour','House','',6.92,122.08,[$file('n.png',$planPng)],$trust);
$n=$up->files($other,$other2)[0];$np=$s->project($other,$other2)['public_id'];
denies(fn()=>$up->removeFile($owner,$other2,$n['public_id']),AccessDenied::class,"an owner cannot remove another owner's file");
denies(fn()=>$up->removeFile($owner,$wid,$n['public_id']),AccessDenied::class,'a file id from another upload is rejected');
$up->removeFile($owner,$wid,$fs['plan.png']['public_id']);
check(!is_file($orig('plan.png')) && !is_file($copy('plan.png')) && count($up->files($owner,$wid))===3,'removing a file deletes its original, its copy and its record');
check(is_file($orig('plan.jpg')) && is_file($copy('plan.jpg')) && is_file($root.'/'.$np.'/'.$n['public_id'].'.png') && is_file($markRoot.'/'.$np.'/'.$n['public_id'].'.png'),'other files and other uploads are untouched');
denies(fn()=>$up->removeFile($other,$other2,$n['public_id']),DomainException::class,'the last file cannot be removed; the upload is deleted instead');
// A file that cannot be deleted (read-only: Windows refuses) leaves the record in place.
if(PHP_OS_FAMILY==='Windows'){
    chmod($orig('plan.jpg'),0444);
    denies(fn()=>$up->removeFile($owner,$wid,$fs['plan.jpg']['public_id']),RuntimeException::class,'a failed delete is reported');
    chmod($orig('plan.jpg'),0600);
    check(count($up->files($owner,$wid))===3 && is_file($orig('plan.jpg')),'after a failed delete the record and the original remain');
    $up->file($admin,$wid,$fs['plan.jpg']['public_id']);
    check(is_file($copy('plan.jpg')),'the copy deleted before the failure is remade on use');
}
$db->prepare("UPDATE projects SET status='in_review',assigned_to=? WHERE id=?")->execute([$sub,$wid]);
denies(fn()=>$up->removeFile($owner,$wid,$fs['specs.pdf']['public_id']),DomainException::class,'files cannot be removed once review has started');
// Deleting the whole upload clears both folders.
$db->prepare('DELETE FROM projects WHERE id=?')->execute([$wid]);$up->purge($wp);
check(!is_dir($root.'/'.$wp) && !is_dir($markRoot.'/'.$wp),'deleting an upload removes its originals and watermarked copies');
check(is_file($root.'/'.$np.'/'.$n['public_id'].'.png'),"another owner's upload survives");
$db->prepare('DELETE FROM projects WHERE id=?')->execute([$other2]);$up->purge($np);
@rmdir($markRoot);
@rmdir($root);
echo "$checks upload checks passed\n";
