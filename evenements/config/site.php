<?php

declare(strict_types=1);

// Relie le module au site : même configuration, même session, même compte, mêmes menus.
require_once dirname(__DIR__, 2) . '/config/config.php';

// Mêmes règles de session que le index.php du site.
function ouvrirSession(array $options = []): void
{
    session_start($options + ['use_strict_mode' => 1, 'use_only_cookies' => 1, 'cookie_httponly' => 1, 'cookie_samesite' => 'Lax']);
}

// À appeler avant d’afficher une page : charge les fonctions des menus et vérifie le compte connecté.
function chargerSite(): void
{
    define('SITE_BASE', '../../'); // de evenements/public/ vers la racine du site
    if (!empty($_SESSION['user_id']) && time() - ($_SESSION['last_activity'] ?? 0) > SESSION_LIFETIME) {
        unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['nom'], $_SESSION['prenom'], $_SESSION['role'], $_SESSION['csrf_token']);
    }
    $_SESSION['last_activity'] = time();
    require_once dirname(__DIR__, 2) . '/app/helpers.php';
    spl_autoload_register(static function (string $classe): void {
        foreach (['Controllers', 'Models', 'Services'] as $dossier) {
            $fichier = dirname(__DIR__, 2) . "/app/$dossier/$classe.php";
            if (is_file($fichier)) {
                require_once $fichier;
                return;
            }
        }
    });
    AuthController::syncSession();
}

// Seul un compte du site qui a la permission « evenements.manage » peut gérer les événements.
function peutGererEvenements(): bool
{
    static $permissions;
    $permissions ??= require dirname(__DIR__, 2) . '/config/permissions.php';
    return !empty($_SESSION['user_id']) && in_array('evenements.manage', $permissions[$_SESSION['role'] ?? ''] ?? [], true);
}

// Amina et Youssef sont les participants de démonstration. Admin demande un compte administrateur du site.
function profilEvenements(): string
{
    $profil = $_SESSION['profil'] ?? 'Amina';
    return $profil === 'Youssef' || ($profil === 'Admin' && peutGererEvenements()) ? $profil : 'Amina';
}
