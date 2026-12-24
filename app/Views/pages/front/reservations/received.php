<?php

$wrapOpen = $layout === 'front' ? '<div class="wrap page pl">' : '<div class="pl">';
echo $wrapOpen;
?>
<link rel="stylesheet" href="<?= asset('css/places.css') ?>">
    <div class="pl-head">
        <div>
            <?php if ($layout === 'admin'): ?><a class="pl-back" href="<?= url('admin_places') ?>">← Places et réservations</a>
            <?php else: ?><a class="pl-back" href="<?= url('mes_places') ?>">← Mes parkings</a><?php endif; ?>
            <h1><?= $layout === 'admin' ? 'Toutes les réservations de parking' : 'Réservations reçues' ?></h1>
            <p><?= count($reservations) ?> réservation<?= count($reservations) > 1 ? 's' : '' ?></p>
        </div>
    </div>

    <form class="pl-card pl-check" id="pl-form-code" method="POST" action="<?= url('reservation_check') ?>" novalidate>
        <?= csrf_field() ?>
        <label class="pl-lab" for="code">Le QR code ne se scanne pas ? Saisissez le code du client</label>
        <div class="pl-actions">
            <input type="text" id="code" name="code" placeholder="Code de 16 caractères" autocomplete="off" maxlength="25">
            <button type="submit" class="btn btn-primary"><?= icon('check', 14) ?> Vérifier</button>
        </div>
    </form>

    <?php if (!$reservations): ?>
        <p class="pl-card pl-empty">Aucune réservation pour le moment.</p>
    <?php else: ?>
        <div class="pl-card pl-table-wrap">
            <table class="pl-table">
                <thead><tr><th>Réf.</th><th>Parking · place</th><th>Client</th><th>Plaque</th><th>Du</th><th>Au</th><th>Total</th><th>Statut</th><th>Arrivée</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($reservations as $r): ?>
                    <tr>
                        <td><b><?= e($r->getShortRef()) ?></b></td>
                        <td><?= e($r->getParkingNom()) ?> · <b><?= e($r->getNumero()) ?></b></td>
                        <td><?= e($r->getNomClient()) ?><br><small class="pl-muted"><?= e($r->getTelephone()) ?></small></td>
                        <td><?= e($r->getPlaque()) ?></td>
                        <td><?= e(format_date($r->getDebut(), true)) ?></td>
                        <td><?= e(format_date($r->getFin(), true)) ?></td>
                        <td><?= e($r->getPrixTotalFormate()) ?></td>
                        <td><span class="badge <?= $r->isConfirmee() ? 'badge-ok' : 'badge-off' ?>"><?= $r->isConfirmee() ? 'Confirmée' : 'Annulée' ?></span></td>
                        <td><?= $r->isArrivee() ? '<span class="badge badge-ok">Arrivé</span>' : ($r->getEtatArrivee() === 'ok' || $r->getEtatArrivee() === 'tot' ? '<span class="badge badge-off">Attendu</span>' : '<span class="pl-muted">—</span>') ?></td>
                        <td class="right">
                            <?php if ($r->getEtatArrivee() === 'ok'): ?><a class="btn btn-sm btn-primary" href="<?= url('reservation_scan', ['ref' => $r->getReference()]) ?>">Valider</a><?php endif; ?>
                            <a class="btn btn-sm" href="<?= url('reservation_show', ['ref' => $r->getReference()]) ?>">Voir</a>
                            <?php if ($r->isEditableBy($me, $isAdmin)): ?><a class="btn btn-sm" href="<?= url('reservation_edit', ['ref' => $r->getReference()]) ?>">Modifier</a><?php endif; ?>
                            <?php if ($r->isDeletableBy($me, $isAdmin)): ?><form class="inline js-confirm" method="POST" action="<?= url('reservation_delete') ?>" data-confirm="Supprimer définitivement cette réservation ?" data-confirm-label="Supprimer" data-danger="1"><?= csrf_field() ?><input type="hidden" name="ref" value="<?= e($r->getReference()) ?>"><button type="submit" class="btn btn-sm btn-danger">Supprimer</button></form><?php endif; ?>

                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
