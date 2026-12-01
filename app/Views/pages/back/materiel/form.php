<?php
$isEdit = $mode === 'edit';
$action = $isEdit ? url('materiel_edit', ['id' => $material->getId()]) : url('materiel_create');
$stateLabels = ['en_service' => 'En service', 'en_panne' => 'En panne', 'hors_service' => 'Hors service'];
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('materiel') ?>">Matériel</a> / <?= $isEdit ? 'Modifier' : 'Ajouter' ?></div>
        <h1><?= $isEdit ? 'Modifier le matériel' : 'Ajouter du matériel' ?></h1>
        <p>Renseignez les informations de l’équipement.</p>
    </div>
</div>

<div class="p">
    <?php if (!empty($errors['_global'])): ?><p class="note"><?= e($errors['_global']) ?></p><?php endif; ?>
    <?php if (!$categories): ?>
        <p class="note">Aucune catégorie n’est disponible. <a href="<?= url('categorie_materiel_create') ?>">Créer une catégorie</a> avant d’ajouter du matériel.</p>
    <?php endif; ?>
    <form method="POST" action="<?= $action ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="field">
                <label for="reference">Référence</label>
                <input class="input <?= invalid($errors, 'reference') ?>" type="text" id="reference" name="reference" maxlength="40" value="<?= old($old, 'reference') ?>">
                <?= field_error($errors, 'reference') ?>
            </div>
            <div class="field">
                <label for="nom">Nom</label>
                <input class="input <?= invalid($errors, 'nom') ?>" type="text" id="nom" name="nom" maxlength="100" value="<?= old($old, 'nom') ?>">
                <?= field_error($errors, 'nom') ?>
            </div>
            <div class="field">
                <label for="categorie_id">Catégorie</label>
                <select class="select <?= invalid($errors, 'categorie_id') ?>" id="categorie_id" name="categorie_id">
                    <option value="">Sélectionner</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= old($old, 'categorie_id') === (string) $category['id'] ? 'selected' : '' ?>><?= e($category['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'categorie_id') ?>
            </div>
            <div class="field">
                <label for="quantite">Quantité</label>
                <input class="input <?= invalid($errors, 'quantite') ?>" type="number" id="quantite" name="quantite" min="0" max="999999" value="<?= old($old, 'quantite', '0') ?>">
                <?= field_error($errors, 'quantite') ?>
            </div>
            <div class="field">
                <label for="etat">État</label>
                <select class="select <?= invalid($errors, 'etat') ?>" id="etat" name="etat">
                    <?php foreach ($stateLabels as $state => $label): ?>
                        <option value="<?= e($state) ?>" <?= old($old, 'etat', 'en_service') === $state ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'etat') ?>
            </div>
            <div class="field">
                <label for="emplacement">Emplacement</label>
                <input class="input <?= invalid($errors, 'emplacement') ?>" type="text" id="emplacement" name="emplacement" maxlength="120" value="<?= old($old, 'emplacement') ?>">
                <?= field_error($errors, 'emplacement') ?>
            </div>
            <div class="field full">
                <label for="description">Description</label>
                <textarea class="input <?= invalid($errors, 'description') ?>" id="description" name="description" rows="4" maxlength="1000"><?= old($old, 'description') ?></textarea>
                <?= field_error($errors, 'description') ?>
            </div>
        </div>
        <div class="form-actions">
            <a class="btn" href="<?= $isEdit ? url('materiel_show', ['id' => $material->getId()]) : url('materiel') ?>"><?= icon('x') ?> Annuler</a>
            <button type="submit" class="btn btn-primary"><?= icon($isEdit ? 'check' : 'plus') ?> <?= $isEdit ? 'Enregistrer' : 'Ajouter le matériel' ?></button>
        </div>
    </form>
</div>