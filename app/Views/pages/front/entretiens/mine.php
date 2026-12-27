<?php /** pages/front/entretiens/mine.php — suivi des signalements de l'utilisateur. Attend : $entretiens (EntretienModel[]) */ ?>
<div class="wrap page">
    <div class="page-head">
        <div>
            <h1>Mes signalements</h1>
            <p>Suivez le traitement de vos demandes d’entretien.</p>
        </div>
        <a class="btn btn-primary" href="<?= url('signalement') ?>"><?= icon('plus') ?> Signaler une panne</a>
    </div>
    <?php if (!$entretiens): ?>
        <div class="card empty"><?= icon('wrench', 22) ?><br>Vous n’avez encore signalé aucune panne.</div>
    <?php else: ?>
        <div class="report-list">
            <?php foreach ($entretiens as $e): ?>
                <article class="card report">
                    <div>
                        <h2><?= e($e->getTitre()) ?></h2>
                        <p class="muted"><?= e($e->getCode()) ?> · <?= e($e->getEquipementNom()) ?><?= $e->getLieu() !== '' ? ' (' . e($e->getLieu()) . ')' : '' ?> · signalée le <?= e(format_date($e->getCreatedAt())) ?></p>
                    </div>
                    <div class="report-side">
                        <span class="badge badge-<?= e($e->getStatut()) ?>"><?= e($e->statusLabel()) ?></span>
                        <?php if ($e->getDateCloture()): ?><small class="muted">Clôturée le <?= e(format_date($e->getDateCloture())) ?></small>
                        <?php elseif ($e->getDateDebut()): ?><small class="muted">Prise en charge le <?= e(format_date($e->getDateDebut())) ?></small><?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
