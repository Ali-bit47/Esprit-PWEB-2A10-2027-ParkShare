<link rel="stylesheet" href="<?= asset('css/entretiens.css') ?>">
<div class="wrap ent-page">
    <div class="ent-breadcrumb">
        <a href="<?= url('mes_entretiens') ?>">Mes signalements</a> / <?= e($entretien->getTitre()) ?>
    </div>
    <article class="ent-card">
        <div class="ent-detail-head">
            <div>
                <div class="ent-tags">
                    <span class="ent-status is-<?= e($entretien->getStatut()) ?>"><?= e($entretien->getStatutLabel()) ?></span>
                    <span class="ent-priority is-<?= e($entretien->getPriorite()) ?>"><?= e($entretien->getPrioriteLabel()) ?></span>
                </div>
                <h1><?= e($entretien->getTitre()) ?></h1>
            </div>
            <span class="muted">Créé le <?= e(format_date($entretien->getCreatedAt(), true)) ?></span>
        </div>
        <dl class="ent-facts">
            <div><dt>Catégorie</dt><dd><?= e($entretien->getCategorieLabel()) ?></dd></div>
            <div><dt>Emplacement</dt><dd><?= e($entretien->getEmplacement()) ?></dd></div>
            <div><dt>Technicien</dt><dd><?= e($entretien->getTechnicienNom()) ?></dd></div>
        </dl>
        <section class="ent-description">
            <h2>Description du problème</h2>
            <p><?= nl2br(e($entretien->getDescription())) ?></p>
        </section>
    </article>

    <section class="ent-card ent-timeline">
        <h2>Suivi du traitement</h2>
        <?php if (!$traitements): ?>
            <p class="muted">L’équipe n’a pas encore ajouté de compte rendu.</p>
        <?php else: ?>
            <?php foreach ($traitements as $traitement): ?>
                <article class="ent-treatment">
                    <div class="ent-treatment-head">
                        <strong><?= e($traitement->getAuteurNom()) ?></strong>
                        <time><?= e(format_date($traitement->getCreatedAt(), true)) ?></time>
                    </div>
                    <p><?= nl2br(e($traitement->getDescription())) ?></p>
                    <?php if ($traitement->getAncienStatut() !== $traitement->getNouveauStatut()): ?>
                        <small>Statut : <?= e($traitement->getAncienStatutLabel()) ?> → <?= e($traitement->getNouveauStatutLabel()) ?></small>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <a class="btn" href="<?= url('mes_entretiens') ?>"><?= icon('arrow-left') ?> Retour à mes signalements</a>
</div>
