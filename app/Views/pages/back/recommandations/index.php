<?php
/**
 * pages/back/recommandations/index.php — modération des recommandations de services, avec RECHERCHE DYNAMIQUE.
 * Attend : $recommandations (RecommandationModel[]), $stats, $filters
 * Les résultats sont dans _results.php : la même vue sert au premier affichage
 * et aux réponses de la recherche dynamique (index.php?action=admin_recommandations&partial=1).
 */
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / Recommandations</div>
        <h1>Gestion des recommandations</h1>
        <p><?= $stats['total'] ?> recommandation(s) · <?= $stats['en_attente'] ?> en attente d’examen</p>
    </div>
</div>

<div class="k four" style="margin-bottom:14px">
    <div class="t"><small>Total</small><b><?= $stats['total'] ?></b></div>
    <div class="t"><small>En attente</small><b><?= $stats['en_attente'] ?></b><i>À examiner</i></div>
    <div class="t"><small>Approuvées</small><b><?= $stats['approuvee'] ?></b></div>
    <div class="t"><small>Rejetées</small><b><?= $stats['rejetee'] ?></b></div>
</div>

<div class="p">
    <!-- Sans JavaScript, la touche Entrée envoie ce formulaire normalement (GET) -->
    <form class="toolbar" id="form-filters" method="GET" action="index.php" data-live="recommandations-results" autocomplete="off">
        <input type="hidden" name="action" value="admin_recommandations">
        <div class="field grow">
            <label for="q">Recherche</label>
            <div class="search-input">
                <?= icon('search') ?>
                <input class="input" type="text" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Titre, description, auteur…">
            </div>
            <small class="field-error" data-for="q"></small>
        </div>
        <div class="field">
            <label for="f-statut">Statut</label>
            <select class="select" id="f-statut" name="statut">
                <option value="">Tous</option>
                <?php foreach (RecommandationModel::STATUTS as $st): ?>
                    <option value="<?= e($st) ?>" <?= $filters['statut'] === $st ? 'selected' : '' ?>><?= RecommandationModel::statutLabel($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="reset" class="btn btn-icon js-reset" title="Réinitialiser" aria-label="Réinitialiser les filtres"><?= icon('reset') ?></button>
    </form>

    <div id="recommandations-results" aria-live="polite">
        <?php require __DIR__ . '/_results.php'; ?>
    </div>
</div>
