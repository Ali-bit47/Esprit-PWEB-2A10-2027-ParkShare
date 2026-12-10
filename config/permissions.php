<?php
/**
 * config/permissions.php
 * Matrice des rôles et des autorisations (contrôle d'accès basé sur les rôles).
 *
 * - client        : automobiliste, Front Office
 * - proprietaire  : particulier ou entreprise qui loue ses places, Front Office
 * - technicien    : Back Office limité au tableau de bord
 * - admin         : administrateur, accès complet au Back Office
 *
 * Chaque page sensible vérifie côté serveur la permission dont elle a besoin
 * avec AuthController::requirePermission('...'). Masquer un lien ne suffit jamais.
 */

return [
    'admin' => [
        'backoffice', 'dashboard.view',
        'users.view', 'users.create', 'users.edit', 'users.delete', 'users.block', 'users.role', 'users.export',
    ],
    'technicien' => [
        'backoffice', 'dashboard.view',
    ],
    'proprietaire' => [
        'frontoffice',
    ],
    'client' => [
        'frontoffice',
    ],
];
