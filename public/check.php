<?php
declare(strict_types=1);
// Public blueprint check: anyone can upload one blueprint with its lot location and get a short screening of the
// drawing and the site (Project NOAH). Only a summary is shown; the full assessment needs an account or a contact.
require dirname(__DIR__) . '/app/portal.php';
require_once dirname(__DIR__) . '/app/QuickCheck.php';

// Placeholders until the team sets real contact details in config.php ('contact_email', 'contact_phone').
$contactEmail = (string)($config['contact_email'] ?? 'contact@archispace.example');
$contactPhone = (string)($config['contact_phone'] ?? '+63 900 000 0000');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    try {
        // A request bigger than post_max_size arrives with empty $_POST/$_FILES.
        if (!$_POST && !$_FILES && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) throw new InvalidArgumentException('The blueprint is too large to send. Upload a file under 20 MB.');
        if (trim((string)($_POST['website'] ?? '')) !== '') throw new InvalidArgumentException('Could not check this upload. Try again.'); // bots fill the hidden field
        $auth->limit('check:' . visitorKey(), 10, 3600);
        $auth->limit('check:visitors', 500, 3600);
        $coord = fn(string $k): float => is_string($_POST[$k] ?? null) && is_numeric($_POST[$k]) ? (float)$_POST[$k] : NAN;
        $_SESSION['quick_check'] = QuickCheck::run(is_array($_FILES['blueprint'] ?? null) ? $_FILES['blueprint'] : [], textInput($_POST, 'kind', 'House'), $coord('lat'), $coord('lng'));
        header('Location: check.php?result=1', true, 303); exit;
    } catch (InvalidArgumentException | DomainException $e) {
        $_SESSION['check_error'] = $e->getMessage();
        header('Location: check.php#check-form', true, 303); exit;
    }
}

$result = isset($_GET['result']) && is_array($_SESSION['quick_check'] ?? null) ? $_SESSION['quick_check'] : null;
$error = $_SESSION['check_error'] ?? null; unset($_SESSION['check_error']);
$signedIn = currentUser() !== null;
$mail = 'mailto:' . rawurlencode($contactEmail) . '?subject=' . rawurlencode('Full blueprint assessment');
$tel = 'tel:' . preg_replace('/[^0-9+]/', '', $contactPhone);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $result ? 'Your blueprint check' : 'Upload a blueprint' ?> | ARCHIspace</title>
<meta name="description" content="Upload a blueprint and its lot location for a free first check against Project NOAH flood, landslide and storm-surge maps.">
<link rel="stylesheet" href="assets/fonts.css">
<link rel="stylesheet" href="assets/theme.css">
<link rel="stylesheet" href="assets/portal.css">
<link rel="stylesheet" href="assets/check.css">
<?php if (!$result): ?><script src="assets/lotpicker.js" defer></script><?php endif; ?>
</head>
<body class="check-page">
<header class="check-top">
    <a class="check-brand" href="index.php" aria-label="ARCHIspace home"><img src="assets/figma/login-imgArchispaceMark.svg" width="28" height="28" alt="">archispace</a>
    <nav aria-label="Account">
        <?php if ($signedIn): ?><a class="check-register" href="index.php">My workspace</a>
        <?php else: ?><a href="auth.php">Log in</a><a class="check-register" href="auth.php?view=register">Register</a><?php endif; ?>
    </nav>
</header>
<main class="check-main">
<?php if (!$result): ?>
    <section class="check-intro">
        <p class="check-kicker">Free first check · no account needed</p>
        <h1>Upload a blueprint</h1>
        <p>Send one drawing and tell us where it will be built. We check the file and screen the lot against Project NOAH flood, landslide and storm-surge maps, then show you a summary in seconds.</p>
    </section>
    <section class="panel" id="check-form" aria-labelledby="form-title">
        <h2 id="form-title" class="visually-hidden">Blueprint and lot</h2>
        <?php if ($error): ?><div class="notice" role="alert"><?= esc($error) ?></div><?php endif; ?>
        <form method="post" action="check.php" enctype="multipart/form-data" class="stack">
            <?php csrfField(); ?>
            <label class="check-trap" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
            <label>Blueprint file<input type="file" name="blueprint" accept=".png,.jpg,.jpeg,.pdf,image/png,image/jpeg,application/pdf" required></label>
            <p class="hint">One PNG, JPG or PDF, up to 20 MB. The file is only read for this check; it is not stored.</p>
            <label>Building type<select name="kind"><?php foreach (QuickCheck::KINDS as $k): ?><option><?= esc($k) ?></option><?php endforeach; ?></select></label>
            <fieldset class="lot-field" data-lot-picker><legend>Lot location <span class="hint">(required)</span></legend>
                <p class="hint">Where will it be built? The location is what we screen against Project NOAH hazard maps.</p>
                <div class="lot-tools"><input type="search" class="lot-query" placeholder="Search address or landmark, e.g. Pasonanca, Zamboanga City" aria-label="Search the lot address"><button type="button" class="lot-search">Search</button><button type="button" class="lot-locate">Use my location</button></div>
                <div class="lot-results"></div>
                <div class="lot-map" role="application" aria-label="Map: drag to move, click to place the lot pin"><div class="lot-tiles"></div><span class="lot-pin" hidden aria-hidden="true"></span><div class="lot-zoom"><button type="button" class="lot-zoom-in" aria-label="Zoom in">+</button><button type="button" class="lot-zoom-out" aria-label="Zoom out">−</button></div><small class="lot-credit">© OpenStreetMap contributors</small></div>
                <p class="lot-status hint" role="status" aria-live="polite">Click the map to place your lot.</p>
                <div class="two-fields"><label>Latitude<input name="lat" inputmode="decimal" required pattern="-?[0-9]{1,2}(\.[0-9]+)?" placeholder="6.921400"></label><label>Longitude<input name="lng" inputmode="decimal" required pattern="-?[0-9]{1,3}(\.[0-9]+)?" placeholder="122.079000"></label></div>
            </fieldset>
            <div class="form-actions"><button class="primary">Check my blueprint</button></div>
            <p class="hint">Project NOAH data currently covers the Zamboanga City area. Lots elsewhere get the blueprint check and general guidance.</p>
        </form>
    </section>
