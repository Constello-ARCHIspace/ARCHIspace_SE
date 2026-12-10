<?php
declare(strict_types=1);
// Public landing page: a scrollable story of full-screen illustrated scenes (original SVG art).
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>ARCHIspace · Plans to places</title>
<meta name="description" content="Upload your blueprints, get them reviewed by an architect, and talk it through in one place.">
<link rel="stylesheet" href="assets/fonts.css">
<link rel="stylesheet" href="assets/landing.css">
<script src="assets/landing.js" defer></script>
</head>
<body class="landing">
<a class="skip" href="#start">Skip to content</a>
<header class="lp-nav">
    <a class="lp-brand" href="index.php" aria-label="ARCHIspace home"><img src="assets/figma/login-imgArchispaceMark.svg" width="28" height="28" alt="">archispace</a>
    <nav aria-label="Sections">
        <a href="#upload">Upload</a>
        <a href="#review">Review</a>
        <a href="#together">Together</a>
        <a href="help.php">Help</a>
        <a href="auth.php">Log in</a>
    </nav>
    <a class="lp-register" href="auth.php?view=register">Register</a>
</header>

<nav class="lp-dots" aria-label="Page sections">
    <a href="#start" aria-label="Start"></a><a href="#upload" aria-label="Upload"></a><a href="#review" aria-label="Review"></a><a href="#together" aria-label="Together"></a><a href="#begin" aria-label="Get started"></a>
</nav>

