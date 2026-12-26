<?php
/**
 * pages/back/services/form.php — création / modification d'un service.
 * Attend : $mode ('create'|'edit'), $errors, $old, $service (ServiceModel|null), $prestataires (PrestataireModel[])
 */
$isEdit = $mode === 'edit';
$action = $isEdit ? url('admin_service_edit', ['id' => $service->getId()]) : url('admin_service_create');
$backUrl = $isEdit ? url('admin_service_show', ['id' => $service->getId()]) : url('admin_services');
$prestataires = $prestataires ?? [];
$selectedIds = array_map('intval', (array) ($old['prestataire_ids'] ?? []));
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_services') ?>">Services</a> / <?= $isEdit ? 'Modifier' : 'Ajouter' ?></div>
        <h1><?= $isEdit ? 'Modifier ' . e($service->getNom()) : 'Nouveau service' ?></h1>
        <p>Tarif de base et prestataires proposant ce service.</p>
    </div>
    <a class="btn" href="<?= $backUrl ?>"><?= icon('arrow-left') ?> Retour</a>
</div>

<div class="two">
    <div class="p">
        <form id="form-service" data-mode="<?= $mode ?>" method="POST" action="<?= $action ?>">
            <?= csrf_field() ?>
            <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?= $service->getId() ?>">
            <?php endif; ?>

            <div class="section-title">Informations</div>
            <div class="form-grid">
                <div class="field full">
                    <label for="nom">Nom du service</label>
                    <input class="input <?= invalid($errors, 'nom') ?>" type="text" id="nom" name="nom" value="<?= old($old, 'nom') ?>" maxlength="120" autocomplete="off">
                    <?= field_error($errors, 'nom') ?>
                </div>
                <div class="field">
                    <label for="prix">Prix de base (TND)</label>
                    <input class="input <?= invalid($errors, 'prix') ?>" type="number" id="prix" name="prix" value="<?= old($old, 'prix', '0.00') ?>" step="0.01" min="0" max="999999.99">
                    <?= field_error($errors, 'prix') ?>
                </div>
                <div class="field">
                    <label for="unite">Unité de facturation</label>
                    <select class="select <?= invalid($errors, 'unite') ?>" id="unite" name="unite">
                        <?php foreach (ServiceModel::UNITES as $unite): ?>
                            <option value="<?= e($unite) ?>" <?= ($old['unite'] ?? 'forfait') === $unite ? 'selected' : '' ?>><?= ServiceModel::uniteLabel($unite) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error($errors, 'unite') ?>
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
                    <textarea class="input <?= invalid($errors, 'description') ?>" id="description" name="description" rows="3" placeholder="Détails, conditions…"><?= old($old, 'description') ?></textarea>
                    <?= field_error($errors, 'description') ?>
                </div>
            </div>

            <div class="section-title">Prestataires proposant ce service</div>
            <?php if (!empty($prestataires)): ?>
                <div class="form-grid">
                    <?php foreach ($prestataires as $p): /** @var PrestataireModel $p */ ?>
                        <label class="check" for="prs_<?= $p->getId() ?>">
                            <input type="checkbox" id="prs_<?= $p->getId() ?>" name="prestataire_ids[]" value="<?= $p->getId() ?>" <?= in_array($p->getId(), $selectedIds, true) ? 'checked' : '' ?>>
                            <span><b style="color:var(--ink)"><?= e($p->getNom()) ?></b><br><small class="muted"><?= e($p->getEmail()) ?></small></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?= field_error($errors, 'prestataire_ids') ?>
            <?php else: ?>
                <p class="note">Aucun prestataire actif disponible. <a href="<?= url('admin_prestataire_create') ?>">Créer un prestataire</a> d’abord.</p>
            <?php endif; ?>

            <div class="form-actions">
                <a class="btn" href="<?= $backUrl ?>"><?= icon('x') ?> Annuler</a>
                <button type="submit" class="btn btn-primary"><?= icon($isEdit ? 'check' : 'plus') ?> <?= $isEdit ? 'Enregistrer les modifications' : 'Créer le service' ?></button>
            </div>
        </form>
    </div>

    <div class="p">
        <h2>Aide</h2>
        <div class="z"><span>Nom</span><small class="muted">Unique · 2 à 120 caractères</small></div>
        <div class="z"><span>Prix de base</span><small class="muted">Tarif par défaut (TND)</small></div>
        <div class="z"><span>Unité</span><small class="muted">Forfait · Heure · Jour · Mois</small></div>
        <div class="z"><span>Prestataires</span><small class="muted">Cochez ceux qui le proposent</small></div>
        <p class="note" style="margin-top:14px">Un service <b>inactif</b> ne sera plus proposé aux prestataires. La suppression efface aussi ses associations.</p>
    </div>
</div>
