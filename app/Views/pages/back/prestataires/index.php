<?php
/**
 * app/Views/pages/back/prestataires/index.php
 * Liste des prestataires (Back Office)
 */
$pageTitle = $title;
$currentPage = $currentPage;
$baseUrl = APP_URL;
?>
<?php ob_start(); ?>
<div class="page-header d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="bi bi-building me-2"></i>Prestataires</h1>
    <a href="<?= $baseUrl ?>admin/prestataires/create" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Nouveau prestataire
    </a>
</div>

<?php if (flash('success')): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= flash('success') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if (flash('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= flash('error') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Stats -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card bg-light border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="h4 text-primary mb-0"><?= $stats['total'] ?></div>
                <div class="text-muted small">Total</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-light border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="h4 text-success mb-0"><?= $stats['actif'] ?></div>
                <div class="text-muted small">Actifs</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-light border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="h4 text-secondary mb-0"><?= $stats['inactif'] ?></div>
                <div class="text-muted small">Inactifs</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-light border-0 shadow-sm h-100">
            <div class="card-body text-center">
                <div class="h4 text-info mb-0">
                    <?php
                    $totalServices = 0;
                    foreach ($prestataires as $p) { $totalServices += $p->getNbServices(); }
                    echo $totalServices;
                    ?>
                </div>
                <div class="text-muted small">Associations services</div>
            </div>
        </div>
    </div>
</div>

<!-- Filtres -->
<div class="card mb-4 shadow-sm">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label fw-medium">Statut</label>
                <select name="statut" class="form-select" onchange="this.form.submit()">
                    <option value="">Tous</option>
                    <option value="actif" <?= $filters['statut'] === 'actif' ? 'selected' : '' ?>>Actif</option>
                    <option value="inactif" <?= $filters['statut'] === 'inactif' ? 'selected' : '' ?>>Inactif</option>
                </select>
            </div>
        </form>
    </div>
</div>

<!-- Tableau -->
<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Nom</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Services</th>
                        <th class="text-center">Statut</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($prestataires)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-building fs-1 d-block mb-2"></i>
                                Aucun prestataire trouvé.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($prestataires as $p): ?>
                            <tr>
                                <td class="ps-4 fw-medium"><?= e($p->getNom()) ?></td>
                                <td><?= e($p->getEmail()) ?></td>
                                <td><?= e($p->getTelephone()) ?></td>
                                <td>
                                    <span class="badge bg-info text-dark"><?= $p->getNbServices() ?> service<?= $p->getNbServices() > 1 ? 's' : '' ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-<?= $p->getStatut() === 'actif' ? 'success' : 'secondary' ?>">
                                        <?= PrestataireModel::statutLabel($p->getStatut()) ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= $baseUrl ?>admin/prestataires/<?= $p->getId() ?>"
                                           class="btn btn-outline-primary" title="Voir">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="<?= $baseUrl ?>admin/prestataires/<?= $p->getId() ?>/edit"
                                           class="btn btn-outline-secondary" title="Modifier">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST" action="<?= $baseUrl ?>admin/prestataires/<?= $p->getId() ?>/delete"
                                              class="d-inline" onsubmit="return confirm('Supprimer ce prestataire ? Cette action est irréversible.');">
                                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                            <button type="submit" class="btn btn-outline-danger" title="Supprimer">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php $content = ob_get_clean(); ?>
<?php include __DIR__ . '/../../layouts/admin.php'; ?>