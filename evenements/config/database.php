<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/config.php'; // identifiants MySQL communs au site
date_default_timezone_set('Africa/Tunis');

function connexion(): PDO
{
    return new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . (getenv('PS_DB_EVENEMENTS') ?: 'parkshare_demo_evenements') . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
}

function requete(PDO $db, string $sql, array $params = []): PDOStatement
{
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

