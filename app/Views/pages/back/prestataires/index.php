<?php
/**
 * pages/back/prestataires/index.php — liste des prestataires avec RECHERCHE DYNAMIQUE.
 * Attend : $prestataires (PrestataireModel[]), $stats, $filters
 * Les résultats sont dans _results.php : la même vue sert au premier affichage
 * et aux réponses de la recherche dynamique (index.php?action=admin_prestataires&partial=1).
 */
$totalAssoc = 0;
foreach ($prestataires as $p) { $totalAssoc += $p->getNbServices(); }
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / Prestataires</div>
        <h1>Prestataires</h1>
        <p><?= $stats['total'] ?> prestataire(s) · <?= $stats['actif'] ?> actif(s)</p>
    </div>
    <div class="top-actions">
        <?php if (can('prestataires.manage')): ?>
            <a class="btn btn-primary" href="<?= url('admin_prestataire_create') ?>"><?= icon('plus') ?> Nouveau prestataire</a>
        <?php endif; ?>
    </div>
</div>

<div class="k four" style="margin-bottom:14px">
    <div class="t"><small>Total</small><b><?= $stats['total'] ?></b></div>
    <div class="t"><small>Actifs</small><b><?= $stats['actif'] ?></b><i>En activité</i></div>
    <div class="t"><small>Inactifs</small><b><?= $stats['inactif'] ?></b></div>
    <div class="t"><small>Associations</small><b><?= $totalAssoc ?></b><i>Services liés</i></div>
</div>

<div class="p">
    <!-- Sans JavaScript, la touche Entrée envoie ce formulaire normalement (GET) -->
    <form class="toolbar" id="form-filters" method="GET" action="index.php" data-live="prestataires-results" autocomplete="off">
        <input type="hidden" name="action" value="admin_prestataires">
        <div class="field grow">
            <label for="q">Recherche</label>
            <div class="search-input">
                <?= icon('search') ?>
                <input class="input" type="text" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Nom, email, téléphone…">
            </div>
            <small class="field-error" data-for="q"></small>
        </div>
        <div class="field">
            <label for="f-statut">Statut</label>
            <select class="select" id="f-statut" name="statut">
                <option value="">Tous</option>
                <option value="actif" <?= $filters['statut'] === 'actif' ? 'selected' : '' ?>>Actif</option>
                <option value="inactif" <?= $filters['statut'] === 'inactif' ? 'selected' : '' ?>>Inactif</option>
            </select>
        </div>
        <button type="reset" class="btn btn-icon js-reset" title="Réinitialiser" aria-label="Réinitialiser les filtres"><?= icon('reset') ?></button>
    </form>

    <div id="prestataires-results" aria-live="polite">
        <?php require __DIR__ . '/_results.php'; ?>
    </div>
</div>
