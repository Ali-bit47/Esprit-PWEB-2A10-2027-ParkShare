<?php

declare(strict_types=1);

// Configuration globale de ParkShare
require_once dirname(__DIR__, 2) . '/config/config.php';

date_default_timezone_set('Africa/Tunis');

// Démarrage sécurisé de la session commune
function ouvrirSession(array $options = []): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (headers_sent($fichier, $ligne)) {
        throw new RuntimeException(
            "Impossible de démarrer la session : contenu envoyé dans $fichier à la ligne $ligne."
        );
    }

    $options = $options + [
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'cookie_httponly' => 1,
        'cookie_samesite' => 'Lax'
    ];

    session_start($options);
}

// Chargement du site principal
function chargerSite(): void
{
    if (!defined('SITE_BASE')) {
        define('SITE_BASE', '../../');
    }

    if (
        !empty($_SESSION['user_id']) &&
        time() - ($_SESSION['last_activity'] ?? 0) > SESSION_LIFETIME
    ) {
        unset(
            $_SESSION['user_id'],
            $_SESSION['username'],
            $_SESSION['nom'],
            $_SESSION['prenom'],
            $_SESSION['role'],
            $_SESSION['csrf_token']
        );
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

// Vérification des permissions
function peutGererEvenements(): bool
{
    static $permissions;

    $permissions ??= require dirname(__DIR__, 2) . '/config/permissions.php';

    return !empty($_SESSION['user_id'])
        && in_array(
            'evenements.manage',
            $permissions[$_SESSION['role'] ?? ''] ?? [],
            true
        );
}

// Identifiant du compte connecté
function compteEvenements(): string
{
    return (string) (int) ($_SESSION['user_id'] ?? 0);
}

// Vérification de propriété
function memeCompte(mixed $proprietaire, string $compte): bool
{
    return $compte !== '0' && (string) $proprietaire === $compte;
}

// Récupération des informations du compte principal
function compteSite(mixed $id): ?array
{
    static $comptes = [];

    $id = (int) $id;

    if (!$id) {
        return null;
    }

    if (!array_key_exists($id, $comptes)) {
        require_once dirname(__DIR__, 2) . '/config/database.php';

        $recherche = Database::getConnexion()->prepare(
            'SELECT prenom, nom, email, telephone FROM users WHERE id = ?'
        );

        $recherche->execute([$id]);
        $comptes[$id] = $recherche->fetch() ?: null;
    }

    return $comptes[$id];
}

function nomCompte(mixed $id): string
{
    $compte = compteSite($id);

    return $compte
        ? trim($compte['prenom'] . ' ' . $compte['nom'])
        : 'Compte supprimé';
}

// Redirection vers la connexion
function demanderConnexion(string $retour, string $raison): string
{
    $_SESSION['intended'] = 'evenements';
    $_SESSION['evenements_retour'] = $retour;

    flash('info', $raison);

    return url('login');
}

function exigerCompte(
    string $retour,
    string $raison = 'Connectez-vous pour accéder à cette page.'
): void {
    if (compteEvenements() !== '0') {
        return;
    }

    header('Location: ' . demanderConnexion($retour, $raison), true, 303);
    exit;
}

// Page demandée
function pageDemandee(string $fichier): string
{
    return $fichier . '?' . http_build_query(
        array_filter($_GET, 'is_string')
    );
}
