-- ============================================================
-- ParkShare : extension du module « Gestion des prestataires et des services » (Mehdi)
-- Recommandations de services par les utilisateurs + workflow d'approbation.
-- Migration SÛRE et ADDITIVE (CREATE TABLE IF NOT EXISTS).
-- À exécuter dans phpMyAdmin (onglet SQL) ou :
--   mysql -u root -p parkshare < database/recommandations.sql
-- Ne modifie ni ne supprime l'existant.
-- ============================================================

CREATE DATABASE IF NOT EXISTS parkshare CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE parkshare;

-- Recommandation d'un nouveau service, soumise par un utilisateur (Front Office),
-- modérée par un administrateur ou un technicien (Back Office).
CREATE TABLE IF NOT EXISTS recommandation (
    id                      INT AUTO_INCREMENT PRIMARY KEY,
    user_id                 INT NOT NULL,                    -- auteur de la recommandation
    titre                   VARCHAR(120) NOT NULL,           -- service suggéré
    description             TEXT NOT NULL,
    statut                  ENUM('en_attente', 'approuvee', 'rejetee') NOT NULL DEFAULT 'en_attente',
    commentaire_relecteur   TEXT NULL,                       -- obligatoire en cas de rejet (contrôleur)
    relecteur_id            INT NULL,                        -- admin/technicien ayant tranché
    service_id              INT NULL,                        -- service lié ou créé à l'approbation
    reviewed_at             DATETIME NULL,                   -- date de la décision
    created_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at              TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_reco_user (user_id),
    INDEX idx_reco_statut (statut),
    INDEX idx_reco_relecteur (relecteur_id),
    INDEX idx_reco_service (service_id),
    CONSTRAINT fk_reco_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_reco_relecteur
        FOREIGN KEY (relecteur_id) REFERENCES users (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
    CONSTRAINT fk_reco_service
        FOREIGN KEY (service_id) REFERENCES service (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;