<?php

require_once __DIR__ . '/_icons.php';
$user = current_user();
$pageParams = ($forum ? ['id' => $forum->getId()] : []) + ($q !== '' ? ['q' => $q] : []);
$pageAction = $forum ? 'forum_show' : 'forum';
?>
<link rel="stylesheet" href="<?= asset('css/forum.css') ?>">
<div class="fb-page">
    <aside class="fb-side">
        <?php if ($user): ?>
            <div class="fb-card fb-me">
                <span class="avatar soft fb-avatar"><?= e(initials((string) $user['prenom'], (string) $user['nom'])) ?></span>
                <div><strong><?= e($user['prenom'] . ' ' . $user['nom']) ?></strong><small>@<?= e($user['username']) ?></small></div>
            </div>
        <?php endif; ?>
        <nav class="fb-card fb-topics" aria-label="Thèmes du forum">
            <h2>Thèmes</h2>
            <a class="<?= !$forum ? 'active' : '' ?>" href="<?= url('forum') ?>"><?= icon('home', 16) ?> Fil d’actualité</a>
            <?php foreach ($forums as $f): ?>
                <a class="<?= $forum && $forum->getId() === $f->getId() ? 'active' : '' ?>" href="<?= url('forum_show', ['id' => $f->getId()]) ?>">
                    <?= icon($f->isOpen() ? 'message' : 'lock', 16) ?>
                    <span><?= e($f->getName()) ?></span>
                    <b><?= $f->getPublicationCount() ?></b>
                </a>
            <?php endforeach; ?>
            <?php if ($canPost): ?>
                <a class="fb-topics-mine" href="<?= url('forum_mine') ?>"><?= icon('user', 16) ?> Mes publications</a>
            <?php endif; ?>
        </nav>
    </aside>

    <main class="fb-main">
        <?php if ($forum): ?>
            <div class="fb-card fb-topic-banner">
                <span class="eyebrow"><?= icon('message', 14) ?> THÈME</span>
                <h1><?= e($forum->getName()) ?> <?php if (!$forum->isOpen()): ?><span class="forum-status is-closed">Fermé</span><?php endif; ?></h1>
                <p><?= e($forum->getDescription()) ?></p>
            </div>
            <?php if (!$forum->isOpen()): ?>
                <div class="forum-notice is-closed"><?= icon('lock') ?> Ce thème est fermé : vous pouvez lire et aimer les publications, mais plus en ajouter ni commenter.</div>
            <?php endif; ?>
        <?php endif; ?>

        <form class="fb-card fb-search" id="form-forum-search" method="GET" action="index.php" autocomplete="off" role="search">
            <input type="hidden" name="action" value="<?= $pageAction ?>">
            <?php if ($forum): ?><input type="hidden" name="id" value="<?= $forum->getId() ?>"><?php endif; ?>
            <div class="fb-search-row">
                <div class="field fb-grow">
                    <label class="sr-only" for="q">Rechercher dans le forum</label>
                    <div class="search-input">
                        <?= icon('search') ?>
                        <input class="input" type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="Rechercher <?= $forum ? 'dans ce thème' : 'dans le forum' ?> : titre, message ou auteur…">
                    </div>
                    <small class="field-error" data-for="q"></small>
                </div>
                <button class="btn" type="submit">Rechercher</button>
            </div>
            <div class="fb-search-chips">
                <?php foreach ($suggestions as $suggestion): ?>
                    <a class="<?= mb_strtolower($q) === mb_strtolower($suggestion) ? 'active' : '' ?>" href="<?= url($pageAction, ($forum ? ['id' => $forum->getId()] : []) + ['q' => $suggestion]) ?>"><?= e($suggestion) ?></a>
                <?php endforeach; ?>
                <button type="button" class="fb-search-other" id="search-other">Autre…</button>
            </div>
        </form>

        <?php if ($q !== ''): ?>
            <div class="fb-card fb-search-publish">
                <span><?= icon('edit', 16) ?> <?= $total ? 'Vous ne trouvez pas ce que vous cherchez ?' : 'Personne n’en a encore parlé.' ?> Posez votre question à la communauté.</span>
                <?php if ($canPost): ?>
                    <a class="btn btn-primary btn-sm" href="<?= url($pageAction, ($forum ? ['id' => $forum->getId()] : []) + ['compose' => $q]) ?>#form-publication"><?= icon('plus', 14) ?> Publier sur « <?= e(mb_strimwidth($q, 0, 30, '…')) ?> »</a>
                <?php elseif (!$user): ?>
                    <a class="btn btn-sm" href="<?= url('login') ?>"><?= icon('login', 14) ?> Se connecter pour publier</a>
                <?php endif; ?>
            </div>
            <div class="fb-search-result">
                <span><b><?= $total ?></b> résultat(s) pour « <?= e($q) ?> »</span>
                <a href="<?= url($pageAction, $forum ? ['id' => $forum->getId()] : []) ?>"><?= icon('x', 14) ?> Effacer la recherche</a>
            </div>
        <?php endif; ?>

        <?php if ($q === '' && $canPost && $openForums && (!$forum || $forum->isOpen())): ?>
            <?php require __DIR__ . '/_composer.php'; ?>
        <?php elseif ($q === '' && !$user): ?>
            <div class="fb-card fb-guest">
                <p>Rejoignez la communauté pour publier, aimer et commenter.</p>
                <a class="btn btn-primary" href="<?= url('login') ?>"><?= icon('login') ?> Se connecter</a>
            </div>
        <?php endif; ?>

        <?php if (!$publications): ?>
            <div class="fb-card forum-empty">
                <?php if ($q !== ''): ?><h2>Aucun résultat</h2><p>Essayez un autre mot, ou demandez à l’assistant.</p>
                <?php else: ?><h2>Pas encore de publication</h2><p>Lancez la première discussion !</p><?php endif; ?>
            </div>
        <?php endif; ?>
        <?php foreach ($publications as $publication): ?>
            <?php $full = false; require __DIR__ . '/_publication_card.php'; ?>
        <?php endforeach; ?>

        <?php if ($pages > 1): ?>
            <nav class="fb-pager" aria-label="Pagination du fil">
                <?php if ($page > 1): ?><a class="btn" href="<?= url($pageAction, $pageParams + ['page' => $page - 1]) ?>"><?= icon('arrow-left', 14) ?> Plus récentes</a><?php endif; ?>
                <span>Page <?= $page ?> / <?= $pages ?></span>
                <?php if ($page < $pages): ?><a class="btn" href="<?= url($pageAction, $pageParams + ['page' => $page + 1]) ?>">Plus anciennes <?= icon('arrow-right', 14) ?></a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </main>

    <aside class="fb-aside">
        <div class="fb-card fb-rules">
            <h2><?= icon('shield', 16) ?> Règles du forum</h2>
            <ul>
                <li>Restez courtois : les insultes sont refusées.</li>
                <li>Pas de numéro ni d’email : les réservations passent par ParkShare.</li>
                <li>3 publications maximum toutes les 10 minutes.</li>
                <li>Une publication signalée 3 fois est masquée.</li>
            </ul>
        </div>
        <div class="fb-card fb-bot-hint">
            <h2><?= forum_icon('bot', 16) ?> Une question ?</h2>
            <p>L’assistant ParkShare répond tout de suite et vous propose des discussions utiles.</p>
            <button type="button" class="btn btn-sm js-open-bot">Ouvrir l’assistant</button>
        </div>
    </aside>
</div>
<?php require __DIR__ . '/_chatbot.php'; ?>
