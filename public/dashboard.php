<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/portal.php';
$user=requireUser();
if($user['role']!=='user'){header('Location: '.accountHome($user));exit;}
$showReports = ($_GET['tab'] ?? '') === 'reports';

function dashIcon(string $name): string {
    $paths=[
        'plus'=>'<path d="M12 5v14M5 12h14"/>',
        'message'=>'<path d="M4 5h16v11H9l-5 4V5z"/>',
        'download'=>'<path d="M12 4v11M7 11l5 5 5-5M4 20h16"/>',
        'arrow'=>'<path d="M4 12h15m-6-6 6 6-6 6"/>',
        'info'=>'<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
    ];
    return '<svg class="dash-icon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($paths[$name]??'').'</svg>';
}

function dashStatus(string $status): string {
    $labels=['unassigned'=>'Awaiting reviewer','awaiting_owner'=>'Feedback received','completed'=>'Review completed'];
    $label=$labels[$status]??ucfirst(str_replace('_',' ',$status));
    return '<span class="badge '.($status==='unassigned'?'amber':'').'">'.esc($label).'</span>';
}

// The dashboard shows submitted snapshots. Working designs are available separately in the studio.
$rows=[];$total=0;$submissionsAvailable=true;
try{$list=$service->projects((int)$user['id'],'','',1,true);$rows=$list['rows'];$total=(int)$list['total'];}
catch(Throwable $e){$submissionsAvailable=false;}
$latest=$rows[0]??null;

// Reports tab: published feedback on the latest submission (owners never see drafts).
$feedback=[];$feedbackOk=true;
if($latest && $showReports){
    try{$feedback=array_slice($service->feedback((int)$user['id'],(int)$latest['id']),0,3);}
    catch(Throwable $e){$feedbackOk=false;}
}
$roleLabels=['admin'=>'Admin','sub_admin'=>'Sub-admin reviewer'];

$rooms=[];$roomCount=0;$area=0.0;$roomsJson='[]';$detailOk=false;
if($latest && !$showReports){
    try{
        $detail=$service->project((int)$user['id'],(int)$latest['id']);
        $data=json_decode((string)$detail['state_json'],true);
        $state=is_array($data)?($data['state']??[]):[];
        foreach(is_array($state['rooms']??null)?$state['rooms']:[] as $r){
            if(!is_array($r))continue;
            $rooms[]=['name'=>is_string($r['name']??null)?$r['name']:'Room','x'=>(float)($r['x']??0),'z'=>(float)($r['z']??0),'w'=>(float)($r['w']??0),'d'=>(float)($r['d']??0)];
        }
        $roomCount=count($rooms);
        $area=array_sum(array_map(fn($r)=>$r['w']*$r['d'],$rooms));
        $roomsJson=json_encode($rooms,JSON_THROW_ON_ERROR);
        $detailOk=true;
    }catch(Throwable $e){$detailOk=false;}
}

// Recent activity from the latest submissions and published reviewer feedback.
$events=[];
foreach(($showReports ? [] : array_slice($rows,0,5)) as $p){
    $events[]=['t'=>(int)$p['created_at'],'title'=>'Project submitted','text'=>(string)$p['name'].' · '.(string)$p['kind']];
    try{
        foreach($service->feedback((int)$user['id'],(int)$p['id']) as $f){
            if(($f['status']??'')!=='published')continue;
            $events[]=['t'=>(int)$f['updated_at'],'title'=>'Reviewer feedback received','text'=>(string)($f['author_name']??'Reviewer').': '.(string)($f['location']??'')];
        }
    }catch(Throwable $e){}
}
usort($events,fn($a,$b)=>$b['t']<=>$a['t']);
$events=array_slice($events,0,4);

