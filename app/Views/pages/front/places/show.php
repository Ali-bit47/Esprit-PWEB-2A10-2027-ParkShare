<?php
/** @var PlaceModel $place */
$isOwner = (int) ($_SESSION['user_id'] ?? 0) === $place->getOwnerId();
?>
<div class="wrap page">
    <div class="page-head">
        <div>
            <p class="crumb"><a href="<?= url('places') ?>">Places de parking</a> / Détails</p>
            <h1><?= e($place->getTitle()) ?></h1>
            <p><?= icon('map-pin', 14) ?> <?= e($place->getAddress()) ?> · <?= e($place->getCity()) ?></p>
        </div>
        <span class="price"><b><?= e(number_format($place->getHourlyRate(), 3, ',', ' ')) ?> DT</b> / heure</span>
    </div>

    <div class="card">
        <h2>Description</h2>
        <p><?= nl2br(e($place->getDescription())) ?></p>
        <?php if ($place->getStatus() !== 'active'): ?>
            <p class="note">Cette place est désactivée et ne peut pas être réservée.</p>
        <?php endif; ?>
        <div class="form-actions">
            <a class="btn" href="<?= url('places') ?>"><?= icon('arrow-left') ?> Retour aux places</a>
            <?php if ($isOwner && can('places.publish')): ?>
                <a class="btn" href="<?= url('place_edit', ['id' => $place->getId()]) ?>"><?= icon('edit') ?> Modifier</a>
            <?php elseif ($place->getStatus() === 'active' && can('reservations.make')): ?>
                <a class="btn btn-primary" href="<?= url('reservation_create', ['place_id' => $place->getId()]) ?>"><?= icon('calendar') ?> Réserver cette place</a>
            <?php elseif ($place->getStatus() === 'active'): ?>
                <a class="btn btn-primary" href="<?= url('login') ?>"><?= icon('login') ?> Connectez-vous pour réserver</a>
            <?php endif; ?>
        </div>
    </div>
</div>
