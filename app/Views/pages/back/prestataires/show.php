<?php
/**
 * app/Views/pages/back/prestataires/show.php
 * Détail d'un prestataire (Back Office)
 */
$pageTitle = $title;
$currentPage = $currentPage;
$baseUrl = APP_URL;
$prestataire = $prestataire; // PrestataireModel
?>
<?php ob_start(); ?>
<div class="page-header d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1"><?= e($prestataire->getNom()) ?></h1>
        <span class="badge bg-<?= $prestataire->getStatut() === 'actif' ? 'success' : 'secondary' ?> fs-6">
            <?= PrestataireModel::statutLabel($prestataire->getStatut()) ?>
        </span>
    </div>
    <div class="btn-group">
        <a href="<?= $baseUrl ?>admin/prestataires" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Liste
        </a>
        <a href="<?= $baseUrl ?>admin/prestataires/<?= $prestataire->getId() ?>/edit" class="btn btn-outline-primary">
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
                    <dt class="col-sm-3 text-muted">Email</dt>
                    <dd class="col-sm-9"><a href="mailto:<?= e($prestataire->getEmail()) ?>"><?= e($prestataire->getEmail()) ?></a></dd>

                    <dt class="col-sm-3 text-muted">Téléphone</dt>
                    <dd class="col-sm-9"><a href="tel:<?= e($prestataire->getTelephone()) ?>"><?= e($prestataire->getTelephone()) ?></a></dd>

                    <?php if ($prestataire->getAdresse()): ?>
                        <dt class="col-sm-3 text-muted">Adresse</dt>
                        <dd class="col-sm-9"><?= e($prestataire->getAdresse()) ?></dd>
                    <?php endif; ?>

                    <?php if ($prestataire->getSiteWeb()): ?>
                        <dt class="col-sm-3 text-muted">Site Web</dt>
                        <dd class="col-sm-9"><a href="<?= e($prestataire->getSiteWeb()) ?>" target="_blank" rel="noopener"><?= e($prestataire->getSiteWeb()) ?></a></dd>
                    <?php endif; ?>

                    <?php if ($prestataire->getDescription()): ?>
                        <dt class="col-sm-3 text-muted">Description</dt>
                        <dd class="col-sm-9"><?= nl2br(e($prestataire->getDescription())) ?></dd>
                    <?php endif; ?>

                    <dt class="col-sm-3 text-muted">Créé le</dt>
                    <dd class="col-sm-9"><?= $prestataire->getCreatedAt() ? date('d/m/Y H:i', strtotime($prestataire->getCreatedAt())) : '—' ?></dd>

                    <?php if ($prestataire->getUpdatedAt()): ?>
                        <dt class="col-sm-3 text-muted">Modifié le</dt>
                        <dd class="col-sm-9"><?= date('d/m/Y H:i', strtotime($prestataire->getUpdatedAt())) ?></dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>

        <!-- Services associés -->
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Services proposés (<span class="text-primary"><?= $prestataire->getNbServices() ?></span>)</h5>
                <a href="<?= $baseUrl ?>admin/prestataires/<?= $prestataire->getId() ?>/edit" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-pencil me-1"></i> Gérer
                </a>
            </div>
            <div class="card-body p-0">
                <?php $services = $prestataire->getServices(); ?>
                <?php if (empty($services)): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-tag fs-1 d-block mb-2"></i>
                        Aucun service associé.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Service</th>
                                    <th>Unité</th>
                                    <th class="text-end">Prix</th>
                                    <th class="text-end">Prix spécifique</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($services as $s): ?>
                                    <tr>
                                        <td class="fw-medium"><?= e($s->getNom()) ?></td>
                                        <td><?= ServiceModel::uniteLabel($s->getUnite()) ?></td>
                                        <td class="text-end"><?= number_format($s->getPrix(), 2, ',', ' ') ?> €</td>
                                        <td class="text-end">
                                            <?php
                                            // Note: on ne peut pas accéder au prix_specifique depuis le modèle actuel
                                            // faudrait l'ajouter, pour l'instant on affiche le prix du service
                                            ?>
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
                    <a href="<?= $baseUrl ?>admin/prestataires/<?= $prestataire->getId() ?>/edit" class="btn btn-primary">
                        <i class="bi bi-pencil me-1"></i> Modifier
                    </a>
                    <form method="POST" action="<?= $baseUrl ?>admin/prestataires/<?= $prestataire->getId() ?>/delete"
                          onsubmit="return confirm('Supprimer ce prestataire ? Cette action est irréversible et supprimera aussi ses associations aux services.');">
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
                    <dt class="col-6 text-muted">Services associés</dt>
                    <dd class="col-6 fw-medium text-end"><?= $prestataire->getNbServices() ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>
<?php $content = ob_get_clean(); ?>
<?php include __DIR__ . '/../../layouts/admin.php'; ?>