<main>
<!-- 00 · Hero: dusk landscape, a lit house on a drafting grid -->
<section class="scene scene-hero" id="start" aria-labelledby="hero-title">
    <svg class="art" viewBox="0 0 1600 900" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <defs>
            <linearGradient id="h-sky" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#0d1029"/><stop offset=".42" stop-color="#2d3359"/><stop offset=".68" stop-color="#6c4f78"/><stop offset=".86" stop-color="#d79a5c"/><stop offset="1" stop-color="#f0c57e"/>
            </linearGradient>
            <radialGradient id="h-sun" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#fff2cf"/><stop offset=".35" stop-color="#f3c574" stop-opacity=".9"/><stop offset="1" stop-color="#f3c574" stop-opacity="0"/></radialGradient>
            <linearGradient id="h-far" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8a6a8e"/><stop offset="1" stop-color="#4b3f6b"/></linearGradient>
            <linearGradient id="h-mid" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#e2a866"/><stop offset=".25" stop-color="#5a4a78"/><stop offset="1" stop-color="#262a52"/></linearGradient>
            <pattern id="h-grid" width="40" height="40" patternUnits="userSpaceOnUse"><path d="M40 0H0V40" fill="none" stroke="#5fb985" stroke-opacity=".22" stroke-width="1"/></pattern>
        </defs>
        <g class="layer d0"><rect width="1600" height="900" fill="url(#h-sky)"/>
            <g fill="#fff" opacity=".7"><circle cx="180" cy="90" r="1.6"/><circle cx="420" cy="160" r="1.2"/><circle cx="640" cy="70" r="1.8"/><circle cx="930" cy="130" r="1.2"/><circle cx="1220" cy="60" r="1.6"/><circle cx="1460" cy="150" r="1.2"/><circle cx="300" cy="230" r="1"/><circle cx="1080" cy="210" r="1"/></g>
        </g>
        <g class="layer d1"><circle cx="1130" cy="560" r="230" fill="url(#h-sun)"/></g>
        <g class="layer d1"><g class="drift"><g fill="#f2d7d0" opacity=".45"><ellipse cx="340" cy="330" rx="120" ry="26"/><ellipse cx="420" cy="312" rx="80" ry="30"/><ellipse cx="1320" cy="290" rx="140" ry="24"/><ellipse cx="1240" cy="276" rx="70" ry="26"/></g></g></g>
        <g class="layer d2"><path d="M0 640 L180 470 L300 540 L470 380 L640 560 L780 470 L960 600 L1120 440 L1300 560 L1460 470 L1600 540 V900 H0Z" fill="url(#h-far)" opacity=".85"/></g>
        <g class="layer d3"><path d="M0 700 L210 560 L330 620 L560 420 L700 520 L820 470 L1000 650 L1600 640 V900 H0Z" fill="url(#h-mid)"/>
            <path d="M560 420 L520 470 L585 455 L612 488Z" fill="#f5d39a" opacity=".55"/></g>
        <g class="layer d4">
            <path d="M0 760 C300 690 620 700 900 720 C1150 738 1380 700 1600 690 V900 H0Z" fill="#141733"/>
            <path d="M0 760 C300 690 620 700 900 720 C1150 738 1380 700 1600 690 V900 H0Z" fill="url(#h-grid)"/>
            <!-- a ruined amphitheatre on the hill: three arcades and an attic, lit by the sunset behind -->
            <g class="colosseum">
            <defs><clipPath id="h-ruin"><polygon points="925,482 949.2,476.8 973.3,471.9 997.5,467.3 1021.7,463 1045.8,459.1 1070,455.4 1094.2,452.1 1118.3,449 1142.5,446.3 1166.7,443.9 1190.8,441.8 1215,440 1233,484.6 1295,492.3 1325,555.6 1353,567.6 1385,634 1385,734 925,728"/></clipPath><linearGradient id="h-arch" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffe2a8"/><stop offset="1" stop-color="#e9a95c"/></linearGradient></defs>
            <polygon points="1205,505.6 1403,566 1403,734 1205,729" fill="#20244a" stroke="#e3e7f5" stroke-opacity=".5" stroke-width="1.5"/>
            <polygon points="925,482 949.2,476.8 973.3,471.9 997.5,467.3 1021.7,463 1045.8,459.1 1070,455.4 1094.2,452.1 1118.3,449 1142.5,446.3 1166.7,443.9 1190.8,441.8 1215,440 1233,484.6 1295,492.3 1325,555.6 1353,567.6 1385,634 1385,734 925,728" fill="#2d3359"/>
            <g clip-path="url(#h-ruin)">
            <path class="arch-dark" d="M927.9 721.7 V680.2 A10.1 10.1 0 0 1 948.1 680.2 V721.7Z"/>
            <path class="arch-glow" d="M954 721.3 V678.9 A10.7 10.7 0 0 1 975.4 678.9 V721.3Z"/>
            <path class="arch-dark" d="M981.7 721 V677.7 A11.3 11.3 0 0 1 1004.3 677.7 V721Z"/>
            <path class="arch-dark" d="M1010.9 720.7 V676.5 A12 12 0 0 1 1034.8 676.5 V720.7Z"/>
            <path class="arch-glow" d="M1041.7 720.6 V675.5 A12.6 12.6 0 0 1 1067 675.5 V720.6Z"/>
            <path class="arch-dark" d="M1074.3 720.6 V674.6 A13.3 13.3 0 0 1 1101 674.6 V720.6Z"/>
            <path class="arch-dark" d="M1108.8 720.7 V673.9 A14.1 14.1 0 0 1 1137 673.9 V720.7Z"/>
            <path class="arch-glow" d="M1145.1 721 V673.4 A14.9 14.9 0 0 1 1174.9 673.4 V721Z"/>
            <path class="arch-dark" d="M1183.6 721.5 V673.1 A15.7 15.7 0 0 1 1215.1 673.1 V721.5Z"/>
            <path class="arch-dark" d="M1224.2 722.3 V673.2 A16.6 16.6 0 0 1 1257.5 673.2 V722.3Z"/>
            <path class="arch-glow" d="M1267.1 723.3 V673.5 A17.6 17.6 0 0 1 1302.3 673.5 V723.3Z"/>
            <path class="arch-dark" d="M1315.8 725.1 V674.7 A30.3 30.3 0 0 1 1376.4 674.7 V725.1Z"/>
            <path class="arch-lit" d="M927.9 645.8 V610.8 A10.1 10.1 0 0 1 948.1 610.8 V645.8Z"/>
            <path class="arch-lit" d="M954 643.8 V607.9 A10.7 10.7 0 0 1 975.4 607.9 V643.8Z"/>
            <path class="arch-lit" d="M981.7 641.8 V605.1 A11.3 11.3 0 0 1 1004.3 605.1 V641.8Z"/>
            <path class="arch-lit" d="M1010.9 639.9 V602.4 A12 12 0 0 1 1034.8 602.4 V639.9Z"/>
            <path class="arch-lit" d="M1041.7 638.1 V599.8 A12.6 12.6 0 0 1 1067 599.8 V638.1Z"/>
            <path class="arch-lit" d="M1074.3 636.5 V597.4 A13.3 13.3 0 0 1 1101 597.4 V636.5Z"/>
            <path class="arch-lit" d="M1108.8 635 V595.2 A14.1 14.1 0 0 1 1137 595.2 V635Z"/>
            <path class="arch-lit" d="M1145.1 633.9 V593.3 A14.9 14.9 0 0 1 1174.9 593.3 V633.9Z"/>
            <path class="arch-lit" d="M1183.6 633 V591.7 A15.7 15.7 0 0 1 1215.1 591.7 V633Z"/>
            <path class="arch-lit" d="M1224.2 632.4 V590.5 A16.6 16.6 0 0 1 1257.5 590.5 V632.4Z"/>
            <path class="arch-lit" d="M1267.1 632.2 V589.8 A17.6 17.6 0 0 1 1302.3 589.8 V632.2Z"/>
            <path class="arch-lit" d="M1315.8 632.8 V591.9 A30.3 30.3 0 0 1 1376.4 591.9 V632.8Z"/>
            <path class="arch-lit" d="M927.9 581.4 V548.6 A10.1 10.1 0 0 1 948.1 548.6 V581.4Z"/>
            <path class="arch-lit" d="M954 577.8 V544.3 A10.7 10.7 0 0 1 975.4 544.3 V577.8Z"/>
            <path class="arch-lit" d="M981.7 574.3 V540.1 A11.3 11.3 0 0 1 1004.3 540.1 V574.3Z"/>
            <path class="arch-lit" d="M1010.9 570.9 V536 A12 12 0 0 1 1034.8 536 V570.9Z"/>
            <path class="arch-lit" d="M1041.7 567.6 V532.1 A12.6 12.6 0 0 1 1067 532.1 V567.6Z"/>
            <path class="arch-lit" d="M1074.3 564.5 V528.3 A13.3 13.3 0 0 1 1101 528.3 V564.5Z"/>
            <path class="arch-lit" d="M1108.8 561.7 V524.9 A14.1 14.1 0 0 1 1137 524.9 V561.7Z"/>
            <path class="arch-lit" d="M1145.1 559.2 V521.8 A14.9 14.9 0 0 1 1174.9 521.8 V559.2Z"/>
            <path class="arch-lit" d="M1183.6 557 V519.2 A15.7 15.7 0 0 1 1215.1 519.2 V557Z"/>
            <path class="arch-lit" d="M1224.2 555.4 V517.1 A16.6 16.6 0 0 1 1257.5 517.1 V555.4Z"/>
            <path class="arch-lit" d="M1267.1 554.3 V515.7 A17.6 17.6 0 0 1 1302.3 515.7 V554.3Z"/>
            <path class="arch-lit" d="M1315.8 553.8 V520 A30.3 30.3 0 0 1 1376.4 520 V553.8Z"/>
            <rect class="attic" x="934.1" y="497.7" width="7.8" height="6.2"/>
            <rect class="attic" x="988.6" y="487.3" width="8.7" height="7"/>
            <rect class="attic" x="1049.5" y="477.5" width="9.7" height="7.8"/>
            <rect class="attic" x="1117.4" y="468.7" width="10.8" height="8.7"/>
            <rect class="attic" x="1193.3" y="461.7" width="12.1" height="9.7"/>
            <rect class="attic" x="1277.9" y="457.3" width="13.5" height="10.8"/>
            <path class="pier" d="M951 727.7 V476.4"/>
            <path class="pier" d="M978.5 727.5 V470.9"/>
            <path class="pier" d="M1007.5 727.3 V465.5"/>
            <path class="pier" d="M1038.2 727.3 V460.3"/>
            <path class="pier" d="M1070.6 727.3 V455.3"/>
            <path class="pier" d="M1104.8 727.5 V450.7"/>
            <path class="pier" d="M1140.9 727.8 V446.5"/>
            <path class="pier" d="M1179.1 728.3 V442.7"/>
            <path class="pier" d="M1219.5 729.1 V439.7"/>
            <path class="pier" d="M1262.2 730 V437.3"/>
            <path class="pier" d="M1307.2 731.3 V435.9"/>
            <path class="cornice" d="M925 652 L953.8 649.8 L982.5 647.9 L1011.2 646.1 L1040 644.5 L1068.8 643.1 L1097.5 641.9 L1126.2 640.8 L1155 640 L1183.8 639.3 L1212.5 638.9 L1241.2 638.6 L1270 638.5 L1298.8 638.6 L1327.5 638.9 L1356.2 639.3 L1385 640"/>
            <path class="cornice" d="M925 588 L953.8 584.1 L982.5 580.6 L1011.2 577.3 L1040 574.2 L1068.8 571.5 L1097.5 569.1 L1126.2 566.9 L1155 565 L1183.8 563.4 L1212.5 562.1 L1241.2 561 L1270 560.2 L1298.8 559.8 L1327.5 559.6 L1356.2 559.6 L1385 560"/>
            <path class="cornice" d="M925 528 L953.8 522.7 L982.5 517.8 L1011.2 513.2 L1040 509 L1068.8 505.2 L1097.5 501.8 L1126.2 498.7 L1155 496 L1183.8 493.7 L1212.5 491.8 L1241.2 490.2 L1270 489 L1298.8 488.2 L1327.5 487.8 L1356.2 487.7 L1385 488"/>
            </g>
            <polygon points="925,482 949.2,476.8 973.3,471.9 997.5,467.3 1021.7,463 1045.8,459.1 1070,455.4 1094.2,452.1 1118.3,449 1142.5,446.3 1166.7,443.9 1190.8,441.8 1215,440 1233,484.6 1295,492.3 1325,555.6 1353,567.6 1385,634 1385,734 925,728" fill="none" stroke="#e3e7f5" stroke-width="2" stroke-linejoin="round"/>
            <path d="M925 744 H1385" stroke="#e3e7f5" stroke-opacity=".55" stroke-width="1" fill="none"/><path d="M925 738 V750 M1385 738 V750" stroke="#e3e7f5" stroke-opacity=".55" stroke-width="1"/>
            </g>
        </g>
        <g class="layer d5"><g transform="translate(560 -40)"><g class="birds" fill="none" stroke="#fff4e0" stroke-width="2.4" stroke-linecap="round">
            <path d="M520 250 q10 -10 20 0 q10 -10 20 0"/><path d="M600 220 q8 -8 16 0 q8 -8 16 0"/><path d="M660 270 q7 -7 14 0 q7 -7 14 0"/><path d="M760 235 q9 -9 18 0 q9 -9 18 0"/><path d="M860 280 q6 -6 12 0 q6 -6 12 0"/>
        </g></g></g>
        <g class="layer d6"><path d="M0 900 V820 l30 -70 l14 70 l22 -110 l18 110 l26 -80 l12 80 l30 -130 l16 130 l24 -90 l20 90 V900Z M1380 900 V830 l26 -90 l16 90 l24 -120 l18 120 l30 -70 l14 70 l26 -110 l16 110 l30 -60 V900Z" fill="#090a18"/></g>
    </svg>
    <div class="copy hero-copy">
        <p class="kicker reveal"><span class="bars" aria-hidden="true"></span>From plans to places · concept planning with real architects</p>
        <h1 id="hero-title" class="hero-word reveal">BUILD</h1>
        <p class="lede reveal">Bring the blueprint you have been carrying around. Upload it, tell an architect what you need, and follow every reply in one quiet place — from the first sketch to a plan you can stand behind.</p>
        <a class="lp-cta reveal" href="auth.php?view=register">Start your plan <span aria-hidden="true">▸</span></a>
    </div>
