<?php
/**
 * pages/back/prestataires/_results.php — tableau des prestataires.
 * Inclus par index.php au premier affichage, et renvoyé seul par la recherche dynamique.
 * Attend : $prestataires (PrestataireModel[]), $filters
 */
?>
<div class="table-wrap">
    <table class="data">
        <thead>
            <tr><th>Prestataire</th><th>Contact</th><th>Services</th><th>Statut</th><th>Créé le</th><th></th></tr>
        </thead>
        <tbody>
        <?php if (!$prestataires): ?>
            <tr><td colspan="6" class="empty"><?= icon('search', 20) ?><br><?= ($filters['q'] ?? '') !== '' ? 'Aucun prestataire ne correspond à « ' . e($filters['q']) . ' ».' : 'Aucun prestataire trouvé.' ?></td></tr>
        <?php endif; ?>
        <?php foreach ($prestataires as $p): /** @var PrestataireModel $p */ ?>
            <?php $actif = $p->getStatut() === 'actif'; ?>
            <tr>
                <td>
                    <a class="who-cell" href="<?= url('admin_prestataire_show', ['id' => $p->getId()]) ?>">
                        <span class="avatar"><?= e(initials('', $p->getNom())) ?></span>
                        <span><b><?= e($p->getNom()) ?></b><small><?= e($p->getEmail()) ?></small></span>
                    </a>
                </td>
                <td><?= e($p->getTelephone()) ?><?php if ($p->getSiteWeb()): ?><br><a href="<?= e($p->getSiteWeb()) ?>" target="_blank" rel="noopener"><small><?= e($p->getSiteWeb()) ?></small></a><?php endif; ?></td>
                <td><span class="badge badge-client"><?= $p->getNbServices() ?> service<?= $p->getNbServices() > 1 ? 's' : '' ?></span></td>
                <td><span class="badge <?= $actif ? 'badge-actif' : 'badge-bloque' ?>"><?= PrestataireModel::statutLabel($p->getStatut()) ?></span></td>
                <td class="nowrap"><?= e(format_date($p->getCreatedAt())) ?></td>
                <td>
                    <div class="actions">
                        <a class="btn btn-icon" href="<?= url('admin_prestataire_show', ['id' => $p->getId()]) ?>" title="Voir la fiche" aria-label="Voir <?= e($p->getNom()) ?>"><?= icon('eye') ?></a>
                        <?php if (can('prestataires.manage')): ?>
                            <a class="btn btn-icon" href="<?= url('admin_prestataire_edit', ['id' => $p->getId()]) ?>" title="Modifier" aria-label="Modifier <?= e($p->getNom()) ?>"><?= icon('edit') ?></a>
                            <form class="inline js-confirm" method="POST" action="<?= url('admin_prestataire_delete') ?>"
                                  data-confirm="Supprimer définitivement le prestataire « <?= e($p->getNom()) ?> » ?" data-confirm-label="Supprimer" data-danger="1">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $p->getId() ?>">
                                <button type="submit" class="btn btn-icon btn-danger" title="Supprimer" aria-label="Supprimer <?= e($p->getNom()) ?>"><?= icon('trash') ?></button>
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
    <span><?= count($prestataires) ?> résultat(s)</span>
</div>