?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= $showReports ? 'Reports and feedback' : 'Dashboard' ?> | Archispace</title><link rel="stylesheet" href="assets/fonts.css"><link rel="stylesheet" href="assets/theme.css"><link rel="stylesheet" href="assets/portal.css"><link rel="stylesheet" href="assets/dashboard.css"><script src="assets/portal.js" defer></script><script src="assets/tilt.js" defer></script><script src="assets/dashboard.js" defer></script></head>
<body class="dashboard">
<header class="portal-nav">
    <a class="brand" href="dashboard.php"><span class="brand-mark"><?= icon('imgArchispaceMark','admin') ?></span>archispace</a>
    <nav aria-label="Workspace">
        <a href="dashboard.php"<?= $showReports ? '' : ' aria-current="page"' ?>>Dashboard</a>
        <a href="profile.php#upload">Upload blueprints</a>
        <a href="profile.php#submissions">My uploads</a>
        <a href="dashboard.php?tab=reports"<?= $showReports ? ' aria-current="page"' : '' ?>>Reports and feedback</a>
        <a href="help.php">Help</a>
    </nav>
    <div class="nav-account">
        <?= accountLink($user) ?>
        <form action="logout.php" method="post"><?php csrfField(); ?><button><?= icon('imgLogOut','admin') ?>Logout</button></form>
    </div>
