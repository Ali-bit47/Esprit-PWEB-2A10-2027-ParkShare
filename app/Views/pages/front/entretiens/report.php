<?php /** pages/front/entretiens/report.php — signaler une panne. Attend : $equipements, $old, $errors */ ?>
<div class="wrap page">
    <div class="page-head">
        <div>
            <p class="crumb"><a href="<?= url('mes_signalements') ?>">Mes signalements</a> / Nouveau</p>
            <h1>Signaler une panne</h1>
            <p>Une barrière, une caméra, la route… quelque chose est en panne ? Choisissez l’élément concerné et décrivez le problème : un technicien le prendra en charge.</p>
        </div>
    </div>
    <div class="card">
        <form method="POST" action="<?= url('signalement') ?>" autocomplete="off">
            <?= csrf_field() ?>
            <?php require __DIR__ . '/../../shared/_entretien_fields.php'; ?>
            <div class="form-actions">
                <a class="btn" href="<?= url('mes_signalements') ?>"><?= icon('x') ?> Annuler</a>
                <button type="submit" class="btn btn-primary"><?= icon('check') ?> Envoyer le signalement</button>
            </div>
        </form>
    </div>
</div>
