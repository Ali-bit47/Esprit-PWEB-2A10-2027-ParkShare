<?php
/**
 * pages/back/services/index.php — liste des services.
 * Attend : $services (ServiceModel[]), $stats, $filters
 */
$totalAssoc = 0;
foreach ($services as $s) { $totalAssoc += $s->getNbPrestataires(); }
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / Services</div>
        <h1>Services</h1>
        <p><?= $stats['total'] ?> service(s) · <?= $stats['actif'] ?> actif(s)</p>
    </div>
    <div class="top-actions">
        <a class="btn btn-primary" href="<?= url('admin_service_create') ?>"><?= icon('plus') ?> Nouveau service</a>
    </div>
</div>

<div class="k four" style="margin-bottom:14px">
    <div class="t"><small>Total</small><b><?= $stats['total'] ?></b></div>
    <div class="t"><small>Actifs</small><b><?= $stats['actif'] ?></b><i>En activité</i></div>
    <div class="t"><small>Inactifs</small><b><?= $stats['inactif'] ?></b></div>
    <div class="t"><small>Associations</small><b><?= $totalAssoc ?></b><i>Prestataires liés</i></div>
</div>

<div class="p">
    <form class="toolbar" method="GET" action="index.php" autocomplete="off">
        <input type="hidden" name="action" value="admin_services">
        <div class="field">
            <label for="f-statut">Statut</label>
            <select class="select" id="f-statut" name="statut" onchange="this.form.submit()">
                <option value="">Tous</option>
                <option value="actif" <?= $filters['statut'] === 'actif' ? 'selected' : '' ?>>Actif</option>
                <option value="inactif" <?= $filters['statut'] === 'inactif' ? 'selected' : '' ?>>Inactif</option>
            </select>
        </div>
    </form>

    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr><th>Service</th><th>Prix de base</th><th>Prestataires</th><th>Statut</th><th>Créé le</th><th></th></tr>
            </thead>
            <tbody>
            <?php if (!$services): ?>
                <tr><td colspan="6" class="empty"><?= icon('search', 20) ?><br>Aucun service trouvé.</td></tr>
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
                    <td class="nowrap"><?= number_format($s->getPrix(), 2, ',', ' ') ?> €</td>
                    <td><span class="badge badge-client"><?= $s->getNbPrestataires() ?> prestataire<?= $s->getNbPrestataires() > 1 ? 's' : '' ?></span></td>
                    <td><span class="badge <?= $actif ? 'badge-actif' : 'badge-bloque' ?>"><?= ServiceModel::statutLabel($s->getStatut()) ?></span></td>
                    <td class="nowrap"><?= e(format_date($s->getCreatedAt())) ?></td>
                    <td>
                        <div class="actions">
                            <a class="btn btn-icon" href="<?= url('admin_service_show', ['id' => $s->getId()]) ?>" title="Voir la fiche" aria-label="Voir <?= e($s->getNom()) ?>"><?= icon('eye') ?></a>
                            <a class="btn btn-icon" href="<?= url('admin_service_edit', ['id' => $s->getId()]) ?>" title="Modifier" aria-label="Modifier <?= e($s->getNom()) ?>"><?= icon('edit') ?></a>
                            <form class="inline js-confirm" method="POST" action="<?= url('admin_service_delete') ?>"
                                  data-confirm="Supprimer définitivement le service « <?= e($s->getNom()) ?> » ?" data-confirm-label="Supprimer" data-danger="1">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $s->getId() ?>">
                                <button type="submit" class="btn btn-icon btn-danger" title="Supprimer" aria-label="Supprimer <?= e($s->getNom()) ?>"><?= icon('trash') ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
