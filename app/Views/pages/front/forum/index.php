<?php /* Forum home: expects $forums and $publications. */ ?>
<link rel="stylesheet" href="<?= asset('css/forum.css') ?>">
<div class="wrap page forum-page">
    <header class="page-head">
        <div>
            <span class="eyebrow"><?= icon('message', 14) ?> COMMUNAUTÉ PARKSHARE</span>
            <h1>Le forum ParkShare</h1>
            <p>Échangez des conseils et partagez vos expériences avec la communauté.</p>
        </div>
        <?php if ($forums): ?>
            <a class="btn btn-primary" href="<?= url('publication_create') ?>"><?= icon('plus') ?> Nouvelle publication</a>
        <?php endif; ?>
    </header>

    <section class="forum-section" aria-labelledby="forum-topics-title">
        <div class="section-head">
            <h2 id="forum-topics-title">Discussions par thème</h2>
        </div>
        <?php if (!$forums): ?>
            <div class="forum-empty"><h2>Aucun forum pour le moment</h2><p>Les forums seront disponibles dès leur création par l’équipe.</p></div>
        <?php else: ?>
            <div class="forum-grid">
                <?php foreach ($forums as $forum): ?>
                    <a class="forum-topic" href="<?= url('forum_show', ['id' => $forum->getId()]) ?>">
                        <span class="forum-topic-icon"><?= icon('message', 20) ?></span>
                        <span class="forum-topic-copy">
                            <strong><?= e($forum->getName()) ?></strong>
                            <span><?= e($forum->getDescription()) ?></span>
                        </span>
                        <span class="forum-topic-count"><?= $forum->getPublicationCount() ?> publication(s)</span>
                        <span class="forum-topic-arrow"><?= icon('arrow-right') ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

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
</div>
