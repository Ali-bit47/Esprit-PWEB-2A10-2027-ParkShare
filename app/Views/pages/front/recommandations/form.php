<?php /* pages/front/recommandations/form.php — soumettre / modifier une recommandation. Attend : $mode, $errors, $old, $recommandation, $user */ $currentPage = 'mes_recommandations'; $isEdit = $mode === 'edit'; ?>
<div class="wrap page">
    <div class="page-head">
        <div><h1><?= $isEdit ? 'Modifier ma recommandation' : 'Nouvelle recommandation' ?></h1>
        <p>Proposez un service que vous aimeriez voir sur ParkShare.</p></div>
        <a class="btn" href="<?= url('mes_recommandations') ?>"><?= icon('arrow-left') ?> Mes recommandations</a>
    </div>
    <div class="profile-grid">
        <?php require __DIR__ . '/../_profile_menu.php'; ?>
        <div class="card">
            <form id="form-recommandation" method="POST" action="<?= $isEdit ? url('recommandation_edit', ['id' => $recommandation->getId()]) : url('recommandation_create') ?>">
                <?= csrf_field() ?>
                <?php if ($isEdit): ?>
                    <input type="hidden" name="id" value="<?= $recommandation->getId() ?>">
                <?php endif; ?>
                <div class="field">
                    <label for="titre">Service souhaité</label>
                    <input class="input <?= invalid($errors, 'titre') ?>" type="text" id="titre" name="titre" value="<?= old($old, 'titre') ?>" maxlength="120" placeholder="Ex : Lavage auto à domicile" autocomplete="off">
                    <?= field_error($errors, 'titre') ?>
                </div>
                <div class="field">
                    <label for="email">Votre email</label>
                    <input class="input <?= invalid($errors, 'email') ?>" type="email" id="email" name="email" value="<?= old($old, 'email') ?>" maxlength="150" placeholder="vous@exemple.tn" autocomplete="email">
                    <small class="hint">Nous vous préviendrons si votre recommandation est acceptée.</small>
                    <?= field_error($errors, 'email') ?>
                </div>
                <div class="field">
                    <label for="description">Description</label>
                    <textarea class="input <?= invalid($errors, 'description') ?>" id="description" name="description" rows="5" placeholder="Décrivez le service : où, quand, pour qui, à quel prix l’imaginez-vous ?"><?= old($old, 'description') ?></textarea>
                    <small class="hint">10 caractères minimum.</small>
                    <?= field_error($errors, 'description') ?>
                </div>
                <p class="note">Votre recommandation sera examinée par un administrateur ou un technicien. Vous pourrez la modifier ou la supprimer tant qu’elle est « En attente ».</p>
                <div style="display:flex;gap:8px;justify-content:flex-end">
                    <a class="btn" href="<?= url('mes_recommandations') ?>"><?= icon('x') ?> Annuler</a>
                    <button type="submit" class="btn btn-primary"><?= icon($isEdit ? 'check' : 'plus') ?> <?= $isEdit ? 'Enregistrer' : 'Envoyer ma recommandation' ?></button>
                </div>
            </form>
        </div>
    </div>
</div>
