<?php
/**
 * app/Controllers/HomeController.php
 * Page d'accueil du Front Office (publique).
 */

class HomeController extends Controller
{
    use AllowsMap;

    protected string $page = 'home';

    // index.php?action=home
    public function index(): void
    {
        $this->allowMap();
        $this->render('front/home', [
            'title'        => 'Trouvez une place de parking à Tunis',
            'home'         => PlaceModel::homeData(),
        ]);
    }
}
