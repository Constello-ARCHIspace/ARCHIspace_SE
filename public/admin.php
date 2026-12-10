<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/portal.php';
$user=requireStaff(true);
$pages=[
    'overview'=>['Overview','Project overview','Manage users and roles, assign reviewers, and keep architectural feedback moving.'],
    'reports'=>['Reports','Overall project report','Every project at a glance: status, building types, monthly volume, response times and reviewer workload.'],
    'queue'=>['Review queue','Review queue','Open a submitted project and write architectural feedback.'],
    'reviewers'=>['Reviewers','Reviewer assignment','Choose who reviews each submitted project.'],
    'users'=>['Users & roles','Users & roles','Manage account roles and access.'],
    'audit'=>['Audit log','Audit log','Follow security and account activity.'],
];
try{
    // Links that name a project but no view open the review queue.
    $view=textInput($_GET,'view',isset($_GET['project'])?'queue':'overview');if(!isset($pages[$view]))throw new InvalidArgumentException('Unknown page.');
    $month=integerInput($_GET,'month');$year=integerInput($_GET,'year');
    $search=textInput($_GET,'q');$status=textInput($_GET,'status');$list=$service->projects((int)$user['id'],$search,$status,integerInput($_GET,'page',1),false,$month,$year);
    $userSearch=textInput($_GET,'users');$users=$service->users((int)$user['id'],$userSearch,integerInput($_GET,'user_page',1));
    $selected=in_array($view,['queue','reviewers'],true)?integerInput($_GET,'project',(int)($list['rows'][0]['id']??0)):0;$project=$selected?$service->project((int)$user['id'],$selected,true):null;
    $feedback=$project?$service->feedback((int)$user['id'],$selected):[];$stats=$service->stats((int)$user['id']);$reviewers=$service->reviewers((int)$user['id']);
}catch(AccessDenied $e){http_response_code(403);exit('Project unavailable.');}catch(InvalidArgumentException $e){http_response_code(400);exit('Invalid filter.');}
if($view==='reports'){
    $report=$service->report((int)$user['id'],($_GET['export']??'')==='csv');
    if(isset($report['rows'])){
        header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="archispace-projects-'.gmdate('Y-m-d').'.csv"');
        $out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");
        // Spreadsheet formula injection: a cell starting with = + - @ (or tab/CR) is prefixed so it stays text.
        $cell=fn($v)=>is_string($v)&&$v!==''&&strpbrk($v[0],"=+-@\t\r")!==false?"'".$v:$v;
        $date=fn($t)=>$t?gmdate('Y-m-d H:i',(int)$t):'';
        fputcsv($out,['ID','Project','Owner','Owner email','Building type','Type','Status','Reviewer','Files','Comments','Published feedback','Submitted (UTC)','Assigned (UTC)','First feedback (UTC)'],',','"','');
        foreach($report['rows'] as $row)fputcsv($out,array_map($cell,[(int)$row['id'],$row['name'],$row['owner'],$row['owner_email'],$row['kind'],$row['type'],$row['status'],$row['reviewer']??'',(int)$row['files'],(int)$row['comments'],(int)$row['feedback'],$date($row['created_at']),$date($row['assigned_at']),$date($row['first_feedback'])]),',','"','');
        exit;
    }
}
// Same line icons as the uploaded admin console; inline SVG because the CSP allows only same-origin files.
function adminIcon(string $name): string {
    $paths=[
        'help'=>'<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6v.6"/><path d="M12 17h.01"/>',
        'grid'=>'<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'inbox'=>'<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1Z"/>',
        'users'=>'<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/>',
        'folder'=>'<path d="M4 20h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.7-.9l-.8-1.2A2 2 0 0 0 7.9 3H4a2 2 0 0 0-2 2v13c0 1.1.9 2 2 2Z"/>',
        'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'check'=>'<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        'reviewer'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 12 0v1"/><path d="m16 11 2 2 4-4"/>',
        'history'=>'<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/>',
        'logout'=>'<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        'chart'=>'<path d="M3 3v18h18"/><path d="M7 16v-5M12 16V8M17 16v-8"/>',
        'plus'=>'<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M16 11h6"/>',
    ];
    return '<svg class="a-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($paths[$name]??'').'</svg>';
}
[$crumb,$heading,$intro]=$pages[$view];
$filters=['view'=>$view,'q'=>$search,'status'=>$status,'month'=>$month,'year'=>$year];
// Link to a console page that keeps the current filters; empty values are left out.
$link=fn(array $changes): string=>esc('admin.php?'.http_build_query(array_filter(array_merge($filters,$changes))));
$nav=fn(string $name): string=>'href="admin.php'.($name==='overview'?'':'?view='.$name).'"'.($view===$name?' aria-current="page"':'');
$initials=mb_strtoupper(mb_substr((string)$user['name'],0,2));
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= esc($crumb) ?> · Admin dashboard | Archispace</title><link rel="stylesheet" href="assets/fonts.css"><link rel="stylesheet" href="assets/theme.css"><link rel="stylesheet" href="assets/portal.css"><link rel="stylesheet" href="assets/admin.css"><script src="assets/portal.js" defer></script><script src="assets/tilt.js" defer></script></head>
<body class="admin-console">
<div class="admin-app">
<aside class="admin-side" aria-label="Admin navigation">
    <a class="admin-brand" href="admin.php"><span class="brand-mark"><?= icon('imgArchispaceMark') ?></span><span><b>archispace</b><small>ADMIN CONSOLE</small></span></a>
    <nav class="admin-nav" aria-label="Workspace">
        <p class="admin-nav-label">Workspace</p>
        <a <?= $nav('overview') ?>><?= adminIcon('grid') ?>Overview</a>
        <a <?= $nav('reports') ?>><?= adminIcon('chart') ?>Reports</a>
        <a <?= $nav('queue') ?>><?= adminIcon('inbox') ?>Review queue<?php if((int)$stats['unassigned']): ?><span class="admin-count" title="Projects that need a reviewer"><?= (int)$stats['unassigned'] ?></span><?php endif; ?></a>
        <a <?= $nav('reviewers') ?>><?= adminIcon('reviewer') ?>Reviewers</a>
        <a href="studio.php"><?= adminIcon('folder') ?>Studio</a>
        <p class="admin-nav-label">Management</p>
        <a <?= $nav('users') ?>><?= adminIcon('users') ?>Users &amp; roles</a>
        <a <?= $nav('audit') ?>><?= adminIcon('history') ?>Audit log</a>
        <a href="help.php"><?= adminIcon('help') ?>Help</a>
    </nav>
    <div class="admin-side-foot">
        <span class="avatar" title="<?= esc((string)$user['name']) ?>"><?= esc($initials) ?></span>
        <span class="admin-who"><b><?= esc((string)$user['name']) ?></b><small>ADMIN</small></span>
        <form action="logout.php" method="post"><?php csrfField(); ?><button aria-label="Log out" title="Log out"><?= adminIcon('logout') ?></button></form>
    </div>
