<?php
/**
 * pages/back/services/_results.php — tableau des services.
 * Inclus par index.php au premier affichage, et renvoyé seul par la recherche dynamique.
 * Attend : $services (ServiceModel[]), $filters
 */
?>
<div class="table-wrap">
    <table class="data">
        <thead>
            <tr><th>Service</th><th>Prix de base</th><th>Prestataires</th><th>Statut</th><th>Créé le</th><th></th></tr>
        </thead>
        <tbody>
        <?php if (!$services): ?>
            <tr><td colspan="6" class="empty"><?= icon('search', 20) ?><br><?= ($filters['q'] ?? '') !== '' ? 'Aucun service ne correspond à « ' . e($filters['q']) . ' ».' : 'Aucun service trouvé.' ?></td></tr>
        <?php endif; ?>
        <?php foreach ($services as $s): /** @var ServiceModel $s */ ?>
            <?php $actif = $s->getStatut() === 'actif'; ?>
            <tr>
                <td>
                    <a class="who-cell" href="<?= url('admin_service_show', ['id' => $s->getId()]) ?>">
                        <span class="avatar"><?= e(initials('', $s->getNom())) ?></span>
                        <span><b><?= e($s->getNom()) ?></b><small><?= ServiceModel::uniteLabel($s->getUnite()) ?></small></span>
                    </a>
                </td>
                <td class="nowrap"><?= number_format($s->getPrix(), 2, ',', ' ') ?> TND</td>
                <td><span class="badge badge-client"><?= $s->getNbPrestataires() ?> prestataire<?= $s->getNbPrestataires() > 1 ? 's' : '' ?></span></td>
                <td><span class="badge <?= $actif ? 'badge-actif' : 'badge-bloque' ?>"><?= ServiceModel::statutLabel($s->getStatut()) ?></span></td>
                <td class="nowrap"><?= e(format_date($s->getCreatedAt())) ?></td>
                <td>
                    <div class="actions">
                        <a class="btn btn-icon" href="<?= url('admin_service_show', ['id' => $s->getId()]) ?>" title="Voir la fiche" aria-label="Voir <?= e($s->getNom()) ?>"><?= icon('eye') ?></a>
                        <?php if (can('services.manage')): ?>
                            <a class="btn btn-icon" href="<?= url('admin_service_edit', ['id' => $s->getId()]) ?>" title="Modifier" aria-label="Modifier <?= e($s->getNom()) ?>"><?= icon('edit') ?></a>
                            <form class="inline js-confirm" method="POST" action="<?= url('admin_service_delete') ?>"
                                  data-confirm="Supprimer définitivement le service « <?= e($s->getNom()) ?> » ?" data-confirm-label="Supprimer" data-danger="1">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $s->getId() ?>">
                                <button type="submit" class="btn btn-icon btn-danger" title="Supprimer" aria-label="Supprimer <?= e($s->getNom()) ?>"><?= icon('trash') ?></button>
                            </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="pagination">
    <span><?= count($services) ?> résultat(s)</span>
</div>
