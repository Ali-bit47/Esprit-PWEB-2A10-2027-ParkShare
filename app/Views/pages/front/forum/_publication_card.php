
<article class="forum-post-card">
    <div class="forum-post-meta">
        <a class="forum-category" href="<?= url('forum_show', ['id' => $publication->getForumId()]) ?>"><?= e($publication->getForumName()) ?></a>
        <time datetime="<?= e($publication->getCreatedAt()) ?>"><?= e(format_date($publication->getCreatedAt(), true)) ?></time>
    </div>
    <h3><a href="<?= url('publication_show', ['id' => $publication->getId()]) ?>"><?= e($publication->getTitle()) ?></a></h3>
    <p><?= e(mb_strimwidth($publication->getContent(), 0, 260, '…')) ?></p>
    <div class="forum-post-footer">
        <span class="forum-author"><span class="avatar soft"><?= e(initials($publication->getAuthorName(), '')) ?></span>
            <?= e($publication->getAuthorName()) ?> <small>@<?= e($publication->getAuthorUsername()) ?></small>
        </span>
        <a class="forum-read-more" href="<?= url('publication_show', ['id' => $publication->getId()]) ?>">Lire la publication <?= icon('arrow-right', 14) ?></a>
    </div>
</article>
