<?php
declare(strict_types=1);
// Serves one uploaded blueprint file to the owner, any Admin, or the assigned Sub-admin.
require dirname(__DIR__).'/app/portal.php';
$user=requireUser();
try{[$file,$path,$marked]=$uploads->file((int)$user['id'],integerInput($_GET,'project'),textInput($_GET,'file'));}
catch(AccessDenied|InvalidArgumentException $e){http_response_code(404);exit('File unavailable.');}
$download=($_GET['download']??'')==='1';
$name=preg_replace('/[^A-Za-z0-9._ -]/','_',$file['original_name']);
if($marked)$name=preg_replace('/(\.[A-Za-z0-9]+)?$/','-watermarked$1',$name,1);
header('Content-Type: '.$file['mime']);
header('Content-Length: '.filesize($path));
header('Content-Disposition: '.($download?'attachment':'inline').'; filename="'.$name.'"');
// Images are sandboxed so they can never run as a page. PDFs skip it: a sandbox stops Chrome's built-in viewer.
if($file['mime']!=='application/pdf')header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
header('Cache-Control: private, no-store');
readfile($path);
