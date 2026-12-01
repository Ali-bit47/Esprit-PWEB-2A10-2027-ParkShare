<?php
/**
 * config/config.php
 * Paramètres globaux de l'application.
 * Adaptez les identifiants MySQL à votre installation (XAMPP / WAMP / phpMyAdmin).
 * Les variables d'environnement PS_DB_* permettent de surcharger ces valeurs sans modifier le fichier.
 */

define('APP_NAME', 'ParkShare');
define('APP_DEBUG', (getenv('PS_DEBUG') ?: '0') === '1'); // true = affiche le détail des erreurs SQL

// --- Base de données (MySQL / MariaDB) ---
define('DB_HOST', getenv('PS_DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('PS_DB_PORT') ?: '3306');
define('DB_NAME', getenv('PS_DB_NAME') ?: 'parkshare');
define('DB_USER', getenv('PS_DB_USER') ?: 'root');
define('DB_PASS', getenv('PS_DB_PASS') !== false ? (string) getenv('PS_DB_PASS') : '');

// --- Sessions et sécurité ---
define('SESSION_LIFETIME', 1800);   // 30 minutes d'inactivité avant expiration
define('MAX_LOGIN_ATTEMPTS', 5);    // tentatives de connexion échouées avant verrouillage
define('LOCK_MINUTES', 15);         // durée du verrouillage du compte

// --- Back office ---
define('USERS_PER_PAGE', 10);
