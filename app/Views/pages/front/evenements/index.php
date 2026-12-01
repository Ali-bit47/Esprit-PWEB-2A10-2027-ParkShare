<?php
/** @var EvenementModel[] $events */
?>
<section class="page">
    <div class="wrap">
        <div class="page-head">
            <div>
                <h1>Événements à venir</h1>
                <p>Découvrez les événements et réservez votre participation.</p>
            </div>
            <?php if (AuthController::isAuthenticated()): ?>
                <a class="btn" href="<?= url('reservations_evenements') ?>">Mes réservations</a>
            <?php endif; ?>
        </div>

        <?php if (!$events): ?>
            <div class="card"><p>Aucun événement n’est actuellement programmé.</p></div>
        <?php else: ?>
            <div class="place-grid">
                <?php foreach ($events as $event): ?>
                    <article class="place">
                        <div class="place-head">
                            <span class="th"><?= icon('calendar', 22) ?></span>
                            <div>
                                <h2><?= e($event->getTitre()) ?></h2>
                                <p><?= icon('map-pin', 12) ?> <?= e($event->getLieu()) ?></p>
                            </div>
                        </div>
                        <p><?= e(mb_strimwidth($event->getDescription(), 0, 180, '…', 'UTF-8')) ?></p>
                        <div class="tags">
                            <span class="tag"><?= icon('clock', 12) ?> <?= e(format_date($event->getDateDebut(), true)) ?></span>
                            <span class="tag"><?= icon('users', 12) ?> <?= $event->getPlacesDisponibles() ?> place(s) restante(s)</span>
                        </div>
                        <div class="place-foot">
                            <a class="btn btn-primary" href="<?= url('evenement_show', ['id' => $event->getId()]) ?>">Détails et réservation <?= icon('arrow-right', 14) ?></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
