<?php /* Forum moderation: expects $forums and $publications. */ ?>
<link rel="stylesheet" href="<?= asset('css/forum.css') ?>">
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / Forum &amp; publications</div>
        <h1>Modération du forum</h1>
        <p>Gérez les thèmes et contrôlez les publications de la communauté.</p>
    </div>
    <div class="top-actions">
        <a class="btn" href="<?= url('forum') ?>"><?= icon('globe') ?> Voir le forum</a>
        <a class="btn btn-primary" href="<?= url('forum_create') ?>"><?= icon('plus') ?> Nouveau thème</a>
    </div>
</div>

<section class="p forum-admin-section">
    <h2>Thèmes du forum <span class="forum-admin-count"><?= count($forums) ?></span></h2>
    <?php if (!$forums): ?>
        <p class="muted">Aucun thème de forum créé.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Thème</th><th>Publications</th><th>Créé le</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($forums as $forum): ?>
                    <tr>
                        <td><strong><?= e($forum->getName()) ?></strong><br><small class="muted"><?= e($forum->getDescription()) ?></small></td>
                        <td><?= $forum->getPublicationCount() ?></td>
                        <td><?= e(format_date($forum->getCreatedAt())) ?></td>
                        <td><div class="actions">
                            <a class="btn btn-icon" title="Voir le thème" href="<?= url('forum_show', ['id' => $forum->getId()]) ?>"><?= icon('eye') ?></a>
                            <a class="btn btn-icon" title="Modifier le thème" href="<?= url('forum_edit', ['id' => $forum->getId()]) ?>"><?= icon('edit') ?></a>
                            <?php if ($forum->getPublicationCount() === 0): ?>
                                <form class="inline" method="POST" action="<?= url('forum_delete') ?>"
                                      data-confirm="Supprimer le thème « <?= e($forum->getName()) ?> » ?" data-confirm-label="Supprimer" data-danger="1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $forum->getId() ?>">
                                    <button class="btn btn-icon btn-danger" type="submit" title="Supprimer le thème"><?= icon('trash') ?></button>
                                </form>
                            <?php endif; ?>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="p forum-admin-section">
    <h2>Publications récentes <span class="forum-admin-count"><?= count($publications) ?></span></h2>
    <?php if (!$publications): ?>
        <p class="muted">Aucune publication à modérer.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Publication</th><th>Auteur</th><th>Thème</th><th>Date</th><th>État</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($publications as $publication): ?>
                    <tr>
                        <td><a class="forum-admin-title" href="<?= url('publication_show', ['id' => $publication->getId()]) ?>"><?= e($publication->getTitle()) ?></a><br><small class="muted"><?= e(mb_strimwidth($publication->getContent(), 0, 110, '…')) ?></small></td>
                        <td><?= e($publication->getAuthorName()) ?><br><small class="muted">@<?= e($publication->getAuthorUsername()) ?></small></td>
                        <td><?= e($publication->getForumName()) ?></td>
                        <td><?= e(format_date($publication->getCreatedAt(), true)) ?></td>
                        <td><span class="forum-status <?= $publication->getStatus() === 'published' ? 'is-published' : 'is-hidden' ?>"><?= $publication->getStatus() === 'published' ? 'Visible' : 'Masquée' ?></span></td>
                        <td>
                            <div class="actions">
                                <form class="inline" method="POST" action="<?= url('publication_moderate') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $publication->getId() ?>">
                                    <input type="hidden" name="status" value="<?= $publication->getStatus() === 'published' ? 'hidden' : 'published' ?>">
                                    <button class="btn btn-sm" type="submit"><?= $publication->getStatus() === 'published' ? 'Masquer' : 'Rendre visible' ?></button>
                                </form>
                                <form class="inline" method="POST" action="<?= url('publication_delete') ?>"
                                      data-confirm="Supprimer définitivement cette publication ?" data-confirm-label="Supprimer" data-danger="1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $publication->getId() ?>">
                                    <button class="btn btn-icon btn-danger" type="submit" title="Supprimer la publication"><?= icon('trash') ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
