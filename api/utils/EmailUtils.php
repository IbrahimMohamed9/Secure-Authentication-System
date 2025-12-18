<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class EmailUtils
{
    public static function sendEmail($to, $toName, $subject, $htmlBody, $textBody)
    {
        $SMTP_HOST = SMTP_HOST;
        $SMTP_PORT = SMTP_PORT;
        $SMTP_USERNAME = SMTP_USERNAME;
        $SMTP_PASSWORD = SMTP_PASSWORD;
        $SMTP_FROM = $SMTP_USERNAME;
        $SMTP_FROM_NAME = 'SSSD Application';

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = $SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = $SMTP_USERNAME;
            $mail->Password = $SMTP_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = $SMTP_PORT;

            $mail->setFrom($SMTP_FROM, $SMTP_FROM_NAME);
            $mail->addAddress($to, $toName);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = $textBody;

            $result = $mail->send();

            return $result;
        } catch (Exception $e) {
            $errorMsg = "Email sending failed: {$mail->ErrorInfo}";
            error_log($errorMsg);

            return false;
        }
    }
}
