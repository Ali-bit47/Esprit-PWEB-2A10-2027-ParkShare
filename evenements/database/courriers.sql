CREATE TABLE IF NOT EXISTS courriers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(40) NOT NULL,
    destinataire VARCHAR(254) NOT NULL,
    donnees MEDIUMTEXT NOT NULL,
    cle CHAR(64) NOT NULL UNIQUE,
    cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    valable_jusqua DATETIME NOT NULL,
    essais TINYINT UNSIGNED NOT NULL DEFAULT 0,
    prochain_essai DATETIME NULL,
    envoye_le DATETIME NULL,
    KEY a_envoyer (envoye_le, valable_jusqua)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
