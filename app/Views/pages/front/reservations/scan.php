<?php

$layoutIsAdmin = can('backoffice');
echo $layoutIsAdmin ? '<div class="pl">' : '<div class="wrap page pl">';
$messages = [
    'ok' => ['Réservation valide : vous pouvez valider l’arrivée du client.', 'pl-note-ok'],
    'tot' => ['Trop tôt : l’arrivée peut être validée 30 minutes avant le début de la réservation.', 'pl-note'],
    'arrivee' => ['L’arrivée de ce client a déjà été validée.', 'pl-note'],
    'expiree' => ['Cette réservation est terminée.', 'pl-note'],
    'annulee' => ['Cette réservation a été annulée : ne laissez pas entrer ce client.', 'pl-note'],
];
?>
<link rel="stylesheet" href="<?= asset('css/places.css') ?>">
    <div class="pl-head">
        <div>
            <a class="pl-back" href="<?= url($layoutIsAdmin ? 'admin_reservations' : 'reservations_recues') ?>">← Réservations</a>
            <h1>Valider une arrivée</h1>
            <p>Réservation <?= e($r->getShortRef()) ?></p>
        </div>
    </div>

    <p class="pl-card <?= e($messages[$etat][1]) ?>"><?= e($messages[$etat][0]) ?></p>

    <div class="pl-card">
        <dl class="pl-dl">
            <dt>Parking</dt><dd><?= e($r->getParkingNom()) ?></dd>
            <dt>Place</dt><dd><b><?= e($r->getNumero()) ?></b> (<?= e($r->getPlaceTypeLabel()) ?>)</dd>
            <dt>Client</dt><dd><?= e($r->getNomClient()) ?> · <?= e($r->getTelephone()) ?></dd>
            <dt>Plaque</dt><dd><b><?= e($r->getPlaque()) ?></b></dd>
            <dt>Du</dt><dd><?= e(format_date($r->getDebut(), true)) ?></dd>
            <dt>Au</dt><dd><?= e(format_date($r->getFin(), true)) ?></dd>
            <?php if ($r->isArrivee()): ?><dt>Arrivée</dt><dd><?= e(format_date((string) $r->getArriveeLe(), true)) ?></dd><?php endif; ?>
        </dl>
        <div class="pl-actions" style="margin-top:18px">
            <?php if ($etat === 'ok'): ?>
                <form class="inline" method="POST" action="<?= url('reservation_arrival') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="ref" value="<?= e($r->getReference()) ?>">
                    <button type="submit" class="btn btn-primary"><?= icon('check', 14) ?> Valider l’arrivée</button>
                </form>
            <?php endif; ?>
            <a class="btn" href="<?= url('reservation_show', ['ref' => $r->getReference()]) ?>">Détail de la réservation</a>
        </div>
    </div>
</div>
