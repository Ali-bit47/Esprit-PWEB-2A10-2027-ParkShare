<link rel="stylesheet" href="<?= asset('css/materiel.css') ?>">
<div class="mat-page">
<?php /** Attend : $items (MaterielModel[]), $q, $cat, $categories */ ?>
<section class="fo-head">
    <h1>Équipements de nos parkings</h1>
    <p>Consultez ce qui est installé et son état actuel. Les équipements retirés du service ne sont pas affichés.</p>
</section>

<form class="fo-filters" method="GET" action="index.php" autocomplete="off">
    <input type="hidden" name="action" value="materiel">
    <div class="search-input grow"><?= icon('search') ?><input class="input" type="text" name="q" value="<?= e($q) ?>" placeholder="Nom, parking, catégorie…"></div>
    <select class="select" name="categorie">
        <option value="">Toutes les catégories</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $cat === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn btn-primary" type="submit"><?= icon('search') ?> Rechercher</button>
    <a class="btn btn-icon" href="<?= url('materiel') ?>" title="Réinitialiser" aria-label="Réinitialiser"><?= icon('reset') ?></a>
</form>

<?php if (!$items): ?>
    <div class="p center muted"><?= icon('search', 20) ?><br>Aucun équipement ne correspond à votre recherche.</div>
<?php endif; ?>

<div class="cards">
<?php foreach ($items as $m): /** @var MaterielModel $m */ ?>
    <a class="card-eq" href="<?= url('equipement', ['id' => $m->getId()]) ?>">
        <div class="eq-img">
            <?php if ($m->getImageUrl()): ?>
                <img src="<?= e($m->getImageUrl()) ?>" alt="<?= e($m->getNom()) ?>" loading="lazy">
            <?php else: ?>
                <span class="eq-img-empty"><?= icon('box', 32) ?></span>
            <?php endif; ?>
        </div>
        <div class="card-eq-body">
            <div class="card-eq-top">
                <span class="eq-cat"><?= e($m->getCategorieNom()) ?></span>
                <span class="badge <?= e($m->getEtatBadge()) ?>"><?= e($m->getEtatLabel()) ?></span>
            </div>
            <h3><?= e($m->getNom()) ?></h3>
            <p class="muted"><?= e($m->getDescription() ?: '—') ?></p>
            <div class="card-eq-foot">
                <span><?= icon('map-pin', 15) ?> <?= e($m->getEmplacement() ?: '—') ?></span>
                <b><?= $m->getQuantite() ?> unité(s)</b>
            </div>
        </div>
    </a>
<?php endforeach; ?>
</div>
</div>
