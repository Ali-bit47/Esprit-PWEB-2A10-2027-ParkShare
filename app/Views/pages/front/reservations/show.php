<?php

$etatLabels = ['ok' => 'Prête pour l’entrée', 'tot' => 'En attente du début', 'arrivee' => 'Arrivée validée', 'expiree' => 'Terminée', 'annulee' => 'Annulée'];
$etat = $r->getEtatArrivee();
$photo = $parking ? $parking->getPhotoUrl() : null;
$isAdminLayout = can('backoffice');
echo $isAdminLayout ? '<div class="pl">' : '<div class="wrap page pl">';
?>
<link rel="stylesheet" href="<?= asset('css/places.css') ?>">
    <div class="pl-head">
        <div>
            <a class="pl-back" href="<?= url($isAdminLayout ? 'admin_reservations' : 'reservations') ?>">← <?= $isAdminLayout ? 'Réservations' : 'Mes réservations' ?></a>
            <h1>Réservation <?= e($r->getShortRef()) ?></h1>
            <p>
                <span class="badge <?= $r->isConfirmee() ? 'badge-ok' : 'badge-off' ?>"><?= $r->isConfirmee() ? 'Confirmée' : 'Annulée' ?></span>
                <span class="badge <?= $etat === 'arrivee' ? 'badge-ok' : 'badge-off' ?>"><?= e($etatLabels[$etat]) ?></span>
            </p>
        </div>
    </div>

    <?php if ($qr !== null): ?>
        <div class="pl-card pl-qr">
            <div class="pl-qr-img"><?= $qr ?></div>
            <div class="pl-qr-text">
                <h2>Votre QR code d’entrée</h2>
                <p>Présentez-le à l’entrée du parking : le propriétaire le scanne pour valider votre arrivée.</p>
                <p class="pl-muted">Valable de 30 minutes avant le début jusqu’à la fin de la réservation.</p>
                <p class="pl-code" aria-label="Code de réservation"><?= e(trim(chunk_split(strtoupper($r->getReference()), 4, ' '))) ?></p>
                <p class="pl-muted">Si le scan ne fonctionne pas, donnez ce code au propriétaire.</p>
            </div>
        </div>
    <?php elseif ($r->isArrivee()): ?>
        <p class="pl-card pl-note-ok">Arrivée validée le <?= e(format_date((string) $r->getArriveeLe(), true)) ?>.</p>
    <?php endif; ?>

    <div class="pl-card">
        <?php if ($photo): ?><img src="<?= e($photo) ?>" alt="Photo du parking" style="width:160px;height:110px;object-fit:cover;border-radius:12px;margin-bottom:14px"><?php endif; ?>
        <dl class="pl-dl">
            <dt>Parking</dt><dd><?= e($r->getParkingNom()) ?><br><small class="pl-muted"><?= e($r->getAdresse()) ?> · <?= e($r->getQuartier()) ?>, <?= e($r->getVille()) ?></small></dd>
            <dt>Place</dt><dd><?= e($r->getNumero()) ?> (<?= e($r->getPlaceTypeLabel()) ?>)</dd>
            <dt>Du</dt><dd><?= e(format_date($r->getDebut(), true)) ?></dd>
            <dt>Au</dt><dd><?= e(format_date($r->getFin(), true)) ?></dd>
            <dt>Client</dt><dd><?= e($r->getNomClient()) ?> · <?= e($r->getEmail()) ?> · <?= e($r->getTelephone()) ?></dd>
            <dt>Plaque</dt><dd><?= e($r->getPlaque()) ?></dd>
            <dt>Total</dt><dd><b><?= e($r->getPrixTotalFormate()) ?></b></dd>
        </dl>
        <div class="pl-actions" style="margin-top:18px">
            <a class="btn" href="<?= url('places') ?>">Nouvelle recherche</a>
            <?php if ($canScan && $etat === 'ok'): ?>
                <a class="btn btn-primary" href="<?= url('reservation_scan', ['ref' => $r->getReference()]) ?>"><?= icon('check', 14) ?> Valider l’arrivée</a>
            <?php endif; ?>
            <?php if ($canEdit): ?>
                <a class="btn" href="<?= url('reservation_edit', ['ref' => $r->getReference()]) ?>"><?= icon('edit', 14) ?> Modifier</a>
            <?php endif; ?>
            <?php if ($canDelete): ?>
                <form class="inline js-confirm" method="POST" action="<?= url('reservation_delete') ?>"
                      data-confirm="Supprimer définitivement cette réservation ?" data-confirm-label="Supprimer" data-danger="1">
                    <?= csrf_field() ?>
                    <input type="hidden" name="ref" value="<?= e($r->getReference()) ?>">
                    <button type="submit" class="btn btn-danger"><?= icon('trash', 14) ?> Supprimer</button>
                </form>
            <?php endif; ?>
            <?php if ($canCancel): ?>
                <form class="inline js-confirm" method="POST" action="<?= url('reservation_cancel') ?>"
                      data-confirm="Annuler cette réservation ? La place redeviendra disponible." data-confirm-label="Annuler la réservation" data-danger="1">
                    <?= csrf_field() ?>
                    <input type="hidden" name="ref" value="<?= e($r->getReference()) ?>">
                    <button type="submit" class="btn btn-danger"><?= icon('x', 14) ?> Annuler la réservation</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
