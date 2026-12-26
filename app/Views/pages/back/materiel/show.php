<link rel="stylesheet" href="<?= asset('css/materiel.css') ?>">
<?php
/**
 * pages/back/materiel/show.php — fiche détaillée d'un matériel.
 * Attend : $item (MaterielModel)
 */
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_materiel') ?>">Matériel</a> / Fiche</div>
        <h1><?= e($item->getNom()) ?></h1>
        <p>Référence <?= e($item->getReference()) ?> · ajouté le <?= e(format_date($item->getCreatedAt(), true)) ?></p>
    </div>
    <a class="btn" href="<?= url('admin_materiel') ?>"><?= icon('arrow-left') ?> Retour à la liste</a>
</div>

<div class="two">
    <div class="p">
        <h2>Informations</h2>
        <dl class="dl">
            <dt>Référence</dt><dd><?= e($item->getReference()) ?></dd>
            <dt>Nom</dt><dd><?= e($item->getNom()) ?></dd>
            <dt>Catégorie</dt><dd><a class="btn-link" href="<?= url('admin_materiel', ['categorie' => $item->getCategorieId()]) ?>"><?= e($item->getCategorieNom()) ?></a></dd>
            <dt>État</dt><dd><span class="badge <?= e($item->getEtatBadge()) ?>"><?= e($item->getEtatLabel()) ?></span></dd>
            <dt>Quantité</dt><dd><?= $item->getQuantite() ?></dd>
            <dt>Prix unitaire</dt><dd><?= $item->getPrixUnitaire() !== null ? e(number_format((float) $item->getPrixUnitaire(), 3, ',', ' ')) . ' TND' : '—' ?></dd>
            <dt>Emplacement</dt><dd><?= e($item->getEmplacement() ?: '—') ?></dd>
            <dt>Date d’acquisition</dt><dd><?= e(format_date($item->getDateAcquisition())) ?></dd>
            <dt>Description</dt><dd><?= e($item->getDescription() ?: '—') ?></dd>
        </dl>
    </div>

    <div>
        <div class="p idcard">
            <?php if ($item->getImageUrl()): ?>
                <img class="show-img" src="<?= e($item->getImageUrl()) ?>" alt="<?= e($item->getNom()) ?>">
            <?php else: ?>
                <div class="avatar"><?= icon('box', 24) ?></div>
            <?php endif; ?>
            <h2><?= e($item->getNom()) ?></h2>
            <div class="muted"><?= e($item->getCategorieNom()) ?></div>
            <div class="badges"><span class="badge <?= e($item->getEtatBadge()) ?>"><?= e($item->getEtatLabel()) ?></span></div>
            <div class="stack">
                <a class="btn btn-primary btn-block" href="<?= url('materiel_edit', ['id' => $item->getId()]) ?>"><?= icon('edit') ?> Modifier</a>
                <form class="js-confirm" method="POST" action="<?= url('materiel_delete') ?>"
                      data-confirm="Supprimer définitivement « <?= e($item->getNom()) ?> » ?" data-confirm-label="Supprimer" data-danger="1">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $item->getId() ?>">
                    <button type="submit" class="btn btn-danger btn-block"><?= icon('trash') ?> Supprimer</button>
                </form>
            </div>
        </div>
    </div>
</div>
