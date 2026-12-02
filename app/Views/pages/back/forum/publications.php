<?php




$activeTab = 'publications';
$query = array_filter($filters, fn($v) => $v !== '' && $v !== '0');
$back = url('admin_publications', array_merge($query, $page > 1 ? ['page' => $page] : []));
$statusFilters = PublicationController::STATUSES + ['reported' => 'Signalées'];
?>
<link rel="stylesheet" href="<?= asset('css/forum.css') ?>">
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_forum') ?>">Forum &amp; publications</a> / Publications</div>
        <h1>Publications du forum</h1>
        <p>Les publications en attente de modération apparaissent en premier.</p>
    </div>
    <div class="top-actions">
        <a class="btn btn-primary" href="<?= url('admin_publication_create') ?>"><?= icon('plus') ?> Ajouter une publication</a>
    </div>
</div>

<?php require __DIR__ . '/_tabs.php'; ?>

<div class="p">
    <form class="toolbar" id="form-publication-filters" method="GET" action="index.php" autocomplete="off">
        <input type="hidden" name="action" value="admin_publications">
        <div class="field grow">
            <label for="q">Recherche</label>
            <div class="search-input">
                <?= icon('search') ?>
                <input class="input" type="text" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Titre, contenu, auteur…">
            </div>
            <small class="field-error" data-for="q"></small>
        </div>
        <div class="field">
            <label for="f-forum">Thème</label>
            <select class="select" id="f-forum" name="forum_id">
                <option value="0">Tous</option>
                <?php foreach ($forums as $forum): ?>
                    <option value="<?= $forum->getId() ?>" <?= $filters['forum_id'] === (string) $forum->getId() ? 'selected' : '' ?>><?= e($forum->getName()) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="f-status">Statut</label>
            <select class="select" id="f-status" name="status">
                <option value="">Tous</option>
                <?php foreach ($statusFilters as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn" type="submit"><?= icon('search') ?> Filtrer</button>
        <a class="btn btn-icon" href="<?= url('admin_publications') ?>" title="Réinitialiser" aria-label="Réinitialiser les filtres"><?= icon('reset') ?></a>
    </form>

    <?php require __DIR__ . '/_publications_table.php'; ?>

    <div class="pagination">
        <span><?= $total ?> résultat(s) · page <?= $page ?> / <?= $pages ?></span>
        <?php if ($pages > 1): ?>
            <nav aria-label="Pagination">
                <?php if ($page > 1): ?><a href="<?= url('admin_publications', array_merge($query, ['page' => $page - 1])) ?>" aria-label="Page précédente"><?= icon('arrow-left', 14) ?></a><?php endif; ?>
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <?php if ($i === $page): ?><span class="cur"><?= $i ?></span>
                    <?php else: ?><a href="<?= url('admin_publications', array_merge($query, ['page' => $i])) ?>"><?= $i ?></a><?php endif; ?>
                <?php endfor; ?>
                <?php if ($page < $pages): ?><a href="<?= url('admin_publications', array_merge($query, ['page' => $page + 1])) ?>" aria-label="Page suivante"><?= icon('arrow-right', 14) ?></a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
</div>