</section>

<!-- 01 · Upload: blueprint sheets floating in a beam of light -->
<section class="scene scene-upload right" id="upload" aria-labelledby="upload-title">
    <svg class="art" viewBox="0 0 1600 900" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <defs>
            <linearGradient id="u-sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0b0e26"/><stop offset=".6" stop-color="#1f2550"/><stop offset="1" stop-color="#2d3359"/></linearGradient>
            <linearGradient id="u-beam" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#e9f1ff" stop-opacity=".85"/><stop offset=".7" stop-color="#9fb4ff" stop-opacity=".25"/><stop offset="1" stop-color="#9fb4ff" stop-opacity="0"/></linearGradient>
            <filter id="u-blur" x="-50%" y="-10%" width="200%" height="120%"><feGaussianBlur stdDeviation="18"/></filter>
            <pattern id="u-sheet" width="18" height="18" patternUnits="userSpaceOnUse"><path d="M18 0H0V18" fill="none" stroke="#e3e7f5" stroke-opacity=".18"/></pattern>
            <filter id="u-glow" x="-30%" y="-30%" width="160%" height="160%"><feGaussianBlur stdDeviation="3" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
            <g id="u-card"><rect width="124" height="64" rx="8" fill="#0d1a3a" fill-opacity=".75" stroke="#6fd3ff" stroke-opacity=".8"/><path d="M14 30 L26 20 L38 30 V44 H14Z" fill="none" stroke="#9fe3ff" stroke-width="1.6"/><g fill="#f3c574"><circle cx="52" cy="22" r="3"/><circle cx="62" cy="22" r="3"/><circle cx="72" cy="22" r="3"/><circle cx="82" cy="22" r="3"/><circle cx="92" cy="22" r="3"/></g><path d="M50 36 H110 M50 46 H94" stroke="#9fe3ff" stroke-opacity=".6" stroke-width="2" stroke-linecap="round"/></g>
            <g id="u-plan" stroke="#e3e7f5" stroke-width="2" fill="none"><rect x="0" y="0" width="240" height="170" fill="#2d3359"/><rect width="240" height="170" fill="url(#u-sheet)" stroke="none"/><path d="M24 24 H216 V146 H24Z M24 84 H120 V146 M120 24 V84 M120 84 H216"/><path d="M60 146 a26 26 0 0 1 26 -26" stroke-opacity=".7"/><text x="24" y="16" fill="#e3e7f5" stroke="none" font-family="IBM Plex Mono, monospace" font-size="9" letter-spacing="1">GROUND FLOOR · 1:100</text></g>
        </defs>
        <g class="layer d0"><rect width="1600" height="900" fill="url(#u-sky)"/></g>
        <g class="layer d1"><path d="M180 0 H410 L490 900 H100Z" fill="url(#u-beam)" filter="url(#u-blur)" class="beam"/><path d="M250 0 H350 L390 900 H210Z" fill="url(#u-beam)" opacity=".7"/></g>
        <g class="layer d2"><path d="M0 760 C200 700 420 720 640 760 C900 806 1200 740 1600 760 V900 H0Z" fill="#141838"/><ellipse cx="300" cy="790" rx="240" ry="24" fill="#cfdcff" opacity=".18"/></g>
        <g class="layer d3">
            <g class="float f1"><g transform="translate(150 380) rotate(-8) scale(.82)"><use href="#u-plan"/></g></g>
            <g class="float f2"><g transform="translate(360 170) rotate(6) scale(.62)"><use href="#u-plan"/></g></g>
            <g class="float f3"><g transform="translate(50 610) rotate(4) scale(.5)"><use href="#u-plan"/></g></g>
        </g>
        <!-- Hologram: the uploaded plan becomes a glowing 3D model the architect works on -->
        <g class="layer d3"><g transform="translate(655 400) scale(.85)">
            <g class="holo-rings" fill="none" stroke="#6fd3ff"><ellipse class="ring r-a" cx="150" cy="290" rx="120" ry="26" stroke-opacity=".7"/><ellipse class="ring r-b" cx="150" cy="290" rx="190" ry="42" stroke-opacity=".4"/><ellipse class="ring r-c" cx="150" cy="290" rx="260" ry="58" stroke-opacity=".22"/></g>
            <ellipse cx="150" cy="290" rx="150" ry="30" fill="#6fd3ff" opacity=".12"/>
            <g filter="url(#u-glow)" stroke="#8fdcff" stroke-width="2" stroke-linejoin="round" fill="none">
                <g stroke-opacity=".35" transform="translate(30 -18)"><path d="M-10 110 L90 30 L190 110 V260 H0 V110"/><path d="M180 170 L245 135 L310 170 V260 H190"/></g>
                <path d="M-10 110 L90 30 L190 110" /><path d="M0 110 V260 H180 V110" fill="#6fd3ff" fill-opacity=".07"/>
                <path d="M-10 110 L20 92 M90 30 L120 12 M190 110 L220 92 M180 260 L210 242 M0 260 L30 242" stroke-opacity=".5"/>
                <path d="M180 170 L245 135 L310 170 V260 H190" fill="#6fd3ff" fill-opacity=".05"/>
                <rect x="30" y="130" width="40" height="35"/><rect x="110" y="130" width="40" height="35"/><path d="M50 130 V165 M30 147 H70 M130 130 V165 M110 147 H150" stroke-opacity=".6"/>
                <rect x="75" y="195" width="30" height="65"/><rect x="205" y="195" width="80" height="65"/><path d="M205 211 H285 M205 227 H285 M205 243 H285" stroke-opacity=".55"/>
                <path d="M-20 262 H330" stroke-width="2.6"/>
                <g stroke="#c7f0ff" stroke-width="2.4"><path d="M20 255 V215 H60 V180"/><path d="M160 255 V205 H172 V150"/><path d="M120 255 V235 H240 V255"/></g>
                <g fill="#c7f0ff" stroke="none"><circle cx="20" cy="215" r="3.5"/><circle cx="60" cy="215" r="3.5"/><circle cx="160" cy="205" r="3.5"/><circle cx="240" cy="235" r="3.5"/></g>
                <path d="M90 -2 V28" stroke-dasharray="4 5" stroke-opacity=".8"/>
            </g>
            <g class="holo-pin"><g transform="translate(90 -46)" filter="url(#u-glow)"><path d="M0 -42 C12 -42 22 -32 22 -20 C22 -4 0 18 0 18 C0 18 -22 -4 -22 -20 C-22 -32 -12 -42 0 -42Z" fill="#6fd3ff" fill-opacity=".2" stroke="#9fe3ff" stroke-width="2.4"/><circle cy="-20" r="7" fill="#c7f0ff"/></g></g>
            <g stroke="#6fd3ff" stroke-opacity=".45" stroke-width="1.2" fill="none"><path d="M-96 40 L-10 110"/><path d="M4 -96 L45 70"/><path d="M-76 205 L0 210"/></g>
            <g class="holo-card c1"><g transform="translate(-220 -10)"><use href="#u-card"/></g></g>
            <g class="holo-card c2"><g transform="translate(-120 -150) scale(.85)"><use href="#u-card"/></g></g>
            <g class="holo-card c3"><g transform="translate(-200 175) scale(.85)"><use href="#u-card"/></g></g>
        </g></g>
        <g class="layer d4" fill="#cfe0ff"><circle cx="420" cy="200" r="2.4" class="spark"/><circle cx="520" cy="420" r="1.8" class="spark"/><circle cx="380" cy="620" r="2" class="spark"/><circle cx="610" cy="560" r="1.6" class="spark"/><circle cx="470" cy="300" r="1.4" class="spark"/></g>
        <g class="layer d6"><path d="M0 900 V700 C40 660 70 690 90 640 C120 690 140 650 170 700 C190 660 230 680 240 720 L260 900Z" fill="#0a0c1f"/><path d="M60 640 C70 600 40 560 60 520 M110 680 C130 620 120 590 150 560 M180 690 C170 640 200 600 190 560" stroke="#5fb985" stroke-opacity=".5" stroke-width="3" fill="none"/></g>
    </svg>
    <div class="copy">
        <p class="kicker reveal">01 / Upload</p>
        <h2 id="upload-title" class="title reveal">Upload</h2>
        <p class="reveal">Send the plans you already have — scanned drawings, phone photos of a sketch, or a PDF from your contractor. PNG, JPG or PDF, up to ten files at a time. Your uploads stay private to you and the architect who reviews them.</p>
        <a class="more reveal" href="auth.php?view=register">Learn more</a>
    </div>
