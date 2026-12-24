<?php

?>
<link rel="stylesheet" href="<?= asset('css/places.css') ?>">
<div class="wrap page pl">
    <div class="pl-head">
        <div><h1>Mes réservations</h1><p>Les places de parking que vous avez réservées.</p></div>
        <div class="pl-actions">
            <?php if (can('places.publish')): ?><a class="btn btn-sm" href="<?= url('reservations_recues') ?>"><?= icon('calendar', 14) ?> Réservations reçues</a><?php endif; ?>
            <a class="btn btn-primary" href="<?= url('places') ?>"><?= icon('search', 14) ?> Trouver une place</a>
        </div>
    </div>

    <?php if (!$reservations): ?>
        <p class="pl-card pl-empty">Vous n’avez pas encore de réservation de parking.<br><a href="<?= url('places') ?>"><b>Cherchez une place</b></a> pour commencer.</p>
    <?php else: ?>
        <div class="pl-card pl-table-wrap">
            <table class="pl-table">
                <thead><tr><th>Réf.</th><th>Parking · place</th><th>Début</th><th>Fin</th><th>Total</th><th>Statut</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($reservations as $r): ?>
                    <tr>
                        <td><b><?= e($r->getShortRef()) ?></b></td>
                        <td><?= e($r->getParkingNom()) ?> · <b><?= e($r->getNumero()) ?></b></td>
                        <td><?= e(format_date($r->getDebut(), true)) ?></td>
                        <td><?= e(format_date($r->getFin(), true)) ?></td>
                        <td><?= e($r->getPrixTotalFormate()) ?></td>
                        <td><span class="badge <?= $r->isConfirmee() ? 'badge-ok' : 'badge-off' ?>"><?= $r->isConfirmee() ? 'Confirmée' : 'Annulée' ?></span><?= $r->isArrivee() ? ' <span class="badge badge-ok">Arrivé</span>' : '' ?></td>
                        <td class="right"><a class="btn btn-sm <?= $r->canCancel() ? 'btn-primary' : '' ?>" href="<?= url('reservation_show', ['ref' => $r->getReference()]) ?>"><?= $r->canCancel() ? 'QR code' : 'Voir' ?></a>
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
