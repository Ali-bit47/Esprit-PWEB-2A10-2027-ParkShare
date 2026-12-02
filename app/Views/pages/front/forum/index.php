<?php




$canPost = can('forum.post') || can('forum.moderate');
?>
<link rel="stylesheet" href="<?= asset('css/forum.css') ?>">
<div class="wrap page forum-page">
    <header class="page-head">
        <div>
            <span class="eyebrow"><?= icon('message', 14) ?> COMMUNAUTÉ PARKSHARE</span>
            <h1>Le forum ParkShare</h1>
            <p>Échangez des conseils de stationnement et partagez vos expériences avec la communauté.</p>
        </div>
        <div class="forum-head-actions">
            <?php if ($canPost): ?>
                <a class="btn" href="<?= url('forum_mine') ?>"><?= icon('user') ?> Mes publications</a>
                <a class="btn btn-primary" href="<?= url('publication_create') ?>"><?= icon('plus') ?> Nouvelle publication</a>
            <?php elseif (!current_user()): ?>
                <a class="btn btn-primary" href="<?= url('login') ?>"><?= icon('login') ?> Se connecter pour publier</a>
            <?php endif; ?>
        </div>
    </header>


    <form class="forum-search" id="form-forum-search" method="GET" action="index.php" autocomplete="off">
        <input type="hidden" name="action" value="forum">
        <div class="field">
            <label for="q" class="sr-only">Rechercher un thème</label>
            <div class="search-input">
                <?= icon('search') ?>
                <input class="input" type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="Rechercher un thème (ex : Radès, tarifs, Lac…)">
            </div>
            <small class="field-error" data-for="q"></small>
        </div>
        <button class="btn" type="submit">Rechercher</button>
        <?php if ($q !== ''): ?><a class="btn" href="<?= url('forum') ?>"><?= icon('x') ?> Effacer</a><?php endif; ?>
    </form>

    <section class="forum-section" aria-labelledby="forum-topics-title">
        <div class="section-head">
            <h2 id="forum-topics-title"><?= $q === '' ? 'Discussions par thème' : count($forums) . ' thème(s) pour « ' . e($q) . ' »' ?></h2>
        </div>
        <?php if (!$forums): ?>
            <div class="forum-empty"><h2>Aucun thème trouvé</h2><p>Essayez un autre mot-clé.</p></div>
        <?php else: ?>
            <div class="forum-grid">
                <?php foreach ($forums as $forum): ?>
                    <a class="forum-topic" href="<?= url('forum_show', ['id' => $forum->getId()]) ?>">
                        <span class="forum-topic-icon"><?= icon($forum->isOpen() ? 'message' : 'lock', 20) ?></span>
                        <span class="forum-topic-copy">
                            <strong><?= e($forum->getName()) ?>
                                <?php if (!$forum->isOpen()): ?><span class="forum-status is-closed">Fermé</span><?php endif; ?>
                            </strong>
                            <span><?= e($forum->getDescription()) ?></span>
                        </span>
                        <span class="forum-topic-count"><?= $forum->getPublicationCount() ?> publication(s)</span>
                        <span class="forum-topic-arrow"><?= icon('arrow-right') ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($q === ''): ?>
        <section class="forum-section" aria-labelledby="forum-recent-title">
            <div class="section-head">
                <h2 id="forum-recent-title">Discussions récentes</h2>
            </div>
            <?php if (!$publications): ?>
                <div class="forum-empty"><h2>À vous de lancer la discussion</h2><p>Les publications de la communauté apparaîtront ici.</p></div>
            <?php else: ?>
                <div class="forum-post-list">
                    <?php foreach ($publications as $publication): ?>
                        <?php require __DIR__ . '/_publication_card.php'; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
