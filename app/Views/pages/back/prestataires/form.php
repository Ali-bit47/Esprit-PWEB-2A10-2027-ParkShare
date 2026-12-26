<?php
/**
 * pages/back/prestataires/form.php — création / modification d'un prestataire.
 * Attend : $mode ('create'|'edit'), $errors, $old, $prestataire (PrestataireModel|null), $services (ServiceModel[])
 */
$isEdit = $mode === 'edit';
$action = $isEdit ? url('admin_prestataire_edit', ['id' => $prestataire->getId()]) : url('admin_prestataire_create');
$backUrl = $isEdit ? url('admin_prestataire_show', ['id' => $prestataire->getId()]) : url('admin_prestataires');
$selectedIds = array_map('intval', (array) ($old['service_ids'] ?? []));
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_prestataires') ?>">Prestataires</a> / <?= $isEdit ? 'Modifier' : 'Ajouter' ?></div>
        <h1><?= $isEdit ? 'Modifier ' . e($prestataire->getNom()) : 'Nouveau prestataire' ?></h1>
        <p>Coordonnées du prestataire et services qu’il propose.</p>
    </div>
    <a class="btn" href="<?= $backUrl ?>"><?= icon('arrow-left') ?> Retour</a>
</div>

<div class="two">
    <div class="p">
        <form id="form-prestataire" data-mode="<?= $mode ?>" method="POST" action="<?= $action ?>">
            <?= csrf_field() ?>
            <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?= $prestataire->getId() ?>">
            <?php endif; ?>

            <div class="section-title">Coordonnées</div>
            <div class="form-grid">
                <div class="field full">
                    <label for="nom">Nom du prestataire</label>
                    <input class="input <?= invalid($errors, 'nom') ?>" type="text" id="nom" name="nom" value="<?= old($old, 'nom') ?>" maxlength="120" autocomplete="off">
                    <?= field_error($errors, 'nom') ?>
                </div>
                <div class="field">
                    <label for="email">Adresse email</label>
                    <input class="input <?= invalid($errors, 'email') ?>" type="email" id="email" name="email" value="<?= old($old, 'email') ?>" maxlength="150" autocomplete="email">
                    <?= field_error($errors, 'email') ?>
                </div>
                <div class="field">
                    <label for="telephone">Téléphone</label>
                    <input class="input <?= invalid($errors, 'telephone') ?>" type="tel" id="telephone" name="telephone" value="<?= old($old, 'telephone') ?>" maxlength="20" placeholder="22 123 456" autocomplete="tel">
                    <small class="hint">8 chiffres commençant par 2, 3, 4, 5, 7 ou 9.</small>
                    <?= field_error($errors, 'telephone') ?>
                </div>
                <div class="field full">
                    <label for="adresse">Adresse <span class="opt">(facultatif)</span></label>
                    <input class="input <?= invalid($errors, 'adresse') ?>" type="text" id="adresse" name="adresse" value="<?= old($old, 'adresse') ?>" maxlength="255" autocomplete="street-address">
                    <?= field_error($errors, 'adresse') ?>
                </div>
                <div class="field">
                    <label for="site_web">Site web <span class="opt">(facultatif)</span></label>
                    <input class="input <?= invalid($errors, 'site_web') ?>" type="url" id="site_web" name="site_web" value="<?= old($old, 'site_web') ?>" maxlength="255" placeholder="https://example.com" autocomplete="url">
                    <?= field_error($errors, 'site_web') ?>
                </div>
                <div class="field">
                    <label for="statut">Statut</label>
                    <select class="select <?= invalid($errors, 'statut') ?>" id="statut" name="statut">
                        <option value="actif" <?= ($old['statut'] ?? 'actif') === 'actif' ? 'selected' : '' ?>>Actif</option>
                        <option value="inactif" <?= ($old['statut'] ?? '') === 'inactif' ? 'selected' : '' ?>>Inactif</option>
                    </select>
                    <?= field_error($errors, 'statut') ?>
                </div>
                <div class="field full">
                    <label for="description">Description <span class="opt">(facultatif)</span></label>
                    <textarea class="input <?= invalid($errors, 'description') ?>" id="description" name="description" rows="3" placeholder="Spécialités, présentation…"><?= old($old, 'description') ?></textarea>
                    <?= field_error($errors, 'description') ?>
                </div>
            </div>

            <div class="section-title">Services proposés</div>
            <?php if (!empty($services)): ?>
                <div class="form-grid">
                    <?php foreach ($services as $s): /** @var ServiceModel $s */ ?>
                        <label class="check" for="svc_<?= $s->getId() ?>">
                            <input type="checkbox" id="svc_<?= $s->getId() ?>" name="service_ids[]" value="<?= $s->getId() ?>" <?= in_array($s->getId(), $selectedIds, true) ? 'checked' : '' ?>>
                            <span><b style="color:var(--ink)"><?= e($s->getNom()) ?></b><br><small class="muted"><?= number_format($s->getPrix(), 2, ',', ' ') ?> TND / <?= ServiceModel::uniteLabel($s->getUnite()) ?></small></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?= field_error($errors, 'service_ids') ?>
            <?php else: ?>
                <p class="note">Aucun service actif disponible. <a href="<?= url('admin_service_create') ?>">Créer un service</a> d’abord.</p>
            <?php endif; ?>

            <div class="form-actions">
                <a class="btn" href="<?= $backUrl ?>"><?= icon('x') ?> Annuler</a>
                <button type="submit" class="btn btn-primary"><?= icon($isEdit ? 'check' : 'plus') ?> <?= $isEdit ? 'Enregistrer les modifications' : 'Créer le prestataire' ?></button>
            </div>
        </form>
    </div>

    <div class="p">
        <h2>Aide</h2>
        <div class="z"><span>Nom</span><small class="muted">Unique · 2 à 120 caractères</small></div>
        <div class="z"><span>Email</span><small class="muted">Unique · contact principal</small></div>
        <div class="z"><span>Téléphone</span><small class="muted">Numéro tunisien (8 chiffres)</small></div>
        <div class="z"><span>Services</span><small class="muted">Cochez ceux proposés</small></div>
        <p class="note" style="margin-top:14px">Un prestataire <b>inactif</b> ne sera plus proposé dans les sélections. La suppression efface aussi ses associations aux services.</p>
    </div>
</div>
