<?php

$isEdit = $parking !== null;
$action = $isEdit ? url('place_edit', ['id' => $parking->getId()]) : url('place_create');
$photo = $isEdit ? $parking->getPhotoUrl() : null;
echo $layout === 'front' ? '<div class="wrap page pl">' : '<div class="pl">';
?>
<link rel="stylesheet" href="<?= asset('css/places.css') ?>">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <div class="pl-head">
        <div>
            <a class="pl-back" href="<?= url(can('places.manage') ? 'admin_places' : 'mes_places') ?>">← Mes parkings</a>
            <h1><?= $isEdit ? 'Modifier « ' . e($parking->getNom()) . ' »' : 'Nouveau parking' ?></h1>
            <p><?= $isEdit ? 'Modifiez les informations. Le plan des places se règle dans « Plan ».' : 'Étape 1 sur 2 : les informations. Vous dessinerez ensuite le plan des places.' ?></p>
        </div>
    </div>

    <form class="pl-card" id="pl-form-parking" method="POST" action="<?= $action ?>" enctype="multipart/form-data" autocomplete="off">
        <?= csrf_field() ?>
        <?php require __DIR__ . '/../../shared/_errors.php'; ?>

        <div class="field">
            <label for="nom">Nom du parking</label>
            <input class="input <?= invalid($errors, 'nom') ?>" type="text" id="nom" name="nom" value="<?= old($old, 'nom') ?>">
            <?= field_error($errors, 'nom') ?>
        </div>

        <div class="field">
            <label for="map-search">Choisir l’emplacement sur la carte</label>
            <div class="pl-picker-tools">
                <input class="input" type="text" id="map-search" placeholder="Rechercher une adresse en Tunisie…">
                <button class="btn btn-sm" type="button" id="map-search-btn"><?= icon('search', 13) ?> Rechercher</button>
                <button class="btn btn-sm" type="button" id="map-locate"><?= icon('map-pin', 13) ?> Ma position</button>
            </div>
            <div id="pl-picker" class="pl-picker-map" data-lat="<?= old($old, 'latitude') ?>" data-lng="<?= old($old, 'longitude') ?>"></div>
            <p class="pl-status" id="map-status" role="status" aria-live="polite">Cliquez sur la carte ou déplacez le repère : l’adresse se remplit toute seule.</p>
            <input type="hidden" id="latitude" name="latitude" value="<?= old($old, 'latitude') ?>">
            <input type="hidden" id="longitude" name="longitude" value="<?= old($old, 'longitude') ?>">
            <?= field_error($errors, 'latitude') ?>
        </div>

        <div class="field">
            <label for="adresse">Adresse</label>
            <input class="input <?= invalid($errors, 'adresse') ?>" type="text" id="adresse" name="adresse" value="<?= old($old, 'adresse') ?>">
            <?= field_error($errors, 'adresse') ?>
        </div>
        <div class="pl-row2">
            <div class="field">
                <label for="quartier">Quartier</label>
                <input class="input <?= invalid($errors, 'quartier') ?>" type="text" id="quartier" name="quartier" value="<?= old($old, 'quartier') ?>">
                <?= field_error($errors, 'quartier') ?>
            </div>
            <div class="field">
                <label for="ville">Ville</label>
                <input class="input <?= invalid($errors, 'ville') ?>" type="text" id="ville" name="ville" value="<?= old($old, 'ville', 'Tunis') ?>">
                <?= field_error($errors, 'ville') ?>
            </div>
            <div class="field">
                <label for="type">Type de parking</label>
                <select class="select <?= invalid($errors, 'type') ?>" id="type" name="type">
                    <?php foreach ($types as $k => $label): ?>
                        <option value="<?= e($k) ?>" <?= ($old['type'] ?? 'exterieur') === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'type') ?>
            </div>
            <div class="field">
                <label for="prix_heure">Tarif de base par heure (DT)</label>
                <input class="input <?= invalid($errors, 'prix_heure') ?>" type="text" inputmode="decimal" id="prix_heure" name="prix_heure" value="<?= old($old, 'prix_heure') ?>" placeholder="2,5">
                <small class="hint">Chaque type de place peut avoir son tarif dans l’éditeur de plan.</small>
                <?= field_error($errors, 'prix_heure') ?>
            </div>
        </div>

        <div class="field">
            <label class="pl-check"><input type="checkbox" name="garde" value="1" <?= ($old['garde'] ?? '0') === '1' ? 'checked' : '' ?>> Parking gardé / surveillé (gardien, vidéosurveillance…)</label>
        </div>

        <div class="field">
            <label for="description">Description <span class="opt">(facultatif)</span></label>
            <textarea class="input <?= invalid($errors, 'description') ?>" id="description" name="description" rows="4"><?= old($old, 'description') ?></textarea>
            <?= field_error($errors, 'description') ?>
        </div>

        <div class="field">
            <label for="photo">Photo du parking <span class="opt">(facultatif)</span></label>
            <?php if ($photo): ?>
                <div class="pl-photo-current">
                    <img src="<?= e($photo) ?>" alt="Photo actuelle du parking">
                    <label class="pl-check"><input type="checkbox" name="remove_photo" value="1"> Supprimer la photo actuelle</label>
                </div>
            <?php endif; ?>
            <input class="input" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
            <small class="hint">JPG, PNG ou WebP, 2 Mo maximum.<?= $photo ? ' Choisir un fichier remplace la photo actuelle.' : '' ?></small>
            <img class="pl-photo-preview" id="photo-preview" alt="Aperçu de la photo choisie" hidden>
            <?= field_error($errors, 'photo') ?>
        </div>

        <div class="pl-actions" style="justify-content:flex-end">
            <a class="btn" href="<?= url(can('places.manage') ? 'admin_places' : 'mes_places') ?>"><?= icon('x', 14) ?> Annuler</a>
            <button type="submit" class="btn btn-primary"><?= icon($isEdit ? 'check' : 'arrow-right', 14) ?> <?= $isEdit ? 'Enregistrer' : 'Continuer : dessiner le plan' ?></button>
        </div>
    </form>
</div>
