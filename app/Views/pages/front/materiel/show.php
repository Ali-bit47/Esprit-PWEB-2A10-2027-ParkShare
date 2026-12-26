<link rel="stylesheet" href="<?= asset('css/materiel.css') ?>">
<div class="mat-page">
<?php /** Attend : $item (MaterielModel) */ ?>
<p class="crumb"><a href="<?= url('materiel') ?>"><?= icon('arrow-left', 14) ?> Retour aux équipements</a></p>

<div class="detail">
    <div class="detail-img">
        <?php if ($item->getImageUrl()): ?>
            <img src="<?= e($item->getImageUrl()) ?>" alt="<?= e($item->getNom()) ?>">
        <?php else: ?>
            <span class="eq-img-empty"><?= icon('box', 56) ?><small>Pas encore de photo</small></span>
        <?php endif; ?>
    </div>
    <div class="p detail-info">
        <span class="eq-cat"><?= e($item->getCategorieNom()) ?></span>
        <h1><?= e($item->getNom()) ?></h1>
        <p><span class="badge <?= e($item->getEtatBadge()) ?>"><?= e($item->getEtatLabel()) ?></span></p>
        <dl class="dl">
            <dt>Parking</dt><dd><?= icon('map-pin', 15) ?> <?= e($item->getEmplacement() ?: '—') ?></dd>
            <dt>Quantité installée</dt><dd><?= $item->getQuantite() ?> unité(s)</dd>
            <dt>Description</dt><dd><?= e($item->getDescription() ?: '—') ?></dd>
        </dl>
    </div>
</div>
</div>
