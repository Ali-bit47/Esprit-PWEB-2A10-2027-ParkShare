-- ParkShare : tables du module Entretien du matériel (signalement, traitement, suivi).
-- À exécuter après database/parkshare.sql et database/materiel.sql dans la base parkshare.

USE parkshare;

-- Éléments du parking qui peuvent tomber en panne (ce que le client signale : barrière, caméra, route…).
-- À ne pas confondre avec la table `materiel` : le matériel est l'outillage que le technicien utilise pour réparer.
CREATE TABLE IF NOT EXISTS equipements (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom        VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_equipements_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO equipements (nom) VALUES
('Barrière'), ('Caméra de surveillance'), ('Route / chaussée'), ('Éclairage'), ('Portail'),
('Borne de paiement'), ('Panneau de signalisation'), ('Interphone'), ('Capteur de place'),
('Clôture / mur'), ('Marquage au sol'), ('Autre');

-- Signalement / demande d'entretien sur un élément du parking
CREATE TABLE IF NOT EXISTS entretiens (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    equipement_id INT UNSIGNED NOT NULL,
    demandeur_id  INT NULL,                       -- utilisateur ayant signalé (NULL si compte supprimé)
    technicien_id INT NULL,                       -- technicien assigné (NULL = non assigné)
    lieu          VARCHAR(100) NOT NULL DEFAULT '',   -- où se trouve le problème : jardin, parking, entrée…
    titre         VARCHAR(120) NOT NULL,
    description   TEXT NOT NULL,
    priorite      ENUM('basse', 'normale', 'haute', 'urgente') NOT NULL DEFAULT 'normale',
    statut        ENUM('en_attente', 'en_cours', 'traite', 'annule') NOT NULL DEFAULT 'en_attente',
    resultat      ENUM('repare', 'hors_service') NULL DEFAULT NULL,   -- renseigné à la clôture (statut « traité »)
    date_debut    DATETIME NULL DEFAULT NULL,
    date_cloture  DATETIME NULL DEFAULT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    -- liste filtrée par statut, triée par priorité puis ancienneté
    KEY idx_entretiens_statut_priorite (statut, priorite, created_at),
    KEY idx_entretiens_equipement (equipement_id, statut),
    KEY idx_entretiens_technicien (technicien_id, statut),
    KEY idx_entretiens_demandeur (demandeur_id),
    KEY idx_entretiens_cloture (date_cloture),
    CONSTRAINT fk_entretiens_equipement
        FOREIGN KEY (equipement_id) REFERENCES equipements (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_entretiens_demandeur
        FOREIGN KEY (demandeur_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_entretiens_technicien
        FOREIGN KEY (technicien_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Historique du suivi : une ligne par changement de statut
CREATE TABLE IF NOT EXISTS entretien_historique (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    entretien_id   INT UNSIGNED NOT NULL,
    auteur_id      INT NULL,
    ancien_statut  ENUM('en_attente', 'en_cours', 'traite', 'annule') NULL DEFAULT NULL,
    nouveau_statut ENUM('en_attente', 'en_cours', 'traite', 'annule') NOT NULL,
    commentaire    VARCHAR(1000) NOT NULL DEFAULT '',
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_historique_entretien (entretien_id, id),
    CONSTRAINT fk_historique_entretien
        FOREIGN KEY (entretien_id) REFERENCES entretiens (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_historique_auteur
        FOREIGN KEY (auteur_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Matériel (outillage) choisi par le technicien quand il confirme la demande
CREATE TABLE IF NOT EXISTS entretien_materiel (
    entretien_id INT UNSIGNED NOT NULL,
    materiel_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (entretien_id, materiel_id),
    CONSTRAINT fk_em_entretien
        FOREIGN KEY (entretien_id) REFERENCES entretiens (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_em_materiel
        FOREIGN KEY (materiel_id) REFERENCES materiel (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Travaux effectués : ce que le technicien a fait pour réparer (CRUD dans « Mes interventions »)
CREATE TABLE IF NOT EXISTS entretien_travaux (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    entretien_id  INT UNSIGNED NOT NULL,
    technicien_id INT NULL,
    description   VARCHAR(1000) NOT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_travaux_entretien (entretien_id, id),
    CONSTRAINT fk_travaux_entretien
        FOREIGN KEY (entretien_id) REFERENCES entretiens (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_travaux_technicien
        FOREIGN KEY (technicien_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
