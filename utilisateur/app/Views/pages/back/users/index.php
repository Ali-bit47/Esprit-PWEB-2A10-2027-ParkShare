<?php
/**
 * pages/back/users/index.php — liste des utilisateurs avec RECHERCHE DYNAMIQUE.
 * Attend : $users, $filters, $total, $page, $pages, $stats
 * Les résultats sont dans _results.php : la même vue sert au premier affichage
 * et aux réponses de la recherche dynamique (index.php?action=users&partial=1).
 */
$query = array_filter($filters, fn($v) => $v !== '' && $v !== 'recent');
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / Utilisateurs</div>
        <h1>Gestion des utilisateurs</h1>
        <p><?= $stats['total'] ?> comptes · <?= $stats['bloques'] ?> bloqué(s)</p>
    </div>
    <div class="top-actions">
        <?php if (can('users.export')): ?>
            <a class="btn" id="export-link" href="<?= url('users_export', $query) ?>"><?= icon('download') ?> Exporter (CSV)</a>
        <?php endif; ?>
        <?php if (can('users.create')): ?>
            <a class="btn btn-primary" href="<?= url('user_create') ?>"><?= icon('user-plus') ?> Ajouter un utilisateur</a>
        <?php endif; ?>
    </div>
</div>

<div class="chips-stats">
    <button type="button" class="js-role-chip <?= $filters['role'] === '' ? 'active' : '' ?>" data-role="">Tous <b><?= $stats['total'] ?></b></button>
    <?php foreach (AuthController::ALL_ROLES as $role): ?>
        <button type="button" class="js-role-chip <?= $filters['role'] === $role ? 'active' : '' ?>" data-role="<?= e($role) ?>"><?= e(role_label($role)) ?>s <b><?= $stats[$role] ?></b></button>
    <?php endforeach; ?>
</div>

<div class="p">
    <!-- Sans JavaScript, la touche Entrée envoie ce formulaire normalement (GET) -->
    <form class="toolbar" id="form-filters" method="GET" action="index.php" data-live="users-results" autocomplete="off">
        <input type="hidden" name="action" value="users">
        <div class="field grow">
            <label for="q">Recherche</label>
            <div class="search-input">
                <?= icon('search') ?>
                <input class="input" type="text" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Nom, prénom, email, téléphone…">
            </div>
            <small class="field-error" data-for="q"></small>
        </div>
        <div class="field">
            <label for="f-role">Rôle</label>
            <select class="select" id="f-role" name="role">
                <option value="">Tous</option>
                <?php foreach (AuthController::ALL_ROLES as $role): ?>
                    <option value="<?= e($role) ?>" <?= $filters['role'] === $role ? 'selected' : '' ?>><?= e(role_label($role)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="f-statut">Statut</label>
            <select class="select" id="f-statut" name="statut">
                <option value="">Tous</option>
                <option value="actif" <?= $filters['statut'] === 'actif' ? 'selected' : '' ?>>Actif</option>
                <option value="bloque" <?= $filters['statut'] === 'bloque' ? 'selected' : '' ?>>Bloqué</option>
            </select>
        </div>
        <div class="field">
            <label for="f-sort">Trier par</label>
            <select class="select" id="f-sort" name="sort">
                <?php foreach (['recent' => 'Plus récents', 'ancien' => 'Plus anciens', 'nom' => 'Nom (A→Z)', 'email' => 'Email', 'role' => 'Rôle'] as $k => $label): ?>
                    <option value="<?= $k ?>" <?= $filters['sort'] === $k ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="reset" class="btn btn-icon js-reset" title="Réinitialiser" aria-label="Réinitialiser les filtres"><?= icon('reset') ?></button>
    </form>

    <div id="users-results" aria-live="polite">
        <?php require __DIR__ . '/_results.php'; ?>
    </div>
</div>
