<?php /* Publication detail: expects $publication. */ ?>
<link rel="stylesheet" href="<?= asset('css/forum.css') ?>">
<div class="wrap page forum-page">
    <nav class="forum-breadcrumb" aria-label="Fil d’Ariane">
        <a href="<?= url('forum') ?>">Forum</a><span>/</span>
        <a href="<?= url('forum_show', ['id' => $publication->getForumId()]) ?>"><?= e($publication->getForumName()) ?></a>
        <span>/</span><span>Publication</span>
    </nav>
    <article class="forum-publication">
        <div class="forum-post-meta">
            <a class="forum-category" href="<?= url('forum_show', ['id' => $publication->getForumId()]) ?>"><?= e($publication->getForumName()) ?></a>
            <time datetime="<?= e($publication->getCreatedAt()) ?>"><?= e(format_date($publication->getCreatedAt(), true)) ?></time>
        </div>
        <h1><?= e($publication->getTitle()) ?></h1>
        <div class="forum-author"><span class="avatar soft"><?= e(initials($publication->getAuthorName(), '')) ?></span>
            <?= e($publication->getAuthorName()) ?> <small>@<?= e($publication->getAuthorUsername()) ?></small>
        </div>
        <div class="forum-publication-body"><?= nl2br(e($publication->getContent())) ?></div>

        <?php $isOwner = $publication->getUserId() === (int) $_SESSION['user_id']; ?>
        <?php if ($isOwner || can('forum.moderate')): ?>
            <div class="forum-publication-actions">
                <?php if ($isOwner): ?><a class="btn btn-sm" href="<?= url('publication_edit', ['id' => $publication->getId()]) ?>"><?= icon('edit', 14) ?> Modifier</a><?php endif; ?>
                <form method="POST" action="<?= url('publication_delete') ?>"
                      data-confirm="Supprimer définitivement cette publication ?" data-confirm-label="Supprimer" data-danger="1">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $publication->getId() ?>">
                    <button class="btn btn-sm btn-danger" type="submit"><?= icon('trash', 14) ?> Supprimer</button>
                </form>
            </div>
        <?php endif; ?>
    </article>
    <a class="btn forum-back-link" href="<?= url('forum_show', ['id' => $publication->getForumId()]) ?>"><?= icon('arrow-left') ?> Retour aux discussions</a>
</div>
