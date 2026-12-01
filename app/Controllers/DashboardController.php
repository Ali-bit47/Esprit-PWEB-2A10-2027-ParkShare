<?php
/**
 * app/Controllers/DashboardController.php
 * Tableau de bord du Back Office (admin et technicien).
 * Les indicateurs « utilisateurs » viennent de la base ; les blocs des autres modules
 * affichent des données de démonstration en attendant leur intégration.
 */

class DashboardController extends Controller
{
    protected string $page = 'admin';

    // index.php?action=admin
    public function index(): void
    {
        AuthController::requirePermission('dashboard.view');


        $latest = array_map(
            fn(array $row) => UserModel::fromArray($row),
            $this->db->query('SELECT * FROM users ORDER BY created_at DESC, id DESC LIMIT 5')->fetchAll()
        );

        $this->render('back/dashboard', [
            'title'  => 'Tableau de bord',
            'stats'  => (new AuthController())->userStats(),
            'latest' => $latest,
        ], 'admin');
    }
}
