<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../lib/PHPMailer/Exception.php';
require_once __DIR__ . '/../lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../lib/PHPMailer/SMTP.php';

// Builds a full link to this site, without hardcoding any host or port.
function app_url($path) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $scheme . '://' . $_SERVER['HTTP_HOST'] . $path;
}

// Appends a line to uploads/mail-log.txt (used when mail is off, and to record failures).
function mail_log($text) {
    file_put_contents(
        __DIR__ . '/../uploads/mail-log.txt',
        "=== " . date('Y-m-d H:i:s') . " ===\n" . $text . "\n\n",
        FILE_APPEND | LOCK_EX
    );
}

// Sends one plain-text email. Returns true on success, false on failure.
function send_mail($to, $subject, $body) {
    $config = require __DIR__ . '/mail-config.php';

    // Mail switched off: just log it (handy while developing)
    if (empty($config['enabled'])) {
        mail_log("To: $to\nSubject: $subject\n\n$body");
        return true;
    }

    $mail = new PHPMailer(true); // true = throw exceptions on errors
    try {
        $mail->isSMTP();
        $mail->Host = $config['host'];
        $mail->Port = $config['port'];
        $mail->SMTPAuth = true;
        $mail->Username = $config['username'];
        $mail->Password = $config['password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Timeout = 10; // do not make the user wait long if the mail server is unreachable
        $mail->CharSet = 'UTF-8';

        $mail->setFrom($config['from_email'], $config['from_name']);
        $mail->addAddress($to);
        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body = $body;

        $mail->send();
        return true;
    } catch (Exception $e) {
        mail_log("FAILED to send to $to (subject: $subject)\nError: " . $mail->ErrorInfo);
        return false;
    }
}