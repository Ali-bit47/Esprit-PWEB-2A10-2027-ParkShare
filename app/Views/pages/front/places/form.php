<?php
$isEdit = $mode === 'edit';
$action = $isEdit ? url('place_edit', ['id' => $place->getId()]) : url('place_create');
?>
<div class="wrap page">
    <div class="page-head">
        <div>
            <p class="crumb"><a href="<?= url('my_places') ?>">Mes places</a> / <?= $isEdit ? 'Modifier' : 'Publier' ?></p>
            <h1><?= $isEdit ? 'Modifier une place' : 'Publier une place de parking' ?></h1>
            <p>Renseignez les informations visibles par les automobilistes.</p>
        </div>
    </div>

    <div class="card">
        <?php require __DIR__ . '/../../shared/_errors.php'; ?>
        <form method="POST" action="<?= $action ?>" autocomplete="off">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="field full">
                    <label for="title">Titre</label>
                    <input class="input <?= invalid($errors, 'title') ?>" type="text" id="title" name="title" value="<?= old($old, 'title') ?>">
                    <?= field_error($errors, 'title') ?>
                </div>
                <div class="field full">
                    <label for="description">Description</label>
                    <textarea class="input <?= invalid($errors, 'description') ?>" id="description" name="description" rows="5"><?= old($old, 'description') ?></textarea>
                    <?= field_error($errors, 'description') ?>
                </div>
                <div class="field full">
                    <label for="address">Adresse</label>
                    <input class="input <?= invalid($errors, 'address') ?>" type="text" id="address" name="address" value="<?= old($old, 'address') ?>">
                    <?= field_error($errors, 'address') ?>
                </div>
                <div class="field">
                    <label for="city">Ville</label>
                    <input class="input <?= invalid($errors, 'city') ?>" type="text" id="city" name="city" value="<?= old($old, 'city') ?>">
                    <?= field_error($errors, 'city') ?>
                </div>
                <div class="field">
                    <label for="hourly_rate">Tarif par heure (DT)</label>
                    <input class="input <?= invalid($errors, 'hourly_rate') ?>" type="text" id="hourly_rate" name="hourly_rate" inputmode="decimal" value="<?= old($old, 'hourly_rate') ?>" placeholder="2,500">
                    <?= field_error($errors, 'hourly_rate') ?>
                </div>
            </div>
            <div class="form-actions">
                <a class="btn" href="<?= url('my_places') ?>"><?= icon('x') ?> Annuler</a>
                <button class="btn btn-primary" type="submit"><?= icon($isEdit ? 'check' : 'plus') ?> <?= $isEdit ? 'Enregistrer' : 'Publier la place' ?></button>
            </div>
        </form>
    </div>
</div>
