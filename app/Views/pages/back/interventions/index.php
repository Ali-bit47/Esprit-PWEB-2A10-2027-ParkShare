<?php
/**
 * pages/back/interventions/index.php — espace technicien :
 *  - mes interventions (demandes que j'ai confirmées ou qui me sont assignées) ;
 *  - nouveaux signalements des clients, à confirmer.
 * Attend : $mine (EntretienModel[]), $unassigned (EntretienModel[])
 */
$renderTable = function (array $rows, string $emptyText): void { ?>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Demande</th><th>Élément</th><th>Lieu</th><th>Priorité</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="6" class="empty"><?= icon('wrench', 20) ?><br><?= e($emptyText) ?></td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r):
                $toConfirm = $r->getStatut() === EntretienModel::STATUS_PENDING; ?>
                <tr>
                    <td><a href="<?= url('intervention', ['id' => $r->getId()]) ?>"><b><?= e($r->getTitre()) ?></b></a><br><small class="muted"><?= e($r->getCode()) ?></small></td>
                    <td><?= e($r->getEquipementNom()) ?></td>
                    <td><?= e($r->getLieu() ?: '—') ?></td>
                    <td><span class="badge badge-prio-<?= e($r->getPriorite()) ?>"><?= e($r->priorityLabel()) ?></span></td>
                    <td><span class="badge badge-<?= e($r->getStatut()) ?>"><?= e($r->statusLabel()) ?></span></td>
                    <td>
                        <?php if ($toConfirm): ?>
                            <a class="btn btn-primary" href="<?= url('entretien_confirm', ['id' => $r->getId()]) ?>"><?= icon('check') ?> Confirmer</a>
                        <?php else: ?>
                            <a class="btn" href="<?= url('intervention', ['id' => $r->getId()]) ?>"><?= icon('wrench') ?> Ouvrir</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php };
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / Mes interventions</div>
        <h1>Mes interventions</h1>
        <p><?= count($mine) ?> intervention(s) à ma charge · <?= count($unassigned) ?> nouveau(x) signalement(s) à confirmer</p>
    </div>
</div>

<div class="p">
    <div class="section-title">Mes interventions</div>
    <?php $renderTable($mine, 'Aucune intervention pour le moment : confirmez un signalement ci-dessous.'); ?>
</div>

<div class="p">
    <div class="section-title">Nouveaux signalements des clients</div>
    <?php $renderTable($unassigned, 'Aucun nouveau signalement.'); ?>
</div>
