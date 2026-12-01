<?php
$isEdit = $mode === 'edit';
$action = $isEdit ? url('evenement_edit', ['id' => $event->getId()]) : url('evenement_create');
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_evenements') ?>">Événements</a> / <?= $isEdit ? 'Modifier' : 'Créer' ?></div>
        <h1><?= $isEdit ? 'Modifier un événement' : 'Créer un événement' ?></h1>
    </div>
</div>

<div class="p">
    <?php require __DIR__ . '/../../shared/_errors.php'; ?>
    <form method="POST" action="<?= $action ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="field full">
                <label for="titre">Titre</label>
                <input class="input <?= invalid($errors, 'titre') ?>" id="titre" name="titre" maxlength="150" required value="<?= old($old, 'titre') ?>">
                <?= field_error($errors, 'titre') ?>
            </div>
            <div class="field full">
                <label for="description">Description</label>
                <textarea class="input <?= invalid($errors, 'description') ?>" id="description" name="description" rows="7" maxlength="10000" required><?= old($old, 'description') ?></textarea>
                <?= field_error($errors, 'description') ?>
            </div>
            <div class="field full">
                <label for="lieu">Lieu</label>
                <input class="input <?= invalid($errors, 'lieu') ?>" id="lieu" name="lieu" maxlength="200" required value="<?= old($old, 'lieu') ?>">
                <?= field_error($errors, 'lieu') ?>
            </div>
            <div class="field">
                <label for="date_debut">Date et heure de début</label>
                <input class="input <?= invalid($errors, 'date_debut') ?>" type="datetime-local" id="date_debut" name="date_debut" required value="<?= old($old, 'date_debut') ?>">
                <?= field_error($errors, 'date_debut') ?>
            </div>
            <div class="field">
                <label for="date_fin">Date et heure de fin</label>
                <input class="input <?= invalid($errors, 'date_fin') ?>" type="datetime-local" id="date_fin" name="date_fin" required value="<?= old($old, 'date_fin') ?>">
                <?= field_error($errors, 'date_fin') ?>
            </div>
            <div class="field">
                <label for="capacite">Capacité</label>
                <input class="input <?= invalid($errors, 'capacite') ?>" type="number" id="capacite" name="capacite" min="1" max="1000000" required value="<?= old($old, 'capacite') ?>">
                <?= field_error($errors, 'capacite') ?>
            </div>
            <div class="field">
                <label for="statut">Publication</label>
                <select class="select <?= invalid($errors, 'statut') ?>" id="statut" name="statut">
                    <option value="brouillon" <?= ($old['statut'] ?? '') === 'brouillon' ? 'selected' : '' ?>>Brouillon</option>
                    <option value="publie" <?= ($old['statut'] ?? '') === 'publie' ? 'selected' : '' ?>>Publié</option>
                    <option value="annule" <?= ($old['statut'] ?? '') === 'annule' ? 'selected' : '' ?>>Annulé</option>
                </select>
                <?= field_error($errors, 'statut') ?>
            </div>
        </div>
        <div class="form-actions">
            <a class="btn" href="<?= url('admin_evenements') ?>">Annuler</a>
            <button class="btn btn-primary" type="submit"><?= icon($isEdit ? 'check' : 'plus') ?> <?= $isEdit ? 'Enregistrer' : 'Créer l’événement' ?></button>
        </div>
    </form>
</div>
