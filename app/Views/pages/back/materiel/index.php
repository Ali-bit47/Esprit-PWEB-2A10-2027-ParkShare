<?php
$query = array_filter($filters, fn($value) => $value !== '' && $value !== 0);
$stateLabels = ['en_service' => 'En service', 'en_panne' => 'En panne', 'hors_service' => 'Hors service'];
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / Matériel</div>
        <h1>Gestion du matériel</h1>
        <p><?= $stats['total'] ?> équipement(s) · <?= $stats['en_panne'] ?> en panne</p>
    </div>
    <div class="top-actions">
        <a class="btn" href="<?= url('categories_materiel') ?>"><?= icon('box') ?> Catégories</a>
        <a class="btn btn-primary" href="<?= url('materiel_create') ?>"><?= icon('plus') ?> Ajouter du matériel</a>
    </div>
</div>

<div class="chips-stats">
    <span class="active">Tous <b><?= $stats['total'] ?></b></span>
    <span>En service <b><?= $stats['en_service'] ?></b></span>
    <span>En panne <b><?= $stats['en_panne'] ?></b></span>
    <span>Hors service <b><?= $stats['hors_service'] ?></b></span>
</div>

<div class="p">
    <form class="toolbar" method="GET" action="index.php" autocomplete="off">
        <input type="hidden" name="action" value="materiel">
        <div class="field grow">
            <label for="q">Recherche</label>
            <input class="input" type="text" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Référence, nom, catégorie, emplacement">
        </div>
        <div class="field">
            <label for="f-categorie">Catégorie</label>
            <select class="select" id="f-categorie" name="categorie_id">
                <option value="">Toutes</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= $filters['categorie_id'] === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="f-etat">État</label>
            <select class="select" id="f-etat" name="etat">
                <option value="">Tous</option>
                <?php foreach ($stateLabels as $state => $label): ?>
                    <option value="<?= e($state) ?>" <?= $filters['etat'] === $state ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn"><?= icon('search') ?> Filtrer</button>
        <?php if ($query): ?><a class="btn btn-icon" href="<?= url('materiel') ?>" title="Réinitialiser" aria-label="Réinitialiser les filtres"><?= icon('reset') ?></a><?php endif; ?>
    </form>

    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Équipement</th><th>Catégorie</th><th>Quantité</th><th>État</th><th>Emplacement</th><th></th></tr></thead>
            <tbody>
            <?php if (!$materials): ?>
                <tr><td colspan="6" class="empty"><?= icon('box', 20) ?><br>Aucun matériel ne correspond aux filtres.</td></tr>
            <?php endif; ?>
            <?php foreach ($materials as $material): ?>
                <tr>
                    <td><a href="<?= url('materiel_show', ['id' => $material->getId()]) ?>"><b><?= e($material->getNom()) ?></b></a><br><small class="muted"><?= e($material->getReference()) ?></small></td>
                    <td><?= e($material->getCategorieNom()) ?></td>
                    <td><?= $material->getQuantite() ?></td>
                    <td><span class="badge badge-<?= e($material->getEtat()) ?>"><?= e($stateLabels[$material->getEtat()] ?? $material->getEtat()) ?></span></td>
                    <td><?= e($material->getEmplacement() ?: '—') ?></td>
                    <td>
                        <div class="actions">
                            <a class="btn btn-icon" href="<?= url('materiel_show', ['id' => $material->getId()]) ?>" title="Voir la fiche" aria-label="Voir <?= e($material->getNom()) ?>"><?= icon('eye') ?></a>
                            <a class="btn btn-icon" href="<?= url('materiel_edit', ['id' => $material->getId()]) ?>" title="Modifier" aria-label="Modifier <?= e($material->getNom()) ?>"><?= icon('edit') ?></a>
                            <form class="inline js-confirm" method="POST" action="<?= url('materiel_delete') ?>" data-confirm="Supprimer <?= e($material->getNom()) ?> ?" data-confirm-label="Supprimer" data-danger="1">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $material->getId() ?>">
                                <button type="submit" class="btn btn-icon btn-danger" title="Supprimer" aria-label="Supprimer <?= e($material->getNom()) ?>"><?= icon('trash') ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>