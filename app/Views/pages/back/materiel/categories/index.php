<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('materiel') ?>">Matériel</a> / Catégories</div>
        <h1>Catégories de matériel</h1>
        <p><?= count($categories) ?> catégorie(s)</p>
    </div>
    <div class="top-actions">
        <a class="btn" href="<?= url('materiel') ?>"><?= icon('box') ?> Matériel</a>
        <a class="btn btn-primary" href="<?= url('categorie_materiel_create') ?>"><?= icon('plus') ?> Ajouter une catégorie</a>
    </div>
</div>

<div class="p">
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Catégorie</th><th>Description</th><th>Équipements</th><th></th></tr></thead>
            <tbody>
            <?php if (!$categories): ?>
                <tr><td colspan="4" class="empty"><?= icon('box', 20) ?><br>Aucune catégorie n’a encore été créée.</td></tr>
            <?php endif; ?>
            <?php foreach ($categories as $category): ?>
                <tr>
                    <td><a href="<?= url('categorie_materiel_show', ['id' => $category->getId()]) ?>"><b><?= e($category->getNom()) ?></b></a></td>
                    <td><?= e($category->getDescription() ?: '—') ?></td>
                    <td><?= $category->getMaterielCount() ?></td>
                    <td>
                        <div class="actions">
                            <a class="btn btn-icon" href="<?= url('categorie_materiel_show', ['id' => $category->getId()]) ?>" title="Voir la fiche" aria-label="Voir <?= e($category->getNom()) ?>"><?= icon('eye') ?></a>
                            <a class="btn btn-icon" href="<?= url('categorie_materiel_edit', ['id' => $category->getId()]) ?>" title="Modifier" aria-label="Modifier <?= e($category->getNom()) ?>"><?= icon('edit') ?></a>
                            <?php if ($category->getMaterielCount() === 0): ?>
                                <form class="inline js-confirm" method="POST" action="<?= url('categorie_materiel_delete') ?>" data-confirm="Supprimer la catégorie <?= e($category->getNom()) ?> ?" data-confirm-label="Supprimer" data-danger="1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $category->getId() ?>">
                                    <button type="submit" class="btn btn-icon btn-danger" title="Supprimer" aria-label="Supprimer <?= e($category->getNom()) ?>"><?= icon('trash') ?></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>