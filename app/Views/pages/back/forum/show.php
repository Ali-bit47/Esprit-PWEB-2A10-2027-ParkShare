<?php




$back = url('admin_forum_show', ['id' => $forum->getId()]);
?>
<link rel="stylesheet" href="<?= asset('css/forum.css') ?>">
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_forum') ?>">Forum &amp; publications</a> / <?= e($forum->getName()) ?></div>
        <h1><?= e($forum->getName()) ?> <span class="forum-status is-<?= e($forum->getStatus()) ?>"><?= e(ForumController::STATUSES[$forum->getStatus()] ?? '') ?></span></h1>
        <p><?= e($forum->getDescription()) ?></p>
    </div>
    <div class="top-actions">
        <a class="btn" href="<?= url('forum_show', ['id' => $forum->getId()]) ?>"><?= icon('globe') ?> Voir sur le site</a>
        <a class="btn" href="<?= url('forum_edit', ['id' => $forum->getId()]) ?>"><?= icon('edit') ?> Modifier</a>
        <a class="btn btn-primary" href="<?= url('admin_publication_create', ['forum_id' => $forum->getId()]) ?>"><?= icon('plus') ?> Ajouter une publication</a>
    </div>
</div>

<div class="forum-kpis">
    <div class="t"><small>Publications</small><b><?= $forum->getPublicationCount() ?></b></div>
    <div class="t"><small>En attente</small><b><?= $forum->getPendingCount() ?></b></div>
    <div class="t"><small>Créé par</small><b class="forum-kpi-text"><?= e($forum->getCreatorName() ?: '—') ?></b></div>
    <div class="t"><small>Créé le</small><b class="forum-kpi-text"><?= e(format_date($forum->getCreatedAt())) ?></b></div>
</div>

<div class="p">
    <h2 class="forum-admin-h2">Publications du thème</h2>
    <?php require __DIR__ . '/_publications_table.php'; ?>
</div>
