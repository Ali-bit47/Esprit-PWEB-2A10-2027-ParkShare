<link rel="stylesheet" href="<?= asset('css/materiel.css') ?>">
<?php
/**
 * pages/back/materiel/categories/form.php — formulaire d'ajout ET de modification d'une catégorie.
 * Attend : $mode ('create' | 'edit'), $errors, $old, $categorie (CategorieMaterielModel ou null)
 */
$isEdit = $mode === 'edit';
$action = $isEdit ? url('categorie_edit', ['id' => $categorie->getId()]) : url('categorie_create');
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_materiel') ?>">Matériel</a> / <a href="<?= url('admin_categories') ?>">Catégories</a> / <?= $isEdit ? 'Modifier' : 'Ajouter' ?></div>
        <h1><?= $isEdit ? 'Modifier « ' . e($categorie->getNom()) . ' »' : 'Ajouter une catégorie' ?></h1>
        <p>Une catégorie regroupe des matériels de même nature (caméras, éclairage…).</p>
    </div>
</div>

<div class="two">
    <div class="p">
        <?php require __DIR__ . '/../../../shared/_errors.php'; ?>

        <form id="form-categorie" method="POST" action="<?= $action ?>">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="field full">
                    <label for="nom">Nom de la catégorie</label>
                    <input class="input <?= invalid($errors, 'nom') ?>" type="text" id="nom" name="nom" value="<?= old($old, 'nom') ?>" placeholder="Caméras de surveillance" autocomplete="off">
                    <?= field_error($errors, 'nom') ?>
                </div>
                <div class="field full">
                    <label for="description">Description <span class="opt">(facultatif)</span></label>
                    <textarea class="input <?= invalid($errors, 'description') ?>" id="description" name="description" rows="3"><?= old($old, 'description') ?></textarea>
                    <?= field_error($errors, 'description') ?>
                </div>
            </div>

            <div class="form-actions">
                <a class="btn" href="<?= url('admin_categories') ?>"><?= icon('x') ?> Annuler</a>
                <button type="submit" class="btn btn-primary"><?= icon($isEdit ? 'check' : 'plus') ?> <?= $isEdit ? 'Enregistrer les modifications' : 'Créer la catégorie' ?></button>
            </div>
        </form>
    </div>

    <div class="p">
        <h2>À savoir</h2>
        <p class="note">Le nom d’une catégorie est unique. Une catégorie qui contient encore du matériel ne peut pas être supprimée.</p>
        <?php if ($isEdit): ?>
            <div class="z"><span>Matériel rattaché</span><b><?= $categorie->getNbMateriel() ?></b></div>
        <?php endif; ?>
    </div>
</div>
