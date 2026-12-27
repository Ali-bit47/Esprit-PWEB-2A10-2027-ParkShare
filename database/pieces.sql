-- ParkShare : module Pièces de rechange et stock (pièces, mouvements, consommation par entretien).
-- À exécuter après parkshare.sql, materiel.sql et entretiens.sql.

USE parkshare;

-- Catalogue des pièces et quantité en stock
CREATE TABLE IF NOT EXISTS pieces (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference     VARCHAR(40)  NOT NULL,
    nom           VARCHAR(120) NOT NULL,
    description   VARCHAR(500) NOT NULL DEFAULT '',
    quantite      INT UNSIGNED NOT NULL DEFAULT 0,            -- stock actuel (modifié uniquement par un mouvement)
    seuil_alerte  INT UNSIGNED NOT NULL DEFAULT 5,            -- alerte quand quantite <= seuil
    prix_unitaire DECIMAL(10,3) NOT NULL DEFAULT 0.000,       -- en dinars (DT)
    emplacement   VARCHAR(100) NOT NULL DEFAULT '',           -- rayon, local, armoire…
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pieces_reference (reference),
    KEY idx_pieces_quantite (quantite, seuil_alerte)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Historique : chaque entrée ou sortie de stock. Une sortie peut être liée à une demande d'entretien.
CREATE TABLE IF NOT EXISTS mouvements_stock (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    piece_id      INT UNSIGNED NOT NULL,
    type          ENUM('entree', 'sortie') NOT NULL,
    quantite      INT UNSIGNED NOT NULL,
    prix_unitaire DECIMAL(10,3) NOT NULL DEFAULT 0.000,       -- prix au moment du mouvement (coût de l'intervention)
    entretien_id  INT UNSIGNED NULL,
    auteur_id     INT NULL,
    commentaire   VARCHAR(255) NOT NULL DEFAULT '',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_mouvements_piece (piece_id, id),
    KEY idx_mouvements_entretien (entretien_id),
    CONSTRAINT fk_mouvements_piece
        FOREIGN KEY (piece_id) REFERENCES pieces (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_mouvements_entretien
        FOREIGN KEY (entretien_id) REFERENCES entretiens (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_mouvements_auteur
        FOREIGN KEY (auteur_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pièces d'exemple (facultatif)
INSERT IGNORE INTO pieces (reference, nom, description, quantite, seuil_alerte, prix_unitaire, emplacement) VALUES
('MOT-BAR-01', 'Moteur de barrière', 'Moteur 24 V pour barrière automatique', 3, 2, 185.000, 'Local technique A1'),
('LED-50W',    'Projecteur LED 50 W', 'Éclairage extérieur parking',           12, 5, 42.500,  'Local technique B2'),
('CAM-IP-02',  'Caméra IP', 'Caméra de surveillance 2 MP',                      1, 2, 120.000, 'Armoire sécurité'),
('FUS-10A',    'Fusible 10 A', 'Lot de fusibles',                                0, 10, 0.800,  'Tiroir 3');
