<link rel="stylesheet" href="<?= asset('css/materiel.css') ?>">
<?php
/**
 * pages/back/materiel/form.php — formulaire d'ajout ET de modification d'un matériel.
 * Aucun attribut de validation HTML5 : contrôle par assets/js/materiel.js et par PHP (MaterielController::validate).
 * Attend : $mode ('create' | 'edit'), $errors, $old, $item (MaterielModel ou null), $categories
 */
$isEdit = $mode === 'edit';
$action = $isEdit ? url('materiel_edit', ['id' => $item->getId()]) : url('materiel_create');
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_materiel') ?>">Matériel</a> / <?= $isEdit ? 'Modifier' : 'Ajouter' ?></div>
        <h1><?= $isEdit ? 'Modifier ' . e($item->getNom()) : 'Ajouter du matériel' ?></h1>
        <p>Les champs marqués « facultatif » peuvent rester vides.</p>
    </div>
</div>

<div class="two">
    <div class="p">
        <?php require __DIR__ . '/../../shared/_errors.php'; ?>

        <?php if (!$categories): ?>
            <p class="note">Aucune catégorie n’existe encore. <a class="btn-link" href="<?= url('categorie_create') ?>">Créez d’abord une catégorie</a>.</p>
        <?php endif; ?>

        <form id="form-materiel" method="POST" action="<?= $action ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="section-title">Identification</div>
            <div class="form-grid">
                <div class="field">
                    <label for="reference">Référence</label>
                    <input class="input <?= invalid($errors, 'reference') ?>" type="text" id="reference" name="reference" value="<?= old($old, 'reference') ?>" placeholder="CAM-001" autocomplete="off">
                    <?= field_error($errors, 'reference') ?>
                </div>
                <div class="field">
                    <label for="nom">Nom</label>
                    <input class="input <?= invalid($errors, 'nom') ?>" type="text" id="nom" name="nom" value="<?= old($old, 'nom') ?>" placeholder="Caméra IP 4K">
                    <?= field_error($errors, 'nom') ?>
                </div>
                <div class="field">
                    <label for="categorie_id">Catégorie</label>
                    <select class="select <?= invalid($errors, 'categorie_id') ?>" id="categorie_id" name="categorie_id">
                        <option value="">— Choisir —</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= ($old['categorie_id'] ?? '') === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error($errors, 'categorie_id') ?>
                </div>
                <div class="field">
                    <label for="etat">État</label>
                    <select class="select <?= invalid($errors, 'etat') ?>" id="etat" name="etat">
                        <?php foreach (MaterielModel::ETATS as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= ($old['etat'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error($errors, 'etat') ?>
                </div>
            </div>

            <div class="section-title">Détails</div>
            <div class="form-grid">
                <div class="field">
                    <label for="quantite">Quantité</label>
                    <input class="input <?= invalid($errors, 'quantite') ?>" type="text" id="quantite" name="quantite" value="<?= old($old, 'quantite') ?>" inputmode="numeric">
                    <?= field_error($errors, 'quantite') ?>
                </div>
                <div class="field">
                    <label for="prix_unitaire">Prix unitaire en TND <span class="opt">(facultatif)</span></label>
                    <input class="input <?= invalid($errors, 'prix_unitaire') ?>" type="text" id="prix_unitaire" name="prix_unitaire" value="<?= old($old, 'prix_unitaire') ?>" placeholder="45,500" inputmode="decimal">
                    <?= field_error($errors, 'prix_unitaire') ?>
                </div>
                <div class="field">
                    <label for="emplacement">Emplacement <span class="opt">(facultatif)</span></label>
                    <input class="input <?= invalid($errors, 'emplacement') ?>" type="text" id="emplacement" name="emplacement" value="<?= old($old, 'emplacement') ?>" placeholder="Parking Lac 2">
                    <?= field_error($errors, 'emplacement') ?>
                </div>
                <div class="field">
                    <label for="date_acquisition">Date d’acquisition <span class="opt">(facultatif)</span></label>
                    <input class="input <?= invalid($errors, 'date_acquisition') ?>" type="text" id="date_acquisition" name="date_acquisition" value="<?= old($old, 'date_acquisition') ?>" placeholder="JJ/MM/AAAA" autocomplete="off">
                    <?= field_error($errors, 'date_acquisition') ?>
                </div>
                <div class="field full">
                    <label for="image">Image <span class="opt">(facultatif)</span></label>
                    <?php $currentImg = $item ? $item->getImageUrl() : null; ?>
                    <div class="uploader" id="uploader" data-current="<?= e((string) $currentImg) ?>">
                        <input type="hidden" name="remove_image" id="remove_image" value="">
                        <input class="uploader-input" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">

                        <label for="image" class="dropzone <?= invalid($errors, 'image') ?>" <?= $currentImg ? 'hidden' : '' ?>>
                            <span class="dz-ico"><?= icon('camera', 22) ?></span>
                            <span class="dz-title"><b>Cliquez pour choisir</b> ou glissez une image ici</span>
                            <span class="dz-hint">JPG, PNG ou WebP · 2 Mo maximum</span>
                        </label>

                        <div class="dz-preview" <?= $currentImg ? '' : 'hidden' ?>>
                            <img src="<?= e((string) $currentImg) ?>" alt="Aperçu de l’image">
                            <div class="dz-meta"><b class="dz-name">Image actuelle</b><small class="dz-size muted"></small></div>
                            <div class="dz-actions">
                                <label for="image" class="btn btn-sm">Changer</label>
                                <button type="button" class="btn btn-sm btn-danger" id="image-clear"><?= icon('trash', 14) ?> Retirer</button>
                            </div>
                        </div>
                        <p class="dz-note" id="image-note" hidden>L’image actuelle sera supprimée à l’enregistrement. Choisissez-en une autre pour la remplacer.</p>
                    </div>
                    <?= field_error($errors, 'image') ?>
                </div>
                <div class="field full">
                    <label for="description">Description <span class="opt">(facultatif)</span></label>
                    <textarea class="input <?= invalid($errors, 'description') ?>" id="description" name="description" rows="3"><?= old($old, 'description') ?></textarea>
                    <?= field_error($errors, 'description') ?>
                </div>
            </div>

            <div class="form-actions">
                <a class="btn" href="<?= $isEdit ? url('materiel_show', ['id' => $item->getId()]) : url('admin_materiel') ?>"><?= icon('x') ?> Annuler</a>
                <button type="submit" class="btn btn-primary"><?= icon($isEdit ? 'check' : 'plus') ?> <?= $isEdit ? 'Enregistrer les modifications' : 'Ajouter le matériel' ?></button>
            </div>
        </form>
    </div>

    <div class="p">
        <h2>États du matériel</h2>
        <div class="z"><span><span class="badge badge-actif">En service</span></span><small class="muted">Fonctionne normalement</small></div>
        <div class="z"><span><span class="badge badge-bloque">En panne</span></span><small class="muted">À signaler / réparer</small></div>
        <div class="z"><span><span class="badge badge-proprietaire">En maintenance</span></span><small class="muted">Intervention en cours</small></div>
        <div class="z"><span><span class="badge badge-client">Hors service</span></span><small class="muted">Retiré définitivement</small></div>
    </div>
</div>
