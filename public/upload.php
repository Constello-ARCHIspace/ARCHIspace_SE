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
    $id=$uploads->create((int)$user['id'],textInput($_POST,'name'),textInput($_POST,'kind','House'),textInput($_POST,'note'),Uploads::normalise($_FILES['files']??null));
    $_SESSION['portal_notice']='Upload received. An architect will review it; you can add comments any time.';
    header('Location: project.php?id='.$id,true,303);exit;
}catch(InvalidArgumentException|DomainException $e){
    $_SESSION['portal_notice']=$e->getMessage();
    header('Location: profile.php#upload',true,303);exit;
}
