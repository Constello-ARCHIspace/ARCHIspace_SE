<?php
declare(strict_types=1);
function smtpConfigured(array $smtp): bool {
    foreach(['host','username','password','from_email'] as $k)if(trim((string)($smtp[$k]??''))==='')return false;
    return true;
}
function sendAppMail(array $config,string $email,string $subject,string $body): void {
    $smtp=$config['smtp'];
    // Local development with SMTP not fully filled in: write the email to a git-ignored outbox file instead. Never in production.
    if(($config['environment']??'production')==='local' && !smtpConfigured($smtp)){
        $entry="==== ".gmdate('Y-m-d H:i:s')." UTC\nTo: $email\nSubject: $subject\n\n$body\n\n";
        if(file_put_contents(dirname(__DIR__).'/storage/mail-outbox.log',$entry,FILE_APPEND|LOCK_EX)===false)throw new RuntimeException('Local mail outbox not writable');
        return;
    }
    require_once dirname(__DIR__) . '/vendor/autoload.php';
    if(!in_array($smtp['encryption'],['tls','ssl'],true))throw new RuntimeException('SMTP TLS required');
    $mail=new PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();$mail->SMTPDebug=0;$mail->Timeout=15;
    $mail->Host=$smtp['host'];$mail->Port=(int)$smtp['port'];$mail->SMTPAuth=true;
    $mail->Username=$smtp['username'];$mail->Password=$smtp['password'];$mail->SMTPSecure=$smtp['encryption'];$mail->CharSet='UTF-8';
    $mail->setFrom($smtp['from_email'],$smtp['from_name']);$mail->addAddress($email);$mail->Subject=$subject;$mail->Body=$body;$mail->send();
}
