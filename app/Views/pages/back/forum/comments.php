<?php

$activeTab = 'comments';
?>
<link rel="stylesheet" href="<?= asset('css/forum.css') ?>">
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_forum') ?>">Forum &amp; publications</a> / Commentaires</div>
        <h1>Commentaires du forum</h1>
        <p>Les commentaires les plus récents apparaissent en premier.</p>
    </div>
</div>

<?php require __DIR__ . '/_tabs.php'; ?>

<div class="p">
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Commentaire</th><th>Auteur</th><th>Publication</th><th>Date</th><th></th></tr></thead>
            <tbody>
            <?php if (!$comments): ?>
                <tr><td colspan="5" class="empty"><?= icon('message', 20) ?><br>Aucun commentaire.</td></tr>
            <?php endif; ?>
            <?php foreach ($comments as $comment): ?>
                <tr>
                    <td><?= e(mb_strimwidth($comment->getContent(), 0, 140, '…')) ?></td>
                    <td><?= e($comment->getAuthorName()) ?><br><small class="muted">@<?= e($comment->getAuthorUsername()) ?></small></td>
                    <td><a class="forum-admin-title" href="<?= url('publication_show', ['id' => $comment->getPublicationId()]) ?>#comment-<?= $comment->getId() ?>"><?= e($comment->getPublicationTitle()) ?></a></td>
                    <td class="nowrap"><?= e(format_date($comment->getCreatedAt(), true)) ?></td>
                    <td>
                        <form class="inline js-confirm" method="POST" action="<?= url('admin_comment_delete') ?>"
                              data-confirm="Supprimer ce commentaire ?" data-confirm-label="Supprimer" data-danger="1">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= $comment->getId() ?>">
                            <button class="btn btn-icon btn-danger" type="submit" title="Supprimer" aria-label="Supprimer le commentaire"><?= icon('trash') ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="pagination">
        <span><?= $total ?> commentaire(s) · page <?= $page ?> / <?= $pages ?></span>
        <?php if ($pages > 1): ?>
            <nav aria-label="Pagination">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <?php if ($i === $page): ?><span class="cur"><?= $i ?></span>
                    <?php else: ?><a href="<?= url('admin_comments', ['page' => $i]) ?>"><?= $i ?></a><?php endif; ?>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </div>
</div>
