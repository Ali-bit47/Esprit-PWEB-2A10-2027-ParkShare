<?php
/**
 * app/Views/pages/back/services/form.php
 * Création / Édition d'un service (Back Office)
 */
$pageTitle = $title;
$currentPage = $currentPage;
$baseUrl = APP_URL;
$isEdit = $mode === 'edit';
$service = $service; // ServiceModel|null
$prestataires = $prestataires ?? []; // PrestataireModel[]
?>
<?php ob_start(); ?>
<div class="page-header d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="bi bi-tag me-2"></i><?= $title ?></h1>
    <a href="<?= $baseUrl ?>admin/services" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Retour
    </a>
</div>

<?php if (flash('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= flash('error') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">Informations du service</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= $baseUrl ?>admin/services/<?= $isEdit ? $service->getId() . '/edit' : 'create' ?>" novalidate id="form-service" data-mode="<?= $mode ?>">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <?php if ($isEdit): ?>
                        <input type="hidden" name="id" value="<?= $service->getId() ?>">
                    <?php endif; ?>

                    <!-- Nom -->
                    <div class="mb-3">
                        <label for="nom" class="form-label fw-medium">Nom du service <span class="text-danger">*</span></label>
                        <input type="text" id="nom" name="nom" class="form-control <?= isset($errors['nom']) ? 'is-invalid' : '' ?>"
                               value="<?= e($old['nom'] ?? '') ?>" maxlength="120" required autocomplete="off">
                        <?php if (isset($errors['nom'])): ?>
                            <div class="invalid-feedback"><?= $errors['nom'] ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Description -->
                    <div class="mb-3">
                        <label for="description" class="form-label fw-medium">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="3"
                                  placeholder="Description du service, détails, conditions..."><?= e($old['description'] ?? '') ?></textarea>
                    </div>

                    <div class="row">
                        <!-- Prix -->
                        <div class="col-md-6 mb-3">
                            <label for="prix" class="form-label fw-medium">Prix de base <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" id="prix" name="prix" class="form-control <?= isset($errors['prix']) ? 'is-invalid' : '' ?>"
                                       value="<?= e($old['prix'] ?? '0.00') ?>" step="0.01" min="0" max="999999.99" required>
                                <span class="input-group-text">€</span>
                            </div>
                            <?php if (isset($errors['prix'])): ?>
                                <div class="invalid-feedback"><?= $errors['prix'] ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Unité -->
                        <div class="col-md-6 mb-3">
                            <label for="unite" class="form-label fw-medium">Unité <span class="text-danger">*</span></label>
                            <select id="unite" name="unite" class="form-select <?= isset($errors['unite']) ? 'is-invalid' : '' ?>" required>
                                <option value="forfait" <?= ($old['unite'] ?? 'forfait') === 'forfait' ? 'selected' : '' ?>>Forfait</option>
                                <option value="heure" <?= ($old['unite'] ?? '') === 'heure' ? 'selected' : '' ?>>Heure</option>
                                <option value="jour" <?= ($old['unite'] ?? '') === 'jour' ? 'selected' : '' ?>>Jour</option>
                                <option value="mois" <?= ($old['unite'] ?? '') === 'mois' ? 'selected' : '' ?>>Mois</option>
                            </select>
                            <?php if (isset($errors['unite'])): ?>
                                <div class="invalid-feedback"><?= $errors['unite'] ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Statut -->
                    <div class="mb-3">
                        <label for="statut" class="form-label fw-medium">Statut <span class="text-danger">*</span></label>
                        <select id="statut" name="statut" class="form-select <?= isset($errors['statut']) ? 'is-invalid' : '' ?>" required>
                            <option value="actif" <?= ($old['statut'] ?? 'actif') === 'actif' ? 'selected' : '' ?>>Actif</option>
                            <option value="inactif" <?= ($old['statut'] ?? '') === 'inactif' ? 'selected' : '' ?>>Inactif</option>
                        </select>
                        <?php if (isset($errors['statut'])): ?>
                            <div class="invalid-feedback"><?= $errors['statut'] ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Prestataires associés -->
                    <?php if (!empty($prestataires)): ?>
                        <div class="mb-3">
                            <label class="form-label fw-medium">Prestataires proposant ce service</label>
                            <div class="row row-cols-1 row-cols-sm-2 g-2" id="prestataires-grid">
                                <?php
                                $selectedIds = (array) ($old['prestataire_ids'] ?? []);
                                foreach ($prestataires as $p):
                                    $isChecked = in_array($p->getId(), $selectedIds);
                                ?>
                                    <div class="col">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="prestataire_ids[]"
                                                   value="<?= $p->getId() ?>" id="prs_<?= $p->getId() ?>"
                                                   <?= $isChecked ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="prs_<?= $p->getId() ?>">
                                                <strong><?= e($p->getNom()) ?></strong>
                                                <br><small class="text-muted"><?= e($p->getEmail()) ?></small>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if (isset($errors['prestataire_ids'])): ?>
                                <div class="invalid-feedback d-block"><?= $errors['prestataire_ids'] ?></div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle me-1"></i> Aucun prestataire disponible. <a href="<?= $baseUrl ?>admin/prestataires/create">Créez-en un</a> d'abord.
                        </div>
                    <?php endif; ?>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-<?= $isEdit ? 'check-lg' : 'plus-lg' ?> me-1"></i> <?= $isEdit ? 'Mettre à jour' : 'Créer' ?>
                        </button>
                        <a href="<?= $baseUrl ?>admin/services" class="btn btn-outline-secondary">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0">Aide</h5>
            </div>
            <div class="card-body">
                <ul class="mb-0 small">
                    <li>Le <strong>nom</strong> doit être unique (2-120 caractères).</li>
                    <li>Le <strong>prix de base</strong> est le tarif par défaut (peut être surchargé par prestataire).</li>
                    <li>L'<strong>unité</strong> définit la facturation : Forfait, Heure, Jour, Mois.</li>
                    <li>Cochez les <strong>prestataires</strong> qui proposent ce service.</li>
                    <li>Un service <strong>inactif</strong> ne sera pas proposé dans les sélections.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
<?php $content = ob_get_clean(); ?>
<?php include __DIR__ . '/../../layouts/admin.php'; ?>