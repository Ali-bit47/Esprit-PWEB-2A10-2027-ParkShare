<?php
/**
 * app/Views/layout_admin.php — layout du BACK OFFICE
 * Volontairement différent du Front Office (barre latérale sombre) pour que l'administrateur
 * sache immédiatement qu'il est dans un autre espace.
 * Variables fournies par Controller::render() : $title, $currentPage, $content, $extraScripts
 */
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/sidebar.php';
?>
<!-- ========== main-wrapper start ========== -->
<div class="main">
    <?php require_once __DIR__ . '/partials/header.php'; ?>

    <div class="content">
        <?php require __DIR__ . '/pages/shared/_toasts.php'; ?>

        <?= $content ?>
    </div>

    <?php require_once __DIR__ . '/partials/footer.php'; ?>
</div>
<!-- ========== main-wrapper end ========== -->
<?php require_once __DIR__ . '/partials/scripts.php'; ?>
