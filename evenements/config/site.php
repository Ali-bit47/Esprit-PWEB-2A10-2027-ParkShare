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

// Numéro du compte connecté, en texte. « 0 » : visiteur.
function compteEvenements(): string
{
    return (string) (int) ($_SESSION['user_id'] ?? 0);
}

// La ligne (réservation, proposition) appartient-elle à ce compte ?
function memeCompte(mixed $proprietaire, string $compte): bool
{
    return $compte !== '0' && (string) $proprietaire === $compte;
}

// Nom, e-mail et téléphone viennent toujours de la table users du site. Null si le compte est supprimé.
function compteSite(mixed $id): ?array
{
    static $comptes = [];
    $id = (int) $id;
    if (!$id) return null;
    if (!array_key_exists($id, $comptes)) {
        require_once dirname(__DIR__, 2) . '/config/database.php';
        $recherche = Database::getConnexion()->prepare('SELECT prenom, nom, email, telephone FROM users WHERE id = ?');
        $recherche->execute([$id]);
        $comptes[$id] = $recherche->fetch() ?: null;
    }
    return $comptes[$id];
}

function nomCompte(mixed $id): string
{
    $compte = compteSite($id);
    return $compte ? trim($compte['prenom'] . ' ' . $compte['nom']) : 'Compte supprimé';
}

// Prépare la connexion et renvoie son adresse. $retour : page du module rouverte juste après.
function demanderConnexion(string $retour, string $raison): string
{
    $_SESSION['intended'] = 'evenements';
    $_SESSION['evenements_retour'] = $retour;
    flash('info', $raison);
    return url('login');
}

function exigerCompte(string $retour, string $raison = 'Connectez-vous pour accéder à cette page.'): void
{
    if (compteEvenements() !== '0') return;
    header('Location: ' . demanderConnexion($retour, $raison), true, 303);
    exit;
}

// Page affichée, avec ses paramètres : elle est rouverte après la connexion.
function pageDemandee(string $fichier): string
{
    return $fichier . '?' . http_build_query(array_filter($_GET, 'is_string'));
}
