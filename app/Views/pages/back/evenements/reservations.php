<?php
/** @var ReservationEvenementModel[] $reservations */
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_evenements') ?>">Événements</a> / Réservations</div>
        <h1>Réservations d’événements</h1>
        <p><?= count($reservations) ?> réservation(s) · gestion séparée des réservations de parking</p>
    </div>
    <a class="btn" href="<?= url('admin_evenements') ?>"><?= icon('arrow-left') ?> Événements</a>
</div>

<div class="p">
    <?php if (!$reservations): ?>
        <div class="empty">Aucune réservation d’événement.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Événement</th><th>Participant</th><th>Email</th><th>Réservé le</th><th>Statut</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($reservations as $reservation): ?>
                    <tr>
                        <td><b><?= e($reservation->getEvenementTitre()) ?></b><small class="muted"><?= e(format_date($reservation->getEvenementDate(), true)) ?></small></td>
                        <td><?= e($reservation->getPrenom() . ' ' . $reservation->getNom()) ?></td>
                        <td><?= e($reservation->getEmail()) ?></td>
                        <td><?= e(format_date($reservation->getDateReservation(), true)) ?></td>
                        <td><span class="st <?= $reservation->getStatut() === 'confirmee' ? 's3' : 's1' ?>"><?= $reservation->getStatut() === 'confirmee' ? 'Confirmée' : 'Annulée' ?></span></td>
                        <td>
                            <?php if ($reservation->getStatut() === 'confirmee'): ?>
                                <form class="js-confirm" method="POST" action="<?= url('admin_reservation_evenement_cancel') ?>" data-confirm="Annuler cette réservation ?" data-confirm-label="Annuler" data-danger="1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="reservation_id" value="<?= $reservation->getId() ?>">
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
