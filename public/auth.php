<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
header("Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; img-src 'self' data:; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
$view = is_string($_GET['view'] ?? null) ? $_GET['view'] : 'login';
if (!in_array($view, ['login','register','resend','verify','forgot','reset'], true)) $view = 'login';
if ($view === 'reset' && isset($_GET['token'])) {
    $token = is_string($_GET['token']) ? $_GET['token'] : '';
    $_SESSION['reset_token'] = preg_match('/^[a-f0-9]{64}$/D', $token) ? $token : '';
    // Keep the secret out of the address bar and history. GET never consumes the token.
    header('Location: auth.php?view=reset', true, 303); exit;
}
if (isset($_SESSION['user_id']) && !in_array($view, ['verify','reset'], true)) { header('Location: ' . accountHome(requireUser())); exit; }
$error = ''; $message = $_SESSION['notice'] ?? ''; unset($_SESSION['notice']);
$email = $view === 'verify' ? (string)($_SESSION['pending_email'] ?? '') : ''; $firstName = ''; $middleName = ''; $lastName = ''; $birthdate = ''; $phone = ''; $phoneRegion = 'PH';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrfValid()) {
    // Stale token: show the form again with a fresh token and the typed details (never passwords) instead of a dead end.
    $keep = fn(string $key): string => is_string($_POST[$key] ?? null) ? mb_substr(trim($_POST[$key]), 0, 254) : '';
    $email = $keep('email'); $firstName = $keep('first_name'); $lastName = $keep('last_name'); $birthdate = $keep('birthdate'); $phone = $keep('phone'); $phoneRegion = $keep('phone_region') ?: 'PH';
    $error = 'This form expired, so nothing was saved. Check your details and submit again.';
    http_response_code(403);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        foreach (['email','first_name','middle_name','last_name','birthdate','phone','phone_region','password','confirmation','code'] as $key) {
            if (isset($_POST[$key]) && !is_string($_POST[$key])) throw new InvalidArgumentException('Invalid form input.');
        }
        $email = trim($_POST['email'] ?? '');
        $firstName = $_POST['first_name'] ?? '';
        $middleName = $_POST['middle_name'] ?? '';
        $lastName = $_POST['last_name'] ?? '';
        $birthdate = trim($_POST['birthdate'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $phoneRegion = $_POST['phone_region'] ?? 'PH';
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown'; // Never trust client-provided proxy headers.
        $auth->limit('ip:' . $view . ':' . $ip, $view === 'login' ? 30 : 10, 900);
        if ($view !== 'reset') {
            $email = Auth::email($email);
            // verify allows a few typos; 5 guesses per 15 minutes keeps a 6-digit code out of reach.
            $auth->limit('email:' . $view . ':' . $email, ['login'=>10, 'verify'=>5][$view] ?? 3, 900);
        }
        if ($view === 'register') {
            if (($_POST['password'] ?? '') !== ($_POST['confirmation'] ?? '')) throw new InvalidArgumentException('Passwords do not match.');
            $auth->register($firstName, $lastName, $email, $_POST['password'] ?? '', Auth::phoneFrom($phoneRegion, $phone), $birthdate, $middleName);
            $_SESSION['pending_email'] = $email;
            $_SESSION['notice'] = 'We sent a 6-digit code to your email. Enter it below to activate your account.';
            header('Location: auth.php?view=verify', true, 303); exit;
        } elseif ($view === 'resend') {
            $auth->resend($email);
            $_SESSION['pending_email'] = $email;
            $_SESSION['notice'] = 'If this email belongs to an account that is not verified yet, a new code is on its way. Check your inbox and spam folder.';
            header('Location: auth.php?view=verify', true, 303); exit;
        } elseif ($view === 'forgot') {
            $auth->requestReset($email);
            $_SESSION['notice'] = 'If an account uses this email, a password reset link has been sent. Check your inbox and spam folder.';
            header('Location: auth.php?view=forgot', true, 303); exit;
        } elseif ($view === 'reset') {
            if (($_POST['password'] ?? '') !== ($_POST['confirmation'] ?? '')) throw new InvalidArgumentException('Passwords do not match.');
            if (!$auth->resetPassword($_SESSION['reset_token'] ?? '', $_POST['password'] ?? '')) throw new DomainException('This reset link is invalid, expired, or already used. Request a new one below.');
            unset($_SESSION['reset_token']);
            // The reset signed out every session, including this browser's.
            $_SESSION = []; session_regenerate_id(true); $_SESSION['csrf'] = bin2hex(random_bytes(32));
            $_SESSION['notice'] = 'Password updated. Sign in with your new password.';
            header('Location: auth.php', true, 303); exit;
        } elseif ($view === 'verify') {
            if (!$auth->verify($email, $_POST['code'] ?? '')) throw new DomainException('That code is incorrect or has expired. Check your latest email or send a new code.');
            unset($_SESSION['pending_email']);
            $_SESSION['notice'] = 'Email verified. Sign in to start designing.';
            header('Location: auth.php', true, 303); exit;
        } else {
            $user = $auth->login($email, $_POST['password'] ?? '');
            $pendingInvitation = $_SESSION['invitation_token'] ?? null;
            $_SESSION = []; session_regenerate_id(true);
            if ($pendingInvitation) $_SESSION['invitation_token'] = $pendingInvitation;
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['session_version'] = (int)$user['session_version'];
            $_SESSION['signed_in'] = $_SESSION['last_seen'] = time();
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            header('Location: ' . (isset($_SESSION['invitation_token']) ? 'invite.php' : accountHome($user)), true, 303); exit;
        }
    } catch (InvalidArgumentException | DomainException $e) {
        $error = $e->getMessage();
        if (str_starts_with($error, 'Too many')) { http_response_code(429); header('Retry-After: 900'); }
    } catch (RuntimeException $e) {
        $error = 'Account or email service is temporarily unavailable. Please try again later or use Resend verification.';
        http_response_code(503);
    }
}
$titles = ['login'=>'Welcome back.', 'register'=>'Create your workspace.', 'resend'=>'Get a new code.', 'verify'=>'Check your email.', 'forgot'=>'Forgot your password?', 'reset'=>'Choose a new password.'];
$subtitles = ['login'=>'Pick up where your last idea left off.', 'register'=>'', 'resend'=>'Enter your email and we will send a new verification code.', 'verify'=>'Enter the 6-digit code we sent to activate your account. It expires in 15 minutes.', 'forgot'=>'Enter your email and we will send you a link to reset it.', 'reset'=>'You will sign in again afterwards.'];
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= esc($titles[$view]) ?> | ARCHIspace</title><link rel="stylesheet" href="assets/fonts.css"><link rel="stylesheet" href="assets/auth.css"><script src="assets/auth.js" defer></script><script src="assets/tilt.js" defer></script></head>
<body><main class="shell">
<?php require dirname(__DIR__) . '/app/auth-story.php'; ?>
<section class="form-panel <?= $view === 'register' ? 'registration' : '' ?>">
<div class="form-wrap"><div class="form-heading"><p class="eyebrow"><?= $view === 'register' ? 'START WITH A BETTER PLAN' : 'YOUR ARCHITECTURAL WORKSPACE' ?></p><h1><?= esc($titles[$view]) ?></h1><?php if ($subtitles[$view] !== ''): ?><p class="intro"><?= esc($subtitles[$view]) ?></p><?php endif; ?></div>
<?php if ($error): ?><div class="notice error" role="alert"><?= esc($error) ?></div><?php endif; ?>
<?php if ($message): ?><div class="notice" role="status"><?= esc($message) ?></div><?php endif; ?>
<form method="post" action="auth.php?view=<?= esc($view) ?>"><input type="hidden" name="csrf" value="<?= esc($_SESSION['csrf']) ?>">
<?php if ($view === 'register'): ?>
<div class="name-row"><div class="field"><label for="first_name">First name</label><input id="first_name" name="first_name" autocomplete="given-name" maxlength="80" value="<?= esc($firstName) ?>" required></div><div class="field"><label for="last_name">Last name</label><input id="last_name" name="last_name" autocomplete="family-name" maxlength="80" value="<?= esc($lastName) ?>" required></div></div>
<div class="field"><label for="birthdate">Birthdate</label><input id="birthdate" type="date" name="birthdate" autocomplete="bday" min="<?= esc((new DateTimeImmutable('today'))->modify('-120 years')->format('Y-m-d')) ?>" max="<?= esc((new DateTimeImmutable('today'))->modify('-18 years')->format('Y-m-d')) ?>" value="<?= esc($birthdate) ?>" aria-describedby="birthdate-help" required><p id="birthdate-help" class="hint">You must be at least 18 years old to create an account.</p></div>
<div class="field"><span class="field-label" id="phone-label">Phone number</span><div class="phone-row" role="group" aria-labelledby="phone-label"><select id="phone_region" name="phone_region" aria-label="Region" required><?php foreach (Auth::phoneRegions() as $iso => [$regionName, $dial]): ?><option value="<?= esc($iso) ?>"<?= $iso === $phoneRegion ? ' selected' : '' ?>><?= esc($regionName) ?> (+<?= esc($dial) ?>)</option><?php endforeach; ?></select><input type="tel" id="phone" name="phone" autocomplete="tel-national" aria-label="Phone number" maxlength="24" placeholder="917 123 4567" value="<?= esc($phone) ?>" required></div></div>
<?php endif; ?>
<?php if ($view !== 'reset'): ?><div class="field"><label for="email">Email address</label><input id="email" type="email" name="email" autocomplete="email" maxlength="254" placeholder="archispace@gmail.com" value="<?= esc($email) ?>" required></div><?php endif; ?>
<?php if ($view === 'verify'): ?><div class="field"><label for="code">Verification code</label><input id="code" class="otp" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="000000" required autofocus></div><?php endif; ?>
<?php if (in_array($view, ['login','register','reset'], true)): ?><div class="field"><label for="password">Password</label><div class="password-field"><input id="password" type="password" name="password" autocomplete="<?= $view === 'login' ? 'current-password' : 'new-password' ?>" <?= $view === 'login' ? '' : 'minlength="10"' ?> required><button type="button" class="reveal" data-toggle="password" aria-label="Show password" aria-pressed="false"><?= $view === 'login' ? 'Show password' : 'Show' ?></button></div></div>
<?php if ($view !== 'login'): ?><div class="field"><label for="confirmation">Confirm password</label><div class="password-field"><input id="confirmation" type="password" name="confirmation" autocomplete="new-password" required><button type="button" class="reveal" data-toggle="confirmation" aria-label="Show confirmation password" aria-pressed="false">Show</button></div><p id="password-match" class="hint pw-status" aria-live="polite"></p></div>

<?php endif; ?>
<?php endif; ?>
<button class="submit" type="submit"><img src="assets/figma/login-imgArrowRight.svg" alt=""><span><?= ['login'=>'Log in', 'register'=>'Create account', 'resend'=>'Send code', 'verify'=>'Verify email', 'forgot'=>'Send reset link', 'reset'=>'Update password'][$view] ?></span></button></form>
<?php if ($view === 'verify'): ?><?php if ($email !== ''): ?><form class="resend-code" method="post" action="auth.php?view=resend"><input type="hidden" name="csrf" value="<?= esc($_SESSION['csrf']) ?>"><input type="hidden" name="email" value="<?= esc($email) ?>"><span>Didn't get a code?</span><button type="submit">Resend code</button></form><?php else: ?><p class="resend-code"><span>Didn't get a code?</span><a href="auth.php?view=resend">Resend code</a></p><?php endif; ?><?php endif; ?>
<?php if ($view === 'login'): ?><p class="forgot"><a href="auth.php?view=forgot">Forgot password?</a><?php if (str_starts_with($error, 'Verify your email')): ?> · <a href="auth.php?view=resend">Get a verification code</a><?php endif; ?></p><?php endif; ?>
<nav class="account-nav" aria-label="Account navigation"><span><?= $view === 'login' ? 'New to Archispace?' : 'Already have an account?' ?></span><a class="outline-button" href="<?= $view === 'login' ? 'auth.php?view=register' : 'auth.php' ?>"><?= $view === 'login' ? 'Create an account' : 'Log in' ?></a></nav>
<?php if ($view === 'login'): ?>
<?php elseif ($view === 'register'): ?>
<?php else: ?><p class="return-link"><a href="auth.php">Back to log in</a><?php if ($view === 'reset'): ?> · <a href="auth.php?view=forgot">Request a new reset link</a><?php elseif ($view === 'forgot'): ?> · <a href="auth.php?view=resend">Get a verification code</a><?php endif; ?></p><?php endif; ?>
</div>
<footer class="account-footer"><span>© <?= date('Y') ?> Archispace</span><a href="help.php">Help center</a><button type="button" id="accountHelp">Privacy &amp; help</button></footer>
</section></main>
<dialog id="helpDialog"><div class="dialog-heading"><h2>Your account &amp; privacy</h2><button type="button" id="closeHelp" aria-label="Close help">×</button></div><p>ARCHIspace stores your name, email, hashed password, and verification status on the server. Working plans stay in this browser. Submitted review snapshots and uploaded blueprint images are stored on the server. Admins and assigned reviewers can access submitted designs.</p><p>Verification codes expire after 10 minutes and password reset links after one hour; you can always request a new one. Your session ends after 30 minutes of inactivity or 8 hours in total.</p><p>This concept-planning tool does not replace professional architecture or engineering advice. For account assistance, contact your project administrator.</p></dialog>
</body></html>
