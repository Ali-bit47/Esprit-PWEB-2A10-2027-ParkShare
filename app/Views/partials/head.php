<?php /* partials/head.php — <head> du Back Office (seul le <title> change) */ ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title><?= e($title ?? 'Back Office') ?></title>
    <link rel="icon" type="image/png" href="<?= asset('img/favicon.png') ?>">

    <!-- ========== Feuilles de style ========== -->
    <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/back.css') ?>">
</head>
<body class="back">
