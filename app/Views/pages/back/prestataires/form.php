<?php
/**
 * app/Views/pages/back/prestataires/form.php
 * Création / Édition d'un prestataire (Back Office)
 */
$pageTitle = $title;
$currentPage = $currentPage;
$baseUrl = APP_URL;
$isEdit = $mode === 'edit';
$prestataire = $prestataire; // PrestataireModel|null
$services = $services ?? []; // ServiceModel[]
?>
<?php ob_start(); ?>
<div class="page-header d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="bi bi-building me-2"></i><?= $title ?></h1>
    <a href="<?= $baseUrl ?>admin/prestataires" class="btn btn-outline-secondary">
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
                <h5 class="mb-0">Informations du prestataire</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= $baseUrl ?>admin/prestataires/<?= $isEdit ? $prestataire->getId() . '/edit' : 'create' ?>" novalidate id="form-prestataire" data-mode="<?= $mode ?>">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <?php if ($isEdit): ?>
                        <input type="hidden" name="id" value="<?= $prestataire->getId() ?>">
                    <?php endif; ?>

                    <!-- Nom -->
                    <div class="mb-3">
                        <label for="nom" class="form-label fw-medium">Nom du prestataire <span class="text-danger">*</span></label>
                        <input type="text" id="nom" name="nom" class="form-control <?= isset($errors['nom']) ? 'is-invalid' : '' ?>"
                               value="<?= e($old['nom'] ?? '') ?>" maxlength="120" required autocomplete="off">
                        <?php if (isset($errors['nom'])): ?>
                            <div class="invalid-feedback"><?= $errors['nom'] ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Email -->
                    <div class="mb-3">
                        <label for="email" class="form-label fw-medium">Email <span class="text-danger">*</span></label>
                        <input type="email" id="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                               value="<?= e($old['email'] ?? '') ?>" maxlength="150" required autocomplete="email">
                        <?php if (isset($errors['email'])): ?>
                            <div class="invalid-feedback"><?= $errors['email'] ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Téléphone -->
                    <div class="mb-3">
                        <label for="telephone" class="form-label fw-medium">Téléphone <span class="text-danger">*</span></label>
                        <input type="tel" id="telephone" name="telephone" class="form-control <?= isset($errors['telephone']) ? 'is-invalid' : '' ?>"
                               value="<?= e($old['telephone'] ?? '') ?>" maxlength="20" required
                               placeholder="Ex: 20123456" autocomplete="tel">
                        <div class="form-text">8 chiffres commençant par 2, 3, 4, 5, 7 ou 9 (numéro tunisien)</div>
                        <?php if (isset($errors['telephone'])): ?>
                            <div class="invalid-feedback"><?= $errors['telephone'] ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Adresse -->
                    <div class="mb-3">
                        <label for="adresse" class="form-label fw-medium">Adresse</label>
                        <textarea id="adresse" name="adresse" class="form-control" rows="2" maxlength="255"
                                  placeholder="Adresse complète du prestataire"><?= e($old['adresse'] ?? '') ?></textarea>
                    </div>

                    <!-- Description -->
                    <div class="mb-3">
                        <label for="description" class="form-label fw-medium">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="3"
                                  placeholder="Description du prestataire, spécialités, etc."><?= e($old['description'] ?? '') ?></textarea>
                    </div>

                    <!-- Site Web -->
                    <div class="mb-3">
                        <label for="site_web" class="form-label fw-medium">Site Web</label>
                        <input type="url" id="site_web" name="site_web" class="form-control <?= isset($errors['site_web']) ? 'is-invalid' : '' ?>"
                               value="<?= e($old['site_web'] ?? '') ?>" maxlength="255"
                               placeholder="https://example.com" autocomplete="url">
                        <?php if (isset($errors['site_web'])): ?>
                            <div class="invalid-feedback"><?= $errors['site_web'] ?></div>
                        <?php endif; ?>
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

                    <!-- Services associés -->
                    <?php if (!empty($services)): ?>
                        <div class="mb-3">
                            <label class="form-label fw-medium">Services proposés <span class="text-danger">*</span></label>
                            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-2" id="services-grid">
                                <?php
                                $selectedIds = (array) ($old['service_ids'] ?? []);
                                foreach ($services as $s):
                                    $isChecked = in_array($s->getId(), $selectedIds);
                                ?>
                                    <div class="col">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="service_ids[]"
                                                   value="<?= $s->getId() ?>" id="svc_<?= $s->getId() ?>"
                                                   <?= $isChecked ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="svc_<?= $s->getId() ?>">
                                                <strong><?= e($s->getNom()) ?></strong>
                                                <br><small class="text-muted"><?= number_format($s->getPrix(), 2, ',', ' ') ?> € / <?= ServiceModel::uniteLabel($s->getUnite()) ?></small>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if (isset($errors['service_ids'])): ?>
                                <div class="invalid-feedback d-block"><?= $errors['service_ids'] ?></div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle me-1"></i> Aucun service disponible. <a href="<?= $baseUrl ?>admin/services/create">Créez-en un</a> d'abord.
                        </div>
                    <?php endif; ?>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-<?= $isEdit ? 'check-lg' : 'plus-lg' ?> me-1"></i> <?= $isEdit ? 'Mettre à jour' : 'Créer' ?>
                        </button>
                        <a href="<?= $baseUrl ?>admin/prestataires" class="btn btn-outline-secondary">Annuler</a>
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
                    <li>L'<strong>email</strong> est unique et sert de contact principal.</li>
                    <li>Le <strong>téléphone</strong> doit être un numéro tunisien valide (8 chiffres : 2/3/4/5/7/9xxxxxxx).</li>
                    <li>Le <strong>site web</strong> doit être une URL valide (https://...).</li>
                    <li>Cochez les <strong>services</strong> que ce prestataire propose.</li>
                    <li>Un prestataire <strong>inactif</strong> ne sera pas proposé dans les sélections.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
<?php $content = ob_get_clean(); ?>
<?php include __DIR__ . '/../../layouts/admin.php'; ?>