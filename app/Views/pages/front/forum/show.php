<?php




$canPost = can('forum.post') || can('forum.moderate');
$query = $q !== '' ? ['q' => $q] : [];
?>
<link rel="stylesheet" href="<?= asset('css/forum.css') ?>">
<div class="wrap page forum-page">
    <nav class="forum-breadcrumb" aria-label="Fil d’Ariane">
        <a href="<?= url('forum') ?>">Forum</a><span>/</span><span><?= e($forum->getName()) ?></span>
    </nav>
    <header class="page-head">
        <div>
            <span class="eyebrow"><?= icon('message', 14) ?> THÈME DU FORUM</span>
            <h1><?= e($forum->getName()) ?></h1>
            <p><?= e($forum->getDescription()) ?></p>
        </div>
        <?php if ($forum->isOpen() && $canPost): ?>
            <a class="btn btn-primary" href="<?= url('publication_create', ['forum_id' => $forum->getId()]) ?>"><?= icon('plus') ?> Nouvelle publication</a>
        <?php elseif ($forum->isOpen() && !current_user()): ?>
            <a class="btn btn-primary" href="<?= url('login') ?>"><?= icon('login') ?> Se connecter pour publier</a>
        <?php endif; ?>
    </header>

    <?php if (!$forum->isOpen()): ?>
        <div class="forum-notice is-closed"><?= icon('lock') ?> Ce thème est fermé : vous pouvez lire les publications, mais plus en ajouter.</div>
    <?php endif; ?>

    <form class="forum-search" id="form-forum-search" method="GET" action="index.php" autocomplete="off">
        <input type="hidden" name="action" value="forum_show">
        <input type="hidden" name="id" value="<?= $forum->getId() ?>">
        <div class="field">
            <label for="q" class="sr-only">Rechercher dans ce thème</label>
            <div class="search-input">
                <?= icon('search') ?>
                <input class="input" type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="Rechercher dans ce thème…">
            </div>
            <small class="field-error" data-for="q"></small>
        </div>
        <button class="btn" type="submit">Rechercher</button>
        <?php if ($q !== ''): ?><a class="btn" href="<?= url('forum_show', ['id' => $forum->getId()]) ?>"><?= icon('x') ?> Effacer</a><?php endif; ?>
    </form>

    <div class="forum-list-heading">
        <h2>Publications</h2>
        <span><?= $total ?> discussion(s)<?= $q !== '' ? ' pour « ' . e($q) . ' »' : '' ?></span>
    </div>
    <?php if (!$publications): ?>
        <div class="forum-empty">
            <h2><?= $q !== '' ? 'Aucun résultat' : 'Pas encore de publication' ?></h2>
            <p><?= $q !== '' ? 'Essayez un autre mot-clé.' : 'Commencez la conversation dans ce thème.' ?></p>
        </div>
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
                    <?php if ($page > 1): ?><a class="btn btn-sm" href="<?= url('forum_show', array_merge(['id' => $forum->getId(), 'page' => $page - 1], $query)) ?>"><?= icon('arrow-left', 14) ?> Précédente</a><?php endif; ?>
                    <?php if ($page < $pages): ?><a class="btn btn-sm" href="<?= url('forum_show', array_merge(['id' => $forum->getId(), 'page' => $page + 1], $query)) ?>">Suivante <?= icon('arrow-right', 14) ?></a><?php endif; ?>
                </div>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
