USE parkshare;

CREATE TABLE IF NOT EXISTS entretiens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reporter_id INT NULL,
    technicien_id INT NULL,
    titre VARCHAR(120) NOT NULL,
    description TEXT NOT NULL,
    emplacement VARCHAR(160) NOT NULL,
    categorie ENUM('materiel', 'securite', 'infrastructure', 'autre') NOT NULL DEFAULT 'autre',
    priorite ENUM('basse', 'normale', 'haute') NOT NULL DEFAULT 'normale',
    statut ENUM('nouveau', 'assigne', 'en_cours', 'en_attente', 'termine') NOT NULL DEFAULT 'nouveau',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_entretiens_reporter_created (reporter_id, created_at),
    INDEX idx_entretiens_technicien_status (technicien_id, statut),
    INDEX idx_entretiens_status_created (statut, created_at),
    CONSTRAINT fk_entretiens_reporter FOREIGN KEY (reporter_id)
        REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_entretiens_technicien FOREIGN KEY (technicien_id)
        REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS traitements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    entretien_id INT NOT NULL,
    auteur_id INT NULL,
    description TEXT NOT NULL,
    ancien_statut ENUM('nouveau', 'assigne', 'en_cours', 'en_attente', 'termine') NOT NULL,
    nouveau_statut ENUM('nouveau', 'assigne', 'en_cours', 'en_attente', 'termine') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_traitements_entretien_created (entretien_id, created_at),
    CONSTRAINT fk_traitements_entretien FOREIGN KEY (entretien_id)
        REFERENCES entretiens(id) ON DELETE CASCADE,
    CONSTRAINT fk_traitements_auteur FOREIGN KEY (auteur_id)
        REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
