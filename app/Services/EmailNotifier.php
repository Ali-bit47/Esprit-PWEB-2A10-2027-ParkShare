<?php

/**
 * app/Services/EmailNotifier.php
 * Envoi d'emails transactionnels via PHPMailer (SMTP).
 *
 * Configuration via variables d'environnement (jamais committées) :
 *   PS_MAIL_HOST         Serveur SMTP (ex: smtp.gmail.com, smtp.mailtrap.io)
 *   PS_MAIL_PORT         Port SMTP (ex: 587, 465)
 *   PS_MAIL_USERNAME     Identifiant SMTP
 *   PS_MAIL_PASSWORD     Mot de passe SMTP / mot de passe d'application
 *   PS_MAIL_FROM_EMAIL   Adresse expéditeur
 *   PS_MAIL_FROM_NAME    Nom de l'expéditeur (défaut : ParkShare)
 *   PS_MAIL_ENCRYPTION   tls ou ssl (défaut : tls)
 *
 * Fichiers PHPMailer attendus dans app/lib/phpmailer/src/ :
 *   PHPMailer.php, SMTP.php, Exception.php
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class EmailNotifier
{
    /** Envoie un email HTML/texte. Retourne ['ok' => bool, 'error' => string|null]. */
    public static function send(string $to, string $subject, string $html, string $text): array
    {
        $host     = getenv('PS_MAIL_HOST');
        $port     = (int) (getenv('PS_MAIL_PORT') ?: 587);
        $username = getenv('PS_MAIL_USERNAME');
        $password = getenv('PS_MAIL_PASSWORD');
        $fromEmail = getenv('PS_MAIL_FROM_EMAIL') ?: 'noreply@parkshare.tn';
        $fromName  = getenv('PS_MAIL_FROM_NAME') ?: 'ParkShare';
        $encryption = getenv('PS_MAIL_ENCRYPTION') ?: 'tls';

        if ($host === false || $host === '' || $username === false || $username === '' || $password === false || $password === '') {
            return ['ok' => false, 'error' => 'Configuration SMTP incomplète (PS_MAIL_* variables d\'environnement).'];
        }

        // PHPMailer n'est chargé qu'au moment d'envoyer : s'il manque, l'envoi échoue
        // proprement au lieu de provoquer une erreur fatale sur la page appelante.
        if (!self::loadPhpMailer()) {
            return ['ok' => false, 'error' => 'PHPMailer est introuvable (fichiers attendus dans app/lib/phpmailer/src/).'];
        }

        $mail = new PHPMailer(true);

        try {
            // Serveur SMTP
            $mail->isSMTP();
            $mail->Host       = $host;
            $mail->SMTPAuth   = true;
            $mail->Username   = $username;
            $mail->Password   = $password;
            $mail->SMTPSecure = $encryption;
            $mail->Port       = $port;
            $mail->CharSet    = 'UTF-8';

            // Expéditeur / destinataire
            $mail->setFrom($fromEmail, $fromName);
            $mail->addAddress($to);

            // Contenu
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $html;
            $mail->AltBody = $text;

            $mail->send();
            return ['ok' => true, 'error' => null];
        } catch (Exception $e) {
            return ['ok' => false, 'error' => 'Erreur PHPMailer : ' . $mail->ErrorInfo . ' (' . $e->getMessage() . ')'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => 'Erreur inattendue : ' . $e->getMessage()];
        }
    }

    /** Charge les 3 fichiers de PHPMailer ; false si l'un d'eux est absent. */
    private static function loadPhpMailer(): bool
    {
        $dir = __DIR__ . '/../lib/phpmailer/src/';
        foreach (['Exception.php', 'PHPMailer.php', 'SMTP.php'] as $file) {
            if (!is_file($dir . $file)) {
                return false;
            }
        }
        foreach (['Exception.php', 'PHPMailer.php', 'SMTP.php'] as $file) {
            require_once $dir . $file;
        }
        return true;
    }
}
