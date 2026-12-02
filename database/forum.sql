-- Forum categories and user publications.
-- Import after database/parkshare.sql so the shared users table exists.
USE parkshare;

CREATE TABLE IF NOT EXISTS forums (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE,
    description VARCHAR(500) NOT NULL DEFAULT '',
    created_by INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_forums_created_by FOREIGN KEY (created_by)
        REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS publications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    forum_id INT NOT NULL,
    user_id INT NOT NULL,
    title VARCHAR(160) NOT NULL,
    content TEXT NOT NULL,
    status ENUM('published', 'hidden') NOT NULL DEFAULT 'published',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_publications_forum_created (forum_id, created_at),
    INDEX idx_publications_user (user_id),
    INDEX idx_publications_status (status),
    CONSTRAINT fk_publications_forum FOREIGN KEY (forum_id)
        REFERENCES forums(id) ON DELETE RESTRICT,
    CONSTRAINT fk_publications_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO forums (name, description) VALUES
    ('Conseils & entraide', 'Posez vos questions et partagez vos conseils de stationnement.'),
    ('Actualités', 'Nouveautés et informations utiles autour du stationnement.'),
    ('Expériences', 'Racontez vos expériences et échangez avec la communauté.');