</aside>
<div class="admin-main">
<main class="portal-main admin-content">
<?php if(isset($_SESSION['portal_notice'])){echo '<div class="notice" role="status">'.esc((string)$_SESSION['portal_notice']).'</div>';unset($_SESSION['portal_notice']);} ?>
<?php if($view==='overview'): $pipeTotal=max(1,(int)$stats['total']); ?>
<section class="admin-intro" aria-labelledby="admin-intro-title">
    <div class="admin-intro-copy">
        <p class="crumb">Administration / Overview</p>
        <h1 id="admin-intro-title"><span class="h-light">Project</span><em>overview.</em></h1>
        <p><?= esc($intro) ?></p>
        <div class="admin-intro-actions">
            <a class="button primary" href="admin.php?view=queue"><?= adminIcon('inbox') ?>Open review queue</a>
            <button type="button" class="intro-secondary" data-open="inviteDialog"><?= adminIcon('plus') ?>Invite user</button>
        </div>
    </div>
    <figure class="admin-pipeline" aria-label="Review pipeline">
        <?php foreach([['Submitted',(int)$stats['total'],'all'],['Needs a reviewer',(int)$stats['unassigned'],'waiting'],['Assigned',(int)$stats['assigned'],'assigned']] as [$stageName,$stageCount,$stageKind]): ?>
        <div class="stage stage-<?= $stageKind ?>"><span><?= esc($stageName) ?></span><strong><?= $stageCount ?></strong><progress class="stage-bar" max="<?= $pipeTotal ?>" value="<?= $stageCount ?>" aria-label="<?= esc($stageName) ?>: <?= $stageCount ?> of <?= (int)$stats['total'] ?>"></progress></div>
        <?php endforeach; ?>
        <figcaption><strong>Review pipeline</strong><span>Live from submitted projects</span></figcaption>
    </figure>
