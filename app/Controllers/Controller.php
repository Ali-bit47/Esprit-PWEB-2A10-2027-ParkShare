<?php
/**
 * app/Controllers/Controller.php
 * Contrôleur de base : connexion à la base + rendu des vues dans le bon layout.
 *
 * render() capture le HTML de la vue (app/Views/pages/...) dans $content,
 * puis inclut layout.php (Front Office) ou layout_admin.php (Back Office)
 * qui assemble les blocs communs (includes/ et partials/).
 */

require_once __DIR__ . '/../../config/database.php';

abstract class Controller
{
    protected PDO $db;

    /** Clé de la page courante (lien actif de la navbar / sidebar) */
    protected string $page = 'home';

    /** Titre affiché dans <title> */
    protected string $title = APP_NAME;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    /**
     * @param string $view    chemin de la vue sans .php, relatif à app/Views/pages (ex : 'back/users/index')
     * @param array  $data    variables transmises à la vue
     * @param string $layout  'front' (layout.php) ou 'admin' (layout_admin.php)
     */
    protected function render(string $view, array $data = [], string $layout = 'front'): void
    {
        $content      = $this->capture(__DIR__ . '/../Views/pages/' . $view . '.php', $data);
        $title        = ($data['title'] ?? $this->title) . ' · ' . APP_NAME;
        $currentPage  = $data['currentPage'] ?? $this->page;
        $extraScripts = $data['extraScripts'] ?? [];

        require __DIR__ . '/../Views/' . ($layout === 'admin' ? 'layout_admin.php' : 'layout.php');
    }

    /** Renvoie uniquement le HTML d'une vue, sans layout (réponses à la recherche dynamique). */
    protected function partial(string $view, array $data = []): void
    {
        echo $this->capture(__DIR__ . '/../Views/pages/' . $view . '.php', $data);
    }

    /** Exécute une vue et retourne son HTML (variables extraites de $data). */
    private function capture(string $file, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }

    /** Page d'erreur (403, 404, 405) avec le bon code HTTP. */
    public function abort(int $code, string $message = ''): never
    {
        http_response_code($code);
        $layout = AuthController::can('backoffice') ? 'admin' : 'front';
        $this->render('errors/error', [
            'title'   => 'Erreur ' . $code,
            'code'    => $code,
            'message' => $message,
        ], $layout);
        exit;
    }

    /** Refuse toute méthode autre que POST (suppression, blocage, déconnexion...). */
    protected function requirePost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->abort(405, 'Cette action doit être envoyée par un formulaire.');
        }
    }

    /** Vérifie le jeton CSRF d'un formulaire POST, sinon arrête la requête. */
    protected function requireCsrf(): void
    {
        if (!AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $this->abort(403, 'Jeton de sécurité invalide. Rechargez la page et réessayez.');
        }
    }

    protected function isPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }
}
