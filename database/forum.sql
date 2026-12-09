USE parkshare;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS forums (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE,
    description VARCHAR(500) NOT NULL DEFAULT '',
    status ENUM('open', 'closed') NOT NULL DEFAULT 'open',
    created_by INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_forums_created_by FOREIGN KEY (created_by)
        REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @forum_status_ddl = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'forums' AND COLUMN_NAME = 'status') = 0,
    'ALTER TABLE forums ADD COLUMN status ENUM(''open'', ''closed'') NOT NULL DEFAULT ''open'' AFTER description',
    'SELECT 1'
);
PREPARE forum_status_stmt FROM @forum_status_ddl;
EXECUTE forum_status_stmt;
DEALLOCATE PREPARE forum_status_stmt;

CREATE TABLE IF NOT EXISTS publications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    forum_id INT NOT NULL,
    user_id INT NOT NULL,
    title VARCHAR(160) NOT NULL,
    content TEXT NOT NULL,
    status ENUM('published', 'pending', 'hidden') NOT NULL DEFAULT 'published',
    moderation_reason VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_publications_forum_created (forum_id, created_at),
    INDEX idx_publications_user_created (user_id, created_at),
    INDEX idx_publications_status (status),
    CONSTRAINT fk_publications_forum FOREIGN KEY (forum_id)
        REFERENCES forums(id) ON DELETE RESTRICT,
    CONSTRAINT fk_publications_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE publications
    MODIFY COLUMN status ENUM('published', 'pending', 'hidden') NOT NULL DEFAULT 'published';

SET @publication_reason_ddl = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'publications' AND COLUMN_NAME = 'moderation_reason') = 0,
    'ALTER TABLE publications ADD COLUMN moderation_reason VARCHAR(255) NULL AFTER status',
    'SELECT 1'
);
PREPARE publication_reason_stmt FROM @publication_reason_ddl;
EXECUTE publication_reason_stmt;
DEALLOCATE PREPARE publication_reason_stmt;

CREATE TABLE IF NOT EXISTS publication_reports (
    publication_id INT NOT NULL,
    user_id INT NOT NULL,
    reason ENUM('spam', 'insulte', 'arnaque', 'hors_sujet') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (publication_id, user_id),
    CONSTRAINT fk_reports_publication FOREIGN KEY (publication_id)
        REFERENCES publications(id) ON DELETE CASCADE,
    CONSTRAINT fk_reports_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO forums (name, description, status, created_by, created_at) VALUES
('Annonces ParkShare', 'Informations officielles de l’équipe ParkShare : nouveautés, règles du forum et maintenance.', 'closed', (SELECT id FROM users WHERE email = 'admin@parkshare.tn'), NOW() - INTERVAL 40 DAY),
('Conseils & entraide', 'Posez vos questions et partagez vos astuces pour vous garer facilement à Tunis.', 'open', (SELECT id FROM users WHERE email = 'admin@parkshare.tn'), NOW() - INTERVAL 38 DAY),
('Propriétaires de places', 'Tarifs, accès, sécurité : échanges entre propriétaires qui louent leurs places.', 'open', (SELECT id FROM users WHERE email = 'admin@parkshare.tn'), NOW() - INTERVAL 30 DAY),
('Événements & stationnement', 'Matchs, concerts, salons : organisez votre stationnement les jours d’affluence.', 'open', (SELECT id FROM users WHERE email = 'admin@parkshare.tn'), NOW() - INTERVAL 20 DAY);

INSERT INTO publications (forum_id, user_id, title, content, status, moderation_reason, created_at)
SELECT f.id, u.id, s.title, s.content, s.status, s.moderation_reason, s.created_at
FROM (
    SELECT 'Annonces ParkShare' AS forum_name, 'admin@parkshare.tn' AS author_email,
        'Bienvenue sur le forum ParkShare' AS title,
        'Merci de rester courtois. Ne partagez pas vos coordonnées : les réservations et les paiements passent toujours par ParkShare. Les publications signalées plusieurs fois sont masquées en attendant une modération.' AS content,
        'published' AS status, NULL AS moderation_reason, NOW() - INTERVAL 39 DAY AS created_at
    UNION ALL
    SELECT 'Conseils & entraide', 'client@parkshare.tn',
        'Se garer aux Berges du Lac le samedi',
        'Le samedi après-midi, les rues autour du Lac 2 sont saturées. Réserver une place privée la veille sur ParkShare m’a fait gagner beaucoup de temps.',
        'published', NULL, NOW() - INTERVAL 12 DAY
    UNION ALL
    SELECT 'Conseils & entraide', 'nour.ayari@gmail.com',
        'Parking couvert près de l’avenue Habib Bourguiba ?',
        'Je travaille au centre-ville de Tunis. Quelqu’un connaît une place couverte disponible en semaine, de 8 h à 17 h ?',
        'published', NULL, NOW() - INTERVAL 5 DAY
    UNION ALL
    SELECT 'Propriétaires de places', 'proprietaire@parkshare.tn',
        'Quel tarif horaire à Ennasr ?',
        'Je loue une place couverte à Ennasr 2. Quel prix horaire pratiquez-vous dans le quartier pour rester attractif ?',
        'published', NULL, NOW() - INTERVAL 6 DAY
    UNION ALL
    SELECT 'Propriétaires de places', 'amine.jlassi@gmail.com',
        'Place à louer moins cher en direct',
        'Contactez-moi directement au 24 567 890 pour une place à La Marsa, c’est moins cher qu’en passant par le site.',
        'pending', 'Coordonnées personnelles détectées (numéro de téléphone).', NOW() - INTERVAL 1 DAY
    UNION ALL
    SELECT 'Événements & stationnement', 'client@parkshare.tn',
        'Stationnement pour le match au stade de Radès',
        'Pour le prochain match, arrivez au moins deux heures avant le coup d’envoi. Les places réservées sur ParkShare près de l’entrée nord partent vite.',
        'published', NULL, NOW() - INTERVAL 3 DAY
    UNION ALL
    SELECT 'Événements & stationnement', 'nour.ayari@gmail.com',
        'Promo voitures d’occasion pas chères',
        'Vente de voitures d’occasion pas chères, venez nombreux à notre showroom ce week-end, remises exceptionnelles !',
        'hidden', 'Masquée automatiquement après 3 signalements.', NOW() - INTERVAL 2 DAY
) AS s
INNER JOIN forums f ON f.name = s.forum_name
INNER JOIN users u ON u.email = s.author_email
LEFT JOIN publications p ON p.forum_id = f.id AND p.user_id = u.id AND p.title = s.title
WHERE p.id IS NULL;

INSERT IGNORE INTO publication_reports (publication_id, user_id, reason)
SELECT p.id, u.id, s.reason
FROM (
    SELECT 'Promo voitures d’occasion pas chères' AS title, 'client@parkshare.tn' AS user_email, 'spam' AS reason
    UNION ALL
    SELECT 'Promo voitures d’occasion pas chères', 'proprietaire@parkshare.tn', 'hors_sujet'
    UNION ALL
    SELECT 'Promo voitures d’occasion pas chères', 'amine.jlassi@gmail.com', 'spam'
    UNION ALL
    SELECT 'Quel tarif horaire à Ennasr ?', 'client@parkshare.tn', 'hors_sujet'
) AS s
INNER JOIN publications p ON p.title = s.title
INNER JOIN users u ON u.email = s.user_email;


SET @publication_image_ddl = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'publications' AND COLUMN_NAME = 'image') = 0,
    'ALTER TABLE publications ADD COLUMN image VARCHAR(255) NULL AFTER content',
    'SELECT 1'
);
PREPARE publication_image_stmt FROM @publication_image_ddl;
EXECUTE publication_image_stmt;
DEALLOCATE PREPARE publication_image_stmt;

