<?php
/**
 * app/Views/layout.php — layout du FRONT OFFICE
 * Assemble les blocs communs (includes/) autour du contenu propre à chaque page.
 * Variables fournies par Controller::render() : $title, $currentPage, $content, $extraScripts
 */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php require __DIR__ . '/includes/head.php'; ?>
</head>
<body class="front" id="top">
<?php require __DIR__ . '/includes/navbar.php'; ?>

<main class="site-main">
    <?php require __DIR__ . '/pages/shared/_toasts.php'; ?>

    <?= $content ?>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
<?php require __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
