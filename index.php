<?php
/**
 * index.php — point d'entrée unique de ParkShare.
 * Ordre imposé par le workshop « Sessions et Sécurité » :
 *   1. configuration sécurisée de la session + session_start()
 *   2. expiration de la session après inactivité
 *   3. en-têtes HTTP de sécurité
 *   4. require_once des fichiers de l'application
 *   5. routage : index.php?action=...
 */
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

// ------------------------------------------------------------
// 1. Session sécurisée (les ini_set doivent précéder session_start)
// ------------------------------------------------------------
ini_set('session.use_strict_mode', '1');    // refuse les identifiants de session non générés par le serveur
ini_set('session.use_only_cookies', '1');   // l'identifiant ne passe jamais dans l'URL
ini_set('session.cookie_httponly', '1');    // cookie invisible pour JavaScript (vol de session via XSS)
ini_set('session.cookie_samesite', 'Lax');  // limite le CSRF
// ini_set('session.cookie_secure', '1');   // à activer si le site est servi en HTTPS
session_start();

// ------------------------------------------------------------
// 2. Expiration après SESSION_LIFETIME secondes d'inactivité
// ------------------------------------------------------------
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_LIFETIME)) {
    $wasLogged = !empty($_SESSION['user_id']);
    $_SESSION = [];
    session_destroy();
    session_start();
    if ($wasLogged) {
        $_SESSION['flash'][] = ['type' => 'info', 'message' => 'Votre session a expiré après 30 minutes d’inactivité. Reconnectez-vous.'];
    }
}
$_SESSION['last_activity'] = time();

// ------------------------------------------------------------
// 3. En-têtes HTTP de sécurité
// ------------------------------------------------------------
header('X-Frame-Options: DENY');                                   // anti clickjacking
header('X-Content-Type-Options: nosniff');                         // empêche le MIME-sniffing
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:");
header('Cache-Control: no-store');                                 // pages protégées non réaffichées après déconnexion (bouton Précédent)

// ------------------------------------------------------------
// 4. Chargement de l'application
// ------------------------------------------------------------
require_once __DIR__ . '/app/helpers.php';
require_once __DIR__ . '/evenements/controllers/Moderation.php';
modererRequete(); // gros mots remplacés par des étoiles dans tous les champs envoyés

// Chargement automatique des classes : app/Controllers/X.php ou app/Models/X.php
spl_autoload_register(function (string $class): void {
    foreach (['Controllers', 'Models', 'Services'] as $folder) {
        $file = __DIR__ . '/app/' . $folder . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

// Le rôle et le statut sont relus en base à chaque requête :
// un compte bloqué, supprimé ou dont le rôle a changé est pris en compte immédiatement.
AuthController::syncSession();

// ------------------------------------------------------------
// 5. Routage
// ------------------------------------------------------------
$routes = require __DIR__ . '/app/routes.php';
$action = (string) ($_GET['action'] ?? 'home');

if (!isset($routes[$action])) {
    (new HomeController())->abort(404, 'La page demandée n’existe pas.');
}

[$controllerName, $method] = $routes[$action];
$param = $routes[$action][2] ?? null;

$controller = new $controllerName();
$param === null ? $controller->$method() : $controller->$method($param);
