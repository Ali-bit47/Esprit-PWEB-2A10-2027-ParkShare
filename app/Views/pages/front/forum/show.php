<?php /* Forum discussion list: expects $forum, $publications, $page, $pages, $total. */ ?>
<link rel="stylesheet" href="<?= asset('css/forum.css') ?>">
<div class="wrap page forum-page">
    <nav class="forum-breadcrumb" aria-label="Fil d’Ariane">
        <a href="<?= url('forum') ?>">Forum</a><span>/</span><span><?= e($forum->getName()) ?></span>
    </nav>
    <header class="page-head">
        <div>
            <span class="eyebrow"><?= icon('message', 14) ?> THÈME DU FORUM</span>
            <h1><?= e($forum->getName()) ?></h1>
            <?php if ($forum->getDescription() !== ''): ?><p><?= e($forum->getDescription()) ?></p><?php endif; ?>
        </div>
        <a class="btn btn-primary" href="<?= url('publication_create', ['forum_id' => $forum->getId()]) ?>"><?= icon('plus') ?> Nouvelle publication</a>
    </header>

    <div class="forum-list-heading">
        <h2>Publications</h2>
        <span><?= $total ?> discussion(s)</span>
    </div>
    <?php if (!$publications): ?>
        <div class="forum-empty"><h2>Pas encore de publication</h2><p>Commencez la conversation dans ce forum.</p></div>
    <?php else: ?>
        <div class="forum-post-list">
            <?php foreach ($publications as $publication): ?>
                <?php require __DIR__ . '/_publication_card.php'; ?>
            <?php endforeach; ?>
        </div>
        <?php if ($pages > 1): ?>
            <nav class="forum-pagination" aria-label="Pagination">
                <span>Page <?= $page ?> / <?= $pages ?></span>
                <div>
                    <?php if ($page > 1): ?><a class="btn btn-sm" href="<?= url('forum_show', ['id' => $forum->getId(), 'page' => $page - 1]) ?>"><?= icon('arrow-left', 14) ?> Précédente</a><?php endif; ?>
                    <?php if ($page < $pages): ?><a class="btn btn-sm" href="<?= url('forum_show', ['id' => $forum->getId(), 'page' => $page + 1]) ?>">Suivante <?= icon('arrow-right', 14) ?></a><?php endif; ?>
                </div>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
