<?php
/**
 * pages/back/entretiens/etat.php — situation des équipements en trois colonnes.
 * Attend : $board (['en_attente' => EntretienModel[], 'en_cours' => …, 'traite' => …])
 */
$icons = ['en_attente' => 'alert', 'en_cours' => 'wrench', 'traite' => 'check'];
$hints = [
    'en_attente' => 'Signalés, personne n’a encore commencé.',
    'en_cours'   => 'Un technicien est sur place.',
    'traite'     => 'Réparés ces 30 derniers jours.',
];
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_entretiens') ?>">Entretiens</a> / État</div>
        <h1>État des équipements</h1>
        <p>Chaque équipement avec son lieu : ce qui est réparé, en cours de réparation ou toujours en panne.</p>
    </div>
    <div class="top-actions">
        <a class="btn" href="<?= url('admin_entretiens') ?>"><?= icon('arrow-left') ?> Liste complète</a>
        <?php if (AuthController::hasRole('admin')): ?>
            <a class="btn btn-primary" href="<?= url('entretien_create') ?>"><?= icon('plus') ?> Nouvelle demande</a>
        <?php endif; ?>
    </div>
</div>

<div class="board">
    <?php foreach (EntretienModel::BOARD_LABELS as $key => $label): $items = $board[$key]; ?>
        <section class="p board-col board-<?= e($key) ?>" aria-labelledby="col-<?= e($key) ?>">
            <h2 id="col-<?= e($key) ?>"><?= icon($icons[$key], 16) ?> <?= e($label) ?> <span class="count"><?= count($items) ?></span></h2>
            <p class="muted"><?= e($hints[$key]) ?></p>
            <?php if (!$items): ?>
                <p class="empty">Aucun équipement ici.</p>
            <?php endif; ?>
            <?php foreach ($items as $e): ?>
                <a class="board-item" href="<?= url('entretien_show', ['id' => $e->getId()]) ?>">
                    <b><?= e($e->getEquipementNom()) ?></b>
                    <span class="place"><?= icon('map-pin', 13) ?> <?= e($e->getLieu() ?: 'Lieu non précisé') ?></span>
                    <small class="muted"><?= e($e->getCode()) ?> · <?= e($e->getTitre()) ?></small>
                    <?php if ($key === 'en_cours' && $e->getTechnicienNom()): ?><small class="muted">Technicien : <?= e($e->getTechnicienNom()) ?></small><?php endif; ?>
                    <?php if ($key === 'traite'): ?><small class="muted">Réparé le <?= e(format_date($e->getDateCloture())) ?></small><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>
</div>
