<?php
/**
 * pages/front/home.php — accueil du Front Office, version allégée :
 * 1. recherche + carte  2. trois places recommandées  3. deux appels à l'action.
 * Les places affichées sont des données de démonstration (module Places à brancher).
 */
$me = current_user();
$places = [
    ['Résidence Les Jardins du Lac', 'Les Berges du Lac 1', '350 m', '4,8', '2,5', ['zap' => 'Borne de recharge', 'camera' => 'Caméra'], true],
    ['Parking Centre Urbain Nord', 'Centre Urbain Nord', '1,2 km', '4,6', '3', ['shield' => 'Gardé', 'lock' => 'Barrière auto.'], false],
    ['Garage privé Ennasr 2', 'Ennasr', '2,4 km', '4,9', '2', ['key' => 'Garage fermé', 'calendar' => 'Au mois'], false],
];
?>
<!-- 1. Recherche + carte -->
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
            <li><b>312</b> places actives</li>
            <li><b>4,7/5</b> note moyenne</li>
            <li><b>2 DT</b> l’heure en moyenne</li>
        </ul>
    </div>

    <!-- Carte stylisée : à remplacer par Leaflet + OpenStreetMap (module Places) -->
    <div class="map" aria-label="Carte des places disponibles">
        <svg viewBox="0 0 536 340" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
            <path d="M260 350 C300 270 400 240 546 250 L546 350Z" fill="#CFE3EE"/>
            <g stroke="#fff" stroke-linecap="round" fill="none"><path d="M-10 80 L546 50" stroke-width="12"/><path d="M-10 196 L546 170" stroke-width="16"/><path d="M120 -10 L150 350" stroke-width="12"/><path d="M340 -10 L360 260" stroke-width="16"/><path d="M230 -10 L250 350" stroke-width="7"/></g>
            <g fill="#DDE7D6"><rect x="160" y="96" width="60" height="64" rx="8"/><rect x="380" y="70" width="74" height="70" rx="8"/></g>
        </svg>
        <span class="lab" style="left:5%;top:6%">CENTRE URBAIN NORD</span>
        <span class="lab" style="left:62%;top:88%">LAC DE TUNIS</span>
        <div class="me" style="left:63%;top:52%"></div>
        <span class="pin s" style="left:70%;top:36%">2,5 DT</span>
        <span class="pin" style="left:24%;top:12%">3 DT</span>
        <span class="pin" style="left:8%;top:44%">2 DT</span>
        <span class="pin" style="left:30%;top:68%">3,5 DT</span>
        <div class="mapinfo"><b>6 places</b> libres à moins de 2 km</div>
    </div>
</section>

<!-- 2. Places recommandées -->
<section class="wrap home-section">
    <div class="section-head">
        <h2>Recommandé près de vous <span class="ia">IA</span></h2>
        <a href="<?= url('places') ?>">Voir toutes les places <?= icon('arrow-right', 14) ?></a>
    </div>
    <div class="place-grid">
        <?php foreach ($places as [$name, $zone, $dist, $note, $prix, $tags, $best]): ?>
            <article class="place <?= $best ? 'best' : '' ?>">
                <?php if ($best): ?><span class="best-tag">Meilleur prix proche</span><?php endif; ?>
                <div class="place-head">
                    <span class="th"><?= icon('parking', 22) ?></span>
                    <div>
                        <h3><?= e($name) ?></h3>
                        <p><?= icon('map-pin', 12) ?> <?= e($zone) ?> · <?= e($dist) ?></p>
                    </div>
                </div>
                <div class="tags">
                    <span class="tag"><?= icon('star', 12) ?> <?= e($note) ?></span>
                    <?php foreach ($tags as $ic => $label): ?>
                        <span class="tag eq"><?= icon($ic, 12) ?> <?= e($label) ?></span>
                    <?php endforeach; ?>
                </div>
                <div class="place-foot">
                    <span class="price"><b><?= e($prix) ?> DT</b> / heure</span>
                    <a class="btn btn-dark btn-sm" href="<?= url('places') ?>"><?= icon('check', 14) ?> Réserver</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<!-- 3. Appels à l'action -->
<section class="wrap home-section">
    <div class="cta-grid">
        <div class="cta dark">
            <span class="cta-icon"><?= icon('key', 22) ?></span>
            <div>
                <h3>Vous avez une place libre ?</h3>
                <p>Louez-la aux heures où vous ne l’utilisez pas et gagnez des dinars.</p>
            </div>
            <a class="btn btn-primary" href="<?= url($me ? 'places' : 'register') ?>"><?= icon('plus') ?> Louer ma place</a>
        </div>
        <div class="cta light">
            <span class="cta-icon"><?= icon('calendar', 22) ?></span>
            <div>
                <h3>Un match ou un concert ?</h3>
                <p>Réservez votre place avant l’événement, accès garanti le jour J.</p>
            </div>
            <a class="btn" href="<?= url('evenements') ?>"><?= icon('arrow-right') ?> Voir les événements</a>
        </div>
    </div>
</section>
