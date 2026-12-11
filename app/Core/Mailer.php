<?php

namespace App\Core;

use App\Config\MailConfig;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mailer
{
    public static function send(string $toEmail, string $toName, string $subject, string $body): bool
    {
        require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = MailConfig::HOST;
            $mail->SMTPAuth = true;
            $mail->Username = MailConfig::USERNAME;
            $mail->Password = MailConfig::PASSWORD;
            $mail->SMTPSecure = MailConfig::ENCRYPTION;
            $mail->Port = MailConfig::PORT;

            $mail->setFrom(MailConfig::USERNAME, MailConfig::FROM_NAME);
            $mail->addAddress($toEmail, $toName);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $body;

            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("Mail Error: " . $mail->ErrorInfo);
            return false;
        }
    }
}
