<?php

$statusLabels = PublicationController::STATUSES;
?>
<link rel="stylesheet" href="<?= asset('css/forum.css') ?>">
<div class="fb-page fb-page-single">
    <main class="fb-main">
        <nav class="forum-breadcrumb" aria-label="Fil d’Ariane">
            <a href="<?= url('forum') ?>">Forum</a><span>/</span>
            <a href="<?= url('forum_show', ['id' => $publication->getForumId()]) ?>"><?= e($publication->getForumName()) ?></a>
            <span>/</span><span>Publication</span>
        </nav>

        <?php if (!$publication->isPublished()): ?>
            <div class="forum-notice is-<?= e($publication->getStatus()) ?>">
                <?= icon($publication->getStatus() === 'pending' ? 'clock' : 'eye-off') ?>
                <span><strong><?= e($statusLabels[$publication->getStatus()] ?? '') ?></strong> — visible uniquement par vous et les modérateurs.
                <?php if ($publication->getModerationReason()): ?><br><?= e($publication->getModerationReason()) ?><?php endif; ?></span>
            </div>
        <?php endif; ?>

        <?php $full = true; require __DIR__ . '/_publication_card.php'; ?>

        <?php if ($isOwner && !$canEdit): ?>
            <p class="fb-muted-note">Modification impossible : délai de <?= PublicationController::EDIT_WINDOW_HOURS ?> h dépassé ou publication masquée.</p>
        <?php endif; ?>

        <?php if ($canReport): ?>
            <div class="fb-card forum-report">
                <?php if ($alreadyReported): ?>
                    <p class="muted forum-small"><?= icon('check', 14) ?> Vous avez signalé cette publication.</p>
                <?php else: ?>
                    <form class="forum-report-form" id="form-report" method="POST" action="<?= url('publication_report') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $publication->getId() ?>">
                        <div class="field">
                            <label for="reason"><?= icon('alert', 14) ?> Signaler cette publication</label>
                            <select class="select" id="reason" name="reason">
                                <option value="">Choisir un motif</option>
                                <?php foreach ($reasons as $value => $label): ?>
                                    <option value="<?= e($value) ?>"><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="field-error" data-for="reason"></small>
                        </div>
                        <button class="btn btn-sm" type="submit">Signaler</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <a class="btn forum-back-link" href="<?= url('forum_show', ['id' => $publication->getForumId()]) ?>"><?= icon('arrow-left') ?> Retour au fil du thème</a>
    </main>
</div>
<?php require __DIR__ . '/_chatbot.php'; ?>
