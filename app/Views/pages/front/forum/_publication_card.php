<?php

require_once __DIR__ . '/_icons.php';
$full = $full ?? false;
$me = (int) ($_SESSION['user_id'] ?? 0);
$isMember = $me > 0 && (can('forum.post') || can('forum.moderate'));
$isOwnerCard = $me > 0 && $publication->getUserId() === $me;
$canComment = $isMember && $publication->isPublished() && $publication->getForumStatus() === 'open';
$hiddenComments = $publication->getCommentCount() - count($publication->getComments());
?>
<article class="fb-post" id="post-<?= $publication->getId() ?>">
    <header class="fb-post-head">
        <span class="avatar soft fb-avatar"><?= e(initials($publication->getAuthorName(), '')) ?></span>
        <div class="fb-post-who">
            <strong><?= e($publication->getAuthorName()) ?></strong>
            <span>
                <time datetime="<?= e($publication->getCreatedAt()) ?>"><?= e(format_date($publication->getCreatedAt(), true)) ?></time>
                · <a href="<?= url('forum_show', ['id' => $publication->getForumId()]) ?>"><?= e($publication->getForumName()) ?></a>
            </span>
        </div>
        <?php if ($isOwnerCard): ?>
            <details class="fb-menu">
                <summary aria-label="Actions de la publication"><?= forum_icon('dots') ?></summary>
                <div class="fb-menu-list">
                    <?php if ($publication->getStatus() !== 'hidden' && $publication->isWithinEditWindow(PublicationController::EDIT_WINDOW_HOURS)): ?>
                        <a href="<?= url('publication_edit', ['id' => $publication->getId()]) ?>"><?= icon('edit', 14) ?> Modifier</a>
                    <?php endif; ?>
                    <form class="js-confirm" method="POST" action="<?= url('publication_delete') ?>"
                          data-confirm="Supprimer définitivement cette publication ?" data-confirm-label="Supprimer" data-danger="1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $publication->getId() ?>">
                        <button type="submit"><?= icon('trash', 14) ?> Supprimer</button>
                    </form>
                </div>
            </details>
        <?php endif; ?>
    </header>

    <div class="fb-post-text">
        <h3><a href="<?= url('publication_show', ['id' => $publication->getId()]) ?>"><?= e($publication->getTitle()) ?></a></h3>
        <p><?= nl2br(e($full ? $publication->getContent() : mb_strimwidth($publication->getContent(), 0, 600, '…'))) ?></p>
    </div>
    <?php if ($publication->getImage()): ?>
        <a class="fb-post-image" href="<?= url('publication_show', ['id' => $publication->getId()]) ?>">
            <img src="<?= e($publication->getImage()) ?>" alt="Image de la publication « <?= e($publication->getTitle()) ?> »" loading="lazy">
        </a>
    <?php endif; ?>

    <div class="fb-post-counts">
        <span class="js-like-count" data-count="<?= $publication->getLikeCount() ?>">
            <span class="fb-like-dot"><?= forum_icon('like', 11) ?></span> <b><?= $publication->getLikeCount() ?></b>
        </span>
        <a href="<?= url('publication_show', ['id' => $publication->getId()]) ?>#comments" class="js-comment-count"><b><?= $publication->getCommentCount() ?></b> commentaire(s)</a>
    </div>

    <div class="fb-post-actions">
        <?php if ($isMember && $publication->isPublished()): ?>
            <form class="js-like-form" method="POST" action="<?= url('publication_like') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $publication->getId() ?>">
                <button type="submit" class="fb-action <?= $publication->isLikedByMe() ? 'is-liked' : '' ?>" aria-pressed="<?= $publication->isLikedByMe() ? 'true' : 'false' ?>">
                    <?= forum_icon('like') ?> J’aime
                </button>
            </form>
        <?php elseif (!$me): ?>
            <a class="fb-action" href="<?= url('login') ?>"><?= forum_icon('like') ?> J’aime</a>
        <?php endif; ?>
        <?php if ($canComment): ?>
            <button type="button" class="fb-action js-focus-comment" data-target="comment-input-<?= $publication->getId() ?>"><?= forum_icon('comment') ?> Commenter</button>
        <?php else: ?>
            <a class="fb-action" href="<?= url('publication_show', ['id' => $publication->getId()]) ?>#comments"><?= forum_icon('comment') ?> Commentaires</a>
        <?php endif; ?>
        <?php if (!$full): ?>
            <a class="fb-action" href="<?= url('publication_show', ['id' => $publication->getId()]) ?>"><?= icon('eye', 16) ?> Voir</a>
        <?php endif; ?>
    </div>

    <section class="fb-comments" id="<?= $full ? 'comments' : 'comments-' . $publication->getId() ?>">
        <?php if (!$full && $hiddenComments > 0): ?>
            <a class="fb-more-comments" href="<?= url('publication_show', ['id' => $publication->getId()]) ?>#comments">Voir les <?= $publication->getCommentCount() ?> commentaires</a>
        <?php endif; ?>
        <div class="fb-comment-list js-comment-list">
            <?php foreach ($publication->getComments() as $comment): ?>
                <?php require __DIR__ . '/_comment.php'; ?>
            <?php endforeach; ?>
        </div>
        <?php if ($canComment): ?>
            <form class="fb-comment-form js-comment-form" method="POST" action="<?= url('comment_create') ?>" autocomplete="off">
                <?= csrf_field() ?>
                <input type="hidden" name="publication_id" value="<?= $publication->getId() ?>">
                <span class="avatar soft fb-avatar-sm"><?= e(initials((string) (current_user()['prenom'] ?? ''), (string) (current_user()['nom'] ?? ''))) ?></span>
                <div class="fb-comment-input">
                    <label class="sr-only" for="comment-input-<?= $publication->getId() ?>">Écrire un commentaire</label>
                    <input class="input" type="text" id="comment-input-<?= $publication->getId() ?>" name="content" placeholder="Écrivez un commentaire…">
                    <button type="submit" aria-label="Envoyer le commentaire"><?= forum_icon('send', 16) ?></button>
                    <small class="field-error js-comment-error"></small>
                </div>
            </form>
        <?php elseif ($isMember && $publication->getForumStatus() !== 'open'): ?>
            <p class="fb-muted-note"><?= icon('lock', 13) ?> Thème fermé : les commentaires sont désactivés.</p>
        <?php endif; ?>
    </section>
</article>
