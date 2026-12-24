<?php

$typeChips = ['electrique' => 'Borne électrique', 'pmr' => 'PMR', 'standard' => 'Standard', 'moto' => 'Moto'];

$times = [];
for ($h = 0; $h < 24; $h++) {
    foreach (['00', '30'] as $m) {
        $times[] = sprintf('%02d:%s', $h, $m);
    }
}
if (!in_array($slot['heure'], $times, true) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $slot['heure'])) {
    $times[] = $slot['heure'];
    sort($times);
}

$reserveUrl = static fn (PlaceModel $p): string => url('reservation_new', [
    'id' => $p->getId(), 'date' => $slot['date'], 'heure' => $slot['heure'], 'duree' => $slot['duree'],
]);

$markers = [];
foreach ($results as $i => $p) {
    if (!$p->hasPosition()) {
        continue;
    }
    $markers[] = [
        'id' => $p->getId(), 'nom' => $p->getNom(), 'prix' => $p->getPrixMinFormate(),
        'type' => $p->getTypeLabel(), 'quartier' => $p->getQuartier(), 'libres' => $p->getPlacesLibres(),
        'dist' => ($showDistance && $p->getDistanceKm() !== null) ? $p->getDistanceFormate() : null,
        'garde' => $p->isGarde(), 'lat' => $p->getLatitude(), 'lng' => $p->getLongitude(),
        'url' => $reserveUrl($p), 'best' => $i === 0,
    ];
}
$resetQuery = array_filter([
    'action' => 'places', 'lieu' => $lieu, 'date' => $slot['date'], 'heure' => $slot['heure'], 'duree' => $slot['duree'], 'tri' => $tri,
    'lat' => $userPoint ? number_format($userPoint[0], 6, '.', '') : '', 'lng' => $userPoint ? number_format($userPoint[1], 6, '.', '') : '',
], static fn ($v): bool => $v !== '');
?>
<link rel="stylesheet" href="<?= asset('css/places.css') ?>">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<div class="wrap page pl">
    <div class="pl-head">
        <div>
            <h1>Trouvez une place à Tunis</h1>
            <p>Choisissez un parking, puis votre place exacte sur son plan.</p>
        </div>
        <?php if (can('places.publish')): ?>
            <div class="pl-actions">
                <a class="btn btn-sm" href="<?= url('mes_places') ?>"><?= icon('parking', 14) ?> Gérer mes parkings</a>
                <a class="btn btn-sm" href="<?= url('reservations_recues') ?>"><?= icon('calendar', 14) ?> Réservations reçues</a>
            </div>
        <?php endif; ?>
    </div>

    <form class="pl-search" id="pl-form-search" method="GET" action="index.php" data-geo autocomplete="off">
        <input type="hidden" name="action" value="places">
        <div class="pl-search-main">
            <div class="field">
                <label for="lieu"><?= icon('map-pin', 12) ?> Où ?</label>
                <input class="input <?= invalid($errors, 'lieu') ?>" type="text" id="lieu" name="lieu" value="<?= e($lieu) ?>" placeholder="Quartier, adresse…">
                <?= field_error($errors, 'lieu') ?>
            </div>
            <div class="field">
                <label for="date"><?= icon('calendar', 12) ?> Date</label>
                <input class="input <?= invalid($errors, 'date') ?>" type="text" id="date" name="date" value="<?= e($slot['date']) ?>" placeholder="JJ/MM/AAAA">
                <?= field_error($errors, 'date') ?>
            </div>
            <div class="field">
                <label for="heure"><?= icon('clock', 12) ?> Heure</label>
                <select class="select <?= invalid($errors, 'heure') ?>" id="heure" name="heure">
                    <?php foreach ($times as $t): ?>
                        <option value="<?= e($t) ?>" <?= $t === $slot['heure'] ? 'selected' : '' ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'heure') ?>
            </div>
            <div class="field">
                <label for="duree">Durée</label>
                <select class="select <?= invalid($errors, 'duree') ?>" id="duree" name="duree">
                    <?php foreach ($durees as $h): ?>
                        <option value="<?= $h ?>" <?= $h === $slot['duree'] ? 'selected' : '' ?>><?= $h ?> heure<?= $h > 1 ? 's' : '' ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'duree') ?>
            </div>
            <button type="submit" class="btn btn-primary"><?= icon('search') ?> Rechercher</button>
        </div>

        <div class="pl-filters" role="group" aria-label="Tri et filtres">
            <span class="pl-lab">Trier par</span>
            <span class="pl-chips" role="radiogroup" aria-label="Tri">
                <label class="pl-chip"><input type="radio" name="tri" value="prix" <?= $tri === 'prix' ? 'checked' : '' ?>><span>Prix</span></label>
                <label class="pl-chip"><input type="radio" name="tri" value="distance" <?= $tri === 'distance' ? 'checked' : '' ?>><span>Distance</span></label>
            </span>
            <button class="btn btn-sm" type="button" data-locate><?= icon('map-pin', 13) ?> Ma position</button>
            <input type="hidden" id="lat" name="lat" value="<?= $userPoint ? e(number_format($userPoint[0], 6, '.', '')) : '' ?>">
            <input type="hidden" id="lng" name="lng" value="<?= $userPoint ? e(number_format($userPoint[1], 6, '.', '')) : '' ?>">

            <span class="pl-lab" style="margin-left:10px">Filtres</span>
            <span class="pl-chips">
                <label class="pl-chip"><input type="checkbox" name="couvert" value="1" <?= $filters['couvert'] ? 'checked' : '' ?>><span>Couvert</span></label>
                <label class="pl-chip"><input type="checkbox" name="garde" value="1" <?= $filters['garde'] ? 'checked' : '' ?>><span>Gardé</span></label>
                <?php foreach ($typeChips as $k => $label): ?>
                    <label class="pl-chip"><input type="checkbox" name="types[]" value="<?= e($k) ?>" <?= in_array($k, $filters['types'], true) ? 'checked' : '' ?>><span><?= e($label) ?></span></label>
                <?php endforeach; ?>
            </span>
            <label class="pl-pmax">Prix max
                <input class="input" type="text" inputmode="decimal" name="pmax" placeholder="—" value="<?= $filters['prix_max'] !== null ? e((string) $filters['prix_max']) : '' ?>"> DT/h
            </label>
            <?php if ($nbFilters > 0): ?>
                <a class="btn btn-sm" href="<?= e('index.php?' . http_build_query($resetQuery)) ?>"><?= icon('reset', 13) ?> Réinitialiser (<?= $nbFilters ?>)</a>
            <?php endif; ?>
        </div>
        <p class="pl-status" id="geo-status" role="status" aria-live="polite"><?= $userPoint ? 'Distances calculées depuis votre position.' : ($tri === 'distance' ? 'Position non partagée : distances calculées depuis le centre de Tunis.' : '') ?></p>
    </form>

    <?php if ($errors && !isset($errors['lieu'])): ?>
        <p class="pl-note" role="alert"><?= e(implode(' ', $errors)) ?></p>
    <?php endif; ?>

    <div class="pl-results-layout">
        <section aria-label="Résultats">
            <div class="pl-results-head">
                <h2><?= count($results) ?> parking<?= count($results) > 1 ? 's' : '' ?> disponible<?= count($results) > 1 ? 's' : '' ?></h2>
                <span class="badge badge-accent"><?= $tri === 'distance' ? 'Trié par distance' : 'Trié par prix' ?><?= $nbFilters > 0 ? ' · ' . $nbFilters . ' filtre' . ($nbFilters > 1 ? 's' : '') : '' ?></span>
            </div>

            <?php if (!$results && !$errors): ?>
                <p class="pl-card pl-empty">Aucune place libre ne correspond<?= $nbFilters > 0 ? ' à ces filtres' : '' ?> sur ce créneau.<br>Essayez un autre horaire<?= $nbFilters > 0 ? ', retirez un filtre' : ' ou un autre quartier' ?>.</p>
            <?php endif; ?>

            <ul class="pl-list">
                <?php foreach ($results as $i => $p): $ph = $p->getPhotoUrl(); ?>
                    <li class="pl-result <?= $i === 0 ? 'is-best' : '' ?>" data-pid="<?= $p->getId() ?>">
                        <?php if ($ph): ?>
                            <img class="pl-thumb" src="<?= e($ph) ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <span class="pl-thumb" aria-hidden="true">P</span>
                        <?php endif; ?>
                        <div class="pl-result-info">
                            <strong><?= e($p->getNom()) ?></strong>
                            <span class="pl-muted"><?= e($p->getTypeLabel()) ?> · <?= e($p->getQuartier()) ?></span>
                            <span class="pl-badges">
                                <span class="badge"><?= $p->getPlacesLibres() ?> place<?= $p->getPlacesLibres() > 1 ? 's' : '' ?> libre<?= $p->getPlacesLibres() > 1 ? 's' : '' ?></span>
                                <?php if ($p->isGarde()): ?><span class="badge badge-ok">Gardé</span><?php endif; ?>
                                <?php if ($showDistance && $p->getDistanceKm() !== null): ?><span class="badge badge-dist">à <?= e($p->getDistanceFormate()) ?></span><?php endif; ?>
                                <?php if ($i === 0): ?><span class="badge badge-accent"><?= $tri === 'distance' ? 'Le plus proche' : 'Meilleur prix' ?></span><?php endif; ?>
                            </span>
                        </div>
                        <div class="pl-price">
                            <strong><?= e($p->getPrixMinFormate()) ?></strong>
                            <small><?= $p->getPrixMin() < $p->getPrixMax() ? 'dès · ' : '' ?>par heure</small>
                            <a class="btn btn-primary btn-sm" href="<?= e($reserveUrl($p)) ?>">Choisir ma place</a>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <div id="pl-results-map" class="pl-map" role="region" aria-label="Carte des parkings"
             data-markers="<?= e(json_encode($markers, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>"
             data-user-lat="<?= $userPoint ? e((string) $userPoint[0]) : '' ?>" data-user-lng="<?= $userPoint ? e((string) $userPoint[1]) : '' ?>"
             data-empty="<?= $results && !$markers ? 'Ces parkings n’ont pas encore de position sur la carte.' : 'Aucun parking à afficher pour cette recherche.' ?>"></div>
    </div>
</div>