</section>

<!-- 02 · Review: an architect's wireframe house assembling -->
<section class="scene scene-review" id="review" aria-labelledby="review-title">
    <svg class="art" viewBox="0 0 1600 900" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <defs>
            <radialGradient id="r-glow" cx=".68" cy=".5" r=".6"><stop offset="0" stop-color="#3b4580"/><stop offset="1" stop-color="#0c0f27"/></radialGradient>
            <pattern id="r-grid" width="48" height="48" patternUnits="userSpaceOnUse"><path d="M48 0H0V48" fill="none" stroke="#9fb4ff" stroke-opacity=".08"/></pattern>
            <linearGradient id="r-face" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#5fb985" stop-opacity=".55"/><stop offset="1" stop-color="#5fb985" stop-opacity=".08"/></linearGradient>
        </defs>
        <g class="layer d0"><rect width="1600" height="900" fill="url(#r-glow)"/><rect width="1600" height="900" fill="url(#r-grid)"/></g>
        <g class="layer d2"><g transform="translate(1070 540) scale(.8)">
            <ellipse cx="0" cy="250" rx="380" ry="60" fill="#5fb985" opacity=".08"/>
            <g class="build" stroke="#e3e7f5" stroke-width="2.2" stroke-linejoin="round" fill="none">
                <path class="b1" d="M-260 120 L0 -30 L260 120 L0 270Z" fill="#2d3359"/>
                <path class="b2" d="M-260 120 V-60 L0 -210 L260 -60 V120" fill="url(#r-face)"/>
                <path class="b3" d="M0 -210 V-30 M-260 -60 L0 90 L260 -60 M0 90 V270"/>
                <path class="b4" d="M-200 -230 L0 -350 L200 -230 L0 -110Z" fill="#3a4170"/>
                <path class="b4" d="M-200 -230 L-260 -60 M200 -230 L260 -60 M0 -350 L0 -210" stroke-dasharray="6 6"/>
                <g class="b5" fill="#f3c574" stroke="none"><path d="M-200 40 L-140 75 V15 L-200 -20Z"/><path d="M-90 104 L-30 139 V79 L-90 44Z"/><path d="M60 110 L130 70 V10 L60 50Z"/></g>
            </g>
            <g stroke="#9fb4ff" stroke-opacity=".7" stroke-width="1.2" fill="none"><path d="M-300 160 L-40 310 M-300 150 V170 M-40 300 V320"/><path d="M40 310 L300 160 M40 300 V320 M300 150 V170"/></g>
            <g fill="#cfe0ff" font-family="IBM Plex Mono, monospace" font-size="15" letter-spacing="2"><text x="-250" y="270" transform="rotate(30 -250 270)">12 400</text><text x="120" y="290" transform="rotate(-30 120 290)">9 000</text></g>
        </g></g>
        <g class="layer d4" stroke="#e3e7f5" stroke-opacity=".6" fill="none"><circle cx="760" cy="150" r="30"/><path d="M760 110 V190 M720 150 H800"/><path d="M760 118 L769 150 L760 143 L751 150Z" fill="#e3e7f5"/></g>
        <g class="layer d6"><path d="M1600 900 V680 C1560 640 1540 690 1510 650 C1480 700 1450 660 1430 710 C1400 680 1380 720 1370 760 L1340 900Z" fill="#070917"/><path d="M1530 650 C1520 600 1550 560 1530 520 M1470 690 C1450 630 1480 600 1450 560" stroke="#5fb985" stroke-opacity=".45" stroke-width="3" fill="none"/></g>
    </svg>
    <div class="copy">
        <p class="kicker reveal">02 / Architect review</p>
        <h2 id="review-title" class="title reveal">Review</h2>
        <p class="reveal">An architect on the ARCHIspace team picks up your upload, rebuilds it in the design studio, and checks the layout, the light, and how the house sits on its lot — then tells you, plainly, what works and what to change.</p>
        <a class="more reveal" href="auth.php?view=register">Learn more</a>
    </div>
