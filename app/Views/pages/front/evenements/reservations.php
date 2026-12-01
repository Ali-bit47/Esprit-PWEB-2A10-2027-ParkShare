<?php
/** @var ReservationEvenementModel[] $reservations */
?>
<section class="page">
    <div class="wrap">
        <div class="page-head">
            <div>
                <a href="<?= url('evenements') ?>"><?= icon('arrow-left', 14) ?> Événements</a>
                <h1>Mes réservations d’événements</h1>
            </div>
        </div>

        <?php if (!$reservations): ?>
            <div class="card">
                <p>Vous n’avez pas encore réservé d’événement.</p>
                <a class="btn btn-primary" href="<?= url('evenements') ?>">Découvrir les événements</a>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Événement</th><th>Date</th><th>Réservé le</th><th>Statut</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($reservations as $reservation): ?>
                            <tr>
                                <td><?= e($reservation->getEvenementTitre()) ?></td>
                                <td><?= e(format_date($reservation->getEvenementDate(), true)) ?></td>
                                <td><?= e(format_date($reservation->getDateReservation(), true)) ?></td>
                                <td><span class="st <?= $reservation->getStatut() === 'confirmee' ? 's3' : 's1' ?>"><?= $reservation->getStatut() === 'confirmee' ? 'Confirmée' : 'Annulée' ?></span></td>
                                <td>
                                    <?php if ($reservation->getStatut() === 'confirmee' && strtotime($reservation->getEvenementDate()) > time()): ?>
                                        <form class="js-confirm" method="POST" action="<?= url('reservation_evenement_cancel') ?>" data-confirm="Annuler votre réservation pour cet événement ?" data-confirm-label="Annuler">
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
            </div>
        <?php endif; ?>
    </div>
</section>
