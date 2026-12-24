<?php

$photo = $parking->getPhotoUrl();
$slotOk = $slot['debut'] !== null && !isset($slot['errors']['date']) && !isset($slot['errors']['heure']) && !isset($slot['errors']['duree']);
?>
<link rel="stylesheet" href="<?= asset('css/places.css') ?>">
<div class="wrap page pl">
    <div class="pl-head">
        <div>
            <a class="pl-back" href="<?= url('places', ['date' => $slot['date'], 'heure' => $slot['heure'], 'duree' => $slot['duree']]) ?>">← Retour à la recherche</a>
            <div class="pl-res-hero">
                <?php if ($photo): ?><img src="<?= e($photo) ?>" alt="Photo du parking <?= e($parking->getNom()) ?>"><?php endif; ?>
                <div>
                    <h1><?= e($parking->getNom()) ?></h1>
                    <p><?= icon('map-pin', 13) ?> <?= e($parking->getAdresse()) ?> · <?= e($parking->getQuartier()) ?>, <?= e($parking->getVille()) ?>
                        · dès <?= e($parking->getPrixHeureFormate()) ?>/h</p>
                </div>
            </div>
        </div>
    </div>

    <form class="pl-card" method="GET" action="index.php" id="pl-form-slot" autocomplete="off">
        <input type="hidden" name="action" value="reservation_new">
        <input type="hidden" name="id" value="<?= $parking->getId() ?>">
        <h2>1. Votre créneau</h2>
        <div class="pl-slot-form">
            <div class="field">
                <label for="date">Date</label>
                <input class="input <?= invalid($slot['errors'], 'date') ?>" type="text" id="date" name="date" value="<?= e($slot['date']) ?>" placeholder="JJ/MM/AAAA">
                <?= field_error($slot['errors'], 'date') ?>
            </div>
            <div class="field">
                <label for="heure">Heure d’arrivée</label>
                <select class="select" id="heure" name="heure">
                    <?php foreach ($times as $t): ?><option value="<?= e($t) ?>" <?= $t === $slot['heure'] ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
                </select>
                <?= field_error($slot['errors'], 'heure') ?>
            </div>
            <div class="field">
                <label for="duree">Durée</label>
                <select class="select" id="duree" name="duree">
                    <?php foreach ($durees as $h): ?><option value="<?= $h ?>" <?= $h === $slot['duree'] ? 'selected' : '' ?>><?= $h ?> heure<?= $h > 1 ? 's' : '' ?></option><?php endforeach; ?>
                </select>
                <?= field_error($slot['errors'], 'duree') ?>
            </div>
            <button type="submit" class="btn"><?= icon('search', 14) ?> Voir les places libres</button>
        </div>
    </form>

    <form class="pl-card" method="POST" action="<?= url('reservation_store') ?>" id="pl-form-reservation" data-hours="<?= (int) $slot['duree'] ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="parking_id" value="<?= $parking->getId() ?>">
        <input type="hidden" name="date" value="<?= e($slot['date']) ?>">
        <input type="hidden" name="heure" value="<?= e($slot['heure']) ?>">
        <input type="hidden" name="duree" value="<?= (int) $slot['duree'] ?>">

        <h2>2. Choisissez votre place</h2>
        <?php if (!$parking->hasPlan()): ?>
            <p class="pl-empty">Le propriétaire n’a pas encore dessiné le plan de ce parking.</p>
        <?php elseif (!$slotOk): ?>
            <p class="pl-note" role="alert"><?= e(implode(' ', $slot['errors']) ?: 'Créneau invalide.') ?></p>
        <?php elseif ($plan !== null): ?>
            <p class="pl-muted" style="margin-bottom:10px"><b><?= $plan['free'] ?></b> place<?= $plan['free'] > 1 ? 's' : '' ?> libre<?= $plan['free'] > 1 ? 's' : '' ?> sur <?= $plan['total'] ?>
                du <?= e($slot['debut']->format('d/m/Y H:i')) ?> au <?= e($slot['fin']->format('d/m/Y H:i')) ?>.</p>
            <div class="pl-legend" aria-label="Légende" style="margin-bottom:10px">
                <span><i class="i-free"></i> Libre</span><span><i class="i-sel"></i> Votre place</span><span><i class="i-busy"></i> Occupée</span>
                <span><i class="i-entree"></i> Entrée</span><span><i class="i-sortie"></i> Sortie</span>
                <span><i class="i-p"></i> PMR</span><span><i class="i-e"></i> Électrique</span><span><i class="i-m"></i> Moto</span>
            </div>

            <div class="pl-plan-wrap choice-group">
                <div class="pl-plan" style="grid-template-columns:repeat(<?= (int) $plan['cols'] ?>,46px)" role="radiogroup" aria-label="Plan du parking">
                    <?php for ($r = 1; $r <= $plan['rows']; $r++): for ($c = 1; $c <= $plan['cols']; $c++): $cell = $plan['cells'][$r][$c]; ?>
                        <?php if ($cell['kind'] === 'place'): $t = $cell['type']; ?>
                            <label class="pl-cell" title="Place <?= e($cell['numero']) ?> · <?= e($cell['type_label']) ?> · <?= e($cell['prix_fmt']) ?>/h<?= $cell['free'] ? '' : ($cell['hors_service'] ? ' · hors service' : ' · occupée') ?>">
                                <input class="pl-seat-input" type="radio" name="place_id" value="<?= (int) $cell['id'] ?>"
                                       data-numero="<?= e($cell['numero']) ?>" data-prix="<?= e((string) $cell['prix']) ?>"
                                       <?= $cell['free'] ? '' : 'disabled' ?> <?= (string) ($old['place_id'] ?? '') === (string) $cell['id'] ? 'checked' : '' ?>
                                       aria-label="Place <?= e($cell['numero']) ?>, <?= e($cell['type_label']) ?>, <?= e($cell['prix_fmt']) ?> par heure<?= $cell['free'] ? '' : ', indisponible' ?>">
                                <span class="pl-seat t-<?= e($t) ?>"><?= e($cell['numero']) ?>
                                    <?php if ($t === 'pmr'): ?><small>PMR</small><?php elseif ($t === 'electrique'): ?><small><?= icon('zap', 9) ?></small><?php elseif ($t === 'moto'): ?><small>Moto</small><?php endif; ?></span>
                            </label>
                        <?php elseif ($cell['kind'] === 'entree'): ?>
                            <span class="pl-cell pl-cell-door pl-cell-entree" title="Entrée du parking"><?= icon('arrow-right', 14) ?>Entrée</span>
                        <?php elseif ($cell['kind'] === 'sortie'): ?>
                            <span class="pl-cell pl-cell-door pl-cell-sortie" title="Sortie du parking"><?= icon('logout', 14) ?>Sortie</span>
                        <?php elseif ($cell['kind'] === 'allee'): ?>
                            <span class="pl-cell pl-cell-allee" aria-hidden="true"></span>
                        <?php else: ?>
                            <span class="pl-cell pl-cell-vide" aria-hidden="true"></span>
                        <?php endif; ?>
                    <?php endfor; endfor; ?>
                </div>
            </div>
            <?= field_error($errors, 'place_id') ?>

            <p class="pl-summary" aria-live="polite">
                <span>Place choisie : <b data-seat-num>—</b></span>
                <span>Tarif : <b data-seat-rate>—</b></span>
                <span>Total estimé : <b data-seat-total>—</b></span>
            </p>
        <?php endif; ?>

        <h2 style="margin-top:20px">3. Vos coordonnées</h2>
        <div class="pl-row2">
            <div class="field">
                <label for="nom_client">Nom complet</label>
                <input class="input <?= invalid($errors, 'nom_client') ?>" type="text" id="nom_client" name="nom_client" value="<?= old($old, 'nom_client') ?>" autocomplete="name">
                <?= field_error($errors, 'nom_client') ?>
            </div>
            <div class="field">
                <label for="plaque">Plaque d’immatriculation</label>
                <input class="input <?= invalid($errors, 'plaque') ?>" type="text" id="plaque" name="plaque" value="<?= old($old, 'plaque') ?>" placeholder="123 TUN 4567">
                <?= field_error($errors, 'plaque') ?>
            </div>
            <div class="field">
                <label for="email">Adresse email</label>
                <input class="input <?= invalid($errors, 'email') ?>" type="text" id="email" name="email" value="<?= old($old, 'email') ?>" autocomplete="email">
                <?= field_error($errors, 'email') ?>
            </div>
            <div class="field">
                <label for="telephone">Téléphone</label>
                <input class="input <?= invalid($errors, 'telephone') ?>" type="text" id="telephone" name="telephone" value="<?= old($old, 'telephone') ?>" placeholder="22 123 456" autocomplete="tel">
                <?= field_error($errors, 'telephone') ?>
            </div>
        </div>

        <div class="pl-actions" style="justify-content:flex-end;margin-top:8px">
            <a class="btn" href="<?= url('places') ?>"><?= icon('x', 14) ?> Annuler</a>
            <button type="submit" class="btn btn-primary" <?= $plan === null || $plan['free'] < 1 ? 'disabled' : '' ?>><?= icon('check', 14) ?> Confirmer la réservation</button>
        </div>
    </form>
</div>
