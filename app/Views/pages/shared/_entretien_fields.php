<?php
/**
 * Champs communs du formulaire de demande d'entretien (Back Office et Front Office).
 * Attend : $equipements (éléments du parking : barrière, caméra, route…), $old, $errors
 */
?>
<div class="form-grid">
    <div class="field">
        <label for="equipement_id">Élément à réparer</label>
        <select class="select <?= invalid($errors, 'equipement_id') ?>" id="equipement_id" name="equipement_id">
            <option value="">Sélectionner (barrière, caméra, route…)</option>
            <?php foreach ($equipements as $q): ?>
                <option value="<?= (int) $q['id'] ?>" <?= old($old, 'equipement_id') === (string) $q['id'] ? 'selected' : '' ?>><?= e($q['nom']) ?></option>
            <?php endforeach; ?>
        </select>
        <?= field_error($errors, 'equipement_id') ?>
    </div>
    <div class="field">
        <label for="priorite">Priorité</label>
        <select class="select <?= invalid($errors, 'priorite') ?>" id="priorite" name="priorite">
            <?php foreach (EntretienModel::PRIORITY_LABELS as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= old($old, 'priorite', 'normale') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <?= field_error($errors, 'priorite') ?>
    </div>
    <div class="field full">
        <label for="lieu">Lieu du problème</label>
        <input class="input <?= invalid($errors, 'lieu') ?>" type="text" id="lieu" name="lieu" maxlength="100" list="lieux" value="<?= old($old, 'lieu') ?>" placeholder="Ex : jardin, parking, devant l’entrée">
        <datalist id="lieux">
            <?php foreach (EntretienModel::PLACE_SUGGESTIONS as $place): ?><option value="<?= e($place) ?>"><?php endforeach; ?>
        </datalist>
        <?= field_error($errors, 'lieu') ?>
    </div>
    <div class="field full">
        <label for="titre">Titre</label>
        <input class="input <?= invalid($errors, 'titre') ?>" type="text" id="titre" name="titre" maxlength="120" value="<?= old($old, 'titre') ?>" placeholder="Ex : barrière bloquée à l’entrée">
        <?= field_error($errors, 'titre') ?>
    </div>
    <div class="field full">
        <label for="description">Description du problème</label>
        <textarea class="input <?= invalid($errors, 'description') ?>" id="description" name="description" rows="5" maxlength="1000"><?= old($old, 'description') ?></textarea>
        <?= field_error($errors, 'description') ?>
    </div>
</div>
