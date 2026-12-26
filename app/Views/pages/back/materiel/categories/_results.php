<?php
/**
 * pages/back/materiel/categories/_results.php — tableau des catégories + pagination.
 * Attend : $categories (CategorieMaterielModel[]), $filters, $total, $page, $pages
 */
$query = array_filter($filters, fn($v) => $v !== '' && $v !== 'nom');
?>
<div class="table-wrap">
    <table class="data">
        <thead>
            <tr><th>Catégorie</th><th>Description</th><th>Matériel</th><th>Créée le</th><th></th></tr>
        </thead>
        <tbody>
        <?php if (!$categories): ?>
            <tr><td colspan="5" class="empty"><?= icon('search', 20) ?><br>Aucune catégorie ne correspond à votre recherche.</td></tr>
        <?php endif; ?>
        <?php foreach ($categories as $c): /** @var CategorieMaterielModel $c */ ?>
            <tr>
                <td><b><?= e($c->getNom()) ?></b></td>
                <td><?= e($c->getDescription() ?: '—') ?></td>
                <td>
                    <?php if ($c->getNbMateriel() > 0): ?>
                        <a class="btn-link" href="<?= url('admin_materiel', ['categorie' => $c->getId()]) ?>"><?= $c->getNbMateriel() ?> matériel(s)</a>
                    <?php else: ?>
                        <span class="muted">Aucun</span>
                    <?php endif; ?>
                </td>
                <td class="nowrap"><?= e(format_date($c->getCreatedAt())) ?></td>
                <td>
                    <div class="actions">
                        <a class="btn btn-icon" href="<?= url('materiel_create', ['categorie_id' => $c->getId()]) ?>" title="Ajouter du matériel" aria-label="Ajouter du matériel dans <?= e($c->getNom()) ?>"><?= icon('plus') ?></a>
                        <a class="btn btn-icon" href="<?= url('categorie_edit', ['id' => $c->getId()]) ?>" title="Modifier" aria-label="Modifier <?= e($c->getNom()) ?>"><?= icon('edit') ?></a>
                        <form class="inline js-confirm" method="POST" action="<?= url('categorie_delete') ?>"
                              data-confirm="Supprimer la catégorie « <?= e($c->getNom()) ?> » ?" data-confirm-label="Supprimer" data-danger="1">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= $c->getId() ?>">
                            <button type="submit" class="btn btn-icon btn-danger" title="Supprimer" aria-label="Supprimer <?= e($c->getNom()) ?>"><?= icon('trash') ?></button>
                        </form>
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
            <?php if ($page > 1): ?><a class="js-live-link" href="<?= url('admin_categories', array_merge($query, ['page' => $page - 1])) ?>" aria-label="Page précédente"><?= icon('arrow-left', 14) ?></a><?php endif; ?>
            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <?php if ($i === $page): ?><span class="cur"><?= $i ?></span>
                <?php else: ?><a class="js-live-link" href="<?= url('admin_categories', array_merge($query, ['page' => $i])) ?>"><?= $i ?></a><?php endif; ?>
            <?php endfor; ?>
            <?php if ($page < $pages): ?><a class="js-live-link" href="<?= url('admin_categories', array_merge($query, ['page' => $page + 1])) ?>" aria-label="Page suivante"><?= icon('arrow-right', 14) ?></a><?php endif; ?>
        </nav>
    <?php endif; ?>
</div>