</header>
<main class="portal-main dash-main">
    <?php if(isset($_SESSION['portal_notice'])){echo '<div class="notice" role="status">'.esc((string)$_SESSION['portal_notice']).'</div>';unset($_SESSION['portal_notice']);} ?>

    <?php if(!$showReports): ?>
    <section class="dash-intro <?= $latest ? 'has-submission' : '' ?>" aria-labelledby="intro-heading">
        <div class="dash-intro-copy">
            <h1 id="intro-heading"><span class="h-light">Your plans,</span><em>reviewed.</em></h1>
            <p>Upload your blueprints, tell the architect what you need, and follow the conversation on each upload.</p>
            <div class="dash-actions">
                <a class="button primary" href="profile.php#upload"><?= dashIcon('plus') ?>Upload blueprints</a>
                <a class="dash-link" href="profile.php#submissions">My uploads <?= dashIcon('arrow') ?></a>
            </div>
        </div>
        <?php if(!$latest): ?>
        <figure class="dash-example">
            <img src="assets/coastal-retreat-plan.png" width="1072" height="592" alt="Ground-floor plan with a living room and kitchen above two bedrooms and a bathroom.">
            <figcaption><strong>Coastal Retreat</strong><span>Example floor plan</span></figcaption>
        </figure>
        <?php endif; ?>
    </section>

    <?php if($latest): ?>
    <section class="dash-review" aria-labelledby="latest-title">
        <div class="dash-section-head"><h2 id="latest-title">Latest upload</h2><a class="dash-link" href="profile.php#submissions">My uploads (<?= $total ?>) <?= dashIcon('arrow') ?></a></div>
        <div class="dash-review-grid">
            <article class="dash-project">
                <div class="dash-details">
                    <div class="dash-tags"><span><?= esc((string)$latest['kind']) ?></span><?= dashStatus((string)$latest['status']) ?></div>
                    <h3><?= esc((string)$latest['name']) ?></h3>
                    <p>Submitted <?= dateLabel($latest['created_at']) ?><br>Reviewer: <?= esc((string)($latest['reviewer_name'] ?: 'Awaiting assignment')) ?></p>
                    <a class="dash-link" href="project.php?id=<?= (int)$latest['id'] ?>">Open files and comments <?= dashIcon('arrow') ?></a>
                </div>
                <div class="dash-plan">
                    <?php if($detailOk && $roomCount): ?>
                    <canvas class="review-plan" width="640" height="300" data-rooms="<?= esc($roomsJson) ?>" role="img" aria-label="<?= esc(implode(', ',array_map(fn($r)=>$r['name'].' '.$r['w'].' by '.$r['d'].' metres',$rooms))) ?>"></canvas>
                    <p><?= $roomCount ?> <?= $roomCount===1?'room':'rooms' ?> · <?= number_format($area,1) ?> m²</p>
                    <?php else: ?><p>Blueprint files · open the upload to view them</p><?php endif; ?>
                </div>
            </article>
            <?php if($events): ?>
            <aside class="dash-activity"><h3>Recent activity</h3>
                <?php foreach($events as $e): ?>
                <div class="dash-event"><strong><?= esc($e['title']) ?></strong><span><?= esc($e['text']) ?></span><time class="when" datetime="<?= esc(gmdate('c',$e['t'])) ?>"><?= esc(gmdate('M j · H:i',$e['t'])) ?> UTC</time></div>
                <?php endforeach; ?>
            </aside>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php else: ?>
    <section class="dash-reports" aria-labelledby="review-title">
        <div class="dash-reports-head">
            <h1 id="review-title">Reports and feedback</h1>
            <p>Use the report to discuss your concept with a qualified professional.</p>
        </div>
        <div class="dash-reports-grid">
            <section aria-labelledby="actions-title">
                <div class="dash-section-head"><h2 id="actions-title" class="dash-eyebrow">What you can do</h2></div>
                <div class="dash-outcome-list">
                    <a href="profile.php#upload"><span class="dash-tile"><?= dashIcon('download') ?></span><div><h3>Upload more blueprints</h3><p>Send new or updated plans as PNG, JPG or PDF.</p></div><?= dashIcon('arrow') ?></a>
                    <a href="profile.php#submissions"><span class="dash-tile"><?= dashIcon('message') ?></span><div><h3>Comment on an upload</h3><p>Ask the architect a question or add details on any of your uploads.</p></div><?= dashIcon('arrow') ?></a>
                </div>
                <p class="dash-callout"><?= dashIcon('info') ?><span>Archispace produces concept plans and estimates. Use the report to discuss your concept with a qualified professional.</span></p>
            </section>
            <section aria-labelledby="feedback-title">
                <div class="dash-section-head">
                    <h2 id="feedback-title" class="dash-eyebrow">Latest feedback<?= $latest ? ' · '.esc((string)$latest['name']) : '' ?></h2>
                    <?php if($latest): ?><a class="dash-link" href="project.php?id=<?= (int)$latest['id'] ?>">Open upload <?= dashIcon('arrow') ?></a><?php endif; ?>
                </div>
                <?php if($feedback): ?>
                <div class="dash-feedback-list">
                    <?php foreach($feedback as $f): $when=(int)($f['published_at'] ?: $f['updated_at']); ?>
                    <article class="dash-feedback">
                        <div class="dash-feedback-head">
                            <span class="avatar" aria-hidden="true"><?= esc(initials((string)$f['author_name'])) ?></span>
                            <div><h3><?= esc((string)$f['author_name']) ?></h3><p><?= esc($roleLabels[$f['author_role']] ?? 'Reviewer') ?> · <time datetime="<?= esc(gmdate('c',$when)) ?>"><?= esc(gmdate('M j',$when)) ?></time></p></div>
                            <span class="badge">published</span>
                        </div>
                        <?php if((string)$f['location']!==''): ?><p class="dash-feedback-where"><?= esc((string)$f['location']) ?></p><?php endif; ?>
                        <p class="preserve"><?= esc((string)$f['body']) ?></p>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php elseif(!$feedbackOk): ?>
                <div class="dash-empty"><h3>Feedback couldn’t be loaded</h3><p><a href="dashboard.php?tab=reports">Try again</a> or open <a href="project.php?id=<?= (int)$latest['id'] ?>">the plan</a>.</p></div>
                <?php elseif($latest): ?>
                <div class="dash-empty"><h3>No feedback yet</h3><p><?= $latest['reviewer_name'] ? esc((string)$latest['reviewer_name']).' is reviewing this submission. Their comments will appear here.' : 'An admin will assign a reviewer. Their comments will appear here.' ?></p></div>
                <?php elseif($submissionsAvailable): ?>
                <div class="dash-empty"><h3>No uploads yet</h3><p>After you upload blueprints, the architect's feedback appears here and in <a href="profile.php#submissions">My uploads</a>.</p></div>
                <?php endif; ?>
            </section>
        </div>
    </section>
    <?php endif; ?>
    <?php if(!$submissionsAvailable): ?>
    <p class="notice" role="status">We couldn’t load your submissions. <a href="<?= $showReports ? 'dashboard.php?tab=reports' : 'dashboard.php' ?>">Try again</a>.</p>
    <?php endif; ?>
</main>
<?= siteFooter($user) ?>
</body></html>
