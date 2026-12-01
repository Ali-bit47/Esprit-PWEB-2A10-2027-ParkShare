<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('materiel') ?>">Matériel</a> / <a href="<?= url('categories_materiel') ?>">Catégories</a> / Fiche</div>
        <h1><?= e($category->getNom()) ?></h1>
        <p><?= e($category->getDescription() ?: 'Aucune description.') ?></p>
    </div>
    <div class="top-actions">
        <a class="btn" href="<?= url('categorie_materiel_edit', ['id' => $category->getId()]) ?>"><?= icon('edit') ?> Modifier</a>
        <a class="btn" href="<?= url('categories_materiel') ?>"><?= icon('arrow-left') ?> Retour aux catégories</a>
        <a class="btn btn-primary" href="<?= url('materiel_create') ?>"><?= icon('plus') ?> Ajouter du matériel</a>
    </div>
</div>

<div class="p">
    <h2>Matériel associé <span class="muted"><?= count($materials) ?></span></h2>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Équipement</th><th>Référence</th><th>Quantité</th><th>État</th></tr></thead>
            <tbody>
            <?php if (!$materials): ?>
                <tr><td colspan="4" class="empty">Aucun équipement dans cette catégorie.</td></tr>
            <?php endif; ?>
            <?php foreach ($materials as $material): ?>
                <tr>
                    <td><a href="<?= url('materiel_show', ['id' => $material->getId()]) ?>"><?= e($material->getNom()) ?></a></td>
                    <td><?= e($material->getReference()) ?></td>
                    <td><?= $material->getQuantite() ?></td>
                    <td><?= e(['en_service' => 'En service', 'en_panne' => 'En panne', 'hors_service' => 'Hors service'][$material->getEtat()] ?? $material->getEtat()) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>