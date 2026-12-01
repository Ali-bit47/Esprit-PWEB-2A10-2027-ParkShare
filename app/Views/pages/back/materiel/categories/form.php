<?php
$isEdit = $mode === 'edit';
$action = $isEdit ? url('categorie_materiel_edit', ['id' => $category->getId()]) : url('categorie_materiel_create');
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('materiel') ?>">Matériel</a> / <a href="<?= url('categories_materiel') ?>">Catégories</a> / <?= $isEdit ? 'Modifier' : 'Ajouter' ?></div>
        <h1><?= $isEdit ? 'Modifier la catégorie' : 'Ajouter une catégorie' ?></h1>
        <p>Les équipements associés restent rattachés à la catégorie après modification.</p>
    </div>
</div>

<div class="p">
    <form method="POST" action="<?= $action ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="nom">Nom</label>
            <input class="input <?= invalid($errors, 'nom') ?>" type="text" id="nom" name="nom" maxlength="80" value="<?= old($old, 'nom') ?>">
            <?= field_error($errors, 'nom') ?>
        </div>
        <div class="field">
            <label for="description">Description</label>
            <textarea class="input <?= invalid($errors, 'description') ?>" id="description" name="description" rows="4" maxlength="500"><?= old($old, 'description') ?></textarea>
            <?= field_error($errors, 'description') ?>
        </div>
        <div class="form-actions">
            <a class="btn" href="<?= $isEdit ? url('categorie_materiel_show', ['id' => $category->getId()]) : url('categories_materiel') ?>"><?= icon('x') ?> Annuler</a>
            <button type="submit" class="btn btn-primary"><?= icon($isEdit ? 'check' : 'plus') ?> <?= $isEdit ? 'Enregistrer' : 'Créer la catégorie' ?></button>
        </div>
    </form>
</div>