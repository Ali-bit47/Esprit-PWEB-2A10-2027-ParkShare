<?php
/**
 * pages/back/interventions/work_form.php — modifier un travail effectué.
 * Attend : $entretien, $work, $description, $errors
 */
$id = $entretien->getId();
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('mes_interventions') ?>">Mes interventions</a> / <a href="<?= url('intervention', ['id' => $id]) ?>"><?= e($entretien->getCode()) ?></a> / Modifier un travail</div>
        <h1>Modifier un travail</h1>
        <p><?= e($entretien->getCode()) ?> · <?= e($entretien->getTitre()) ?></p>
    </div>
</div>

<div class="p">
    <form method="POST" action="<?= url('travail_edit', ['id' => (int) $work['id']]) ?>">
        <?= csrf_field() ?>
        <div class="field full">
            <label for="description">Ce que j’ai fait pour réparer</label>
            <textarea class="input <?= invalid($errors, 'description') ?>" id="description" name="description" rows="5" maxlength="1000"><?= e($description) ?></textarea>
            <?= field_error($errors, 'description') ?>
        </div>
        <div class="form-actions">
            <a class="btn" href="<?= url('intervention', ['id' => $id]) ?>"><?= icon('x') ?> Annuler</a>
            <button type="submit" class="btn btn-primary"><?= icon('check') ?> Enregistrer</button>
        </div>
    </form>
</div>
