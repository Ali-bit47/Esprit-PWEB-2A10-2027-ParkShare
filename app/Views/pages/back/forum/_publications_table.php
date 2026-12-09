<?php





$statusLabels = PublicationController::STATUSES;
?>
<div class="table-wrap">
    <table class="data">
        <thead><tr><th>Publication</th><th>Auteur</th><th>Thème</th><th>Date</th><th>Statut</th><th></th></tr></thead>
        <tbody>
        <?php if (!$publications): ?>
            <tr><td colspan="6" class="empty"><?= icon('search', 20) ?><br>Aucune publication.</td></tr>
        <?php endif; ?>
        <?php foreach ($publications as $publication): ?>
            <tr>
                <td>
                    <?php if ($publication->getImage()): ?><img class="forum-thumb" src="<?= e($publication->getImage()) ?>" alt=""><?php endif; ?>
                    <a class="forum-admin-title" href="<?= url('publication_show', ['id' => $publication->getId()]) ?>"><?= e($publication->getTitle()) ?></a><br>
                    <small class="muted"><?= e(mb_strimwidth($publication->getContent(), 0, 100, '…')) ?></small>
                    <?php if ($publication->getModerationReason()): ?><br><small class="forum-reason"><?= icon('info', 13) ?> <?= e($publication->getModerationReason()) ?></small><?php endif; ?>
                </td>
                <td><?= e($publication->getAuthorName()) ?><br><small class="muted">@<?= e($publication->getAuthorUsername()) ?></small></td>
                <td><?= e($publication->getForumName()) ?></td>
                <td class="nowrap"><?= e(format_date($publication->getCreatedAt(), true)) ?></td>
                <td>
                    <span class="forum-status is-<?= e($publication->getStatus()) ?>"><?= e($statusLabels[$publication->getStatus()] ?? '') ?></span>
                    <?php if ($publication->getReportCount()): ?><br><small class="forum-pending-hint"><?= $publication->getReportCount() ?> signalement(s)</small><?php endif; ?>
                    <br><small class="muted"><?= $publication->getLikeCount() ?> J’aime · <?= $publication->getCommentCount() ?> comm.</small>
                </td>
                <td>
                    <div class="actions">
                        <a class="btn btn-icon" title="Modifier" aria-label="Modifier « <?= e($publication->getTitle()) ?> »" href="<?= url('admin_publication_edit', ['id' => $publication->getId()]) ?>"><?= icon('edit') ?></a>
                        <?php if (!$publication->isPublished() || $publication->getReportCount()): ?>
                            <form class="inline" method="POST" action="<?= url('publication_moderate') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $publication->getId() ?>">
                                <input type="hidden" name="decision" value="approve">
                                <input type="hidden" name="back" value="<?= e($back) ?>">
                                <button class="btn btn-icon" type="submit" title="Approuver et publier" aria-label="Approuver « <?= e($publication->getTitle()) ?> »"><?= icon('check') ?></button>
                            </form>
                        <?php endif; ?>
                        <?php if ($publication->getStatus() !== 'hidden'): ?>
                            <form class="inline" method="POST" action="<?= url('publication_moderate') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $publication->getId() ?>">
                                <input type="hidden" name="decision" value="hide">
                                <input type="hidden" name="back" value="<?= e($back) ?>">
                                <button class="btn btn-icon" type="submit" title="Masquer" aria-label="Masquer « <?= e($publication->getTitle()) ?> »"><?= icon('eye-off') ?></button>
                            </form>
                        <?php endif; ?>
                        <form class="inline js-confirm" method="POST" action="<?= url('admin_publication_delete') ?>"
                              data-confirm="Supprimer définitivement « <?= e($publication->getTitle()) ?> » ?" data-confirm-label="Supprimer" data-danger="1">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= $publication->getId() ?>">
                            <input type="hidden" name="back" value="<?= e($back) ?>">
                            <button class="btn btn-icon btn-danger" type="submit" title="Supprimer" aria-label="Supprimer « <?= e($publication->getTitle()) ?> »"><?= icon('trash') ?></button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
