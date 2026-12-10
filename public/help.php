<?php
declare(strict_types=1);
// Help Center: searchable FAQ for visitors and signed-in users. Content lives in app/faq.php.
require dirname(__DIR__) . '/app/portal.php';
$faq = require dirname(__DIR__) . '/app/faq.php';
[$contactEmail, $contactPhone] = supportContact();
$user = currentUser();
$mail = 'mailto:' . rawurlencode($contactEmail) . '?subject=' . rawurlencode('ARCHIspace help');
$tel = 'tel:' . preg_replace('/[^0-9+]/', '', $contactPhone);
$answer = fn(string $text): string => implode('', array_map(fn($p) => '<p>' . nl2br(esc($p), false) . '</p>', explode("\n\n", $text)));
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Help center | ARCHIspace</title>
<meta name="description" content="Answers to common questions about ARCHIspace: accounts, uploading blueprints, reviews, hazard checks and the design studio.">
<link rel="stylesheet" href="assets/fonts.css">
<link rel="stylesheet" href="assets/theme.css">
<link rel="stylesheet" href="assets/portal.css">
<link rel="stylesheet" href="assets/check.css">
<link rel="stylesheet" href="assets/help.css">
<script src="assets/help.js" defer></script>
</head>
<body class="check-page">
<header class="check-top">
    <a class="check-brand" href="index.php" aria-label="ARCHIspace home"><img src="assets/figma/login-imgArchispaceMark.svg" width="28" height="28" alt="">archispace</a>
    <nav aria-label="Account">
        <a href="help.php" aria-current="page">Help</a>
        <?php if ($user): ?><a class="check-register" href="<?= esc(accountHome($user)) ?>">My workspace</a>
        <?php else: ?><a href="auth.php">Log in</a><a class="check-register" href="auth.php?view=register">Register</a><?php endif; ?>
    </nav>
</header>
<main class="check-main help-main">
    <section class="check-intro">
        <p class="check-kicker">Help center</p>
        <h1>How can we help?</h1>
        <form class="help-search" role="search" data-help-search>
            <label for="help-q" class="visually-hidden">Search help</label>
            <svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
            <input id="help-q" type="search" placeholder="Search, e.g. password, upload, flood" autocomplete="off" aria-describedby="help-count">
        </form>
        <p id="help-count" class="hint" role="status" aria-live="polite"></p>
    </section>

    <nav class="help-cats" aria-label="Help topics">
        <?php foreach ($faq as $cat): ?><a href="#<?= esc($cat['id']) ?>"><?= esc($cat['title']) ?></a><?php endforeach; ?>
    </nav>

    <section class="panel help-empty" hidden data-help-empty aria-labelledby="empty-title">
        <h2 id="empty-title">No answers match your search</h2>
        <p>Try a shorter word, or one of these common questions:</p>
        <ul><?php foreach ($faq as $cat): $id = array_key_first($cat['questions']); ?><li><a href="#<?= esc($id) ?>"><?= esc($cat['questions'][$id][0]) ?></a></li><?php endforeach; ?></ul>
    </section>

    <?php foreach ($faq as $cat): $ids = array_keys($cat['questions']); ?>
    <section class="help-cat" id="<?= esc($cat['id']) ?>" aria-labelledby="<?= esc($cat['id']) ?>-title" data-help-cat>
        <h2 id="<?= esc($cat['id']) ?>-title"><?= esc($cat['title']) ?></h2>
        <p class="hint"><?= esc($cat['intro']) ?></p>
        <?php foreach ($cat['questions'] as $id => [$q, $a]):
            // Related: the next two questions in the same topic.
            $i = array_search($id, $ids, true); $related = array_slice(array_merge(array_slice($ids, $i + 1), array_slice($ids, 0, $i)), 0, 2); ?>
        <details class="help-q" id="<?= esc($id) ?>">
            <summary><?= esc($q) ?></summary>
            <div class="help-a"><?= $answer($a) ?>
                <?php if ($related): ?><p class="help-related">Related: <?= implode(' · ', array_map(fn($r) => '<a href="#' . esc($r) . '">' . esc($cat['questions'][$r][0]) . '</a>', $related)) ?></p><?php endif; ?>
            </div>
        </details>
        <?php endforeach; ?>
    </section>
    <?php endforeach; ?>

    <section class="check-cta" id="contact" aria-labelledby="contact-title">
        <h2 id="contact-title">Still need help?</h2>
        <p>Contact the ARCHIspace team through <a href="<?= esc($mail) ?>"><?= esc($contactEmail) ?></a> / <a href="<?= esc($tel) ?>"><?= esc($contactPhone) ?></a>.<?php if ($user && $user['role'] === 'user'): ?> For a question about your plans, you can also ask your architect in the comments of the upload.<?php endif; ?></p>
        <div class="check-cta-actions">
            <a class="button primary" href="<?= esc($mail) ?>">Email us</a>
            <a class="button" href="<?= esc($tel) ?>">Call us</a>
            <?php if ($user && $user['role'] === 'user'): ?><a class="button" href="profile.php#submissions">My uploads</a><?php endif; ?>
        </div>
    </section>
</main>
</body>
</html>
