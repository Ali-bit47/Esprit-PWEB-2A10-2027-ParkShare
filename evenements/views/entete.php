<?php
// Barres du site autour du module, dans une fonction pour ne pas mélanger leurs variables avec celles de la page.
// Attend $admin et $page. $sousMenu = false cache le menu du module.
(static function (bool $admin, string $page, bool $sousMenu): void {
    $currentPage = $admin ? 'admin_evenements' : 'evenements';
    $vues = dirname(__DIR__, 2) . '/app/Views/';
    if ($admin) {
        require $vues . 'partials/sidebar.php';
        echo '<div class="main">';
        require $vues . 'partials/header.php';
    } else {
        require $vues . 'includes/navbar.php';
    }
    if ($sousMenu) {
        require __DIR__ . '/sous-menu.php';
    }
})($admin, $page ?? '', $sousMenu ?? true);
