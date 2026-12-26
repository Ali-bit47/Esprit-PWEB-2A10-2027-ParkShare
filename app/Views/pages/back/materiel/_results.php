<?php
/**
 * pages/back/materiel/_results.php — tableau du matériel + pagination.
 * Inclus par index.php au premier affichage, et renvoyé seul par la recherche dynamique.
 * Attend : $items (MaterielModel[]), $filters, $total, $page, $pages
 */
$query = array_filter($filters, fn($v) => $v !== '' && $v !== 'recent');
?>
<div class="table-wrap">
    <table class="data">
        <thead>
            <tr><th>Matériel</th><th>Catégorie</th><th>Quantité</th><th>État</th><th>Emplacement</th><th></th></tr>
        </thead>
        <tbody>
        <?php if (!$items): ?>
            <tr><td colspan="6" class="empty"><?= icon('search', 20) ?><br>Aucun matériel ne correspond à votre recherche.</td></tr>
        <?php endif; ?>
        <?php foreach ($items as $m): /** @var MaterielModel $m */ ?>
            <tr>
                <td>
                    <div class="cell-thumb">
                        <?php if ($m->getImageUrl()): ?>
                            <img class="thumb" src="<?= e($m->getImageUrl()) ?>" alt="">
                        <?php else: ?>
                            <span class="thumb thumb-empty"><?= icon('box', 18) ?></span>
                        <?php endif; ?>
                        <div>
                            <a href="<?= url('materiel_show', ['id' => $m->getId()]) ?>"><b><?= e($m->getNom()) ?></b></a>
                            <br><small class="muted"><?= e($m->getReference()) ?></small>
                        </div>
                    </div>
                </td>
                <td><?= e($m->getCategorieNom()) ?></td>
                <td><b><?= $m->getQuantite() ?></b></td>
                <td><span class="badge <?= e($m->getEtatBadge()) ?>"><?= e($m->getEtatLabel()) ?></span></td>
                <td><?= e($m->getEmplacement() ?: '—') ?></td>
                <td>
                    <div class="actions">
                        <a class="btn btn-icon" href="<?= url('materiel_show', ['id' => $m->getId()]) ?>" title="Voir la fiche" aria-label="Voir la fiche de <?= e($m->getNom()) ?>"><?= icon('eye') ?></a>
                        <a class="btn btn-icon" href="<?= url('materiel_edit', ['id' => $m->getId()]) ?>" title="Modifier" aria-label="Modifier <?= e($m->getNom()) ?>"><?= icon('edit') ?></a>
                        <form class="inline js-confirm" method="POST" action="<?= url('materiel_delete') ?>"
                              data-confirm="Supprimer définitivement « <?= e($m->getNom()) ?> » ?" data-confirm-label="Supprimer" data-danger="1">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= $m->getId() ?>">
                            <button type="submit" class="btn btn-icon btn-danger" title="Supprimer" aria-label="Supprimer <?= e($m->getNom()) ?>"><?= icon('trash') ?></button>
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
            <?php if ($page > 1): ?><a class="js-live-link" href="<?= url('admin_materiel', array_merge($query, ['page' => $page - 1])) ?>" aria-label="Page précédente"><?= icon('arrow-left', 14) ?></a><?php endif; ?>
            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <?php if ($i === $page): ?><span class="cur"><?= $i ?></span>
                <?php else: ?><a class="js-live-link" href="<?= url('admin_materiel', array_merge($query, ['page' => $i])) ?>"><?= $i ?></a><?php endif; ?>
            <?php endfor; ?>
            <?php if ($page < $pages): ?><a class="js-live-link" href="<?= url('admin_materiel', array_merge($query, ['page' => $page + 1])) ?>" aria-label="Page suivante"><?= icon('arrow-right', 14) ?></a><?php endif; ?>
        </nav>
    <?php endif; ?>
</div>
