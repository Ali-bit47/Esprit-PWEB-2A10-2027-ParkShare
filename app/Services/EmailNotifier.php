<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class EmailNotifier
{
    public static function send(string $to, string $subject, string $html, string $text): array
    {
        $local = __DIR__ . '/../../config/mail.local.php';

        if (is_file($local)) {
            require $local;
        }

        $host       = getenv('PS_MAIL_HOST');
        $port       = (int) (getenv('PS_MAIL_PORT') ?: 587);
        $username   = getenv('PS_MAIL_USERNAME');
        $password   = getenv('PS_MAIL_PASSWORD');
        $fromEmail  = getenv('PS_MAIL_FROM_EMAIL') ?: (string) $username;
        $fromName   = getenv('PS_MAIL_FROM_NAME') ?: 'ParkShare';
        $encryption = getenv('PS_MAIL_ENCRYPTION') ?: 'tls';

        if (
            $host === false || $host === '' ||
            $username === false || $username === '' ||
            $password === false || $password === ''
        ) {
            return [
                'ok' => false,
                'error' => 'Configuration SMTP incomplète (PS_MAIL_* variables d\'environnement).'
            ];
        }

        $lib = __DIR__ . '/../lib/phpmailer/src/';

        foreach (['Exception.php', 'PHPMailer.php', 'SMTP.php'] as $file) {
            if (!is_file($lib . $file)) {
                return [
                    'ok' => false,
                    'error' => 'Bibliothèque PHPMailer absente (app/lib/phpmailer/src/' . $file . ').'
                ];
            }

            require_once $lib . $file;
        }

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host       = $host;
            $mail->SMTPAuth   = true;
            $mail->Username   = $username;
            $mail->Password   = $password;
            $mail->SMTPSecure = $encryption;
            $mail->Port       = $port;
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom($fromEmail, $fromName);
            $mail->addAddress($to);
            $mail->addReplyTo($fromEmail, $fromName);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $html;
            $mail->AltBody = $text;

            $mail->send();

            return [
                'ok' => true,
                'error' => null
            ];
        } catch (Exception $e) {
            return [
                'ok' => false,
                'error' => 'Erreur PHPMailer : ' . $mail->ErrorInfo . ' (' . $e->getMessage() . ')'
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'error' => 'Erreur inattendue : ' . $e->getMessage()
            ];
        }
    }
}