<?php else:
    $b = $result['blueprint']; $s = $result['site'];
    $qualityWord = ['good' => 'Clear', 'fair' => 'Readable', 'poor' => 'Hard to read', 'unknown' => 'Received'][$b['quality']] ?? 'Received';
    $size = $b['type'] === 'PDF' ? ($b['pages'] ? $b['pages'] . ' page' . ($b['pages'] > 1 ? 's' : '') : 'PDF') : $b['width'] . ' × ' . $b['height'] . ' px';
?>
    <section class="check-intro">
        <p class="check-kicker">Your free check · <?= esc($result['kind']) ?> · lot near <?= esc(number_format((float)$result['lat'], 3) . ', ' . number_format((float)$result['lng'], 3)) ?></p>
        <h1>Here is your first look.</h1>
        <p>This is a summary. The full assessment, with the numbers and what to do about them, is shared once you get started with us.</p>
    </section>
    <div class="check-cards">
        <section class="panel check-card" aria-labelledby="bp-title">
            <span class="check-label">Blueprint</span>
            <h2 id="bp-title"><?= esc($qualityWord) ?> <span class="check-tag q-<?= esc($b['quality']) ?>"><?= esc($b['type'] . ' · ' . $size) ?></span></h2>
            <p><?= esc($b['summary']) ?></p>
        </section>
        <section class="panel check-card" aria-labelledby="site-title">
            <span class="check-label">Lot · Project NOAH</span>
            <?php if (!empty($s['error'])): ?>
                <h2 id="site-title">Not checked</h2><p>The hazard maps could not be read just now. We include the site check in the full assessment.</p>
            <?php elseif (!$s['covered']): ?>
                <h2 id="site-title">Outside the mapped area</h2><p>This lot is outside the Project NOAH data we have installed (currently the Zamboanga City area). The full assessment covers how to get the local flood level.</p>
            <?php else: ?>
                <h2 id="site-title"><?= esc((string)$s['rating']) ?> site risk</h2>
                <p><?= $s['hazards'] ? 'Hazards that reach the lot or its surroundings:' : 'No mapped flood, landslide or storm-surge hazard at or around the lot.' ?></p>
                <?php if ($s['hazards']): ?><ul class="check-hazards"><?php foreach ($s['hazards'] as $h): ?><li><?= esc($h) ?></li><?php endforeach; ?></ul><?php endif; ?>
            <?php endif; ?>
        </section>
    </div>

    <section class="check-cta" aria-labelledby="cta-title">
        <h2 id="cta-title">Get the full assessment</h2>
        <p>Get started with a free account, or contact us through <a href="<?= esc($mail) ?>"><?= esc($contactEmail) ?></a> / <a href="<?= esc($tel) ?>"><?= esc($contactPhone) ?></a>.</p>
        <div class="check-cta-actions">
            <a class="button primary" href="<?= $signedIn ? 'profile.php#upload' : 'auth.php?view=register' ?>"><?= $signedIn ? 'Upload in your workspace' : 'Get started' ?></a>
            <a class="button" href="<?= esc($mail) ?>">Email us</a>
            <a class="button" href="<?= esc($tel) ?>">Call us</a>
        </div>
    </section>

    <section class="panel check-locked" aria-labelledby="locked-title">
        <h2 id="locked-title">In the full assessment</h2>
        <ul>
            <li><strong>Site readiness score</strong><span>out of 100, from flood, landslide and storm surge at and around the lot</span></li>
            <li><strong>Suggested floor height and foundation</strong><span>how high the finished floor should sit, and what to build it on</span></li>
            <li><strong>Hazard levels, layer by layer</strong><span>5-, 25- and 100-year floods, landslide, and storm-surge advisories 1–4, at the lot and within 100 m and 500 m</span></li>
            <li><strong>What to do about it</strong><span>site-specific advice for this lot</span></li>
            <li><strong>Architect's review</strong><span>an architect reads your blueprint and replies with comments</span></li>
        </ul>
        <p class="hint">Hidden in this free check.</p>
    </section>
    <p class="check-again"><a href="check.php">Check another blueprint</a></p>
    <p class="hint check-source">Screening from Project NOAH and contributors (ODbL 1.0). A first check, not a substitute for a licensed engineer's flood and geotechnical assessment.</p>
<?php endif; ?>
</main>
</body>
</html>
