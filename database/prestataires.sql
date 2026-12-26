-- ============================================================
-- ParkShare : module « Gestion des prestataires et des services » (Mehdi)
-- Migration SÛRE et ADDITIVE (CREATE TABLE IF NOT EXISTS).
-- À exécuter dans phpMyAdmin (onglet SQL) ou :
--   mysql -u root -p parkshare < database/prestataires.sql
-- Ne modifie ni ne supprime l'existant.
-- ============================================================

CREATE DATABASE IF NOT EXISTS parkshare CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE parkshare;

-- Prestataires (fournisseurs de services externes)
CREATE TABLE IF NOT EXISTS prestataire (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nom             VARCHAR(120) NOT NULL,
    email           VARCHAR(150) NOT NULL UNIQUE,
    telephone       VARCHAR(20)  NOT NULL,
    adresse         VARCHAR(255) NULL,
    description     TEXT NULL,
    site_web        VARCHAR(255) NULL,
    statut          ENUM('actif', 'inactif') NOT NULL DEFAULT 'actif',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_prestataire_statut (statut),
    INDEX idx_prestataire_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Services proposés
CREATE TABLE IF NOT EXISTS service (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nom             VARCHAR(120) NOT NULL,
    description     TEXT NULL,
    prix            DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    unite           VARCHAR(30) NOT NULL DEFAULT 'forfait',  -- ex: 'heure', 'forfait', 'jour'
    statut          ENUM('actif', 'inactif') NOT NULL DEFAULT 'actif',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_service_statut (statut),
    INDEX idx_service_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table d'association many-to-many : prestataire_service
CREATE TABLE IF NOT EXISTS prestataire_service (
    prestataire_id  INT NOT NULL,
    service_id      INT NOT NULL,
    prix_specifique DECIMAL(10,2) NULL,  -- prix spécifique pour ce prestataire (optionnel)
    note            TEXT NULL,            -- notes sur cette association
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (prestataire_id, service_id),
    CONSTRAINT fk_ps_prestataire
        FOREIGN KEY (prestataire_id) REFERENCES prestataire (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_ps_service
        FOREIGN KEY (service_id) REFERENCES service (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;