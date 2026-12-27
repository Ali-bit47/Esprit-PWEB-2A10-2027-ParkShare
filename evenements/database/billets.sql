-- Un billet par place pour les réservations de plusieurs places. Peut être relancé sans effacer de données.
CREATE TABLE IF NOT EXISTS billets_places (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT UNSIGNED NOT NULL,
    rang SMALLINT UNSIGNED NOT NULL,
    niveau TINYINT UNSIGNED NULL,
    numero TINYINT UNSIGNED NULL,
    code CHAR(32) NOT NULL UNIQUE,
    arrive_le DATETIME NULL,
    UNIQUE (reservation_id, rang),
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
