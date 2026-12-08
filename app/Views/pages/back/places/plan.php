<?php

$tools = [
    's' => ['Place standard', 'i-s'], 'p' => ['Place PMR', 'i-p'], 'e' => ['Borne électrique', 'i-e'], 'm' => ['Place moto', 'i-m'],
    'x' => ['Hors service', 'i-x'], 'E' => ['Entrée', 'i-E'], 'S' => ['Sortie', 'i-S'], 'a' => ['Allée', 'i-a'], '.' => ['Gomme', 'i-dot'], 'N' => ['Nommer une place', 'i-name'],
];
echo $layout === 'front' ? '<div class="wrap page pl">' : '<div class="pl">';
?>
<link rel="stylesheet" href="<?= asset('css/places.css') ?>">
    <div class="pl-head">
        <div>
            <a class="pl-back" href="<?= url(can('places.manage') ? 'admin_places' : 'mes_places') ?>">← Mes parkings</a>
            <h1>Plan de « <?= e($parking->getNom()) ?> »</h1>
            <p>Étape 2 sur 2 : choisissez un outil puis cliquez (ou glissez) sur la grille. Vos clients choisiront leur place sur ce plan.</p>
        </div>
    </div>

    <noscript><p class="pl-noscript">JavaScript est nécessaire pour dessiner le plan du parking.</p></noscript>

    <form id="pl-form-plan" method="POST" action="<?= url('place_plan', ['id' => $parking->getId()]) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="plan" id="plan-json" value="">
        <div class="pl-editor" id="pl-editor" data-plan="<?= e(json_encode($plan, JSON_UNESCAPED_UNICODE)) ?>" data-max="<?= $gridMax ?>" data-max-places="<?= $maxPlaces ?>">
            <aside class="pl-card pl-tools">
                <div>
                    <h3>Taille de la grille</h3>
                    <div class="pl-size">
                        <div class="field"><label for="plan-rows">Lignes</label><input class="input" type="text" inputmode="numeric" id="plan-rows" value="<?= (int) $plan['rows'] ?>"></div>
                        <div class="field"><label for="plan-cols">Colonnes</label><input class="input" type="text" inputmode="numeric" id="plan-cols" value="<?= (int) $plan['cols'] ?>"></div>
                        <button type="button" class="btn btn-sm" id="plan-resize">OK</button>
                    </div>
                    <p class="pl-hint">De 1 à <?= $gridMax ?> lignes et colonnes.</p>
                </div>
                <div>
                    <h3>Outils</h3>
                    <div class="pl-toolbtns" role="group" aria-label="Outils de dessin">
                        <?php foreach ($tools as $code => [$label, $cls]): ?>
                            <button type="button" class="pl-tool" data-tool="<?= e($code) ?>" aria-pressed="<?= $code === 's' ? 'true' : 'false' ?>"><i class="<?= e($cls) ?>"></i><?= e($label) ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div>
                    <h3>Tarif par type <span class="pl-muted" style="text-transform:none;letter-spacing:0">(DT/h)</span></h3>
                    <div class="pl-tarifs">
                        <?php foreach ($spotTypes as $k => $label): ?>
                            <label for="tarif-<?= e($k) ?>"><?= e($label) ?></label>
                            <input class="input" type="text" inputmode="decimal" id="tarif-<?= e($k) ?>" data-tarif="<?= e($k) ?>" value="<?= e($plan['tarifs'][$k] ?? '') ?>" placeholder="<?= e(rtrim(rtrim(number_format($parking->getPrixHeure(), 2, '.', ''), '0'), '.')) ?>">
                        <?php endforeach; ?>
                    </div>
                    <p class="pl-hint">Vide = tarif de base du parking (<?= e($parking->getPrixHeureFormate()) ?>/h).</p>
                </div>
                <div>
                    <h3>Résumé</h3>
                    <div class="pl-counts" aria-live="polite">
                        <span><b data-count="places">0</b> places</span><span><b data-count="E">0</b> entrée</span><span><b data-count="S">0</b> sortie</span>
                    </div>
                </div>
                <div>
                    <button type="button" class="btn btn-sm" id="plan-fill">Remplir de places</button>
                    <button type="button" class="btn btn-sm btn-danger" id="plan-clear">Tout vider</button>
                </div>
            </aside>

            <section class="pl-card" aria-label="Grille du parking">
                <div class="pl-board"><div class="pl-grid" id="pl-grid" role="application" aria-label="Grille du plan"></div></div>
                <p class="pl-hint">Pour donner le nom que vous voulez à une place (A1, A2, VIP, 12…), choisissez l’outil « Nommer une place », cliquez sur la place, tapez son nom puis Entrée. Les autres places gardent une numérotation automatique, que vous pouvez aussi guider avec le préfixe à gauche de chaque rangée (facultatif). Deux places ne peuvent pas avoir le même nom.</p>
                <p class="pl-error" id="plan-error" role="alert" <?= empty($errors['plan']) ? 'hidden' : '' ?>><?= e($errors['plan'] ?? '') ?></p>
                <div class="pl-actions" style="justify-content:flex-end;margin-top:14px">
                    <a class="btn" href="<?= url(can('places.manage') ? 'admin_places' : 'mes_places') ?>"><?= icon('x', 14) ?> Annuler</a>
                    <button type="submit" class="btn btn-primary"><?= icon('check', 14) ?> Enregistrer le plan</button>
                </div>
            </section>
        </div>
    </form>
</div>
