<?php
/**
 * tests/bootstrap.php — mini-framework de test sans dépendance (pas de Composer requis).
 * Usage : php tests/run.php
 */
declare(strict_types=1);

require_once __DIR__ . '/../app/Models/EntretienModel.php';
require_once __DIR__ . '/../app/Models/EntretienRepository.php';
require_once __DIR__ . '/../app/Models/PieceModel.php';
require_once __DIR__ . '/../app/Models/PieceRepository.php';

final class T
{
    public static int $passed = 0;
    public static array $failures = [];
    private static string $current = '';

    public static function test(string $name, callable $fn): void
    {
        self::$current = $name;
        try {
            $fn();
            self::$passed++;
            echo "  ✓ $name\n";
        } catch (Throwable $e) {
            self::$failures[] = $name . ' — ' . $e->getMessage();
            echo "  ✗ $name\n      " . $e->getMessage() . "\n";
        }
    }

    public static function same(mixed $expected, mixed $actual, string $msg = ''): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException(($msg ? $msg . ' : ' : '') . 'attendu ' . var_export($expected, true) . ', obtenu ' . var_export($actual, true));
        }
    }

    public static function true(bool $cond, string $msg = 'condition fausse'): void
    {
        if (!$cond) {
            throw new RuntimeException($msg);
        }
    }

    public static function throws(string $class, callable $fn): void
    {
        try {
            $fn();
        } catch (Throwable $e) {
            if ($e instanceof $class) {
                return;
            }
            throw new RuntimeException("exception $class attendue, obtenu " . $e::class . ' : ' . $e->getMessage());
        }
        throw new RuntimeException("exception $class attendue, aucune levée");
    }
}

/** Base SQLite en mémoire avec les tables nécessaires (même structure que database/*.sql). */
function test_db(): PDO
{
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec("
        CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT, prenom TEXT,
            role TEXT NOT NULL DEFAULT 'client', statut TEXT NOT NULL DEFAULT 'actif');
        CREATE TABLE categories_materiel (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT NOT NULL);
        CREATE TABLE materiel (id INTEGER PRIMARY KEY AUTOINCREMENT, reference TEXT NOT NULL, nom TEXT NOT NULL,
            categorie_id INTEGER NOT NULL REFERENCES categories_materiel(id), etat TEXT NOT NULL DEFAULT 'en_service');
        CREATE TABLE equipements (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT NOT NULL UNIQUE);
        CREATE TABLE entretiens (id INTEGER PRIMARY KEY AUTOINCREMENT,
            equipement_id INTEGER NOT NULL REFERENCES equipements(id) ON DELETE CASCADE,
            demandeur_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
            technicien_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
            lieu TEXT NOT NULL DEFAULT '', titre TEXT NOT NULL, description TEXT NOT NULL,
            priorite TEXT NOT NULL DEFAULT 'normale', statut TEXT NOT NULL DEFAULT 'en_attente',
            resultat TEXT, date_debut TEXT, date_cloture TEXT,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TEXT);
        CREATE TABLE entretien_historique (id INTEGER PRIMARY KEY AUTOINCREMENT,
            entretien_id INTEGER NOT NULL REFERENCES entretiens(id) ON DELETE CASCADE,
            auteur_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
            ancien_statut TEXT, nouveau_statut TEXT NOT NULL, commentaire TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);

        CREATE TABLE entretien_materiel (
            entretien_id INTEGER NOT NULL REFERENCES entretiens(id) ON DELETE CASCADE,
            materiel_id INTEGER NOT NULL REFERENCES materiel(id) ON DELETE CASCADE,
            PRIMARY KEY (entretien_id, materiel_id));
        CREATE TABLE entretien_travaux (id INTEGER PRIMARY KEY AUTOINCREMENT,
            entretien_id INTEGER NOT NULL REFERENCES entretiens(id) ON DELETE CASCADE,
            technicien_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
            description TEXT NOT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TEXT);

        CREATE TABLE pieces (id INTEGER PRIMARY KEY AUTOINCREMENT, reference TEXT NOT NULL UNIQUE, nom TEXT NOT NULL,
            description TEXT NOT NULL DEFAULT '', quantite INTEGER NOT NULL DEFAULT 0 CHECK (quantite >= 0),
            seuil_alerte INTEGER NOT NULL DEFAULT 5, prix_unitaire REAL NOT NULL DEFAULT 0,
            emplacement TEXT NOT NULL DEFAULT '', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TEXT);
        CREATE TABLE mouvements_stock (id INTEGER PRIMARY KEY AUTOINCREMENT,
            piece_id INTEGER NOT NULL REFERENCES pieces(id) ON DELETE CASCADE,
            type TEXT NOT NULL, quantite INTEGER NOT NULL, prix_unitaire REAL NOT NULL DEFAULT 0,
            entretien_id INTEGER REFERENCES entretiens(id) ON DELETE SET NULL,
            auteur_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
            commentaire TEXT NOT NULL DEFAULT '', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);

        INSERT INTO users (nom, prenom, role, statut) VALUES
            ('Admin', 'A', 'admin', 'actif'),          -- 1
            ('Ben Salah', 'Karim', 'technicien', 'actif'), -- 2
            ('Hamdi', 'Amine', 'technicien', 'bloque'),    -- 3
            ('Khelifi', 'Mehdi', 'client', 'actif');       -- 4
        INSERT INTO categories_materiel (nom) VALUES ('Outillage');
        -- Éléments du parking signalables par un client
        INSERT INTO equipements (nom) VALUES ('Caméra de surveillance'), ('Barrière'), ('Autre');  -- 1 (Caméra), 2 (Barrière), 3 (Autre)
        -- Matériel (outillage) que le technicien choisit pour réparer
        INSERT INTO materiel (reference, nom, categorie_id, etat) VALUES
            ('PER-001', 'Perceuse', 1, 'en_service'),     -- 1
            ('ESC-001', 'Escabeau', 1, 'en_service'),      -- 2
            ('NAC-001', 'Nacelle', 1, 'hors_service');    -- 3
    ");
    return $pdo;
}

function valid_report(array $override = []): array
{
    return array_merge([
        'equipement_id' => 2,
        'lieu'        => 'Parking',
        'titre'       => 'Barrière bloquée',
        'description' => 'La barrière ne se lève plus à l’entrée.',
        'priorite'    => 'haute',
    ], $override);
}

function valid_piece(array $override = []): array
{
    return array_merge([
        'reference'     => 'MOT-BAR-01',
        'nom'           => 'Moteur de barrière',
        'description'   => 'Moteur 24 V',
        'quantite'      => '3',
        'seuil_alerte'  => '2',
        'prix_unitaire' => '185,500',
        'emplacement'   => 'Local A1',
    ], $override);
}
