<?php
/**
 * app/Controllers/HomeController.php
 * Page d'accueil du Front Office (publique).
 */

class HomeController extends Controller
{
    protected string $page = 'home';

    // index.php?action=home
    public function index(): void
    {
        $this->render('front/home', [
            'title'        => 'Accueil',
            
        ]);
    }
}
