<?php
/**
 * pages/front/module.php — page d'attente d'un module en cours d'intégration.
 * Attend : $name, $entities, $search (ou null), $searchErrors
 */
?>
<div class="wrap">
    <div class="module-box">
        <div class="icon"><?= icon('parking', 26) ?></div>
        <h1><?= e($name) ?></h1>

        <?php if ($search !== null): ?>
            <?php if ($searchErrors): ?>
                <?php foreach ($searchErrors as $msg): ?>
                    <p class="form-message" role="alert"><?= icon('alert') ?> <span><?= e($msg) ?></span></p>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="form-message ok"><?= icon('check-circle') ?> <span>Recherche : <?= e($search['lieu']) ?>, le <?= e($search['date']) ?>, pendant <?= e($search['duree']) ?> h.</span></p>
            <?php endif; ?>
        <?php endif; ?>

        <p>Ce module (entités <b><?= e($entities) ?></b>) est développé par un autre membre de l’équipe
           et sera branché ici lors de l’intégration Git.</p>
        <p>Pour l’intégrer : créer son contrôleur dans <code>app/Controllers</code>, ses vues dans
           <code>app/Views/pages/front</code>, puis remplacer sa ligne dans <code>app/routes.php</code>.</p>
        <a class="btn btn-primary" href="<?= url('home') ?>"><?= icon('home') ?> Retour à l’accueil</a>
    </div>
</div>
