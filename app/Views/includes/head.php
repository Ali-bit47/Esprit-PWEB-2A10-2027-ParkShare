<?php /* includes/head.php — contenu de <head> commun au Front Office (seul le <title> change) */ ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="ParkShare : réservez une place de parking privée à Tunis, louez votre place inutilisée.">
    <title><?= e($title ?? APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="<?= asset('img/favicon.png') ?>">

    <!-- ========== Feuilles de style ========== -->
    <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/front.css') ?>">
