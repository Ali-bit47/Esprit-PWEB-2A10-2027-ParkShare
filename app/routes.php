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

    // ---------- Modules des autres membres (pages d'attente) ----------
    // Chaque membre remplace la ligne de son module par son propre contrôleur, par exemple :
    // 'places' => ['PlaceController', 'index'],
    'places'           => ['ModuleController', 'front', 'places'],
    'evenements'       => ['ModuleController', 'front', 'evenements'],
    'forum'            => ['ModuleController', 'front', 'forum'],
    'materiel'         => ['ModuleController', 'front', 'materiel'],
    'reservations'     => ['ModuleController', 'front', 'reservations'],
    'signalement'      => ['ModuleController', 'front', 'entretiens'],

    'admin_places'     => ['ModuleController', 'back', 'places'],
    'admin_evenements' => ['ModuleController', 'back', 'evenements'],
    'admin_forum'      => ['ModuleController', 'back', 'forum'],
    'admin_materiel'   => ['ModuleController', 'back', 'materiel'],
    'admin_entretiens' => ['ModuleController', 'back', 'entretiens'],

    // ---------- Back Office : Gestion des prestataires et des services (Mehdi) ----------
    'admin_prestataires'      => ['PrestataireController', 'adminIndex'],
    'admin_prestataire_create'=> ['PrestataireController', 'adminCreate'],
    'admin_prestataire_show'  => ['PrestataireController', 'adminShow'],
    'admin_prestataire_edit'  => ['PrestataireController', 'adminEdit'],
    'admin_prestataire_delete'=> ['PrestataireController', 'adminDelete'],

    'admin_services'          => ['ServiceController', 'adminIndex'],
    'admin_service_create'    => ['ServiceController', 'adminCreate'],
    'admin_service_show'      => ['ServiceController', 'adminShow'],
    'admin_service_edit'      => ['ServiceController', 'adminEdit'],
    'admin_service_delete'    => ['ServiceController', 'adminDelete'],

    // ---------- Front Office : catalogue des services + recommandations (Mehdi) ----------
    'services'                 => ['ServiceController', 'frontIndex'],
    'service_show'             => ['ServiceController', 'frontShow'],
    'mes_recommandations'      => ['RecommandationController', 'mesRecommandations'],
    'recommandation_create'    => ['RecommandationController', 'creer'],
    'recommandation_edit'      => ['RecommandationController', 'modifier'],
    'recommandation_delete'    => ['RecommandationController', 'supprimer'],

    // ---------- Back Office : modération des recommandations (Mehdi) ----------
    'admin_recommandations'         => ['RecommandationController', 'adminIndex'],
    'admin_recommandation_show'     => ['RecommandationController', 'adminShow'],
    'admin_recommandation_review'   => ['RecommandationController', 'adminReview'],
    'admin_recommandation_link_service' => ['RecommandationController', 'adminLinkService'],
    'admin_recommandation_create_service' => ['RecommandationController', 'adminCreateService'],
];
