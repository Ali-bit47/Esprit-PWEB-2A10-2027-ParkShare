-- ============================================================
-- ParkShare : module Matériel et Catégories de matériel
-- À exécuter APRÈS database/parkshare.sql (phpMyAdmin > SQL) ou :
--   mysql -u root < database/materiel.sql
-- Script rejouable : ne supprime jamais de données existantes.
-- ============================================================

SET NAMES utf8mb4;   -- accents corrects même si le client MySQL n'est pas en UTF-8
USE parkshare;

-- Catégories de matériel (ex : capteurs, éclairage, caméras...)
CREATE TABLE IF NOT EXISTS categories_materiel (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom         VARCHAR(80)  NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Matériel installé dans les parkings (chaque matériel appartient à UNE catégorie)
-- ON DELETE RESTRICT : on ne peut pas supprimer une catégorie qui contient encore du matériel.
-- Le module Entretiens pourra référencer materiel(id) par clé étrangère.
CREATE TABLE IF NOT EXISTS materiel (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    categorie_id     INT UNSIGNED  NOT NULL,
    reference        VARCHAR(30)   NOT NULL UNIQUE,
    nom              VARCHAR(100)  NOT NULL,
    description      VARCHAR(500)  NULL,
    quantite         INT UNSIGNED  NOT NULL DEFAULT 1,
    etat             ENUM('en_service', 'en_panne', 'en_maintenance', 'hors_service') NOT NULL DEFAULT 'en_service',
    emplacement      VARCHAR(100)  NULL,
    date_acquisition DATE          NULL,
    prix_unitaire    DECIMAL(10,3) NULL,                       -- en dinars tunisiens (TND)
    image            VARCHAR(255)  NULL,                       -- nom du fichier (dossier uploads/materiel/)
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_materiel_categorie FOREIGN KEY (categorie_id) REFERENCES categories_materiel(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_materiel_etat (etat),
    INDEX idx_materiel_categorie (categorie_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mise à niveau si les tables existent déjà dans leur ancienne version (MariaDB / XAMPP)
ALTER TABLE materiel
    ADD COLUMN IF NOT EXISTS date_acquisition DATE NULL,
    ADD COLUMN IF NOT EXISTS prix_unitaire DECIMAL(10,3) NULL,
    ADD COLUMN IF NOT EXISTS image VARCHAR(255) NULL,
    MODIFY etat ENUM('en_service', 'en_panne', 'en_maintenance', 'hors_service') NOT NULL DEFAULT 'en_service',
    MODIFY description VARCHAR(500) NULL,
    MODIFY emplacement VARCHAR(120) NULL;
ALTER TABLE categories_materiel
    MODIFY description VARCHAR(500) NULL;

-- Données de démonstration (ignorées si elles existent déjà)
INSERT IGNORE INTO categories_materiel (nom, description) VALUES
('Capteurs de place',       'Détection de présence véhicule par place de parking'),
('Éclairage',               'Luminaires et projecteurs des parkings'),
('Caméras de surveillance', 'Vidéosurveillance des entrées et des allées'),
('Barrières automatiques',  'Barrières d’entrée et de sortie'),
('Bornes de recharge',      'Bornes de recharge pour véhicules électriques');

INSERT IGNORE INTO materiel (categorie_id, reference, nom, description, quantite, etat, emplacement, date_acquisition, prix_unitaire)
SELECT c.id, v.reference, v.nom, v.description, v.quantite, v.etat, v.emplacement, v.date_acquisition, v.prix
FROM (
    SELECT 'Capteurs de place' AS cat, 'CAP-001' AS reference, 'Capteur ultrason UX-10' AS nom, 'Capteur ultrason par place' AS description, 340 AS quantite, 'en_service' AS etat, 'Parking Lac 2' AS emplacement, '2026-03-12' AS date_acquisition, 45.500 AS prix
    UNION ALL SELECT 'Éclairage',               'ECL-001', 'Projecteur LED 60W',        'Éclairage extérieur LED',   210, 'en_service',      'Parking Centre-Ville', '2026-02-05', 78.000
    UNION ALL SELECT 'Caméras de surveillance', 'CAM-001', 'Caméra IP 4K',              'Vision de nuit',            126, 'en_service',      'Parking La Marsa',     '2026-04-20', 320.000
    UNION ALL SELECT 'Barrières automatiques',  'BAR-001', 'Barrière levante 4 m',      'Entrée principale',          48, 'en_panne',        'Parking Lac 2',        '2025-11-30', 1450.000
    UNION ALL SELECT 'Bornes de recharge',      'BOR-001', 'Borne de recharge 22 kW',   'Type 2, paiement mobile',    22, 'en_maintenance',  'Parking Centre-Ville', '2026-06-18', 5200.000
) AS v
JOIN categories_materiel c ON c.nom = v.cat;
