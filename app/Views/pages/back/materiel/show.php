<?php
$stateLabels = ['en_service' => 'En service', 'en_panne' => 'En panne', 'hors_service' => 'Hors service'];
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('materiel') ?>">Matériel</a> / Fiche</div>
        <h1><?= e($material->getNom()) ?></h1>
        <p>Référence <?= e($material->getReference()) ?></p>
    </div>
    <div class="top-actions">
        <a class="btn" href="<?= url('materiel_edit', ['id' => $material->getId()]) ?>"><?= icon('edit') ?> Modifier</a>
        <a class="btn" href="<?= url('materiel') ?>"><?= icon('arrow-left') ?> Retour au matériel</a>
    </div>
</div>

<div class="p">
    <div class="z"><span>Catégorie</span><a href="<?= url('categorie_materiel_show', ['id' => $material->getCategorieId()]) ?>"><?= e($material->getCategorieNom()) ?></a></div>
    <div class="z"><span>Quantité</span><b><?= $material->getQuantite() ?></b></div>
    <div class="z"><span>État</span><span class="badge badge-<?= e($material->getEtat()) ?>"><?= e($stateLabels[$material->getEtat()] ?? $material->getEtat()) ?></span></div>
    <div class="z"><span>Emplacement</span><span><?= e($material->getEmplacement() ?: '—') ?></span></div>
    <div class="z"><span>Ajouté le</span><span><?= e(format_date($material->getCreatedAt(), true)) ?></span></div>
    <div class="z"><span>Dernière modification</span><span><?= e(format_date($material->getUpdatedAt(), true)) ?></span></div>
    <div class="section-title">Description</div>
    <p><?= nl2br(e($material->getDescription() ?: 'Aucune description.')) ?></p>
    <form class="inline js-confirm" method="POST" action="<?= url('materiel_delete') ?>" data-confirm="Supprimer <?= e($material->getNom()) ?> ?" data-confirm-label="Supprimer" data-danger="1">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $material->getId() ?>">
        <button type="submit" class="btn btn-danger"><?= icon('trash') ?> Supprimer</button>
    </form>
</div>