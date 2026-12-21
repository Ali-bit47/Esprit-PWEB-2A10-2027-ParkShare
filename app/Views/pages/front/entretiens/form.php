<?php
$categories = EntretienModel::CATEGORIES;
$priorities = EntretienModel::PRIORITIES;
?>
<link rel="stylesheet" href="<?= asset('css/entretiens.css') ?>">
<div class="wrap ent-page">
    <div class="ent-breadcrumb"><a href="<?= url('home') ?>">Accueil</a> / Signaler un problème</div>
    <div class="ent-form-layout">
        <section class="ent-card">
            <header class="ent-heading">
                <span class="ent-icon"><?= icon('wrench', 20) ?></span>
                <div>
                    <h1>Signaler un problème</h1>
                    <p>Décrivez le problème pour que l’équipe puisse intervenir.</p>
                </div>
            </header>

            <?php require __DIR__ . '/../../shared/_errors.php'; ?>

            <form id="form-entretien" method="POST" action="<?= url('signalement') ?>">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="titre">Sujet</label>
                    <input class="input <?= invalid($errors, 'titre') ?>" type="text" id="titre" name="titre" value="<?= old($old, 'titre') ?>" maxlength="120">
                    <?= field_error($errors, 'titre') ?>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="categorie">Catégorie</label>
                        <select class="select <?= invalid($errors, 'categorie') ?>" id="categorie" name="categorie">
                            <?php foreach ($categories as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= $old['categorie'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error($errors, 'categorie') ?>
                    </div>
                    <div class="field">
                        <label for="priorite">Priorité</label>
                        <select class="select <?= invalid($errors, 'priorite') ?>" id="priorite" name="priorite">
                            <?php foreach ($priorities as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= $old['priorite'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error($errors, 'priorite') ?>
                    </div>
                </div>
                <div class="field">
                    <label for="emplacement">Emplacement</label>
                    <input class="input <?= invalid($errors, 'emplacement') ?>" type="text" id="emplacement" name="emplacement" value="<?= old($old, 'emplacement') ?>" maxlength="160" placeholder="Ex. parking, étage, zone">
                    <?= field_error($errors, 'emplacement') ?>
                </div>
                <div class="field">
                    <label for="description">Description détaillée</label>
                    <textarea class="input <?= invalid($errors, 'description') ?>" id="description" name="description" rows="6" maxlength="4000"><?= old($old, 'description') ?></textarea>
                    <?= field_error($errors, 'description') ?>
                </div>
                <div class="ent-actions">
                    <a class="btn" href="<?= url('mes_entretiens') ?>">Annuler</a>
                    <button class="btn btn-primary" type="submit"><?= icon('check') ?> Envoyer le signalement</button>
                </div>
            </form>
        </section>
        <aside class="ent-card ent-help">
            <h2>Après l’envoi</h2>
            <p>Votre signalement sera transmis à l’équipe de maintenance. Vous pourrez suivre son statut et les comptes rendus dans « Mes signalements ».</p>
            <a class="btn btn-block" href="<?= url('mes_entretiens') ?>">Voir mes signalements</a>
        </aside>
    </div>
</div>
