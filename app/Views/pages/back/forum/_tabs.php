
<nav class="forum-tabs" aria-label="Sections du forum">
    <a class="<?= $activeTab === 'forums' ? 'active' : '' ?>" href="<?= url('admin_forum') ?>"><?= icon('message', 15) ?> Thèmes <b><?= $stats['forums'] ?></b></a>
    <a class="<?= $activeTab === 'publications' ? 'active' : '' ?>" href="<?= url('admin_publications') ?>"><?= icon('edit', 15) ?> Publications <b><?= $stats['total'] ?></b></a>
</nav>
<div class="forum-kpis">
    <a class="t" href="<?= url('admin_publications', ['status' => 'published']) ?>"><small>Publiées</small><b><?= $stats['published'] ?></b></a>
    <a class="t <?= $stats['pending'] ? 'is-alert' : '' ?>" href="<?= url('admin_publications', ['status' => 'pending']) ?>"><small>En attente de modération</small><b><?= $stats['pending'] ?></b></a>
    <a class="t" href="<?= url('admin_publications', ['status' => 'hidden']) ?>"><small>Masquées</small><b><?= $stats['hidden'] ?></b></a>
    <a class="t" href="<?= url('admin_publications', ['status' => 'reported']) ?>"><small>Signalées</small><b><?= $stats['reported'] ?></b></a>
</div>
