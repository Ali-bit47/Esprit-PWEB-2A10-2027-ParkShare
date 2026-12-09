<?php
/**
 * pages/back/prestataires/index.php — liste des prestataires.
 * Attend : $prestataires (PrestataireModel[]), $stats, $filters
 */
$totalAssoc = 0;
foreach ($prestataires as $p) { $totalAssoc += $p->getNbServices(); }
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / Prestataires</div>
        <h1>Prestataires</h1>
        <p><?= $stats['total'] ?> prestataire(s) · <?= $stats['actif'] ?> actif(s)</p>
    </div>
    <div class="top-actions">
        <a class="btn btn-primary" href="<?= url('admin_prestataire_create') ?>"><?= icon('plus') ?> Nouveau prestataire</a>
    </div>
</div>

<div class="k four" style="margin-bottom:14px">
    <div class="t"><small>Total</small><b><?= $stats['total'] ?></b></div>
    <div class="t"><small>Actifs</small><b><?= $stats['actif'] ?></b><i>En activité</i></div>
    <div class="t"><small>Inactifs</small><b><?= $stats['inactif'] ?></b></div>
    <div class="t"><small>Associations</small><b><?= $totalAssoc ?></b><i>Services liés</i></div>
</div>

<div class="p">
    <form class="toolbar" method="GET" action="index.php" autocomplete="off">
        <input type="hidden" name="action" value="admin_prestataires">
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
                <tr><th>Prestataire</th><th>Contact</th><th>Services</th><th>Statut</th><th>Créé le</th><th></th></tr>
            </thead>
            <tbody>
            <?php if (!$prestataires): ?>
                <tr><td colspan="6" class="empty"><?= icon('search', 20) ?><br>Aucun prestataire trouvé.</td></tr>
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
                            <a class="btn btn-icon" href="<?= url('admin_prestataire_edit', ['id' => $p->getId()]) ?>" title="Modifier" aria-label="Modifier <?= e($p->getNom()) ?>"><?= icon('edit') ?></a>
                            <form class="inline js-confirm" method="POST" action="<?= url('admin_prestataire_delete') ?>"
                                  data-confirm="Supprimer définitivement le prestataire « <?= e($p->getNom()) ?> » ?" data-confirm-label="Supprimer" data-danger="1">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $p->getId() ?>">
                                <button type="submit" class="btn btn-icon btn-danger" title="Supprimer" aria-label="Supprimer <?= e($p->getNom()) ?>"><?= icon('trash') ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
