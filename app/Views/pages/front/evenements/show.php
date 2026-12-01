<?php
/** @var EvenementModel $event */
?>
<section class="page">
    <div class="wrap">
        <div class="page-head">
            <div>
                <a href="<?= url('evenements') ?>"><?= icon('arrow-left', 14) ?> Tous les événements</a>
                <h1><?= e($event->getTitre()) ?></h1>
                <p><?= icon('map-pin', 14) ?> <?= e($event->getLieu()) ?></p>
            </div>
            <?php if (AuthController::isAuthenticated()): ?>
                <a class="btn" href="<?= url('reservations_evenements') ?>">Mes réservations</a>
            <?php endif; ?>
        </div>

        <div class="card">
            <p><?= nl2br(e($event->getDescription())) ?></p>
            <dl class="dl">
                <dt>Début</dt><dd><?= e(format_date($event->getDateDebut(), true)) ?></dd>
                <dt>Fin</dt><dd><?= e(format_date($event->getDateFin(), true)) ?></dd>
                <dt>Lieu</dt><dd><?= e($event->getLieu()) ?></dd>
                <dt>Disponibilité</dt><dd><?= $event->getPlacesDisponibles() ?> place(s) sur <?= $event->getCapacite() ?></dd>
            </dl>

            <?php if ($reservation && $reservation['statut'] === 'confirmee'): ?>
                <p class="form-message ok" role="status"><?= icon('check') ?> Votre participation est réservée.</p>
                <?php if (strtotime($event->getDateDebut()) > time()): ?>
                    <form class="js-confirm" method="POST" action="<?= url('reservation_evenement_cancel') ?>" data-confirm="Annuler votre réservation pour cet événement ?" data-confirm-label="Annuler">
                        <?= csrf_field() ?>
                        <input type="hidden" name="reservation_id" value="<?= (int) $reservation['id'] ?>">
                        <button class="btn" type="submit">Annuler ma réservation</button>
                    </form>
                <?php endif; ?>
            <?php elseif (!AuthController::isAuthenticated()): ?>
                <a class="btn btn-primary" href="<?= url('login') ?>">Connectez-vous pour réserver</a>
            <?php elseif (!can('evenements.reserve')): ?>
                <p class="note">Votre compte ne dispose pas de l’autorisation nécessaire pour réserver cet événement.</p>
            <?php elseif ($event->getPlacesDisponibles() < 1 || strtotime($event->getDateDebut()) <= time()): ?>
                <p class="note">Les réservations ne sont plus disponibles pour cet événement.</p>
            <?php else: ?>
                <form method="POST" action="<?= url('reservation_evenement_create') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="evenement_id" value="<?= $event->getId() ?>">
                    <button class="btn btn-primary" type="submit"><?= icon('check') ?> Réserver ma place</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>
