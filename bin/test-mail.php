<?php
declare(strict_types=1);
// Usage: php bin/test-mail.php you@example.com
// Sends one test email with the SMTP settings in config.php and reports the result.
require dirname(__DIR__) . '/app/Mailer.php';
$config = require dirname(__DIR__) . '/config.php';
$to = $argv[1] ?? '';
if (!filter_var($to, FILTER_VALIDATE_EMAIL)) { fwrite(STDERR, "Usage: php bin/test-mail.php you@example.com\n"); exit(2); }
if (!smtpConfigured($config['smtp'])) { fwrite(STDERR, "SMTP is not fully set up: fill in host, username, password and from_email in config.php.\n"); exit(1); }
try {
    sendAppMail($config, $to, 'ARCHIspace test email', "This is a test from ARCHIspace. If you can read this, email sending works.");
    echo "Sent. Check the inbox (and spam folder) of $to.\n";
} catch (Throwable $e) {
    // PHPMailer's message names the failing step (connect, authenticate, sender) without printing the password.
    fwrite(STDERR, "Sending failed: " . $e->getMessage() . "\n");
    exit(1);
}
