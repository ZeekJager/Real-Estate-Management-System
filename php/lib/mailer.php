<?php
/* Outgoing email (SMTP via PHPMailer) and SMS (Txtlocal), configured from the environment. */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../sign_up_page/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../sign_up_page/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../sign_up_page/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

/** Returns a PHPMailer instance already configured for the app's SMTP account. */
function make_mailer(): PHPMailer
{
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = env('MAIL_HOST', 'smtp.gmail.com');
    $mail->SMTPAuth   = true;
    $mail->Username   = env('MAIL_USERNAME', '');
    $mail->Password   = env('MAIL_PASSWORD', '');
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = (int) env('MAIL_PORT', '587');
    $mail->CharSet    = 'UTF-8';
    $mail->setFrom(env('MAIL_FROM_ADDRESS', env('MAIL_USERNAME', '')), env('MAIL_FROM_NAME', 'EthioHomes'));
    return $mail;
}

/**
 * Sends an SMS through Txtlocal. Returns false (without throwing) when SMS is
 * not configured, so local development works without an SMS account.
 */
function send_sms(string $numbers, string $message): bool
{
    $username = env('TXTLOCAL_USERNAME');
    $hash = env('TXTLOCAL_HASH');
    if (!$username || !$hash) {
        return false;
    }

    $ch = curl_init('https://api.txtlocal.com/send/');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query([
            'username' => $username,
            'hash'     => $hash,
            'message'  => $message,
            'sender'   => env('TXTLOCAL_SENDER', 'EthioHomes'),
            'numbers'  => $numbers,
            'test'     => env('TXTLOCAL_TEST_MODE', '0'),
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
    ]);
    $result = curl_exec($ch);
    curl_close($ch);

    return $result !== false;
}
