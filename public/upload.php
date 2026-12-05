<?php
declare(strict_types=1);
// Owners send blueprint files (PNG, JPG, PDF) with a note; each upload enters the review queue.
require dirname(__DIR__).'/app/portal.php';
$user=requireUser();
if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location: profile.php#upload',true,303);exit;}
csrfCheck();
try{
    $auth->limit('upload:user:'.$user['id'],30,3600);
    // A request bigger than post_max_size arrives with empty $_POST/$_FILES; say so instead of "choose a file".
    if(!$_POST&&!$_FILES&&(int)($_SERVER['CONTENT_LENGTH']??0)>0)throw new InvalidArgumentException('The files are too large to send together. Upload fewer or smaller files.');
    $coord=fn(string $k): float=>is_string($_POST[$k]??null)&&is_numeric($_POST[$k])?(float)$_POST[$k]:NAN;
    $id=$uploads->create((int)$user['id'],textInput($_POST,'name'),textInput($_POST,'kind','House'),textInput($_POST,'note'),$coord('lat'),$coord('lng'),Uploads::normalise($_FILES['files']??null));
    $_SESSION['portal_notice']='Upload received. Your site hazard check is below; an architect will review the plans and reply in the comments.';
    header('Location: project.php?id='.$id,true,303);exit;
}catch(InvalidArgumentException|DomainException $e){
    $_SESSION['portal_notice']=$e->getMessage();
    header('Location: profile.php#upload',true,303);exit;
}
