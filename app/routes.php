<?php






return [

    'home'             => ['HomeController', 'index'],


    'login'            => ['AuthController', 'login'],
    'register'         => ['AuthController', 'register'],
    'logout'           => ['AuthController', 'logout'],


    'profile'          => ['ProfileController', 'show'],
    'profile_edit'     => ['ProfileController', 'edit'],
    'password'         => ['ProfileController', 'password'],
    'profile_delete'   => ['ProfileController', 'delete'],


    'admin'            => ['DashboardController', 'index'],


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
    'publication_like'         => ['PublicationController', 'like'],
    'comment_create'           => ['CommentController', 'create'],
    'comment_delete'           => ['CommentController', 'delete'],
    'forum_chatbot'            => ['ChatbotController', 'ask'],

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
    'admin_comments'           => ['CommentController', 'adminIndex'],
    'admin_comment_delete'     => ['CommentController', 'adminDelete'],


    'places'              => ['PlaceController', 'index'],
    'mes_places'          => ['PlaceController', 'mine'],
    'place_create'        => ['PlaceController', 'create'],
    'place_edit'          => ['PlaceController', 'edit'],
    'place_delete'        => ['PlaceController', 'delete'],
    'place_plan'          => ['PlaceController', 'plan'],
    'reservation_new'     => ['ReservationController', 'form'],
    'reservation_store'   => ['ReservationController', 'store'],
    'reservation_show'    => ['ReservationController', 'show'],
    'reservation_cancel'  => ['ReservationController', 'cancel'],
    'reservation_edit'    => ['ReservationController', 'edit'],
    'reservation_delete'  => ['ReservationController', 'delete'],
    'reservation_scan'    => ['ReservationController', 'scan'],
    'reservation_arrival' => ['ReservationController', 'arrival'],
    'reservation_check'   => ['ReservationController', 'check'],
    'reservations_recues' => ['ReservationController', 'received'],
    'evenements'       => ['EvenementsModuleController', 'front'],
    'materiel'          => ['MaterielController', 'front'],
    'equipement'        => ['MaterielController', 'equipement'],
    'reservations'        => ['ReservationController', 'mine'],
    'signalement'      => ['EntretienController', 'report'],
    'mes_signalements' => ['EntretienController', 'mine'],

    'admin_places'        => ['PlaceController', 'admin'],
    'admin_reservations'  => ['ReservationController', 'admin'],
    'admin_evenements' => ['EvenementsModuleController', 'back'],
    'admin_materiel'    => ['MaterielController', 'index'],
    'materiel_show'     => ['MaterielController', 'show'],
    'materiel_create'   => ['MaterielController', 'create'],
    'materiel_edit'     => ['MaterielController', 'edit'],
    'materiel_delete'   => ['MaterielController', 'delete'],
    'admin_categories'  => ['CategorieMaterielController', 'index'],
    'categorie_create'  => ['CategorieMaterielController', 'create'],
    'categorie_edit'    => ['CategorieMaterielController', 'edit'],
    'categorie_delete'  => ['CategorieMaterielController', 'delete'],
    // ---------- Back Office : entretien du matériel (module Entretien – Traitement) ----------
    'admin_entretiens'      => ['EntretienController', 'index'],
    'entretien_etat'        => ['EntretienController', 'etat'],
    'entretien_create'      => ['EntretienController', 'create'],
    'entretien_show'        => ['EntretienController', 'show'],
    'entretien_edit'        => ['EntretienController', 'edit'],
    'entretien_assign'      => ['EntretienController', 'assign'],
    'entretien_transition'  => ['EntretienController', 'transition'],
    'entretien_confirm'     => ['EntretienController', 'confirm'],
    'entretien_delete'      => ['EntretienController', 'delete'],
    'entretien_piece'       => ['EntretienController', 'usePart'],

    // ---------- Back Office : espace technicien (confirmer une demande, pièces, travaux effectués) ----------
    'mes_interventions'     => ['EntretienController', 'workspace'],
    'intervention'          => ['EntretienController', 'intervention'],
    'entretien_pieces'      => ['EntretienController', 'useParts'],
    'travail_create'        => ['EntretienController', 'workCreate'],
    'travail_edit'          => ['EntretienController', 'workEdit'],
    'travail_delete'        => ['EntretienController', 'workDelete'],

    // ---------- Back Office : pièces de rechange et stock ----------
    'admin_pieces'          => ['PieceController', 'index'],
    'piece_create'          => ['PieceController', 'create'],
    'piece_show'            => ['PieceController', 'show'],
    'piece_edit'            => ['PieceController', 'edit'],
    'piece_movement'        => ['PieceController', 'movement'],
    'piece_delete'          => ['PieceController', 'delete'],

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
    'admin_recommandation_resend_email'   => ['RecommandationController', 'resendEmail'],
];
