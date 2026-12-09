<?php
/**
 * app/Views/pages/back/services/show.php
 * Détail d'un service (Back Office)
 */
$pageTitle = $title;
$currentPage = $currentPage;
$baseUrl = APP_URL;
$service = $service; // ServiceModel
?>
<?php ob_start(); ?>
<div class="page-header d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1"><?= e($service->getNom()) ?></h1>
        <span class="badge bg-<?= $service->getStatut() === 'actif' ? 'success' : 'secondary' ?> fs-6">
            <?= ServiceModel::statutLabel($service->getStatut()) ?>
        </span>
    </div>
    <div class="btn-group">
        <a href="<?= $baseUrl ?>admin/services" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Liste
        </a>
        <a href="<?= $baseUrl ?>admin/services/<?= $service->getId() ?>/edit" class="btn btn-outline-primary">
            <i class="bi bi-pencil me-1"></i> Modifier
        </a>
    </div>
</div>

<?php if (flash('success')): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= flash('success') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">Informations</h5>
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-3 text-muted">Description</dt>
                    <dd class="col-sm-9"><?= $service->getDescription() ? nl2br(e($service->getDescription())) : '<span class="text-muted">—</span>' ?></dd>

                    <dt class="col-sm-3 text-muted">Unité</dt>
                    <dd class="col-sm-9"><?= ServiceModel::uniteLabel($service->getUnite()) ?></dd>

                    <dt class="col-sm-3 text-muted">Prix de base</dt>
                    <dd class="col-sm-9 fw-medium"><?= number_format($service->getPrix(), 2, ',', ' ') ?> €</dd>

                    <dt class="col-sm-3 text-muted">Créé le</dt>
                    <dd class="col-sm-9"><?= $service->getCreatedAt() ? date('d/m/Y H:i', strtotime($service->getCreatedAt())) : '—' ?></dd>

                    <?php if ($service->getUpdatedAt()): ?>
                        <dt class="col-sm-3 text-muted">Modifié le</dt>
                        <dd class="col-sm-9"><?= date('d/m/Y H:i', strtotime($service->getUpdatedAt())) ?></dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>

        <!-- Prestataires proposant ce service -->
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Prestataires proposant ce service (<span class="text-primary"><?= $service->getNbPrestataires() ?></span>)</h5>
                <a href="<?= $baseUrl ?>admin/services/<?= $service->getId() ?>/edit" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-pencil me-1"></i> Gérer
                </a>
            </div>
            <div class="card-body p-0">
                <?php $prestataires = $service->getPrestataires(); ?>
                <?php if (empty($prestataires)): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-building fs-1 d-block mb-2"></i>
                        Aucun prestataire ne propose ce service.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Prestataire</th>
                                    <th>Email</th>
                                    <th class="text-end">Prix spécifique</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($prestataires as $p): ?>
                                    <tr>
                                        <td class="fw-medium"><?= e($p->getNom()) ?></td>
                                        <td><?= e($p->getEmail()) ?></td>
                                        <td class="text-end">
                                            <span class="text-muted">—</span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="<?= $baseUrl ?>admin/services/<?= $service->getId() ?>/edit" class="btn btn-primary">
                        <i class="bi bi-pencil me-1"></i> Modifier
                    </a>
                    <form method="POST" action="<?= $baseUrl ?>admin/services/<?= $service->getId() ?>/delete"
                          onsubmit="return confirm('Supprimer ce service ? Cette action est irréversible et supprimera aussi ses associations aux prestataires.');">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-trash me-1"></i> Supprimer
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0">Statistiques</h5>
            </div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-6 text-muted">Prestataires associés</dt>
                    <dd class="col-6 fw-medium text-end"><?= $service->getNbPrestataires() ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>
<?php $content = ob_get_clean(); ?>
<?php include __DIR__ . '/../../layouts/admin.php'; ?>