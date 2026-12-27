<?php
/** pages/back/entretiens/form.php — création / modification. Attend : $mode, $entretien, $equipements, $old, $errors */
$isEdit = $mode === 'edit';
$action = $isEdit ? url('entretien_edit', ['id' => $entretien->getId()]) : url('entretien_create');
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_entretiens') ?>">Entretiens</a> / <?= $isEdit ? e($entretien->getCode()) : 'Nouvelle demande' ?></div>
        <h1><?= $isEdit ? 'Modifier la demande ' . e($entretien->getCode()) : 'Nouvelle demande d’entretien' ?></h1>
        <p>Indiquez l’élément du parking à réparer et décrivez le problème.</p>
    </div>
</div>

<div class="p">
    <form method="POST" action="<?= $action ?>">
        <?= csrf_field() ?>
        <?php require __DIR__ . '/../../shared/_entretien_fields.php'; ?>
        <div class="form-actions">
            <a class="btn" href="<?= $isEdit ? url('entretien_show', ['id' => $entretien->getId()]) : url('admin_entretiens') ?>"><?= icon('x') ?> Annuler</a>
            <button type="submit" class="btn btn-primary"><?= icon($isEdit ? 'check' : 'plus') ?> <?= $isEdit ? 'Enregistrer' : 'Créer la demande' ?></button>
        </div>
    </form>
</div>