</section>

<!-- 03 · Together: comment bubbles rising like lanterns over a lit village -->
<section class="scene scene-together right" id="together" aria-labelledby="together-title">
    <svg class="art" viewBox="0 0 1600 900" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <defs>
            <linearGradient id="t-sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#090b1f"/><stop offset=".5" stop-color="#1c2252"/><stop offset=".78" stop-color="#3b3468"/><stop offset="1" stop-color="#6e4f72"/></linearGradient>
            <radialGradient id="t-moon" cx=".4" cy=".38" r=".7"><stop offset="0" stop-color="#fff7de"/><stop offset=".7" stop-color="#efdcae"/><stop offset="1" stop-color="#d9c08c"/></radialGradient>
            <radialGradient id="t-halo" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#f6e6c4" stop-opacity=".35"/><stop offset="1" stop-color="#f6e6c4" stop-opacity="0"/></radialGradient>
            <radialGradient id="t-warm" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#f3c574" stop-opacity=".55"/><stop offset="1" stop-color="#f3c574" stop-opacity="0"/></radialGradient>
            <radialGradient id="t-cool" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#5fb985" stop-opacity=".5"/><stop offset="1" stop-color="#5fb985" stop-opacity="0"/></radialGradient>
            <linearGradient id="t-haze" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8a6a92" stop-opacity="0"/><stop offset="1" stop-color="#8a6a92" stop-opacity=".28"/></linearGradient>
            <!-- Owner comment (gold) and architect reply (green): a bubble with its own glow. -->
            <g id="t-owner"><circle r="56" fill="url(#t-warm)"/><path d="M-30 -18 h60 a9 9 0 0 1 9 9 v24 a9 9 0 0 1 -9 9 h-34 l-13 13 v-13 h-13 a9 9 0 0 1 -9 -9 v-24 a9 9 0 0 1 9 -9z" fill="#f3c574" stroke="#fff1cf" stroke-width="1.5"/><path d="M-19 -5 h38 M-19 6 h24" stroke="#5a3c1c" stroke-width="2.6" stroke-linecap="round"/></g>
            <g id="t-arch"><circle r="56" fill="url(#t-cool)"/><path d="M-30 -18 h60 a9 9 0 0 1 9 9 v24 a9 9 0 0 1 -9 9 h-13 v13 l-13 -13 h-34 a9 9 0 0 1 -9 -9 v-24 a9 9 0 0 1 9 -9z" fill="#5fb985" stroke="#c9f1d8" stroke-width="1.5"/><path d="M-19 -5 h38 M-19 6 h30" stroke="#0b2a18" stroke-width="2.6" stroke-linecap="round"/></g>
        </defs>
        <g class="layer d0"><rect width="1600" height="900" fill="url(#t-sky)"/>
            <g fill="#fff"><circle class="spark" cx="120" cy="90" r="1.4"/><circle class="spark" cx="260" cy="200" r="1.1"/><circle class="spark" cx="380" cy="70" r="1.6"/><circle class="spark" cx="470" cy="150" r="1"/><circle class="spark" cx="760" cy="110" r="1.4"/><circle class="spark" cx="880" cy="60" r="1.1"/><circle class="spark" cx="980" cy="190" r="1.3"/><circle class="spark" cx="1100" cy="90" r="1"/><circle class="spark" cx="1260" cy="150" r="1.4"/><circle class="spark" cx="1420" cy="70" r="1.1"/><circle class="spark" cx="1520" cy="210" r="1.3"/><circle class="spark" cx="60" cy="300" r="1"/></g>
        </g>
        <g class="layer d1">
            <circle cx="620" cy="195" r="170" fill="url(#t-halo)"/>
            <circle cx="620" cy="195" r="54" fill="url(#t-moon)"/>
            <g fill="#d8c18f" opacity=".55"><circle cx="604" cy="181" r="9"/><circle cx="638" cy="211" r="6"/><circle cx="628" cy="173" r="4"/><circle cx="600" cy="215" r="3.5"/></g>
        </g>
        <!-- distant ridge with far-off windows, then haze for depth -->
        <g class="layer d2">
            <path d="M0 640 C160 600 300 612 460 596 C640 578 820 612 1000 596 C1220 578 1420 610 1600 592 V900 H0Z" fill="#2a2c5c"/>
            <g fill="#f3c574"><circle cx="210" cy="618" r="1.8" opacity=".8"/><circle cx="236" cy="621" r="1.4" opacity=".6"/><circle cx="520" cy="602" r="1.6" opacity=".7"/><circle cx="548" cy="606" r="1.3" opacity=".5"/><circle cx="1040" cy="602" r="1.6" opacity=".7"/><circle cx="1290" cy="596" r="1.4" opacity=".6"/></g>
            <rect y="560" width="1600" height="140" fill="url(#t-haze)"/>
        </g>
        <g class="layer d3">
            <path d="M0 704 C220 668 420 690 640 676 C860 662 1060 700 1300 684 C1440 676 1520 690 1600 686 V900 H0Z" fill="#1f2350"/>
            <path d="M0 748 C260 714 520 736 760 724 C980 714 1200 742 1600 728 V900 H0Z" fill="#141838"/>
            <!-- lantern-lit path joining every home to the studio -->
            <path d="M236 746 C290 736 330 740 400 734 S560 744 650 736 S800 730 880 722" fill="none" stroke="#f3c574" stroke-opacity=".38" stroke-width="2" stroke-dasharray="1 9" stroke-linecap="round"/>
            <g stroke="#e3e7f5" stroke-opacity=".78" stroke-width="1.6" stroke-linejoin="round">
                <!-- cottage with chimney -->
                <g transform="translate(206 650)"><path d="M0 40 L38 10 L76 40 V76 H0Z" fill="#2d3359"/><path d="M52 21 V2 H62 V29" fill="#2d3359"/><rect x="12" y="46" width="16" height="14" fill="#f3c574"/><rect x="34" y="54" width="14" height="22" fill="#1a1d3a"/><rect x="54" y="46" width="12" height="14" fill="#e7a85a"/></g>
                <!-- two-storey house -->
                <g transform="translate(316 606)"><path d="M0 46 L50 12 L100 46 V122 H0Z" fill="#2d3359"/><rect x="14" y="58" width="22" height="18" fill="#f3c574"/><rect x="62" y="58" width="22" height="18" fill="#1a1d3a"/><rect x="14" y="88" width="22" height="18" fill="#e7a85a"/><rect x="60" y="92" width="18" height="30" fill="#1a1d3a"/><path d="M38 34 a12 12 0 0 1 24 0" fill="#f3c574"/></g>
                <!-- flat-roof modern house -->
                <g transform="translate(486 660)"><path d="M-6 18 H118" stroke-width="2.4"/><rect x="0" y="18" width="112" height="66" fill="#2d3359"/><rect x="12" y="32" width="58" height="20" fill="#f3c574"/><rect x="80" y="32" width="20" height="52" fill="#1a1d3a"/><rect x="12" y="60" width="26" height="14" fill="#e7a85a"/></g>
                <!-- A-frame -->
                <g transform="translate(652 672)"><path d="M0 66 L36 2 L72 66Z" fill="#2d3359"/><circle cx="36" cy="36" r="9" fill="#f3c574"/><rect x="28" y="50" width="16" height="16" fill="#1a1d3a"/></g>
                <!-- the architect's studio: sawtooth roof, big green-lit drafting window -->
                <g transform="translate(806 598)"><circle cx="70" cy="70" r="120" fill="url(#t-cool)" stroke="none" opacity=".55"/><path d="M0 44 L32 18 V44 L64 18 V44 L96 18 V44 L128 18 V124 H0Z" fill="#232a55"/><rect x="12" y="58" width="104" height="44" fill="#5fb985" fill-opacity=".38"/><path d="M38 58 V102 M64 58 V102 M90 58 V102" stroke-opacity=".5"/><path d="M24 96 L44 80 L60 92" stroke="#c9f1d8" stroke-width="1.4" fill="none"/><circle cx="44" cy="76" r="3" fill="#f3c574" stroke="none"/><rect x="54" y="108" width="20" height="16" fill="#1a1d3a"/></g>
            </g>
        </g>
        <!-- one conversation climbing the sky: owner, architect, owner, architect, owner -->
        <g class="layer d4 talk">
            <g class="threads" fill="none" stroke-width="1.4" stroke-linecap="round">
                <path class="th t1" pathLength="1" d="M269 652 C262 600 280 560 274 520" stroke="#f3c574" stroke-opacity=".55"/>
                <path class="th t2" pathLength="1" d="M860 616 C840 560 800 520 772 490" stroke="#5fb985" stroke-opacity=".6"/>
                <path class="th t3" pathLength="1" d="M366 620 C370 520 384 450 380 396" stroke="#f3c574" stroke-opacity=".55"/>
                <path class="th t4" pathLength="1" d="M902 616 C900 470 800 380 716 330" stroke="#5fb985" stroke-opacity=".6"/>
                <path class="th t5" pathLength="1" d="M528 692 C540 520 500 380 486 262" stroke="#f3c574" stroke-opacity=".55"/>
            </g>
            <g class="bub b1"><g transform="translate(274 500) scale(.82)"><use href="#t-owner"/></g></g>
            <g class="bub b2"><g transform="translate(762 468) scale(.82)"><use href="#t-arch"/></g></g>
            <g class="bub b3"><g transform="translate(380 372)"><use href="#t-owner"/></g></g>
            <g class="bub b4"><g transform="translate(700 310)"><use href="#t-arch"/></g></g>
            <g class="bub b5"><g transform="translate(486 238) scale(.9)"><use href="#t-owner"/></g></g>
        </g>
        <g class="layer d6"><path d="M0 900 V806 l20 -86 l13 86 l22 -124 l15 124 l24 -72 l11 72 l28 -112 l13 112 V900Z" fill="#070917"/><path d="M1600 900 V820 l-18 -70 l-12 70 l-22 -100 l-14 100 V900Z" fill="#070917"/></g>
    </svg>
    <div class="copy">
        <p class="kicker reveal">03 / Comments</p>
        <h2 id="together-title" class="title reveal">Together</h2>
        <p class="reveal">Every upload has its own conversation. Ask why the stairs moved, add the detail you forgot, and keep the architect's notes beside the drawings they talk about — nothing lost in an email thread.</p>
        <a class="more reveal" href="auth.php?view=register">Learn more</a>
    </div>
</section>

<!-- Closing call to action -->
<section class="scene scene-begin" id="begin" aria-labelledby="begin-title">
    <div class="begin-grid" aria-hidden="true"></div>
    <div class="copy center">
        <p class="kicker reveal">Your plan, brought into perspective</p>
        <h2 id="begin-title" class="title big reveal"><span class="light">Start with</span> what you have.</h2>
        <p class="reveal">Free to start. Create an account, verify your email, and send your first blueprint today.</p>
        <div class="begin-actions reveal"><a class="lp-cta" href="auth.php?view=register">Create an account <span aria-hidden="true">▸</span></a><a class="lp-ghost" href="auth.php">Log in</a></div>
        <div class="begin-check reveal">
            <a class="lp-upload" href="check.php"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M12 16V4m0 0-5 5m5-5 5 5M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>Upload blueprint</a>
            <small>No account needed: a free first check of your drawing and lot against Project NOAH hazard maps.</small>
        </div>
    </div>
    <footer class="lp-foot"><span>© <?= date('Y') ?> ARCHIspace · Concept planning</span><span>Concept plans support — and never replace — qualified architecture and engineering advice.</span><a href="help.php">Help center</a></footer>
</section>
</main>
</body>
</html>
