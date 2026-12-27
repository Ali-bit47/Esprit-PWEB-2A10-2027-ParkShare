
<?php

/**
 * app/Services/EmailNotifier.php
 * Envoi d'emails transactionnels via PHPMailer (SMTP).
 *
 * Configuration via variables d'environnement :
 *   PS_MAIL_HOST
 *   PS_MAIL_PORT
 *   PS_MAIL_USERNAME
 *   PS_MAIL_PASSWORD
 *   PS_MAIL_FROM_EMAIL
 *   PS_MAIL_FROM_NAME
 *   PS_MAIL_ENCRYPTION
 *
 * Fichiers PHPMailer attendus dans app/lib/phpmailer/src/ :
 *   PHPMailer.php, SMTP.php, Exception.php
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class EmailNotifier
{
    /**
     * Envoie un email HTML/texte.
     * Retourne ['ok' => bool, 'error' => string|null].
     */
    public static function send(string $to, string $subject, string $html, string $text): array
    {
        $local = __DIR__ . '/../../config/mail.local.php';

        if (is_file($local)) {
            require $local;
        }

        $host        = getenv('PS_MAIL_HOST');
        $port        = (int) (getenv('PS_MAIL_PORT') ?: 465);
        $username    = getenv('PS_MAIL_USERNAME');
        $password    = getenv('PS_MAIL_PASSWORD');
        $fromEmail   = getenv('PS_MAIL_FROM_EMAIL') ?: 'onboarding@resend.dev';
        $fromName    = getenv('PS_MAIL_FROM_NAME') ?: 'ParkShare';
        $encryption  = getenv('PS_MAIL_ENCRYPTION') ?: 'ssl';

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
            // Configuration du serveur SMTP Resend
            $mail->isSMTP();
            $mail->Host       = $host;
            $mail->SMTPAuth   = true;
            $mail->Username   = $username;
            $mail->Password   = $password;
            $mail->SMTPSecure = $encryption;
            $mail->Port       = $port;
            $mail->CharSet    = 'UTF-8';

            // Expéditeur
            $mail->setFrom($fromEmail, $fromName);

            // Destinataire
            $mail->addAddress($to);

            // Adresse de réponse Gmail ParkShare
            $mail->addReplyTo('parksharebot@gmail.com', 'ParkShare');

            // Contenu de l'email
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $html;
            $mail->AltBody = $text;

            // Envoi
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
