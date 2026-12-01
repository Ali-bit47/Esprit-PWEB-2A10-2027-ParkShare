-- ParkShare : tables du module Gestion du matériel et des catégories.
-- À exécuter après database/parkshare.sql dans la base parkshare.

USE parkshare;

CREATE TABLE IF NOT EXISTS categories_materiel (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom         VARCHAR(80) NOT NULL,
    description VARCHAR(500) NOT NULL DEFAULT '',
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_categories_materiel_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS materiel (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference    VARCHAR(40) NOT NULL,
    nom          VARCHAR(100) NOT NULL,
    description  TEXT NOT NULL,
    categorie_id INT UNSIGNED NOT NULL,
    quantite     INT UNSIGNED NOT NULL DEFAULT 0,
    etat         ENUM('en_service', 'en_panne', 'hors_service') NOT NULL DEFAULT 'en_service',
    emplacement  VARCHAR(120) NOT NULL DEFAULT '',
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_materiel_reference (reference),
    KEY idx_materiel_categorie (categorie_id),
    KEY idx_materiel_etat (etat),
    CONSTRAINT fk_materiel_categorie
        FOREIGN KEY (categorie_id) REFERENCES categories_materiel (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;