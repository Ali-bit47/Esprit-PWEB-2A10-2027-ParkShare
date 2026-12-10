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

];
