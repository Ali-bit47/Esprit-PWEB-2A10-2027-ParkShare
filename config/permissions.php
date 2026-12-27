<?php
/**
 * config/permissions.php
 * Matrice des rôles et des autorisations (contrôle d'accès basé sur les rôles).
 *
 * - client        : automobiliste, Front Office
 * - proprietaire  : particulier ou entreprise qui loue ses places, Front Office
 * - technicien    : traite les demandes d'entretien du matériel, Back Office limité
 * - admin         : administrateur, accès complet au Back Office
 *
 * Chaque page sensible vérifie côté serveur la permission dont elle a besoin
 * avec AuthController::requirePermission('...'). Masquer un lien ne suffit jamais.
 */

return [
    'admin' => [
        'backoffice', 'dashboard.view',
        'users.view', 'users.create', 'users.edit', 'users.delete', 'users.block', 'users.role', 'users.export',
        'places.manage', 'evenements.manage', 'forum.moderate', 'materiel.manage', 'entretiens.manage', 'pieces.manage', 'interventions.work',
        'prestataires.view', 'prestataires.manage', 'services.view', 'services.manage',
        'recommandations.manage',
    ],
    'technicien' => [
        'backoffice', 'dashboard.view',
        'entretiens.manage', 'pieces.manage', 'interventions.work',
        'prestataires.view', 'services.view',
        'recommandations.manage',
    ],
    'proprietaire' => [
        'frontoffice',
        'places.publish', 'reservations.make', 'evenements.reserve', 'forum.post', 'entretiens.report',
    ],
    'client' => [
        'frontoffice',
        'reservations.make', 'evenements.reserve', 'forum.post', 'entretiens.report',
    ],
];
