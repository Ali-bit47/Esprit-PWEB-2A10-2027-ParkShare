CREATE DATABASE IF NOT EXISTS parkshare_demo_evenements CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE parkshare_demo_evenements;

CREATE TABLE IF NOT EXISTS evenements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(150) NOT NULL,
    lieu VARCHAR(150) NOT NULL,
    date_debut DATETIME NOT NULL,
    capacite INT UNSIGNED NOT NULL CHECK (capacite > 0),
    statut ENUM('brouillon', 'publie', 'annule') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    evenement_id INT UNSIGNED NOT NULL,
    participant ENUM('Amina', 'Youssef') NOT NULL,
    statut ENUM('confirmee', 'annulee') NOT NULL,
    UNIQUE (evenement_id, participant),
    FOREIGN KEY (evenement_id) REFERENCES evenements(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

ALTER TABLE evenements ADD COLUMN IF NOT EXISTS image_url VARCHAR(2048) NOT NULL DEFAULT '';

ALTER TABLE reservations MODIFY COLUMN statut ENUM('confirmee', 'annulee', 'en_attente') NOT NULL;
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS attente_depuis DATETIME(6) NULL;

CREATE TABLE IF NOT EXISTS parkings_demo (
    id INT UNSIGNED PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    niveaux TINYINT UNSIGNED NOT NULL
) ENGINE=InnoDB;
INSERT IGNORE INTO parkings_demo (id,nom,niveaux) VALUES (1,'Parking extérieur',1),(2,'Parking à étages',3);

CREATE TABLE IF NOT EXISTS quotas_parking (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    evenement_id INT UNSIGNED NOT NULL UNIQUE,
    parking_id INT UNSIGNED NOT NULL,
    debut DATETIME NOT NULL,
    fin DATETIME NOT NULL,
    lien CHAR(48) NOT NULL UNIQUE,
    FOREIGN KEY (evenement_id) REFERENCES evenements(id) ON DELETE CASCADE,
    FOREIGN KEY (parking_id) REFERENCES parkings_demo(id),
    INDEX (parking_id,debut,fin)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS places_evenement (
    quota_id INT UNSIGNED NOT NULL,
    niveau TINYINT UNSIGNED NOT NULL,
    numero TINYINT UNSIGNED NOT NULL,
    invite VARCHAR(100) NULL,
    cle_invite CHAR(48) NULL,
    PRIMARY KEY (quota_id,niveau,numero),
    UNIQUE (quota_id,cle_invite),
    FOREIGN KEY (quota_id) REFERENCES quotas_parking(id) ON DELETE CASCADE
) ENGINE=InnoDB;

ALTER TABLE evenements MODIFY COLUMN statut ENUM('brouillon','publie','annule','a_valider') NOT NULL;
ALTER TABLE evenements ADD COLUMN IF NOT EXISTS propose_par VARCHAR(100) NULL;


ALTER TABLE parkings_demo ADD COLUMN IF NOT EXISTS ville VARCHAR(100) NULL;
UPDATE parkings_demo SET ville='Tunis' WHERE id IN (1,2) AND ville IS NULL;
INSERT IGNORE INTO parkings_demo (id,nom,niveaux,ville) VALUES
(3,'Ariana Centre · extérieur',1,'Ariana'),
(4,'Ariana Ennasr · à étages',3,'Ariana'),
(5,'Sousse Centre · extérieur',1,'Sousse'),
(6,'Sousse Corniche · à étages',3,'Sousse'),
(7,'Sfax Centre · extérieur',1,'Sfax'),
(8,'Sfax Médina · à étages',3,'Sfax');
ALTER TABLE evenements ADD COLUMN IF NOT EXISTS date_fin DATETIME NULL;
ALTER TABLE evenements ADD COLUMN IF NOT EXISTS parking_propose_id INT UNSIGNED NULL;

ALTER TABLE reservations ADD COLUMN IF NOT EXISTS prenom VARCHAR(80) NULL;
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS nom VARCHAR(80) NULL;
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS telephone VARCHAR(20) NULL;
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS quantite SMALLINT UNSIGNED NOT NULL DEFAULT 1;
