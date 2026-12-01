<?php
/** @var PlaceModel $place */
?>
<div class="wrap page">
    <div class="page-head">
        <div>
            <p class="crumb"><a href="<?= url('places') ?>">Places de parking</a> / Réservation</p>
            <h1>Réserver « <?= e($place->getTitle()) ?> »</h1>
            <p><?= e($place->getAddress()) ?> · <?= e($place->getCity()) ?> · <?= e(number_format($place->getHourlyRate(), 3, ',', ' ')) ?> DT / heure</p>
        </div>
    </div>

    <div class="card">
        <?php require __DIR__ . '/../../shared/_errors.php'; ?>
        <p>Choisissez un créneau futur de 30 minutes à 24 heures. Le montant est calculé au prorata du tarif horaire.</p>
        <form method="POST" action="<?= url('reservation_create', ['place_id' => $place->getId()]) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="place_id" value="<?= $place->getId() ?>">
            <div class="form-grid">
                <div class="field">
                    <label for="starts_at">Début</label>
                    <input class="input <?= invalid($errors, 'starts_at') ?>" type="datetime-local" id="starts_at" name="starts_at" value="<?= old($old, 'starts_at') ?>">
                    <?= field_error($errors, 'starts_at') ?>
                </div>
                <div class="field">
                    <label for="ends_at">Fin</label>
                    <input class="input <?= invalid($errors, 'ends_at') ?>" type="datetime-local" id="ends_at" name="ends_at" value="<?= old($old, 'ends_at') ?>">
                    <?= field_error($errors, 'ends_at') ?>
                </div>
            </div>
            <div class="form-actions">
                <a class="btn" href="<?= url('place_show', ['id' => $place->getId()]) ?>"><?= icon('x') ?> Retour</a>
                <button class="btn btn-primary" type="submit"><?= icon('calendar') ?> Confirmer la réservation</button>
            </div>
        </form>
    </div>
</div>
