<?php




$activeTab = 'forums';
?>
<link rel="stylesheet" href="<?= asset('css/forum.css') ?>">
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / Forum &amp; publications</div>
        <h1>Forum &amp; publications</h1>
        <p>Gérez les thèmes du forum et modérez les publications de la communauté.</p>
    </div>
    <div class="top-actions">
        <a class="btn" href="<?= url('forum') ?>"><?= icon('globe') ?> Voir le forum</a>
        <a class="btn btn-primary" href="<?= url('forum_create') ?>"><?= icon('plus') ?> Nouveau thème</a>
    </div>
</div>

<?php require __DIR__ . '/_tabs.php'; ?>

<div class="p">
    <form class="toolbar" id="form-forum-filters" method="GET" action="index.php" autocomplete="off">
        <input type="hidden" name="action" value="admin_forum">
        <div class="field grow">
            <label for="q">Recherche</label>
            <div class="search-input">
                <?= icon('search') ?>
                <input class="input" type="text" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Nom ou description du thème…">
            </div>
            <small class="field-error" data-for="q"></small>
        </div>
        <div class="field">
            <label for="f-status">Statut</label>
            <select class="select" id="f-status" name="status">
                <option value="">Tous</option>
                <?php foreach (ForumController::STATUSES as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn" type="submit"><?= icon('search') ?> Filtrer</button>
        <a class="btn btn-icon" href="<?= url('admin_forum') ?>" title="Réinitialiser" aria-label="Réinitialiser les filtres"><?= icon('reset') ?></a>
    </form>

    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Thème</th><th>Statut</th><th>Publications</th><th>Dernière activité</th><th>Créé par</th><th></th></tr></thead>
            <tbody>
            <?php if (!$forums): ?>
                <tr><td colspan="6" class="empty"><?= icon('search', 20) ?><br>Aucun thème ne correspond à ces filtres.</td></tr>
            <?php endif; ?>
            <?php foreach ($forums as $forum): ?>
                <tr>
                    <td>
                        <a class="forum-admin-title" href="<?= url('admin_forum_show', ['id' => $forum->getId()]) ?>"><?= e($forum->getName()) ?></a><br>
                        <small class="muted"><?= e(mb_strimwidth($forum->getDescription(), 0, 90, '…')) ?></small>
                    </td>
                    <td><span class="forum-status is-<?= e($forum->getStatus()) ?>"><?= e(ForumController::STATUSES[$forum->getStatus()] ?? '') ?></span></td>
                    <td>
                        <?= $forum->getPublicationCount() ?>
                        <?php if ($forum->getPendingCount()): ?><br><small class="forum-pending-hint"><?= $forum->getPendingCount() ?> en attente</small><?php endif; ?>
                    </td>
                    <td class="nowrap"><?= e(format_date($forum->getLastPublicationAt(), true)) ?></td>
                    <td><?= e($forum->getCreatorName() ?: '—') ?><br><small class="muted"><?= e(format_date($forum->getCreatedAt())) ?></small></td>
                    <td>
                        <div class="actions">
                            <a class="btn btn-icon" title="Voir le thème" aria-label="Voir <?= e($forum->getName()) ?>" href="<?= url('admin_forum_show', ['id' => $forum->getId()]) ?>"><?= icon('eye') ?></a>
                            <a class="btn btn-icon" title="Modifier le thème" aria-label="Modifier <?= e($forum->getName()) ?>" href="<?= url('forum_edit', ['id' => $forum->getId()]) ?>"><?= icon('edit') ?></a>
                            <form class="inline js-confirm" method="POST" action="<?= url('forum_toggle') ?>"
                                  data-confirm="<?= $forum->isOpen() ? 'Fermer' : 'Rouvrir' ?> le thème « <?= e($forum->getName()) ?> » ?"
                                  data-confirm-label="<?= $forum->isOpen() ? 'Fermer' : 'Rouvrir' ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $forum->getId() ?>">
                                <button class="btn btn-icon" type="submit" title="<?= $forum->isOpen() ? 'Fermer le thème' : 'Rouvrir le thème' ?>"
                                        aria-label="<?= $forum->isOpen() ? 'Fermer' : 'Rouvrir' ?> <?= e($forum->getName()) ?>"><?= icon($forum->isOpen() ? 'lock' : 'unlock') ?></button>
                            </form>
                            <form class="inline js-confirm" method="POST" action="<?= url('forum_delete') ?>"
                                  data-confirm="Supprimer le thème « <?= e($forum->getName()) ?> » ?" data-confirm-label="Supprimer" data-danger="1">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $forum->getId() ?>">
                                <button class="btn btn-icon btn-danger" type="submit" title="Supprimer le thème" aria-label="Supprimer <?= e($forum->getName()) ?>"><?= icon('trash') ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
