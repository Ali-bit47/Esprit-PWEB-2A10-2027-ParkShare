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
                'error' => self::friendlyError($mail->ErrorInfo . ' ' . $e->getMessage())
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'error' => 'Erreur inattendue : ' . $e->getMessage()
            ];
        }
    }

    /**
     * Traduit les refus SMTP courants en un message lisible par l'administrateur.
     * Le détail technique reste dans le journal PHP.
     */
    private static function friendlyError(string $detail): string
    {
        error_log('ParkShare EmailNotifier : ' . $detail);

        // Gmail : quota d'envoi quotidien du compte atteint (550 5.4.5).
        if (stripos($detail, 'sending limit') !== false || str_contains($detail, '5.4.5')) {
            return 'le compte Gmail d’envoi a atteint sa limite quotidienne d’emails fixée par Google. '
                . 'L’envoi redevient possible d’ici 24 heures : réessayez plus tard avec « Renvoyer l’email »';
        }
        // Identifiants refusés (mot de passe d'application révoqué ou erroné).
        if (stripos($detail, 'authenticate') !== false || str_contains($detail, '535')) {
            return 'le compte Gmail d’envoi a refusé la connexion. Vérifiez le mot de passe d’application dans config/mail.local.php';
        }
        // Pas de connexion au serveur (Internet coupé, port bloqué).
        if (stripos($detail, 'connect') !== false) {
            return 'impossible de joindre le serveur d’envoi. Vérifiez la connexion Internet puis réessayez';
        }
        return 'le serveur d’envoi a refusé le message. Réessayez plus tard';
    }
}
