<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

// Visitors who are not signed in get the public landing page; everyone else goes to their workspace.
if (!isset($_SESSION['user_id'])) {
    header("Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; img-src 'self' data:; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
    require dirname(__DIR__) . '/app/landing.php';
    exit;
}
$user = requireUser();

// Keep studio shortcuts and submission bookmarks from before the studio had its own URL.
$studioParams = array_filter(array_intersect_key($_GET, ['tool' => true, 'submission' => true]), 'is_string');
if ($studioParams) {
    header('Location: studio.php?' . http_build_query($studioParams));
    exit;
}

header('Location: ' . accountHome($user));
exit;
