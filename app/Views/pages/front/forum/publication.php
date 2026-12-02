<?php




$statusLabels = PublicationController::STATUSES;
?>
<link rel="stylesheet" href="<?= asset('css/forum.css') ?>">
<div class="wrap page forum-page">
    <nav class="forum-breadcrumb" aria-label="Fil d’Ariane">
        <a href="<?= url('forum') ?>">Forum</a><span>/</span>
        <a href="<?= url('forum_show', ['id' => $publication->getForumId()]) ?>"><?= e($publication->getForumName()) ?></a>
        <span>/</span><span>Publication</span>
    </nav>

    <article class="forum-publication">
        <?php if (!$publication->isPublished()): ?>
            <div class="forum-notice is-<?= e($publication->getStatus()) ?>">
                <?= icon($publication->getStatus() === 'pending' ? 'clock' : 'eye-off') ?>
                <span><strong><?= e($statusLabels[$publication->getStatus()] ?? '') ?></strong> — visible uniquement par vous et les modérateurs.
                <?php if ($publication->getModerationReason()): ?><br><?= e($publication->getModerationReason()) ?><?php endif; ?></span>
            </div>
        <?php endif; ?>

        <div class="forum-post-meta">
            <a class="forum-category" href="<?= url('forum_show', ['id' => $publication->getForumId()]) ?>"><?= e($publication->getForumName()) ?></a>
            <time datetime="<?= e($publication->getCreatedAt()) ?>"><?= e(format_date($publication->getCreatedAt(), true)) ?>
                <?php if ($publication->getUpdatedAt() !== ''): ?> · modifiée le <?= e(format_date($publication->getUpdatedAt(), true)) ?><?php endif; ?>
            </time>
        </div>
        <h1><?= e($publication->getTitle()) ?></h1>
        <div class="forum-author"><span class="avatar soft"><?= e(initials($publication->getAuthorName(), '')) ?></span>
            <?= e($publication->getAuthorName()) ?> <small>@<?= e($publication->getAuthorUsername()) ?></small>
        </div>
        <div class="forum-publication-body"><?= nl2br(e($publication->getContent())) ?></div>

        <?php if ($isOwner): ?>
            <div class="forum-publication-actions">
                <?php if ($canEdit): ?>
                    <a class="btn btn-sm" href="<?= url('publication_edit', ['id' => $publication->getId()]) ?>"><?= icon('edit', 14) ?> Modifier</a>
                <?php else: ?>
                    <span class="muted forum-small">Modification impossible : délai de <?= PublicationController::EDIT_WINDOW_HOURS ?> h dépassé ou publication masquée.</span>
                <?php endif; ?>
                <form class="js-confirm" method="POST" action="<?= url('publication_delete') ?>"
                      data-confirm="Supprimer définitivement cette publication ?" data-confirm-label="Supprimer" data-danger="1">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $publication->getId() ?>">
                    <button class="btn btn-sm btn-danger" type="submit"><?= icon('trash', 14) ?> Supprimer</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($canReport): ?>
            <div class="forum-report">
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
    </article>
    <a class="btn forum-back-link" href="<?= url('forum_show', ['id' => $publication->getForumId()]) ?>"><?= icon('arrow-left') ?> Retour aux discussions</a>
</div>
