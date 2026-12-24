USE parkshare;

DROP TABLE IF EXISTS reservations_parking;
DROP TABLE IF EXISTS plan_elements;
DROP TABLE IF EXISTS places_parking;
DROP TABLE IF EXISTS parkings;

CREATE TABLE parkings (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    owner_id        INT NULL,
    nom             VARCHAR(120) NOT NULL,
    adresse         VARCHAR(200) NOT NULL,
    quartier        VARCHAR(100) NOT NULL,
    ville           VARCHAR(80)  NOT NULL DEFAULT 'Tunis',
    type            ENUM('couvert','exterieur','garage','entreprise') NOT NULL DEFAULT 'exterieur',
    prix_heure      DECIMAL(6,2) NOT NULL,
    latitude        DECIMAL(10,7) NULL,
    longitude       DECIMAL(10,7) NULL,
    garde           TINYINT(1) NOT NULL DEFAULT 0,
    description     TEXT NULL,
    photo           VARCHAR(40) NULL,
    grille_lignes   TINYINT UNSIGNED NOT NULL DEFAULT 0,
    grille_colonnes TINYINT UNSIGNED NOT NULL DEFAULT 0,
    row_labels      VARCHAR(255) NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_parkings_owner (owner_id),
    INDEX idx_parkings_recherche (ville, quartier),
    CONSTRAINT fk_parking_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE places_parking (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    parking_id  INT NOT NULL,
    numero      VARCHAR(10) NOT NULL,
    type        ENUM('standard','pmr','electrique','moto') NOT NULL DEFAULT 'standard',
    statut      ENUM('actif','inactif') NOT NULL DEFAULT 'actif',
    prix_heure  DECIMAL(6,2) NULL,
    ligne       TINYINT UNSIGNED NOT NULL,
    colonne     TINYINT UNSIGNED NOT NULL,
    UNIQUE KEY uq_place_numero (parking_id, numero),
    UNIQUE KEY uq_place_case (parking_id, ligne, colonne),
    CONSTRAINT fk_place_parking FOREIGN KEY (parking_id) REFERENCES parkings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE plan_elements (
    parking_id  INT NOT NULL,
    ligne       TINYINT UNSIGNED NOT NULL,
    colonne     TINYINT UNSIGNED NOT NULL,
    kind        ENUM('entree','sortie','allee') NOT NULL,
    PRIMARY KEY (parking_id, ligne, colonne),
    CONSTRAINT fk_element_parking FOREIGN KEY (parking_id) REFERENCES parkings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reservations_parking (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    reference   CHAR(16) NOT NULL UNIQUE,
    place_id    INT NOT NULL,
    user_id     INT NOT NULL,
    nom_client  VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL,
    telephone   VARCHAR(20)  NOT NULL,
    plaque      VARCHAR(15)  NOT NULL,
    debut       DATETIME NOT NULL,
    fin         DATETIME NOT NULL,
    prix_total  DECIMAL(8,2) NOT NULL,
    statut      ENUM('confirmee','annulee') NOT NULL DEFAULT 'confirmee',
    arrivee_le  DATETIME NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_resa_dispo (place_id, statut, debut, fin),
    INDEX idx_resa_user (user_id),
    CONSTRAINT fk_resa_place FOREIGN KEY (place_id) REFERENCES places_parking(id) ON DELETE CASCADE,
    CONSTRAINT fk_resa_user  FOREIGN KEY (user_id)  REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO parkings (owner_id, nom, adresse, quartier, ville, type, prix_heure, latitude, longitude, garde, description, grille_lignes, grille_colonnes, row_labels)
SELECT u.id, 'Résidence Les Jardins du Lac', 'Rue du Lac Biwa', 'Les Berges du Lac 1', 'Tunis', 'couvert', 2.50, 36.8330000, 10.2290000, 1, 'Parking couvert et surveillé, accès par barrière.', 5, 9, '["", "A", "", "B", "C"]'
FROM users u WHERE u.email = 'proprietaire@parkshare.tn';
INSERT INTO places_parking (parking_id, numero, type, statut, prix_heure, ligne, colonne) VALUES
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'A1', 'standard', 'actif', NULL, 2, 1),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'A2', 'standard', 'actif', NULL, 2, 2),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'A3', 'standard', 'actif', NULL, 2, 3),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'A4', 'standard', 'actif', NULL, 2, 4),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'A5', 'standard', 'actif', NULL, 2, 5),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'A6', 'standard', 'actif', NULL, 2, 6),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'A7', 'electrique', 'actif', 4.00, 2, 7),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'A8', 'electrique', 'actif', 4.00, 2, 8),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'A9', 'pmr', 'actif', 2.00, 2, 9),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'B1', 'standard', 'actif', NULL, 4, 1),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'B2', 'standard', 'actif', NULL, 4, 2),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'B3', 'standard', 'actif', NULL, 4, 3),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'B4', 'standard', 'actif', NULL, 4, 4),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'B5', 'standard', 'actif', NULL, 4, 5),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'B6', 'standard', 'actif', NULL, 4, 6),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'B7', 'moto', 'actif', 1.50, 4, 7),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'B8', 'moto', 'actif', 1.50, 4, 8),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'B9', 'standard', 'inactif', NULL, 4, 9),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'C1', 'standard', 'actif', NULL, 5, 1),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'C2', 'standard', 'actif', NULL, 5, 2),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'C3', 'standard', 'actif', NULL, 5, 3),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'C4', 'standard', 'actif', NULL, 5, 4),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'C5', 'standard', 'actif', NULL, 5, 5),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'C6', 'standard', 'actif', NULL, 5, 6),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'C7', 'standard', 'actif', NULL, 5, 7),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 'C8', 'standard', 'actif', NULL, 5, 8);
INSERT INTO plan_elements (parking_id, ligne, colonne, kind) VALUES
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 1, 1, 'entree'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 1, 2, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 1, 3, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 1, 4, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 1, 5, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 1, 6, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 1, 7, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 1, 8, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 1, 9, 'sortie'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 3, 1, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 3, 2, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 3, 3, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 3, 4, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 3, 5, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 3, 6, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 3, 7, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 3, 8, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Résidence Les Jardins du Lac'), 3, 9, 'allee');

