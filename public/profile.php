<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/portal.php';
require_once dirname(__DIR__).'/app/Projects.php';
$user=requireUser();
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    csrfCheck();
    try{
        $auth->updateProfile((int)$user['id'],textInput($_POST,'first_name'),textInput($_POST,'last_name'),Auth::phoneFrom(textInput($_POST,'phone_region'),textInput($_POST,'phone')),textInput($_POST,'birthdate'),textInput($_POST,'middle_name'));
        $_SESSION['portal_notice']='Profile updated.';header('Location: profile.php',true,303);exit;
    }catch(InvalidArgumentException|PDOException $e){
        http_response_code(422);$error=$e instanceof PDOException?'Your profile could not be saved. Please try again.':$e->getMessage();
    }
}
$q=$db->prepare('SELECT first_name,middle_name,last_name,email,phone,birthdate,created_at FROM users WHERE id=?');$q->execute([$user['id']]);$me=$q->fetch(PDO::FETCH_ASSOC);
// Re-show what the person typed when the save failed.
if($error)foreach(['first_name','middle_name','last_name','phone','birthdate'] as $k)if(is_string($_POST[$k]??null))$me[$k]=$_POST[$k];
[$phoneRegion,$phoneNumber]=Auth::phoneSplit($me['phone']);
if($error&&is_string($_POST['phone_region']??null))$phoneRegion=$_POST['phone_region'];
$owner=$user['role']==='user';
if($owner){try{$list=$service->projects((int)$user['id'],'','',integerInput($_GET,'page',1),true);}catch(InvalidArgumentException $e){http_response_code(400);exit('Invalid page.');}}
portalHeader('Profile',$user);
?>
<div class="page-heading"><div><p class="eyebrow">YOUR ACCOUNT / PROFILE</p><h1><?= esc($user['name']) ?></h1><p><?= esc($me['email']) ?> · <?= badge($user['role']) ?> · Member since <?= dateLabel($me['created_at']) ?></p></div><a class="button" href="<?= esc(accountHome($user)) ?>">Back to <?= $owner?'dashboard':'workspace' ?></a></div>
<div class="management-grid profile-grid">
<section class="panel" aria-labelledby="profile-title"><h2 id="profile-title">Personal information</h2><p class="hint">Your name appears to reviewers on submissions and feedback.</p>
<?php if($error): ?><div class="notice error" role="alert"><?= esc($error) ?></div><?php endif; ?>
<form method="post" action="profile.php" class="stack"><?php csrfField(); ?>
<div class="two-fields"><label>First name<input name="first_name" maxlength="80" autocomplete="given-name" value="<?= esc((string)$me['first_name']) ?>" required></label><label><span>Middle name <span class="hint">(optional)</span></span><input name="middle_name" maxlength="80" autocomplete="additional-name" value="<?= esc((string)$me['middle_name']) ?>"></label></div>
<label>Last name<input name="last_name" maxlength="80" autocomplete="family-name" value="<?= esc((string)$me['last_name']) ?>" required></label>
<div class="phone-field" role="group" aria-labelledby="phone-label"><span id="phone-label">Phone</span><div class="phone-row"><select name="phone_region" aria-label="Region" required><?php foreach (Auth::phoneRegions() as $iso => [$regionName, $dial]): ?><option value="<?= esc($iso) ?>"<?= $iso === $phoneRegion ? ' selected' : '' ?>><?= esc($regionName) ?> (+<?= esc($dial) ?>)</option><?php endforeach; ?></select><input name="phone" type="tel" maxlength="24" autocomplete="tel-national" aria-label="Phone number" value="<?= esc($phoneNumber) ?>" required></div></div>
<label>Date of birth<input name="birthdate" type="date" autocomplete="bday" value="<?= esc((string)$me['birthdate']) ?>" required></label>
<label>Email<input type="email" value="<?= esc($me['email']) ?>" disabled></label><p class="hint">Email is your sign-in and can't be changed here. To change your password, sign out and use Forgot password.</p>
<div class="form-actions"><button class="primary">Save changes</button></div></form></section>
<?php if($owner): ?>
<section class="panel" id="upload" aria-labelledby="upload-title"><h2 id="upload-title">Upload blueprints</h2><p class="hint">PNG, JPG or PDF · up to <?= Uploads::MAX_FILES ?> files, 20 MB each · 200 MB storage in total. An architect reviews each upload and replies in its comments.</p><form method="post" action="upload.php" enctype="multipart/form-data" class="stack"><?php csrfField(); ?>
<label>Upload name<input name="name" maxlength="100" required placeholder="e.g. Two-storey house, Lot 12"></label>
<label>Building type<select name="kind"><option>House</option><option>Commercial</option><option>Mixed use</option></select></label>
<fieldset class="lot-field" data-lot-picker><legend>Lot location <span class="hint">(required)</span></legend>
<p class="hint">Where will it be built? We check the lot against Project NOAH flood, landslide and storm-surge maps and suggest a safe floor height.</p>
<div class="lot-tools"><input type="search" class="lot-query" placeholder="Search address or landmark, e.g. Pasonanca, Zamboanga City" aria-label="Search the lot address"><button type="button" class="lot-search">Search</button><button type="button" class="lot-locate">Use my location</button></div>
<div class="lot-results"></div>
<div class="lot-map" role="application" aria-label="Map: drag to move, click to place the lot pin"><div class="lot-tiles"></div><span class="lot-pin" hidden aria-hidden="true"></span><div class="lot-zoom"><button type="button" class="lot-zoom-in" aria-label="Zoom in">+</button><button type="button" class="lot-zoom-out" aria-label="Zoom out">−</button></div><small class="lot-credit">© OpenStreetMap contributors</small></div>
<p class="lot-status hint" role="status" aria-live="polite">Click the map to place your lot.</p>
<div class="two-fields"><label>Latitude<input name="lat" inputmode="decimal" required pattern="-?[0-9]{1,2}(\.[0-9]+)?" placeholder="6.921400"></label><label>Longitude<input name="lng" inputmode="decimal" required pattern="-?[0-9]{1,3}(\.[0-9]+)?" placeholder="122.079000"></label></div>
</fieldset>
<label>Blueprint files<input type="file" name="files[]" accept=".png,.jpg,.jpeg,.pdf,image/png,image/jpeg,application/pdf" multiple required></label>
<label>Note for the architect <span class="hint">(optional)</span><textarea name="note" rows="4" maxlength="2000" placeholder="What should the architect look at? Lot size, rooms you need, budget…"></textarea></label>
<p class="hint">Uploads are shared with Admins and the architect assigned to them.</p>
<div class="form-actions"><button class="primary">Upload</button></div></form></section>
<?php endif; ?>
</div>
<?php if($owner): ?>
<section class="panel" id="submissions"><h2>My uploads</h2><p class="hint">Open an upload to see its files and talk with the architect.</p>
<?php if(!$list['rows'])emptyState('No uploads yet','Use Upload blueprints above to send your first plans to an architect.');foreach($list['rows'] as $project): ?>
<article class="submission-row">
    <div class="submission-title"><h3><a href="project.php?id=<?= (int)$project['id'] ?>"><?= esc($project['name']) ?></a></h3><?= badge($project['status']) ?></div>
    <p class="hint"><?= esc($project['kind']) ?> · <?= dateLabel($project['created_at']) ?></p>
    <?php $pid=(int)$project['id'];$pname=esc($project['name']); ?>
    <div class="submission-actions">
        <a class="button" href="project.php?id=<?= $pid ?>" aria-label="Open <?= $pname ?>"><svg class="action-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>Open files &amp; comments</a>
        <?php if(ProjectSubmission::editableStatus($db,$project)): ?>
        <a class="button" href="project-action.php?action=edit&amp;project_id=<?= $pid ?>" aria-label="Edit details of <?= $pname ?>"><svg class="action-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16v4z"/><path d="M14 6l4 4"/></svg>Edit details</a>
        <a class="button danger" href="project-action.php?action=withdraw&amp;project_id=<?= $pid ?>" aria-label="Delete <?= $pname ?>"><svg class="action-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>Delete</a>
        <?php else: ?>
        <span class="hint action-note">Locked while an architect reviews it.</span>
        <?php endif; ?>
    </div>
</article>
<?php endforeach; ?><div class="pagination"><span><?= $list['total'] ?> uploads · Page <?= $list['page'] ?></span><?php if($list['page']>1): ?><a href="?page=<?= $list['page']-1 ?>#submissions">Previous</a><?php endif;if($list['total']>$list['page']*20): ?><a href="?page=<?= $list['page']+1 ?>#submissions">Next</a><?php endif; ?></div></section>
<?php endif; ?>
<script src="assets/lotpicker.js" defer></script>
<?php portalFooter(); ?>
