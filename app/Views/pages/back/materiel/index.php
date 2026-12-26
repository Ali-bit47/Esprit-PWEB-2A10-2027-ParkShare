<link rel="stylesheet" href="<?= asset('css/materiel.css') ?>">
<?php
/**
 * pages/back/materiel/index.php — liste du matériel avec RECHERCHE DYNAMIQUE.
 * Attend : $items, $filters, $total, $page, $pages, $stats, $categories
 * Les résultats sont dans _results.php : même vue au premier affichage et pour la recherche
 * dynamique (index.php?action=admin_materiel&partial=1), voir assets/js/materiel.js.
 */
$tab = 'materiel';
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / Matériel</div>
        <h1>Matériel</h1>
        <p><?= (int) $stats['total'] ?> équipement(s) · <?= (int) $stats['quantite'] ?> unité(s) au total</p>
    </div>
    <div class="top-actions">
        <a class="btn btn-primary" href="<?= url('materiel_create') ?>"><?= icon('plus') ?> Ajouter du matériel</a>
    </div>
</div>

<?php require __DIR__ . '/_tabs.php'; ?>

<div class="chips-stats">
    <button type="button" class="js-etat-chip <?= $filters['etat'] === '' ? 'active' : '' ?>" data-etat="">Tous <b><?= (int) $stats['total'] ?></b></button>
    <?php foreach (MaterielModel::ETATS as $key => $label): ?>
        <button type="button" class="js-etat-chip <?= $filters['etat'] === $key ? 'active' : '' ?>" data-etat="<?= e($key) ?>"><?= e($label) ?> <b><?= (int) $stats[$key] ?></b></button>
    <?php endforeach; ?>
</div>

<div class="p">
    <!-- Sans JavaScript, la touche Entrée envoie ce formulaire normalement (GET) -->
    <form class="toolbar" id="form-materiel-filters" method="GET" action="index.php" autocomplete="off" data-results="materiel-results">
        <input type="hidden" name="action" value="admin_materiel">
        <div class="field grow">
            <label for="q">Recherche</label>
            <div class="search-input">
                <?= icon('search') ?>
                <input class="input" type="text" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Nom, référence, emplacement, catégorie…">
            </div>
            <small class="field-error" data-for="q"></small>
        </div>
        <div class="field">
            <label for="f-categorie">Catégorie</label>
            <select class="select" id="f-categorie" name="categorie">
                <option value="">Toutes</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= $filters['categorie'] === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="f-etat">État</label>
            <select class="select" id="f-etat" name="etat">
                <option value="">Tous</option>
                <?php foreach (MaterielModel::ETATS as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $filters['etat'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="f-sort">Trier par</label>
            <select class="select" id="f-sort" name="sort">
                <?php foreach (['recent' => 'Plus récents', 'ancien' => 'Plus anciens', 'nom' => 'Nom (A→Z)', 'reference' => 'Référence', 'quantite' => 'Quantité', 'etat' => 'État'] as $k => $label): ?>
                    <option value="<?= $k ?>" <?= $filters['sort'] === $k ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="reset" class="btn btn-icon js-reset" title="Réinitialiser" aria-label="Réinitialiser les filtres"><?= icon('reset') ?></button>
    </form>

    <div id="materiel-results" aria-live="polite">
        <?php require __DIR__ . '/_results.php'; ?>
    </div>
</div>
