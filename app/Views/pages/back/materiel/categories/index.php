<link rel="stylesheet" href="<?= asset('css/materiel.css') ?>">
<?php
/**
 * pages/back/materiel/categories/index.php — liste des catégories avec RECHERCHE DYNAMIQUE.
 * Attend : $categories, $filters, $total, $page, $pages, $totalMateriel
 */
$tab = 'categories';
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_materiel') ?>">Matériel</a> / Catégories</div>
        <h1>Catégories de matériel</h1>
        <p><?= (int) $total ?> catégorie(s) · <?= (int) $totalMateriel ?> matériel(s) classé(s)</p>
    </div>
    <div class="top-actions">
        <a class="btn btn-primary" href="<?= url('categorie_create') ?>"><?= icon('plus') ?> Ajouter une catégorie</a>
    </div>
</div>

<?php require __DIR__ . '/../_tabs.php'; ?>

<div class="p">
    <form class="toolbar" id="form-categories-filters" method="GET" action="index.php" autocomplete="off" data-results="categories-results">
        <input type="hidden" name="action" value="admin_categories">
        <div class="field grow">
            <label for="q">Recherche</label>
            <div class="search-input">
                <?= icon('search') ?>
                <input class="input" type="text" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Nom ou description…">
            </div>
            <small class="field-error" data-for="q"></small>
        </div>
        <div class="field">
            <label for="f-sort">Trier par</label>
            <select class="select" id="f-sort" name="sort">
                <?php foreach (['nom' => 'Nom (A→Z)', 'recent' => 'Plus récentes', 'nb' => 'Nombre de matériels'] as $k => $label): ?>
                    <option value="<?= $k ?>" <?= $filters['sort'] === $k ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="reset" class="btn btn-icon js-reset" title="Réinitialiser" aria-label="Réinitialiser les filtres"><?= icon('reset') ?></button>
    </form>

    <div id="categories-results" aria-live="polite">
        <?php require __DIR__ . '/_results.php'; ?>
    </div>
</div>
