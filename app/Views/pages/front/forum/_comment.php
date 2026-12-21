<?php
$me = (int) ($_SESSION['user_id'] ?? 0);
$canDeleteComment = $me > 0 && ($comment->getUserId() === $me || can('forum.moderate'));
?>
<div class="fb-comment" id="comment-<?= $comment->getId() ?>">
    <span class="avatar soft fb-avatar-sm"><?= e(initials($comment->getAuthorName(), '')) ?></span>
    <div class="fb-comment-body">
        <div class="fb-comment-bubble">
            <strong><?= e($comment->getAuthorName()) ?></strong>
            <p><?= nl2br(e($comment->getContent())) ?></p>
        </div>
        <div class="fb-comment-meta">
            <time datetime="<?= e($comment->getCreatedAt()) ?>"><?= e(format_date($comment->getCreatedAt(), true)) ?></time>
            <?php if ($canDeleteComment): ?>
                <form class="inline js-confirm" method="POST" action="<?= url('comment_delete') ?>" data-confirm="Supprimer ce commentaire ?" data-confirm-label="Supprimer" data-danger="1">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $comment->getId() ?>">
                    <button type="submit" class="fb-link-btn">Supprimer</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
