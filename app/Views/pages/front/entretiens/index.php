<link rel="stylesheet" href="<?= asset('css/entretiens.css') ?>">
<div class="wrap ent-page">
    <header class="ent-page-head">
        <div>
            <div class="ent-breadcrumb"><a href="<?= url('home') ?>">Accueil</a> / Mes signalements</div>
            <h1>Mes signalements</h1>
            <p>Consultez l’avancement des problèmes que vous avez signalés.</p>
        </div>
        <a class="btn btn-primary" href="<?= url('signalement') ?>"><?= icon('plus') ?> Nouveau signalement</a>
    </header>

    <?php if (!$entretiens): ?>
        <section class="ent-empty">
            <?= icon('wrench', 28) ?>
            <h2>Aucun signalement pour le moment</h2>
            <p>Si vous constatez un problème, envoyez un signalement à l’équipe de maintenance.</p>
            <a class="btn btn-primary" href="<?= url('signalement') ?>">Signaler un problème</a>
        </section>
    <?php else: ?>
        <div class="ent-list">
            <?php foreach ($entretiens as $entretien): ?>
                <a class="ent-list-card" href="<?= url('entretien_show', ['id' => $entretien->getId()]) ?>">
                    <div class="ent-list-main">
                        <div class="ent-tags">
                            <span class="ent-status is-<?= e($entretien->getStatut()) ?>"><?= e($entretien->getStatutLabel()) ?></span>
                            <span class="ent-priority is-<?= e($entretien->getPriorite()) ?>"><?= e($entretien->getPrioriteLabel()) ?></span>
                        </div>
                        <h2><?= e($entretien->getTitre()) ?></h2>
                        <p><?= e($entretien->getEmplacement()) ?> · <?= e($entretien->getCategorieLabel()) ?></p>
                    </div>
                    <div class="ent-list-meta">
                        <span><?= e(format_date($entretien->getCreatedAt(), true)) ?></span>
                        <span><?= e($entretien->getTechnicienNom()) ?></span>
                    </div>
                    <span class="ent-arrow"><?= icon('arrow-right') ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
