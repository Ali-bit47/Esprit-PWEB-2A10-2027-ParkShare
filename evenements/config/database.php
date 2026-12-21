<?php

declare(strict_types=1);

date_default_timezone_set('Africa/Tunis');

function connexion(): PDO
{
    return new PDO(
        'mysql:host=127.0.0.1;port=3306;dbname=parkshare_demo_evenements;charset=utf8mb4',
        'root',
        '',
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
