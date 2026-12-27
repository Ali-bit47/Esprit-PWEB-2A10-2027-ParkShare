<?php

declare(strict_types=1);

// Styles des menus et du pied de page du site, limités à ces éléments.
// Toute modification des CSS communs s’applique donc aussi au module, sans toucher au reste de ses pages.
header('Content-Type: text/css; charset=UTF-8');
header('Cache-Control: public, max-age=604800');
$css = '';
foreach (['base', ($_GET['espace'] ?? '') === 'back' ? 'back' : 'front'] as $feuille) {
    $css .= file_get_contents(dirname(__DIR__, 2) . "/app/Views/assets/css/$feuille.css") . "\n";
}
$css = str_replace('url(../', 'url(../../app/Views/assets/', $css);
// Les polices et les couleurs servent à toute la page.
preg_match_all('/@font-face\s*\{[^}]*\}|:root\s*\{[^}]*\}/', $css, $communs);
echo implode("\n", $communs[0]), "\n";
// Le reste s’arrête au contenu du module.
echo '@scope (html) to (body > :not(.topnav, .footer, .back-to-top, .sidebar, .main), .main > :not(.header, .foot)) {', str_replace($communs[0], '', $css), "}\n";
