<?php
/**
 * partials/sidebar.php — menu latéral du Back Office.
 * Dynamique : lien actif selon $currentPage (isActive) et liens affichés selon les permissions du rôle.
 * Masquer un lien n'est qu'un confort : chaque page revérifie la permission côté serveur.
 */
$currentPage = $currentPage ?? 'admin';
$me = current_user();

$menu = [
    'PRINCIPAL' => [
        ['admin', 'Tableau de bord', 'dashboard.view', ['admin'], 'dashboard'],
        ['users', 'Utilisateurs', 'users.view', ['users', 'user_create', 'user_show', 'user_edit'], 'users'],
    ],
    'MODULES' => [
        ['admin_places', 'Places & réservations', 'places.manage', ['admin_places'], 'parking'],
        ['admin_evenements', 'Événements', 'evenements.manage', ['admin_evenements'], 'calendar'],
        ['admin_forum', 'Forum & publications', 'forum.moderate', ['admin_forum'], 'message'],
        ['admin_materiel', 'Matériel & catégories', 'materiel.manage', ['admin_materiel'], 'box'],
        ['admin_entretiens', 'Entretiens & traitements', 'entretiens.manage', ['admin_entretiens'], 'wrench'],
        ['mes_interventions', 'Mes interventions', 'interventions.work', ['mes_interventions', 'intervention'], 'wrench'],
        ['admin_pieces', 'Pièces & stock', 'pieces.manage', ['admin_pieces'], 'box'],
        ['admin_prestataires', 'Prestataires', 'prestataires.view', ['admin_prestataires', 'admin_prestataire_create', 'admin_prestataire_show', 'admin_prestataire_edit'], 'building'],
        ['admin_services', 'Services', 'services.view', ['admin_services', 'admin_service_create', 'admin_service_show', 'admin_service_edit'], 'tag'],
        ['admin_recommandations', 'Recommandations', 'recommandations.manage', ['admin_recommandations', 'admin_recommandation_show'], 'check-circle'],
    ],
    'MON COMPTE' => [
        ['profile', 'Mon profil', 'backoffice', ['profile', 'profile_edit', 'password'], 'user'],
        ['home', 'Voir le site', 'backoffice', [], 'globe'],
    ],
];
?>
<!-- ========== sidebar-nav start ========== -->
<aside class="sidebar">
    <a class="brand" href="<?= url('admin') ?>">Park<span>Share</span></a>
    <div class="role"><?= $me && $me['role'] === 'admin' ? 'ADMINISTRATION' : 'ESPACE TECHNICIEN' ?></div>

    <nav aria-label="Menu du back office">
        <?php foreach ($menu as $section => $items): ?>
            <?php $visible = array_filter($items, fn($i) => can($i[2])); ?>
            <?php if ($visible): ?>
                <div class="sec"><?= e($section) ?></div>
                <?php foreach ($visible as [$action, $label, , $pages, $ic]): ?>
                    <?php $badge = in_array($action, ['admin_entretiens', 'mes_interventions'], true) ? awaiting_entretiens() : 0; ?>
                    <a class="m <?= isActive($pages, $currentPage) ?>" href="<?= url($action) ?>"><span class="m-label"><?= icon($ic, 18) ?><?= e($label) ?></span><?php if ($badge > 0): ?><span class="bd" title="Nouveaux signalements à confirmer"><?= $badge ?></span><?php endif; ?></a>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <?php if ($me): ?>
        <div class="me">
            <div class="avatar"><?= e(initials($me['prenom'], $me['nom'])) ?></div>
            <div><b><?= e($me['prenom'] . ' ' . $me['nom']) ?></b><small><?= e(role_label($me['role'])) ?></small></div>
        </div>
    <?php endif; ?>
</aside>
<!-- ========== sidebar-nav end ========== -->
