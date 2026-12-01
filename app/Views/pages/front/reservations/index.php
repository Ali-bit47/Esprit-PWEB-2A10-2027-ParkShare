<?php
/** @var ReservationModel[] $reservations */
?>
<div class="wrap page">
    <div class="page-head">
        <div>
            <h1>Mes réservations de parking</h1>
            <p>Consultez vos créneaux réservés et leur état.</p>
        </div>
        <a class="btn" href="<?= url('places') ?>"><?= icon('search') ?> Trouver une place</a>
    </div>

    <?php if (!$reservations): ?>
        <div class="card empty">Vous n’avez aucune réservation de parking.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr><th>Place</th><th>Créneau</th><th>Montant</th><th>État</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($reservations as $reservation): ?>
                        <?php $canCancel = $reservation->getStatus() === 'confirmed' && strtotime($reservation->getStartsAt()) > time(); ?>
                        <tr>
                            <td>
                                <a href="<?= url('place_show', ['id' => $reservation->getPlaceId()]) ?>"><b><?= e($reservation->getPlaceTitle()) ?></b></a>
                                <small class="muted"><?= e($reservation->getAddress()) ?> · <?= e($reservation->getCity()) ?></small>
                            </td>
                            <td><?= e(format_date($reservation->getStartsAt(), true)) ?><br>au <?= e(format_date($reservation->getEndsAt(), true)) ?></td>
                            <td><?= e(number_format($reservation->getTotalPrice(), 3, ',', ' ')) ?> DT</td>
                            <td><span class="badge <?= $reservation->getStatus() === 'confirmed' ? 'badge-actif' : 'badge-bloque' ?>"><?= $reservation->getStatus() === 'confirmed' ? 'Confirmée' : 'Annulée' ?></span></td>
                            <td>
                                <?php if ($canCancel): ?>
                                    <form class="inline js-confirm" method="POST" action="<?= url('reservation_cancel') ?>" data-confirm="Annuler cette réservation ?" data-confirm-label="Annuler">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= $reservation->getId() ?>">
                                        <button class="btn btn-sm" type="submit">Annuler</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
