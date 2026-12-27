<?php
/** pages/back/pieces/index.php — catalogue des pièces. Attend : $pieces, $total, $page, $pages, $filters, $stats */
$query = array_filter($filters, fn($v) => $v !== '');
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / Pièces & stock</div>
        <h1>Pièces de rechange et stock</h1>
        <p><?= $stats['total'] ?> référence(s) · valeur du stock : <?= e(PieceModel::money($stats['valeur'])) ?></p>
    </div>
    <div class="top-actions">
        <a class="btn btn-primary" href="<?= url('piece_create') ?>"><?= icon('plus') ?> Ajouter une pièce</a>
    </div>
</div>

<div class="chips-stats">
    <a class="chip <?= $filters['niveau'] === '' ? 'active' : '' ?>" href="<?= url('admin_pieces') ?>">Toutes <b><?= $stats['total'] ?></b></a>
    <a class="chip <?= $filters['niveau'] === 'alerte' ? 'active' : '' ?>" href="<?= url('admin_pieces', ['niveau' => 'alerte']) ?>">Stock bas ou rupture <b><?= $stats['alerte'] + $stats['rupture'] ?></b></a>
    <a class="chip <?= $filters['niveau'] === 'rupture' ? 'active' : '' ?>" href="<?= url('admin_pieces', ['niveau' => 'rupture']) ?>">Rupture <b><?= $stats['rupture'] ?></b></a>
</div>

<div class="p">
    <form class="toolbar" method="GET" action="index.php" autocomplete="off">
        <input type="hidden" name="action" value="admin_pieces">
        <?php if ($filters['niveau'] !== ''): ?><input type="hidden" name="niveau" value="<?= e($filters['niveau']) ?>"><?php endif; ?>
        <div class="field grow">
            <label for="q">Recherche</label>
            <input class="input" type="text" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Référence, nom ou emplacement">
        </div>
        <button type="submit" class="btn"><?= icon('search') ?> Filtrer</button>
        <?php if ($query): ?><a class="btn btn-icon" href="<?= url('admin_pieces') ?>" title="Réinitialiser" aria-label="Réinitialiser les filtres"><?= icon('reset') ?></a><?php endif; ?>
    </form>

    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Pièce</th><th>Emplacement</th><th>Stock</th><th>Seuil</th><th>Prix unitaire</th><th>Niveau</th><th></th></tr></thead>
            <tbody>
            <?php if (!$pieces): ?>
                <tr><td colspan="7" class="empty"><?= icon('box', 20) ?><br>Aucune pièce ne correspond.</td></tr>
            <?php endif; ?>
            <?php foreach ($pieces as $p): ?>
                <tr>
                    <td><a href="<?= url('piece_show', ['id' => $p->getId()]) ?>"><b><?= e($p->getNom()) ?></b></a><br><small class="muted"><?= e($p->getReference()) ?></small></td>
                    <td><?= e($p->getEmplacement() ?: '—') ?></td>
                    <td><b><?= $p->getQuantite() ?></b></td>
                    <td><?= $p->getSeuilAlerte() ?></td>
                    <td><?= e(PieceModel::money($p->getPrixUnitaire())) ?></td>
                    <td><span class="badge badge-stock-<?= e($p->getLevel()) ?>"><?= e($p->levelLabel()) ?></span></td>
                    <td>
                        <div class="actions">
                            <a class="btn btn-icon" href="<?= url('piece_show', ['id' => $p->getId()]) ?>" title="Voir et mouvementer" aria-label="Voir <?= e($p->getNom()) ?>"><?= icon('eye') ?></a>
                            <a class="btn btn-icon" href="<?= url('piece_edit', ['id' => $p->getId()]) ?>" title="Modifier" aria-label="Modifier <?= e($p->getNom()) ?>"><?= icon('edit') ?></a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="pagination">
        <span><?= $total ?> résultat(s) · page <?= $page ?> / <?= $pages ?></span>
        <?php if ($pages > 1): ?>
            <nav aria-label="Pagination">
                <?php if ($page > 1): ?><a href="<?= url('admin_pieces', array_merge($query, ['page' => $page - 1])) ?>" aria-label="Page précédente"><?= icon('arrow-left', 14) ?></a><?php endif; ?>
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <?php if ($i === $page): ?><span class="cur"><?= $i ?></span>
                    <?php else: ?><a href="<?= url('admin_pieces', array_merge($query, ['page' => $i])) ?>"><?= $i ?></a><?php endif; ?>
                <?php endfor; ?>
                <?php if ($page < $pages): ?><a href="<?= url('admin_pieces', array_merge($query, ['page' => $page + 1])) ?>" aria-label="Page suivante"><?= icon('arrow-right', 14) ?></a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
</div>
