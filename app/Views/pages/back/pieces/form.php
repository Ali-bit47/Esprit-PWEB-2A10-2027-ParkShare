<?php /** pages/back/pieces/form.php — création / modification. Attend : $mode, $piece, $old, $errors */
$isEdit = $mode === 'edit';
$action = $isEdit ? url('piece_edit', ['id' => $piece->getId()]) : url('piece_create');
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_pieces') ?>">Pièces & stock</a> / <?= $isEdit ? e($piece->getReference()) : 'Nouvelle pièce' ?></div>
        <h1><?= $isEdit ? 'Modifier ' . e($piece->getNom()) : 'Ajouter une pièce' ?></h1>
        <p><?= $isEdit ? 'Le stock se modifie par des entrées et des sorties depuis la fiche de la pièce.' : 'Le stock de départ est enregistré comme première entrée.' ?></p>
    </div>
</div>

<div class="p">
    <form method="POST" action="<?= $action ?>" autocomplete="off">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="field">
                <label for="reference">Référence</label>
                <input class="input <?= invalid($errors, 'reference') ?>" type="text" id="reference" name="reference" maxlength="40" value="<?= old($old, 'reference') ?>" placeholder="Ex : MOT-BAR-01">
                <?= field_error($errors, 'reference') ?>
            </div>
            <div class="field">
                <label for="nom">Nom</label>
                <input class="input <?= invalid($errors, 'nom') ?>" type="text" id="nom" name="nom" maxlength="120" value="<?= old($old, 'nom') ?>" placeholder="Ex : Moteur de barrière">
                <?= field_error($errors, 'nom') ?>
            </div>
            <?php if (!$isEdit): ?>
            <div class="field">
                <label for="quantite">Quantité en stock</label>
                <input class="input <?= invalid($errors, 'quantite') ?>" type="number" id="quantite" name="quantite" min="0" value="<?= old($old, 'quantite') ?>">
                <?= field_error($errors, 'quantite') ?>
            </div>
            <?php endif; ?>
            <div class="field">
                <label for="seuil_alerte">Seuil d’alerte</label>
                <input class="input <?= invalid($errors, 'seuil_alerte') ?>" type="number" id="seuil_alerte" name="seuil_alerte" min="0" value="<?= old($old, 'seuil_alerte') ?>">
                <?= field_error($errors, 'seuil_alerte') ?>
            </div>
            <div class="field">
                <label for="prix_unitaire">Prix unitaire (DT)</label>
                <input class="input <?= invalid($errors, 'prix_unitaire') ?>" type="text" inputmode="decimal" id="prix_unitaire" name="prix_unitaire" value="<?= old($old, 'prix_unitaire') ?>" placeholder="Ex : 42,500">
                <?= field_error($errors, 'prix_unitaire') ?>
            </div>
            <div class="field">
                <label for="emplacement">Emplacement</label>
                <input class="input <?= invalid($errors, 'emplacement') ?>" type="text" id="emplacement" name="emplacement" maxlength="100" value="<?= old($old, 'emplacement') ?>" placeholder="Ex : Local technique A1">
                <?= field_error($errors, 'emplacement') ?>
            </div>
            <div class="field full">
                <label for="description">Description <span class="muted">(facultatif)</span></label>
                <textarea class="input <?= invalid($errors, 'description') ?>" id="description" name="description" rows="3" maxlength="500"><?= old($old, 'description') ?></textarea>
                <?= field_error($errors, 'description') ?>
            </div>
        </div>
        <div class="form-actions">
            <a class="btn" href="<?= $isEdit ? url('piece_show', ['id' => $piece->getId()]) : url('admin_pieces') ?>"><?= icon('x') ?> Annuler</a>
            <button type="submit" class="btn btn-primary"><?= icon($isEdit ? 'check' : 'plus') ?> <?= $isEdit ? 'Enregistrer' : 'Ajouter la pièce' ?></button>
        </div>
    </form>
</div>
