-- Module Événements : à exécuter après database/parkshare.sql.
-- Les réservations d'événement sont indépendantes des réservations de parking.
USE parkshare;

CREATE TABLE IF NOT EXISTS evenements (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titre           VARCHAR(150) NOT NULL,
    description     TEXT NOT NULL,
    lieu            VARCHAR(200) NOT NULL,
    date_debut      DATETIME NOT NULL,
    date_fin        DATETIME NOT NULL,
    capacite        INT UNSIGNED NOT NULL,
    statut          ENUM('brouillon', 'publie', 'annule') NOT NULL DEFAULT 'brouillon',
    created_by      INT NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_evenements_statut_date (statut, date_debut),
    CONSTRAINT fk_evenements_created_by
        FOREIGN KEY (created_by) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reservations_evenements (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    evenement_id        INT UNSIGNED NOT NULL,
    user_id             INT NOT NULL,
    statut              ENUM('confirmee', 'annulee') NOT NULL DEFAULT 'confirmee',
    date_reservation    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_reservation_evenement_user (evenement_id, user_id),
    INDEX idx_reservation_evenement_statut (evenement_id, statut),
    INDEX idx_reservation_evenement_user (user_id, date_reservation),
    CONSTRAINT fk_reservation_evenement_event
        FOREIGN KEY (evenement_id) REFERENCES evenements (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_reservation_evenement_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