</section>
<?php else: ?>
<div class="page-heading">
    <div><p class="crumb">Administration / <?= esc($crumb) ?></p><h1><?= esc($heading) ?></h1><p><?= esc($intro) ?></p></div>
    <div class="admin-heading-actions">
        <?php if($view==='overview'): ?><a class="button primary" href="admin.php?view=queue"><?= adminIcon('inbox') ?>Open review queue</a><?php endif; ?>
        <?php if($view==='reports'): ?><a class="button primary" href="admin.php?view=reports&amp;export=csv"><?= adminIcon('inbox') ?>Download CSV</a><button type="button" data-print>Print report</button><?php endif; ?>
        <?php if(in_array($view,['overview','users'],true)): ?><button type="button" class="primary" data-open="inviteDialog"><?= adminIcon('plus') ?>Invite user</button><?php endif; ?>
    </div>
</div>
<?php endif; ?>
<?php if($view==='overview'): ?><section class="metrics" aria-label="Overview">
<div class="panel metric"><div class="metric-top"><p>All projects</p><span class="metric-icon"><?= adminIcon('folder') ?></span></div><strong><?= (int)$stats['total'] ?></strong><small>Submitted project snapshots</small></div>
<div class="panel metric"><div class="metric-top"><p>Active users</p><span class="metric-icon"><?= adminIcon('users') ?></span></div><strong><?= (int)$stats['active_users'] ?></strong><small>Verified accounts with access</small></div>
<div class="panel metric"><div class="metric-top"><p>Needs a reviewer</p><span class="metric-icon"><?= adminIcon('clock') ?></span></div><strong><?= (int)$stats['unassigned'] ?></strong><?php $newUnassigned=(int)$stats['unassigned_new'];$oldUnassigned=(int)$stats['unassigned']-$newUnassigned; ?><small><?= (int)$stats['unassigned'] ? '<b class="metric-new">'.$newUnassigned.' new</b> this week · <b>'.$oldUnassigned.' older</b> than 7 days' : 'Nothing waiting' ?></small></div>
<div class="panel metric"><div class="metric-top"><p>Assigned reviews</p><span class="metric-icon"><?= adminIcon('check') ?></span></div><strong><?= (int)$stats['assigned'] ?></strong><small>Assigned to Admin or Sub-admin reviewers</small></div>
</section>
<?php endif; ?>
<?php if($view==='reports'):
    $r=$report;$fmtHours=fn(?float $h): string=>$h===null?'—':($h<48?number_format($h,$h<10?1:0).' h':number_format($h/24,1).' days');
    $statusLabels=['unassigned'=>'Awaiting reviewer','needs_feedback'=>'Needs feedback','in_review'=>'In review','awaiting_owner'=>'Feedback sent','completed'=>'Completed'];
    $bars=function(array $data) {$max=max(1,...array_values($data)?:[1]);$out='<div class="report-bars">';foreach($data as $label=>$n)$out.='<div class="report-bar"><span>'.esc((string)$label).'</span><svg viewBox="0 0 100 10" preserveAspectRatio="none" aria-hidden="true"><rect width="100" height="10" rx="3" class="track"/>'.($n?'<rect width="'.round($n/$max*100,1).'" height="10" rx="3" class="fill"/>':'').'</svg><b>'.(int)$n.'</b></div>';return $out.'</div>';};
