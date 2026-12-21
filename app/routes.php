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
