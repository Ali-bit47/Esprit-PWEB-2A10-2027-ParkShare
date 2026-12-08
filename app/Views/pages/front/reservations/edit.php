<?php
?>
<link rel="stylesheet" href="<?= asset('css/places.css') ?>">
<div class="<?= can('backoffice') ? 'pl' : 'wrap page pl' ?>">
    <div class="pl-head">
        <div>
            <a class="pl-back" href="<?= url('reservation_show', ['ref' => $r->getReference()]) ?>">← Retour à la réservation</a>
            <h1>Modifier la réservation <?= e($r->getShortRef()) ?></h1>
            <p><?= e($r->getParkingNom()) ?> · place <b><?= e($r->getNumero()) ?></b></p>
        </div>
    </div>

    <form class="pl-card" method="POST" action="<?= url('reservation_edit') ?>" id="pl-form-edit">
        <?= csrf_field() ?>
        <input type="hidden" name="ref" value="<?= e($r->getReference()) ?>">

        <h2>Créneau</h2>
        <?php if ($started): ?>
            <p class="pl-muted">Le créneau a déjà commencé : seules vos coordonnées peuvent être modifiées.</p>
        <?php else: ?>
            <div class="pl-slot-form">
                <div class="field">
                    <label for="date">Date</label>
                    <input class="input <?= invalid($errors, 'date') ?>" type="text" id="date" name="date" value="<?= e($slot['date']) ?>" placeholder="JJ/MM/AAAA">
                    <?= field_error($errors, 'date') ?>
                </div>
                <div class="field">
                    <label for="heure">Heure d’arrivée</label>
                    <select class="select" id="heure" name="heure">
                        <?php foreach ($times as $t): ?><option value="<?= e($t) ?>" <?= $t === $slot['heure'] ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
                    </select>
                    <?= field_error($errors, 'heure') ?>
                </div>
                <div class="field">
                    <label for="duree">Durée</label>
                    <select class="select" id="duree" name="duree">
                        <?php foreach ($durees as $h): ?><option value="<?= $h ?>" <?= $h === (int) $slot['duree'] ? 'selected' : '' ?>><?= $h ?> heure<?= $h > 1 ? 's' : '' ?></option><?php endforeach; ?>
                    </select>
                    <?= field_error($errors, 'duree') ?>
                </div>
            </div>
        <?php endif; ?>

        <h2 style="margin-top:20px">Coordonnées</h2>
        <div class="pl-row2">
            <div class="field">
                <label for="nom_client">Nom complet</label>
                <input class="input <?= invalid($errors, 'nom_client') ?>" type="text" id="nom_client" name="nom_client" value="<?= old($old, 'nom_client') ?>">
                <?= field_error($errors, 'nom_client') ?>
            </div>
            <div class="field">
                <label for="plaque">Plaque d’immatriculation</label>
                <input class="input <?= invalid($errors, 'plaque') ?>" type="text" id="plaque" name="plaque" value="<?= old($old, 'plaque') ?>">
                <?= field_error($errors, 'plaque') ?>
            </div>
            <div class="field">
                <label for="email">Adresse email</label>
                <input class="input <?= invalid($errors, 'email') ?>" type="text" id="email" name="email" value="<?= old($old, 'email') ?>">
                <?= field_error($errors, 'email') ?>
            </div>
            <div class="field">
                <label for="telephone">Téléphone</label>
                <input class="input <?= invalid($errors, 'telephone') ?>" type="text" id="telephone" name="telephone" value="<?= old($old, 'telephone') ?>">
                <?= field_error($errors, 'telephone') ?>
            </div>
        </div>

        <div class="pl-actions" style="justify-content:flex-end;margin-top:8px">
            <a class="btn" href="<?= url('reservation_show', ['ref' => $r->getReference()]) ?>"><?= icon('x', 14) ?> Annuler</a>
            <button type="submit" class="btn btn-primary"><?= icon('check', 14) ?> Enregistrer</button>
        </div>
    </form>
</div>
