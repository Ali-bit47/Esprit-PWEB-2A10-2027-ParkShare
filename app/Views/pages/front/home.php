<?php

$me = current_user();
$typeIcon = static fn (PlaceModel $p): string => $p->isGarde() ? 'shield' : 'lock';
?>

<section class="wrap home-hero">
    <div class="home-intro">
        <span class="eyebrow"><?= icon('map-pin', 14) ?> Smart Parking · Grand Tunis</span>
        <h1>Trouvez une place à <span>Tunis</span>, sans tourner.</h1>
        <p class="sub">
            <?= $me ? 'Bonjour ' . e($me['prenom']) . ', où stationnez-vous aujourd’hui ?'
                    : 'Réservez une place privée près de votre destination et payez en dinars.' ?>
        </p>

        <form class="search" id="form-search" method="GET" action="index.php" autocomplete="off">
            <input type="hidden" name="action" value="places">
            <div class="f">
                <label for="lieu"><?= icon('map-pin', 12) ?> Où ?</label>
                <input type="text" id="lieu" name="lieu" placeholder="Les Berges du Lac 1">
                <small class="field-error" data-for="lieu"></small>
            </div>
            <div class="f">
                <label for="date"><?= icon('calendar', 12) ?> Quand ?</label>
                <input type="text" id="date" name="date" placeholder="JJ/MM/AAAA" value="<?= e(date('d/m/Y')) ?>">
                <small class="field-error" data-for="date"></small>
            </div>
            <div class="f">
                <label for="duree"><?= icon('clock', 12) ?> Durée</label>
                <select id="duree" name="duree">
                    <option value="">Choisir</option>
                    <?php foreach ([1, 2, 3, 4, 6, 8, 12, 24] as $h): ?>
                        <option value="<?= $h ?>" <?= $h === 3 ? 'selected' : '' ?>><?= $h ?> heure<?= $h > 1 ? 's' : '' ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error" data-for="duree"></small>
            </div>
            <button type="submit" class="btn btn-primary"><?= icon('search') ?> Rechercher</button>
        </form>

        <ul class="trust">
            <li><b><?= (int) $home['places'] ?></b> places actives</li>
            <li><b><?= (int) $home['parkings'] ?></b> parking<?= $home['parkings'] > 1 ? 's' : '' ?></li>
            <li><b><?= e($home['prix_moyen_fmt']) ?></b> l’heure en moyenne</li>
        </ul>
    </div>

    <link rel="stylesheet" href="<?= asset('css/places.css') ?>">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <div class="map pl-home-map" id="pl-home-map" aria-label="Carte des parkings disponibles"
         data-markers="<?= e(json_encode($home['markers'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>"
         data-empty="Aucun parking n’a encore de position sur la carte."></div>
    <script src="<?= asset('js/places-home-map.js') ?>"></script>
</section>

<section class="wrap home-section">
    <div class="section-head">
        <h2>Recommandé près de vous <span class="ia">IA</span></h2>
        <a href="<?= url('places') ?>">Voir toutes les places <?= icon('arrow-right', 14) ?></a>
    </div>
    <div class="place-grid">
        <?php if (!$home['top']): ?>
            <p class="sub">Aucun parking publié pour le moment.</p>
        <?php endif; ?>
        <?php foreach ($home['top'] as $i => $p): ?>
            <article class="place <?= $i === 0 ? 'best' : '' ?>">
                <?php if ($i === 0): ?><span class="best-tag">Meilleur prix</span><?php endif; ?>
                <div class="place-head">
                    <span class="th"><?= icon('parking', 22) ?></span>
                    <div>
                        <h3><?= e($p->getNom()) ?></h3>
                        <p><?= icon('map-pin', 12) ?> <?= e($p->getQuartier() !== '' ? $p->getQuartier() : $p->getVille()) ?></p>
                    </div>
                </div>
                <div class="tags">
                    <span class="tag"><?= e($p->getPlacesLibres()) ?> place<?= $p->getPlacesLibres() > 1 ? 's' : '' ?></span>
                    <span class="tag eq"><?= icon($typeIcon($p), 12) ?> <?= e($p->isGarde() ? 'Gardé' : $p->getTypeLabel()) ?></span>
                </div>
                <div class="place-foot">
                    <span class="price"><b><?= e($p->getPrixMinFormate()) ?></b> / heure</span>
                    <a class="btn btn-dark btn-sm" href="<?= url('reservation_new', ['id' => $p->getId()]) ?>"><?= icon('check', 14) ?> Réserver</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="wrap home-section">
    <div class="cta-grid">
        <div class="cta dark">
            <span class="cta-icon"><?= icon('key', 22) ?></span>
            <div>
                <h3>Vous avez une place libre ?</h3>
                <p>Louez-la aux heures où vous ne l’utilisez pas et gagnez des dinars.</p>
            </div>
            <a class="btn btn-primary" href="<?= url(!$me ? 'register' : (can('places.publish') || can('places.manage') ? 'place_create' : 'profile')) ?>"><?= icon('plus') ?> Louer ma place</a>
        </div>
        <div class="cta light">
            <span class="cta-icon"><?= icon('calendar', 22) ?></span>
            <div>
                <h3>Un match ou un concert ?</h3>
                <p>Réservez votre place avant l’événement, accès garanti le jour J.</p>
            </div>
            <a class="btn" href="<?= url('evenements') ?>"><?= icon('arrow-right') ?> Voir les événements</a>
        </div>
        <div class="cta light">
            <span class="cta-icon"><?= icon('tag', 22) ?></span>
            <div>
                <h3>Nos services partenaires</h3>
                <p>Découvrez les services proposés par les prestataires ParkShare.</p>
            </div>
            <a class="btn" href="<?= url('services') ?>"><?= icon('arrow-right') ?> Voir les services</a>
        </div>
    </div>
</section>
