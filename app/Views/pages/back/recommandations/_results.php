<?php
/**
 * pages/back/recommandations/_results.php — tableau des recommandations.
 * Inclus par index.php au premier affichage, et renvoyé seul par la recherche dynamique.
 * Attend : $recommandations (RecommandationModel[]), $filters
 */
?>
<div class="table-wrap">
    <table class="data">
        <thead>
            <tr><th>Recommandation</th><th>Proposée par</th><th>Statut</th><th>Décidée par</th><th>Service lié</th><th>Envoyée le</th><th></th></tr>
        </thead>
        <tbody>
        <?php if (!$recommandations): ?>
            <tr><td colspan="7" class="empty"><?= icon('search', 20) ?><br><?= ($filters['q'] ?? '') !== '' ? 'Aucune recommandation ne correspond à « ' . e($filters['q']) . ' ».' : 'Aucune recommandation dans cette catégorie.' ?></td></tr>
        <?php endif; ?>
        <?php foreach ($recommandations as $r): /** @var RecommandationModel $r */ ?>
            <?php $badge = $r->getStatut() === 'approuvee' ? 'badge-actif' : ($r->getStatut() === 'rejetee' ? 'badge-bloque' : 'badge-client'); ?>
            <tr>
                <td>
                    <a class="who-cell" href="<?= url('admin_recommandation_show', ['id' => $r->getId()]) ?>">
                        <span class="avatar"><?= e(initials('', $r->getTitre())) ?></span>
                        <span><b><?= e($r->getTitre()) ?></b><small><?= e(mb_strimwidth(strip_tags($r->getDescription()), 0, 60, '…')) ?></small></span>
                    </a>
                </td>
                <td><?= e(trim($r->getAuteurPrenom() . ' ' . $r->getAuteurNom())) ?><br><small class="muted"><?= e($r->getAuteurEmail()) ?> · <?= e(role_label($r->getAuteurRole())) ?></small></td>
                <td><span class="badge <?= $badge ?>"><?= RecommandationModel::statutLabel($r->getStatut()) ?></span></td>
                <td><?= $r->getRelecteurNom() ? e(trim($r->getRelecteurNom())) : '<span class="muted">—</span>' ?></td>
                <td><?= $r->getServiceNom() ? '<a href="' . url('admin_service_show', ['id' => $r->getServiceId()]) . '">' . e($r->getServiceNom()) . '</a>' : '<span class="muted">—</span>' ?></td>
                <td class="nowrap"><?= e(format_date($r->getCreatedAt())) ?></td>
                <td>
                    <div class="actions">
                        <a class="btn btn-icon" href="<?= url('admin_recommandation_show', ['id' => $r->getId()]) ?>" title="Examiner" aria-label="Examiner <?= e($r->getTitre()) ?>"><?= icon('eye') ?></a>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="pagination">
    <span><?= count($recommandations) ?> résultat(s)</span>
</div>
