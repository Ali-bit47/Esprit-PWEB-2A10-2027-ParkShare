<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/config.php';

date_default_timezone_set('Africa/Tunis');

// En ligne, le module partage la base « railway ». Sur un ordinateur, il a la sienne. PS_DB_EVENEMENTS impose un autre nom.
function baseEvenements(): string
{
    return getenv('PS_DB_EVENEMENTS')
        ?: (in_array(DB_HOST, ['localhost', '127.0.0.1', '::1'], true) ? 'parkshare_evenements' : 'railway');
}

function connexion(): PDO
{
    return new PDO(
        'mysql:host=' . DB_HOST .
        ';port=' . DB_PORT .
        ';dbname=' . baseEvenements() .
        ';charset=utf8mb4',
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
