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
    require_once dirname(__DIR__).'/app/Projects.php';
    $canRemove=$isOwner&&count($files)>1&&ProjectSubmission::editableStatus($db,$project);
    $isAdmin=$user['role']==='admin'&&!$isOwner;
    // One small POST form per file action; the <details> wrapper is the confirmation step.
    $fileForm=function(array $f,string $action,string $label,string $confirm)use($project):string{
        ob_start();csrfField();hidden('project',(int)$project['id']);hidden('file',$f['public_id']);hidden('action',$action);
        return '<details class="file-remove"><summary>'.$label.'</summary><form method="post" action="project-file-action.php">'.ob_get_clean().'<p class="hint">'.$confirm.'</p><button class="danger">'.$label.'</button></form></details>';
    };
    foreach($files as $f){
        $url='project-file.php?project='.(int)$project['id'].'&amp;file='.esc($f['public_id']);
        $markable=$f['mime']!=='application/pdf';
        $markLabel=['ready'=>'Watermarked copy ready','failed'=>'Watermarked copy failed; retried when opened','none'=>'No watermarked copy (PDF)'][$f['mark_status']??'']??'Watermarked copy is made when first opened';
        $size=$f['size']>=1048576?number_format($f['size']/1048576,1).' MB':max(1,(int)round($f['size']/1024)).' KB';
        echo '<article class="file-card"><a class="file-preview" href="'.$url.'" target="_blank" rel="noopener">'
            .($f['mime']==='application/pdf'?'<span class="file-pdf" aria-hidden="true">PDF</span>':'<img src="'.$url.'" alt="" loading="lazy">')
            .'</a><div class="file-meta"><strong title="'.esc($f['original_name']).'">'.esc($f['original_name']).'</strong><span>'.strtoupper(Uploads::EXT[$f['mime']]).' · '.$size.'</span></div>'
            .'<a class="file-download" href="'.$url.'&amp;download=1" aria-label="Download '.esc($f['original_name']).'">Download</a>'
            .($isAdmin&&$markable?'<p class="file-mark">'.esc($markLabel).'</p>'.(($f['mark_status']??'')==='ready'?$fileForm($f,'remove_mark','Remove watermarked copy','Only the watermarked copy is deleted. The original stays, and a new copy is made the next time someone opens this file.'):''):'')
            .($canRemove?$fileForm($f,'remove_file','Remove file','This deletes '.esc($f['original_name']).' from the upload. It cannot be undone.'):'')
            .'</article>';
    }
    echo '</div>'.($isStaff&&!$isOwner?'<p class="hint">Images are shown and downloaded with an ARCHIspace watermark. Download a file, then use Import blueprint in the studio to trace it.</p>':'').'</section>';
    // Project NOAH site assessment made when the blueprint was uploaded.
    $site=json_decode((string)($project['site_json']??''),true);
    echo '<section class="panel" id="site" aria-labelledby="site-title"><div class="section-heading"><div><h2 id="site-title">Site hazard &amp; readiness</h2>';
    if(!is_array($site)){
        echo '<p class="hint">No lot location: this upload was sent before locations were required.</p></div></div></section>';
    }else{
        $word=['No mapped hazard','Low','Medium','High'];
        $osm='https://www.openstreetmap.org/?mlat='.rawurlencode((string)$site['lat']).'&amp;mlon='.rawurlencode((string)$site['lng']).'#map=17/'.rawurlencode((string)$site['lat']).'/'.rawurlencode((string)$site['lng']);
        echo '<p class="hint">Project NOAH screening of the lot at '.esc(number_format((float)$site['lat'],5).', '.number_format((float)$site['lng'],5)).' · checked '.dateLabel($site['assessed_at']??null).'</p></div><a class="button" href="'.$osm.'" target="_blank" rel="noopener noreferrer">View lot on map</a></div>';
        if(isset($site['error'])){echo '<p class="notice">'.esc($site['error']).' An architect can re-check the lot in the studio.</p>';}
        else{
            $floor=$site['floor'];
            echo '<div class="site-grid"><div class="site-score"><span>Site readiness · before design</span>';
            echo $site['readiness']===null?'<strong>—</strong><small>This lot is outside the installed Project NOAH data (currently the Zamboanga City area), so no score.</small>':'<strong>'.(int)$site['readiness'].'<small>/100</small></strong><small>'.esc($site['rating']).' site risk from flood, landslide and storm surge at and around the lot.</small>';
            echo '</div><div class="site-floor"><span>Suggested floor &amp; foundation</span><strong>'.($floor['min_m']===null?'Get the local flood level first':'Finished floor at least '.number_format((float)$floor['min_m'],1).' m above natural ground').'</strong><p>'.esc($floor['basis']).'</p><p>'.esc($floor['foundation']).'</p></div></div>';
            echo '<div class="table-scroll site-layers"><table><thead><tr><th>Project NOAH layer</th><th>At the lot</th><th>Within 100 m</th><th>Within 500 m</th></tr></thead><tbody>';
            foreach($site['layers'] as $l){
                $ring=function(int $r) use ($l){foreach((array)$l['rings'] as $g)if((int)$g['radius_m']===$r){$m=100-(int)$g['share']['none'];return $m?$m.'% mapped'.($g['share']['high']?' · '.(int)$g['share']['high'].'% high':''):'None mapped';}return '—';};
                $at=$l['known']?'<span class="lvl lvl-'.(int)$l['lot'].'">'.$word[(int)$l['lot']].'</span>':'<span class="hint">'.($l['status']==='outside_area'?'Outside data area':'No data').'</span>';
                echo '<tr><td>'.esc($l['label']).'</td><td>'.$at.'</td><td>'.($l['known']?esc($ring(100)):'—').'</td><td>'.($l['known']?esc($ring(500)):'—').'</td></tr>';
            }
            echo '</tbody></table></div><ul class="site-advice">';
            foreach($site['advice'] as $a)echo '<li>'.esc($a).'</li>';
            echo '</ul>';
        }
        echo '<p class="hint">Screening estimate from Project NOAH and contributors (ODbL 1.0). NOAH levels: low ≈ knee-deep, medium ≈ knee to neck, high = above the neck; fast water can raise a level. Not a substitute for a licensed engineer\'s flood and geotechnical assessment.</p></section>';
    }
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