?>
<section class="metrics" aria-label="Report totals">
<div class="panel metric"><div class="metric-top"><p>All projects</p><span class="metric-icon"><?= adminIcon('folder') ?></span></div><strong><?= $r['projects'] ?></strong><small><?= $r['uploads'] ?> blueprint uploads · <?= $r['projects']-$r['uploads'] ?> design submissions</small></div>
<div class="panel metric"><div class="metric-top"><p>Completed reviews</p><span class="metric-icon"><?= adminIcon('check') ?></span></div><strong><?= $r['completed'] ?></strong><small><?= $r['projects']?round($r['completed']/$r['projects']*100):0 ?>% of all projects</small></div>
<div class="panel metric"><div class="metric-top"><p>Files stored</p><span class="metric-icon"><?= adminIcon('inbox') ?></span></div><strong><?= $r['files'] ?></strong><small><?= number_format($r['bytes']/1048576,1) ?> MB from <?= $r['owners'] ?> <?= $r['owners']===1?'owner':'owners' ?></small></div>
<div class="panel metric"><div class="metric-top"><p>Conversation</p><span class="metric-icon"><?= adminIcon('reviewer') ?></span></div><strong><?= $r['comments']+$r['feedback'] ?></strong><small><?= $r['comments'] ?> comments · <?= $r['feedback'] ?> published feedback</small></div>
</section>
<div class="report-grid">
<section class="panel" aria-labelledby="rep-status"><h2 id="rep-status">Projects by review status</h2><?php $st=[];foreach($statusLabels as $k=>$label)$st[$label]=(int)($r['status'][$k]??0);echo $bars($st); ?></section>
<section class="panel" aria-labelledby="rep-kind"><h2 id="rep-kind">Projects by building type</h2><?= $r['kinds']?$bars($r['kinds']):'<p class="hint">No projects yet.</p>' ?></section>
</div>
<section class="panel" aria-labelledby="rep-months"><div class="section-heading"><div><h2 id="rep-months">New projects per month</h2><p class="hint">Last 12 months · UTC</p></div></div>
<?php $mMax=max(1,...array_values($r['months']));$keys=array_keys($r['months']);$last=end($keys);$peak=array_search(max($r['months']),$r['months'],true); ?>
<svg class="report-months" viewBox="0 0 720 230" role="img" aria-label="New projects per month for the last 12 months; full numbers in the table below.">
<?php foreach($mMax%2?[0,1]:[0,.5,1] as $g): $y=190-$g*160; /* middle line only when it lands on a whole number */ ?><line x1="34" x2="716" y1="<?= $y ?>" y2="<?= $y ?>" class="grid"/><text x="28" y="<?= $y+4 ?>" class="axis" text-anchor="end"><?= round($mMax*$g) ?></text><?php endforeach; ?>
<?php $i=0;foreach($r['months'] as $m=>$n): $x=46+$i*56;$h=$n/$mMax*160;$lab=gmdate('M Y',strtotime($m.'-01 UTC')); ?>
<g class="mbar"><title><?= esc($lab) ?>: <?= $n ?> <?= $n===1?'project':'projects' ?></title><rect x="<?= $x-8 ?>" y="20" width="52" height="190" class="hit"/><?php if($n): ?><rect x="<?= $x ?>" y="<?= round(190-$h,1) ?>" width="36" height="<?= round($h,1) ?>" rx="4" class="fill"/><?php endif; ?>
<?php if($n&&($m===$peak||$m===$last)): ?><text x="<?= $x+18 ?>" y="<?= round(184-$h,1) ?>" class="val" text-anchor="middle"><?= $n ?></text><?php endif; ?><text x="<?= $x+18 ?>" y="210" class="axis" text-anchor="middle"><?= gmdate('M',strtotime($m.'-01 UTC')) ?></text></g>
<?php $i++;endforeach; ?></svg>
<details class="report-table"><summary>Show as table</summary><table><thead><tr><th>Month</th><th>New projects</th></tr></thead><tbody><?php foreach($r['months'] as $m=>$n): ?><tr><td><?= esc(gmdate('F Y',strtotime($m.'-01 UTC'))) ?></td><td><?= $n ?></td></tr><?php endforeach; ?></tbody></table></details>
</section>
<div class="report-grid">
<section class="panel" aria-labelledby="rep-time"><h2 id="rep-time">Response times</h2><p class="hint">Median across all projects, so one slow project does not skew it.</p><div class="report-times"><div><span>Submission → reviewer assigned</span><strong><?= $fmtHours($r['hours_to_assign']) ?></strong></div><div><span>Submission → first published feedback</span><strong><?= $fmtHours($r['hours_to_feedback']) ?></strong></div></div></section>
<section class="panel" aria-labelledby="rep-accounts"><h2 id="rep-accounts">Active accounts</h2><?= $bars(['Owners'=>(int)($r['roles']['user']??0),'Sub-admins'=>(int)($r['roles']['sub_admin']??0),'Admins'=>(int)($r['roles']['admin']??0)]) ?></section>
</div>
<section class="panel" aria-labelledby="rep-load"><h2 id="rep-load">Reviewer workload</h2>
<?php if(!$r['reviewers']): emptyState('No reviewers yet','Promote an account to Sub-admin in Users & roles.'); else: ?>
<div class="table-scroll"><table><thead><tr><th>Reviewer</th><th>Role</th><th>Assigned</th><th>Open</th><th>Completed</th><th>Published feedback</th></tr></thead><tbody>
<?php foreach($r['reviewers'] as $rv): ?><tr><td><strong><?= esc($rv['name']) ?></strong></td><td><?= badge($rv['role']) ?></td><td><?= (int)$rv['assigned'] ?></td><td><?= (int)$rv['open'] ?></td><td><?= (int)$rv['completed'] ?></td><td><?= (int)$rv['feedback'] ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section>
<p class="hint report-note">Generated <?= gmdate('M j, Y · H:i') ?> UTC. Download the CSV for one row per project.</p>
<?php endif; ?>
<?php if($view==='reviewers'): ?><section class="panel" id="assignment"><h2>Assigned reviewer management</h2><p class="hint">Assign or reassign the project you pick below to an active Admin or Sub admin.</p><?php if($project): ?><form method="post" action="admin-action.php" class="stack"><?php csrfField();hidden('action','assign');hidden('project_id',(int)$project['id']);hidden('version',(int)$project['version']); ?><label>Project<input value="<?= esc($project['name']) ?>" readonly></label><label>Reviewer<select name="reviewer_id"><option value="0">Unassigned</option><?php foreach($reviewers as $r): ?><option value="<?= (int)$r['id'] ?>" <?= (int)$project['assigned_to']===(int)$r['id']?'selected':'' ?>><?= esc($r['name'].' · '.str_replace('_',' ',$r['role'])) ?></option><?php endforeach; ?></select></label><label>Your current password<input type="password" name="password" autocomplete="current-password" required></label><p class="hint">Reassignment immediately removes the previous Sub-admin’s access to this project.</p><button class="primary">Assign project</button></form><?php else: emptyState('Select a project first','New submissions will appear in the project list below.'); endif; ?></section>
<?php endif; ?>
<?php if(in_array($view,['overview','queue','reviewers'],true)): ?>
<section class="panel date-filter"><h2>Project creation date</h2><p class="hint">Filter projects by the month and year they were created.</p>
<form method="get" action="admin.php"><?php foreach(['view','q','status'] as $key)if($filters[$key]!=='')hidden($key,$filters[$key]); ?>
<label class="date-month">Month<select name="month"><option value="0">All months</option><?php for($m=1;$m<=12;$m++): ?><option value="<?= $m ?>" <?= $month===$m?'selected':'' ?>><?= gmdate('F',gmmktime(0,0,0,$m,1,2000)) ?></option><?php endfor; ?></select></label>
<label class="date-year">Year<select name="year"><option value="0">All years</option><?php foreach(range((int)gmdate('Y'),(int)gmdate('Y',(int)($stats['first_created']??time()))) as $y): ?><option value="<?= $y ?>" <?= $year===$y?'selected':'' ?>><?= $y ?></option><?php endforeach; ?></select></label>
<button class="primary">Apply filters</button><a class="button" href="<?= $link(['month'=>0,'year'=>0]) ?>">Clear</a><span class="date-note">Created date · selected period · UTC</span></form>
<p class="date-result" role="status"><span><b><?= (int)$list['total'] ?></b> <?= ($search!==''||$status!==''?'matching ':'').($list['total']===1?'project':'projects').' created '.($month||$year?'in selected period':'to date') ?></span><span>Newest created first</span></p></section>
<section class="panel queue-panel" id="projects"><div class="section-heading queue-head"><div><h2><?= $view==='reviewers'?'Pick a project':'All-project review queue' ?></h2><p class="hint"><?= $search!=='' ? 'Results for “'.esc($search).'”' : 'Newest submissions first' ?></p></div><form method="get" action="admin.php" class="queue-filters"><?php hidden('view',$view);foreach(['q'=>$search,'month'=>$month,'year'=>$year] as $key=>$value)if($value)hidden($key,$value); ?><label class="status-filter"><span class="sr-only">Status</span><select name="status"><option value="">All statuses</option><?php foreach(['unassigned','needs_feedback','in_review','awaiting_owner','completed'] as $value): ?><option value="<?= $value ?>" <?= $status===$value?'selected':'' ?>><?= esc(ucwords(str_replace('_',' ',$value))) ?></option><?php endforeach; ?></select></label><button><?= icon('imgListFilter') ?>Apply</button><?php if($search!==''||$status!==''): ?><a class="button" href="<?= $link(['q'=>'','status'=>'']) ?>">Clear</a><?php endif; ?></form></div>
<?php if(!$list['rows']): emptyState('No projects in this queue',$stats['total']?'No projects match these filters.':'Owners can submit a saved design from the studio or upload an exported project on My submissions.'); else: ?>
<div class="table-scroll"><table><thead><tr><th>Project / owner</th><th>Review status</th><th>Assigned reviewer</th><th>Received</th><th>Action</th></tr></thead><tbody>
<?php foreach($list['rows'] as $p): ?><tr class="<?= $selected===(int)$p['id']?'selected':'' ?>"><td><strong><?= esc($p['name']) ?></strong><small><?= esc($p['owner_name'].' · '.$p['kind']) ?></small></td><td><?= badge($p['status']) ?></td><td><?= esc($p['reviewer_name']??'Unassigned') ?></td><td><?= dateLabel($p['created_at']) ?></td><td><a class="open-review" href="<?= $link(['view'=>$view==='reviewers'?'reviewers':'queue','project'=>$p['id'],'page'=>$list['page']]).($view==='reviewers'?'':'#review') ?>"><?= $view==='reviewers'?'Assign reviewer':'Open review' ?> <?= icon('imgExternalLink') ?></a></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
<div class="pagination"><span><?= $list['total'] ?> projects · Page <?= $list['page'] ?></span><?php if($list['page']>1): ?><a href="<?= $link(['page'=>$list['page']-1]) ?>">Previous</a><?php endif; ?><?php if($list['total']>$list['page']*20): ?><a href="<?= $link(['page'=>$list['page']+1]) ?>">Next</a><?php endif; ?></div></section>
<?php endif; ?>
<?php if($view==='users'): ?><section class="panel" id="users"><h2>Users &amp; role management</h2><p class="hint">Only an Admin can change account roles. Access changes revoke existing sessions.</p><form method="get" action="admin.php" class="search-row"><?php hidden('view','users'); ?><label>Find an account<input name="users" maxlength="100" value="<?= esc($userSearch) ?>" placeholder="Search name or email"></label><button>Search users</button></form>
<?php foreach($users['rows'] as $u): ?><div class="user-row"><div><strong><?= esc($u['name']) ?></strong><small><?= esc($u['email']) ?></small></div><?= badge($u['role']) ?><span class="hint"><?= !$u['verified_at']?'Unverified':esc(ucfirst($u['status'])) ?></span><details><summary>Edit</summary><form method="post" action="admin-action.php" class="access-form stack"><?php csrfField();hidden('action','user_access');hidden('user_id',(int)$u['id']);hidden('version',(int)$u['session_version']); ?><h3><?= esc($u['name']) ?></h3><label>Role<select name="role"><?php foreach(['user'=>'User','sub_admin'=>'Sub admin','admin'=>'Admin'] as $role=>$label): ?><option value="<?= $role ?>" <?= $u['role']===$role?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></label><label>Account status<select name="status"><option value="active" <?= $u['status']==='active'?'selected':'' ?>>Active</option><option value="suspended" <?= $u['status']==='suspended'?'selected':'' ?>>Suspended</option></select></label><label>Your current password<input type="password" name="password" autocomplete="current-password" required></label><p class="hint">Suspension or removal of staff access also unassigns their reviews. Your own Admin access is protected.</p><button class="primary">Save access changes</button></form></details></div><?php endforeach; ?>
<?php if(!$users['rows'])emptyState('No matching accounts','Try another name or email.'); ?>
<div class="pagination"><span><?= $users['total'] ?> accounts · Page <?= $users['page'] ?></span><?php if($users['page']>1): ?><a href="<?= $link(['users'=>$userSearch,'user_page'=>$users['page']-1]) ?>">Previous</a><?php endif; ?><?php if($users['total']>$users['page']*20): ?><a href="<?= $link(['users'=>$userSearch,'user_page'=>$users['page']+1]) ?>">Next</a><?php endif; ?></div><p class="panel-note">Public registration creates User accounts only. Sub admins cannot grant or change roles.</p></section>
<?php endif; ?>
<?php if($view==='queue'): ?><section id="review"><?php if($project): ?><div class="review-grid"><aside class="panel selected-project"><h2>Selected for review</h2><?= badge($project['name']) ?><p>Owner: <?= esc($project['owner_name']) ?><br>Type: <?= esc($project['kind']) ?><br>Received: <?= dateLabel($project['created_at']) ?></p><hr><h3>Owner’s request</h3><p class="preserve"><?= esc($project['owner_request']?:'No specific request.') ?></p><a class="button" href="project.php?id=<?= (int)$project['id'] ?>"><?= icon('imgExternalLink') ?>Open uploaded plans</a> <a class="button" href="admin.php?view=reviewers&amp;project=<?= (int)$project['id'] ?>"><?= adminIcon('reviewer') ?>Assign reviewer</a></aside><?php feedbackComposer($project,$user,$feedback); ?></div><?php feedbackHistory($feedback); else: ?><section class="panel"><?php emptyState('Ready for your first review','Select an owner’s submitted project to write architectural feedback.'); ?></section><?php endif; ?></section>
<?php endif; ?>
<?php if($view==='audit'): ?><section class="panel" id="activity"><h2>Security &amp; activity log</h2><p class="hint">Latest 100 events. Passwords, invitation tokens and feedback bodies are never recorded here.</p><div class="table-scroll"><table><thead><tr><th>When (UTC)</th><th>Actor</th><th>Event</th><th>Target</th></tr></thead><tbody><?php foreach($service->auditRows((int)$user['id']) as $event): ?><tr><td><?= esc(gmdate('Y-m-d H:i',(int)$event['created_at'])) ?></td><td><?= esc($event['actor_name']??'Server console') ?></td><td><?= esc(str_replace('_',' ',$event['action'])) ?></td><td><?= esc($event['target_type']).' #'.(int)$event['target_id'] ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php endif; ?>
<dialog id="inviteDialog"><div class="section-heading"><h2>Invite a user</h2><button type="button" data-close="inviteDialog" aria-label="Close invitation">×</button></div><p class="hint">Send a 48-hour invitation using your configured PHPMailer SMTP account. New users must register and verify their email. Invitations never grant staff privileges.</p><form method="post" action="admin-action.php" class="stack"><?php csrfField();hidden('action','invite'); ?><label>Email address<input type="email" name="email" maxlength="254" required></label><label>Your current password<input type="password" name="password" autocomplete="current-password" required></label><button class="primary"><?= icon('imgSend') ?>Send invitation</button></form></dialog>
</main>
<?= siteFooter() ?>
</div></div>
</body></html>
