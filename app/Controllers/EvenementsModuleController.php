<?php
/**
 * app/Controllers/EvenementsModuleController.php
 * Ouvre le module Événements et réservations (dossier evenements/) depuis les menus du site.
 */
class EvenementsModuleController extends Controller
{
    /** Front Office : les événements à venir, vus comme un participant. */
    public function front(): void
    {
        if (($_SESSION['profil'] ?? '') === 'Admin') {
            unset($_SESSION['profil']);
        }
        $this->ouvrir('?page=evenements');
    }

    /** Back Office : la gestion des événements. */
    public function back(): void
    {
        AuthController::requirePermission('evenements.manage');
        $_SESSION['profil'] = 'Admin';
        $this->ouvrir('');
    }

    private function ouvrir(string $page): never
    {
        header('Location: evenements/public/index.php' . $page);
        exit;
    }
}
