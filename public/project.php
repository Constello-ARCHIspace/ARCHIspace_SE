<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/portal.php';$user=requireUser();
$actor=(int)$user['id'];
try{
    $id=integerInput($_GET,'id');
    if($_SERVER['REQUEST_METHOD']==='POST'){
        csrfCheck();
        try{
            $auth->limit('comment:user:'.$actor,60,3600);
            $uploads->comment($actor,$id,textInput($_POST,'body'));
            $_SESSION['portal_notice']='Comment added.';
        }catch(InvalidArgumentException|DomainException $e){$_SESSION['portal_notice']=$e->getMessage();}
        header('Location: project.php?id='.$id.'#thread',true,303);exit;
    }
    $project=$service->project($actor,$id);$feedback=$service->feedback($actor,$id);
    $isUpload=Uploads::isUpload($project);
    $files=$isUpload?$uploads->files($actor,$id):[];
    $comments=$uploads->comments($actor,$id);
}
catch(AccessDenied $e){http_response_code(403);exit('Project unavailable.');}catch(InvalidArgumentException $e){http_response_code(400);exit('Invalid project.');}
$isOwner=(int)$project['owner_id']===$actor;
$isStaff=$user['role']==='admin'||($user['role']==='sub_admin'&&(int)$project['assigned_to']===$actor);
portalHeader($isUpload?'Blueprint upload':'Submitted project',$user);
echo '<div class="page-heading"><div><p class="eyebrow">'.($isUpload?'UPLOAD / BLUEPRINTS':'PROJECT / SUBMITTED SNAPSHOT').'</p><h1>'.esc($project['name']).'</h1><p>'.badge($project['status']).' · '.esc($project['kind']).' · Architect: '.esc($project['reviewer_name']??'Awaiting assignment').'</p></div>'
    .($isOwner?'<a class="button" href="profile.php#submissions">My uploads</a>':'<a class="button" href="'.esc(accountHome($user)).'?project='.(int)$project['id'].'">Back to workspace</a>').'</div><div class="stack">';
if($isUpload){
    if(trim((string)$project['owner_request'])!=='')echo '<section class="panel"><h2>'.($isOwner?'Your note':'Note from '.esc($project['owner_name'])).'</h2><p class="preserve">'.esc($project['owner_request']).'</p></section>';
    echo '<section class="panel" aria-labelledby="files-title"><div class="section-heading"><div><h2 id="files-title">Blueprint files</h2><p class="hint">'.count($files).' '.(count($files)===1?'file':'files').' · uploaded '.dateLabel($project['created_at']).'</p></div>'
        .($isStaff?'<a class="button primary" href="studio.php">Open the studio</a>':'').'</div><div class="file-grid">';
    foreach($files as $f){
        $url='project-file.php?project='.(int)$project['id'].'&amp;file='.esc($f['public_id']);
        $size=$f['size']>=1048576?number_format($f['size']/1048576,1).' MB':max(1,(int)round($f['size']/1024)).' KB';
        echo '<article class="file-card"><a class="file-preview" href="'.$url.'" target="_blank" rel="noopener">'
            .($f['mime']==='application/pdf'?'<span class="file-pdf" aria-hidden="true">PDF</span>':'<img src="'.$url.'" alt="" loading="lazy">')
            .'</a><div class="file-meta"><strong title="'.esc($f['original_name']).'">'.esc($f['original_name']).'</strong><span>'.strtoupper(Uploads::EXT[$f['mime']]).' · '.$size.'</span></div>'
            .'<a class="file-download" href="'.$url.'&amp;download=1" aria-label="Download '.esc($f['original_name']).'">Download</a></article>';
    }
    echo '</div>'.($isStaff?'<p class="hint">Download a file, then use Import blueprint in the studio to trace it.</p>':'').'</section>';
}else{
    planPreview($project);
}
if($isOwner){
    require_once dirname(__DIR__).'/app/Projects.php';
    if(ProjectSubmission::editableStatus($db,$project)){
        $pid=(int)$project['id'];$noun=$isUpload?'upload':'submission';
        echo '<section class="panel owner-actions"><h2>Change this '.$noun.'</h2><p class="hint">You can change the details or delete it until an architect starts reviewing.</p><div class="owner-buttons"><a class="button" href="project-action.php?action=edit&amp;project_id='.$pid.'">Edit details</a><a class="delete-link" href="project-action.php?action=withdraw&amp;project_id='.$pid.'">Delete '.$noun.'</a></div></section>';
    }
}
// One conversation: comments from the owner and architects, plus the architect's published feedback.
$thread=[];
foreach($comments as $c)$thread[]=['t'=>(int)$c['created_at'],'who'=>$c['author_name'],'role'=>$c['author_role'],'mine'=>(int)$c['author_id']===$actor,'body'=>$c['body'],'where'=>''];
foreach($feedback as $f)if($f['status']==='published')$thread[]=['t'=>(int)($f['published_at']?:$f['updated_at']),'who'=>$f['author_name'],'role'=>$f['author_role'],'mine'=>(int)$f['author_id']===$actor,'body'=>$f['body'],'where'=>(string)$f['location']];
usort($thread,fn($a,$b)=>$a['t']<=>$b['t']);
echo '<section class="panel" id="thread" aria-labelledby="thread-title"><h2 id="thread-title">Comments</h2><p class="hint">'.($isOwner?'Ask the architect a question or add details about your plans.':'Reply to the owner. Formal review notes still go in the review workspace.').'</p><ol class="thread">';
if(!$thread)echo '<li class="thread-empty">No comments yet.</li>';
foreach($thread as $m){
    $label=$m['mine']?'You':esc($m['who']).' · '.($m['role']==='user'?'Owner':'Architect');
    echo '<li class="thread-item'.($m['mine']?' mine':'').($m['role']!=='user'?' staff':'').'"><div class="thread-head"><span class="avatar" aria-hidden="true">'.esc(initials((string)$m['who'])).'</span><strong>'.$label.'</strong><time datetime="'.esc(gmdate('c',$m['t'])).'">'.esc(gmdate('M j, Y · H:i',$m['t'])).' UTC</time></div>'
        .($m['where']!==''?'<p class="thread-where">'.esc($m['where']).'</p>':'').'<p class="preserve">'.esc($m['body']).'</p></li>';
}
echo '</ol><form method="post" action="project.php?id='.(int)$project['id'].'" class="stack thread-form">';csrfField();
echo '<label>Add a comment<textarea name="body" rows="3" maxlength="2000" required placeholder="'.($isOwner?'e.g. The kitchen should face the garden.':'Write a reply to the owner.').'"></textarea></label><div class="form-actions"><button class="primary">Send comment</button></div></form></section>';
if($isStaff)echo '<a class="button" href="'.accountHome($user).'?project='.(int)$project['id'].'#composer">Open review workspace</a>';
echo '</div>';portalFooter();