INSERT INTO parkings (owner_id, nom, adresse, quartier, ville, type, prix_heure, latitude, longitude, garde, description, grille_lignes, grille_colonnes, row_labels)
SELECT u.id, 'Garage privé Ennasr 2', 'Avenue Ennasr', 'Ennasr', 'Tunis', 'garage', 2.00, 36.8480000, 10.1600000, 0, 'Garage fermé, accès par digicode.', 4, 7, '["", "A", "", "B"]'
FROM users u WHERE u.email = 'amine.jlassi@gmail.com';
INSERT INTO places_parking (parking_id, numero, type, statut, prix_heure, ligne, colonne) VALUES
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 'A1', 'standard', 'actif', NULL, 2, 1),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 'A2', 'standard', 'actif', NULL, 2, 2),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 'A3', 'standard', 'actif', NULL, 2, 3),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 'A4', 'standard', 'actif', NULL, 2, 4),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 'A5', 'pmr', 'actif', 1.50, 2, 5),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 'A6', 'pmr', 'actif', 1.50, 2, 6),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 'A7', 'electrique', 'actif', 3.50, 2, 7),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 'B1', 'standard', 'actif', NULL, 4, 1),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 'B2', 'standard', 'actif', NULL, 4, 2),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 'B3', 'standard', 'actif', NULL, 4, 3),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 'B4', 'standard', 'actif', NULL, 4, 4),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 'B5', 'standard', 'actif', NULL, 4, 5),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 'B6', 'standard', 'actif', NULL, 4, 6);
INSERT INTO plan_elements (parking_id, ligne, colonne, kind) VALUES
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 1, 1, 'entree'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 1, 2, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 1, 3, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 1, 4, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 1, 5, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 1, 6, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 1, 7, 'sortie'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 3, 1, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 3, 2, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 3, 3, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 3, 4, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 3, 5, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 3, 6, 'allee'),
  ((SELECT MAX(id) FROM parkings WHERE nom = 'Garage privé Ennasr 2'), 3, 7, 'allee');