CREATE TABLE IF NOT EXISTS publication_likes (
    publication_id INT NOT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (publication_id, user_id),
    CONSTRAINT fk_likes_publication FOREIGN KEY (publication_id)
        REFERENCES publications(id) ON DELETE CASCADE,
    CONSTRAINT fk_likes_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS publication_comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    publication_id INT NOT NULL,
    user_id INT NOT NULL,
    content VARCHAR(1000) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_comments_publication_created (publication_id, created_at),
    INDEX idx_comments_user_created (user_id, created_at),
    CONSTRAINT fk_comments_publication FOREIGN KEY (publication_id)
        REFERENCES publications(id) ON DELETE CASCADE,
    CONSTRAINT fk_comments_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO publication_likes (publication_id, user_id)
SELECT p.id, u.id
FROM (
    SELECT 'Se garer aux Berges du Lac le samedi' AS title, 'nour.ayari@gmail.com' AS user_email
    UNION ALL SELECT 'Se garer aux Berges du Lac le samedi', 'proprietaire@parkshare.tn'
    UNION ALL SELECT 'Se garer aux Berges du Lac le samedi', 'amine.jlassi@gmail.com'
    UNION ALL SELECT 'Stationnement pour le match au stade de Radès', 'nour.ayari@gmail.com'
    UNION ALL SELECT 'Quel tarif horaire à Ennasr ?', 'amine.jlassi@gmail.com'
    UNION ALL SELECT 'Bienvenue sur le forum ParkShare', 'client@parkshare.tn'
) AS s
INNER JOIN publications p ON p.title = s.title
INNER JOIN users u ON u.email = s.user_email;

INSERT INTO publication_comments (publication_id, user_id, content, created_at)
SELECT p.id, u.id, s.content, s.created_at
FROM (
    SELECT 'Se garer aux Berges du Lac le samedi' AS title, 'nour.ayari@gmail.com' AS user_email,
        'Merci pour l’astuce, je vais essayer samedi prochain !' AS content, NOW() - INTERVAL 11 DAY AS created_at
    UNION ALL SELECT 'Se garer aux Berges du Lac le samedi', 'proprietaire@parkshare.tn',
        'J’ai deux places couvertes au Lac 2, elles sont sur ParkShare.', NOW() - INTERVAL 10 DAY
    UNION ALL SELECT 'Quel tarif horaire à Ennasr ?', 'amine.jlassi@gmail.com',
        'À La Marsa je loue à 2 dinars de l’heure, ça part bien.', NOW() - INTERVAL 5 DAY
) AS s
INNER JOIN publications p ON p.title = s.title
INNER JOIN users u ON u.email = s.user_email
LEFT JOIN publication_comments c ON c.publication_id = p.id AND c.user_id = u.id AND c.content = s.content
WHERE c.id IS NULL;
