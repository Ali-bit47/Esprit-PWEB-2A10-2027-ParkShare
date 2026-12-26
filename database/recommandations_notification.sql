-- ============================================================
-- ParkShare : notification email des recommandations (Mehdi)
-- Migration SÛRE et ADDITIVE (ALTER TABLE ADD COLUMN IF NOT EXISTS).
-- À exécuter dans phpMyAdmin (onglet SQL) ou :
--   mysql -u root -p parkshare < database/recommandations_notification.sql
-- Ne modifie ni ne supprime l'existant.
-- ============================================================

USE parkshare;

-- Adresse email du client qui soumet la recommandation
ALTER TABLE recommandation
    ADD COLUMN email VARCHAR(150) NOT NULL AFTER description;

-- Indique si l'email de confirmation d'acceptation a déjà été envoyé
ALTER TABLE recommandation
    ADD COLUMN email_notifie TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER email;

-- Index pour retrouver rapidement les recommandations non notifiées
ALTER TABLE recommandation
    ADD INDEX idx_reco_email_notifie (email_notifie);
