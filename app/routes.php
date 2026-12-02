<?php
/**
 * app/routes.php
 * Table de routage : index.php?action=CLE  =>  [Contrôleur, méthode, paramètre optionnel]
 * Le contrôle d'accès est fait dans chaque méthode de contrôleur (requireAuth / requirePermission).
 */

return [
    // ---------- Front Office (public) ----------
    'home'             => ['HomeController', 'index'],

    // ---------- Authentification ----------
    'login'            => ['AuthController', 'login'],
    'register'         => ['AuthController', 'register'],
    'logout'           => ['AuthController', 'logout'],

    // ---------- Espace personnel (tout utilisateur connecté) ----------
    'profile'          => ['ProfileController', 'show'],
    'profile_edit'     => ['ProfileController', 'edit'],
    'password'         => ['ProfileController', 'password'],
    'profile_delete'   => ['ProfileController', 'delete'],

    // ---------- Back Office : tableau de bord ----------
    'admin'            => ['DashboardController', 'index'],

    // ---------- Back Office : gestion des utilisateurs (CRUD) ----------
    'users'            => ['UserController', 'index'],
    'user_create'      => ['UserController', 'create'],
    'user_show'        => ['UserController', 'show'],
    'user_edit'        => ['UserController', 'edit'],
    'user_delete'      => ['UserController', 'delete'],
    'user_toggle'      => ['UserController', 'toggleStatus'],
    'users_export'     => ['UserController', 'export'],

    'forum'                    => ['ForumController', 'index'],
    'forum_show'               => ['ForumController', 'show'],
    'publication_show'         => ['PublicationController', 'show'],
    'forum_mine'               => ['PublicationController', 'mine'],
    'publication_create'       => ['PublicationController', 'create'],
    'publication_edit'         => ['PublicationController', 'edit'],
    'publication_delete'       => ['PublicationController', 'delete'],
    'publication_report'       => ['PublicationController', 'report'],

    'admin_forum'              => ['ForumController', 'adminIndex'],
    'admin_forum_show'         => ['ForumController', 'adminShow'],
    'forum_create'             => ['ForumController', 'create'],
    'forum_edit'               => ['ForumController', 'edit'],
    'forum_delete'             => ['ForumController', 'delete'],
    'forum_toggle'             => ['ForumController', 'toggle'],
    'admin_publications'       => ['PublicationController', 'adminIndex'],
    'admin_publication_create' => ['PublicationController', 'adminCreate'],
    'admin_publication_edit'   => ['PublicationController', 'adminEdit'],
    'admin_publication_delete' => ['PublicationController', 'adminDelete'],
    'publication_moderate'     => ['PublicationController', 'moderate'],

    // ---------- Modules des autres membres (pages d'attente) ----------
    // Chaque membre remplace la ligne de son module par son propre contrôleur, par exemple :
    // 'places' => ['PlaceController', 'index'],
    'places'           => ['ModuleController', 'front', 'places'],
    'evenements'       => ['ModuleController', 'front', 'evenements'],
    'materiel'         => ['ModuleController', 'front', 'materiel'],
    'reservations'     => ['ModuleController', 'front', 'reservations'],
    'signalement'      => ['ModuleController', 'front', 'entretiens'],

    'admin_places'     => ['ModuleController', 'back', 'places'],
    'admin_evenements' => ['ModuleController', 'back', 'evenements'],
    'admin_materiel'   => ['ModuleController', 'back', 'materiel'],
    'admin_entretiens' => ['ModuleController', 'back', 'entretiens'],
];
