<?php
declare(strict_types=1);
// Removes one uploaded blueprint (owner) or only its watermarked copy (admin). Permissions are checked in Uploads.
require dirname(__DIR__).'/app/portal.php';
$user=requireUser();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Method not allowed.');}
csrfCheck();
$id=0;
try{
    $id=integerInput($_POST,'project');$file=textInput($_POST,'file');$action=textInput($_POST,'action');
    $auth->limit('file-action:user:'.(int)$user['id'],30,3600);
    if($action==='remove_file'){$uploads->removeFile((int)$user['id'],$id,$file);$_SESSION['portal_notice']='File removed.';}
    elseif($action==='remove_mark'){$uploads->removeMark((int)$user['id'],$id,$file);$_SESSION['portal_notice']='Watermarked copy removed. A new one is made the next time a reviewer opens the file.';}
    else throw new InvalidArgumentException('Unknown file action.');
}
catch(AccessDenied $e){http_response_code(403);exit('File unavailable.');}
catch(InvalidArgumentException|DomainException|RuntimeException $e){$_SESSION['portal_notice']=$e->getMessage();}
header('Location: project.php?id='.$id.'#files-title',true,303);exit;
