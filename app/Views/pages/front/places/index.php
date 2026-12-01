<?php
/** @var PlaceModel[] $places */
?>
<div class="wrap page">
    <div class="page-head">
        <div>
            <h1>Places de parking</h1>
            <p>Parcourez les places privées disponibles et réservez directement en ligne.</p>
        </div>
        <?php if (can('places.publish')): ?>
            <a class="btn btn-primary" href="<?= url('place_create') ?>"><?= icon('plus') ?> Publier une place</a>
        <?php endif; ?>
    </div>

    <form class="toolbar" id="form-search" method="GET" action="index.php" autocomplete="off">
        <input type="hidden" name="action" value="places">
        <div class="field grow">
            <label for="places-q">Ville, adresse ou titre</label>
            <input class="input <?= invalid($errors, 'lieu') ?>" type="text" id="lieu" name="lieu" value="<?= e($q) ?>" placeholder="Ex. Les Berges du Lac">
            <?= field_error($errors, 'lieu') ?>
        </div>
        <div class="field">
            <label for="date">Quand ?</label>
            <input class="input <?= invalid($errors, 'date') ?>" type="text" id="date" name="date" value="<?= e($dateText) ?>" placeholder="JJ/MM/AAAA">
            <?= field_error($errors, 'date') ?>
        </div>
        <div class="field">
            <label for="duree">Durée</label>
            <select class="select <?= invalid($errors, 'duree') ?>" id="duree" name="duree">
                <option value="">Choisir</option>
                <?php foreach ([1, 2, 3, 4, 6, 8, 12, 24] as $hours): ?>
                    <option value="<?= $hours ?>" <?= $durationText === (string) $hours ? 'selected' : '' ?>><?= $hours ?> heure<?= $hours > 1 ? 's' : '' ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'duree') ?>
        </div>
        <button class="btn btn-primary" type="submit"><?= icon('search') ?> Rechercher</button>
    </form>

    <?php if ($dateText !== '' && $durationText !== '' && !$errors): ?>
        <p class="muted">Résultats avec au moins <?= e($durationText) ?> heure(s) disponible(s) le <?= e($dateText) ?>. Le créneau exact sera vérifié lors de la réservation.</p>
    <?php endif; ?>
    <p class="muted"><?= count($places) ?> place(s) affichée(s), au maximum 100 résultats.</p>
    <?php if (!$places): ?>
        <div class="card empty"><?= icon('parking', 22) ?><br>Aucune place disponible ne correspond à cette recherche.</div>
    <?php else: ?>
        <div class="place-grid">
            <?php foreach ($places as $place): ?>
                <article class="place">
                    <div class="place-head">
                        <span class="th"><?= icon('parking', 22) ?></span>
                        <div>
                            <h3><?= e($place->getTitle()) ?></h3>
                            <p><?= icon('map-pin', 12) ?> <?= e($place->getCity()) ?> · <?= e($place->getAddress()) ?></p>
                        </div>
                    </div>
                    <p><?= e(mb_strimwidth($place->getDescription(), 0, 170, '…')) ?></p>
                    <div class="place-foot">
                        <span class="price"><b><?= e(number_format($place->getHourlyRate(), 3, ',', ' ')) ?> DT</b> / heure</span>
                        <a class="btn btn-dark btn-sm" href="<?= url('place_show', ['id' => $place->getId()]) ?>"><?= icon('eye', 14) ?> Détails</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
