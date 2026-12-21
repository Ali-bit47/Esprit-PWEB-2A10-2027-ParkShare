<?php




$statusLabels = PublicationController::STATUSES;
?>
<link rel="stylesheet" href="<?= asset('css/forum.css') ?>">
<div class="wrap page forum-page">
    <nav class="forum-breadcrumb" aria-label="Fil d’Ariane"><a href="<?= url('forum') ?>">Forum</a><span>/</span><span>Mes publications</span></nav>
    <header class="page-head">
        <div>
            <h1>Mes publications</h1>
            <p><?= count($publications) ?> publication(s). Vous pouvez modifier une publication pendant <?= $editHours ?> h, et la supprimer à tout moment.</p>
        </div>
        <a class="btn btn-primary" href="<?= url('publication_create') ?>"><?= icon('plus') ?> Nouvelle publication</a>
    </header>

    <?php if (!$publications): ?>
        <div class="forum-empty"><h2>Vous n’avez encore rien publié</h2><p>Posez une question ou partagez une astuce de stationnement.</p></div>
    <?php else: ?>
        <div class="forum-mine-list">
            <?php foreach ($publications as $publication): ?>
                <article class="forum-mine-item">
                    <div class="forum-mine-main">
                        <div class="forum-post-meta">
                            <span class="forum-category"><?= e($publication->getForumName()) ?></span>
                            <span class="forum-status is-<?= e($publication->getStatus()) ?>"><?= e($statusLabels[$publication->getStatus()] ?? '') ?></span>
                        </div>
                        <h3><a href="<?= url('publication_show', ['id' => $publication->getId()]) ?>"><?= e($publication->getTitle()) ?></a></h3>
                        <small class="muted">Publiée le <?= e(format_date($publication->getCreatedAt(), true)) ?></small>
                        <?php if (!$publication->isPublished() && $publication->getModerationReason()): ?>
                            <small class="forum-reason"><?= icon('info', 13) ?> <?= e($publication->getModerationReason()) ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="actions">
                        <a class="btn btn-icon" href="<?= url('publication_show', ['id' => $publication->getId()]) ?>" title="Voir" aria-label="Voir « <?= e($publication->getTitle()) ?> »"><?= icon('eye') ?></a>
                        <?php if ($publication->getStatus() !== 'hidden' && $publication->isWithinEditWindow($editHours)): ?>
                            <a class="btn btn-icon" href="<?= url('publication_edit', ['id' => $publication->getId()]) ?>" title="Modifier" aria-label="Modifier « <?= e($publication->getTitle()) ?> »"><?= icon('edit') ?></a>
                        <?php endif; ?>
                        <form class="inline js-confirm" method="POST" action="<?= url('publication_delete') ?>"
                              data-confirm="Supprimer « <?= e($publication->getTitle()) ?> » ?" data-confirm-label="Supprimer" data-danger="1">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= $publication->getId() ?>">
                            <button class="btn btn-icon btn-danger" type="submit" title="Supprimer" aria-label="Supprimer « <?= e($publication->getTitle()) ?> »"><?= icon('trash') ?></button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
