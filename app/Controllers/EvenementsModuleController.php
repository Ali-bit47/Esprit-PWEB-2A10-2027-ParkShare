<?php
/**
 * app/Controllers/EvenementsModuleController.php
 * Ouvre le module Événements et réservations (dossier evenements/) depuis les menus du site.
 */
class EvenementsModuleController extends Controller
{
    /** Front Office : l’accueil des événements, ou la page du module demandée avant la connexion. */
    public function front(): void
    {
        $retour = (string) ($_SESSION['evenements_retour'] ?? '');
        unset($_SESSION['evenements_retour']);
        $this->ouvrir($retour !== '' && AuthController::isAuthenticated() ? $retour : 'index.php');
    }

    /** Back Office : la gestion des événements. */
    public function back(): void
    {
        AuthController::requirePermission('evenements.manage');
        $this->ouvrir('index.php?page=gestion');
    }

    private function ouvrir(string $page): never
    {
        header('Location: evenements/public/' . $page);
        exit;
    }
}
