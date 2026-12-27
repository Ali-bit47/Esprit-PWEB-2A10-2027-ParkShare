-- Module Événements et réservations (dossier evenements/) : sa base et 15 événements de démonstration à venir.
-- À importer dans phpMyAdmin après database/parkshare.sql, sur une installation neuve.

CREATE DATABASE IF NOT EXISTS parkshare_evenements CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE parkshare_evenements;

CREATE TABLE IF NOT EXISTS evenements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(150) NOT NULL,
    lieu VARCHAR(150) NOT NULL,
    date_debut DATETIME NOT NULL,
    capacite INT UNSIGNED NOT NULL CHECK (capacite > 0),
    statut ENUM('brouillon', 'publie', 'annule') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    evenement_id INT UNSIGNED NOT NULL,
    participant INT UNSIGNED NULL, -- id du compte dans parkshare.users
    statut ENUM('confirmee', 'annulee') NOT NULL,
    UNIQUE (evenement_id, participant),
    FOREIGN KEY (evenement_id) REFERENCES evenements(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

ALTER TABLE evenements ADD COLUMN IF NOT EXISTS image_url VARCHAR(2048) NOT NULL DEFAULT '';

ALTER TABLE reservations MODIFY COLUMN statut ENUM('confirmee', 'annulee', 'en_attente') NOT NULL;
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS attente_depuis DATETIME(6) NULL;

CREATE TABLE IF NOT EXISTS parkings_demo (
    id INT UNSIGNED PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    niveaux TINYINT UNSIGNED NOT NULL
) ENGINE=InnoDB;
INSERT IGNORE INTO parkings_demo (id,nom,niveaux) VALUES (1,'Parking extérieur',1),(2,'Parking à étages',3);

CREATE TABLE IF NOT EXISTS quotas_parking (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    evenement_id INT UNSIGNED NOT NULL UNIQUE,
    parking_id INT UNSIGNED NOT NULL,
    debut DATETIME NOT NULL,
    fin DATETIME NOT NULL,
    lien CHAR(48) NOT NULL UNIQUE,
    FOREIGN KEY (evenement_id) REFERENCES evenements(id) ON DELETE CASCADE,
    FOREIGN KEY (parking_id) REFERENCES parkings_demo(id),
    INDEX (parking_id,debut,fin)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS places_evenement (
    quota_id INT UNSIGNED NOT NULL,
    niveau TINYINT UNSIGNED NOT NULL,
    numero TINYINT UNSIGNED NOT NULL,
    invite VARCHAR(100) NULL,
    cle_invite CHAR(48) NULL,
    PRIMARY KEY (quota_id,niveau,numero),
    UNIQUE (quota_id,cle_invite),
    FOREIGN KEY (quota_id) REFERENCES quotas_parking(id) ON DELETE CASCADE
) ENGINE=InnoDB;

ALTER TABLE evenements MODIFY COLUMN statut ENUM('brouillon','publie','annule','a_valider') NOT NULL;
ALTER TABLE evenements ADD COLUMN IF NOT EXISTS propose_par INT UNSIGNED NULL;


ALTER TABLE parkings_demo ADD COLUMN IF NOT EXISTS ville VARCHAR(100) NULL;
UPDATE parkings_demo SET ville='Tunis' WHERE id IN (1,2) AND ville IS NULL;
INSERT IGNORE INTO parkings_demo (id,nom,niveaux,ville) VALUES
(3,'Ariana Centre · extérieur',1,'Ariana'),
(4,'Ariana Ennasr · à étages',3,'Ariana'),
(5,'Sousse Centre · extérieur',1,'Sousse'),
(6,'Sousse Corniche · à étages',3,'Sousse'),
(7,'Sfax Centre · extérieur',1,'Sfax'),
(8,'Sfax Médina · à étages',3,'Sfax');
ALTER TABLE evenements ADD COLUMN IF NOT EXISTS date_fin DATETIME NULL;
ALTER TABLE evenements ADD COLUMN IF NOT EXISTS parking_propose_id INT UNSIGNED NULL;

ALTER TABLE reservations ADD COLUMN IF NOT EXISTS prenom VARCHAR(80) NULL;
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS nom VARCHAR(80) NULL;
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS telephone VARCHAR(20) NULL;
ALTER TABLE reservations
 ADD COLUMN IF NOT EXISTS email VARCHAR(254) NULL,
 ADD COLUMN IF NOT EXISTS confirmation_due DATETIME NULL,
 ADD COLUMN IF NOT EXISTS confirmation_envoyee DATETIME NULL,
 ADD COLUMN IF NOT EXISTS rappel_envoye DATETIME NULL;
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS quantite SMALLINT UNSIGNED NOT NULL DEFAULT 1;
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
ALTER TABLE evenements ADD COLUMN IF NOT EXISTS adresse_lieu VARCHAR(200) NOT NULL DEFAULT '';
ALTER TABLE evenements ADD COLUMN IF NOT EXISTS latitude_lieu DECIMAL(9,6) NULL;
ALTER TABLE evenements ADD COLUMN IF NOT EXISTS longitude_lieu DECIMAL(9,6) NULL;
ALTER TABLE evenements ADD COLUMN IF NOT EXISTS categorie VARCHAR(16) NOT NULL DEFAULT '';
ALTER TABLE evenements ADD COLUMN IF NOT EXISTS motif_refus VARCHAR(500) NULL;
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS offre_jusqua DATETIME NULL;
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS places_separees TINYINT NOT NULL DEFAULT 1;
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS billet CHAR(32) NULL;
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS arrive_le DATETIME NULL;
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS archive_masquee TINYINT NOT NULL DEFAULT 0;
ALTER TABLE places_evenement ADD COLUMN IF NOT EXISTS reservation_id INT NULL;
ALTER TABLE quotas_parking ADD COLUMN IF NOT EXISTS acces_consigne VARCHAR(300) NOT NULL DEFAULT '';
ALTER TABLE quotas_parking ADD COLUMN IF NOT EXISTS acces_photo VARCHAR(2048) NOT NULL DEFAULT '';
ALTER TABLE places_evenement ADD COLUMN IF NOT EXISTS equipement VARCHAR(12) NOT NULL DEFAULT '';
ALTER TABLE quotas_parking ADD COLUMN IF NOT EXISTS total_millimes BIGINT UNSIGNED NULL;

ALTER TABLE evenements
    ADD COLUMN IF NOT EXISTS description VARCHAR(700) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS organisateur_public VARCHAR(100) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS infos_pratiques VARCHAR(400) NOT NULL DEFAULT '';


ALTER TABLE evenements ADD COLUMN IF NOT EXISTS options_publiques TEXT NULL;

-- Un billet par place pour les réservations de plusieurs places.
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

CREATE TABLE IF NOT EXISTS preferences_participants (
    participant INT UNSIGNED NOT NULL PRIMARY KEY,
    interets VARCHAR(255) NOT NULL DEFAULT '',
    gouts VARCHAR(200) NOT NULL DEFAULT '',
    modifie_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


USE parkshare_evenements;
SET @decalage_demo = DATEDIFF(CURRENT_DATE + INTERVAL 3 DAY, '2026-12-28');
START TRANSACTION;
INSERT IGNORE INTO parkings_demo (id,nom,niveaux,ville) VALUES ('2','Parking à étages','3','Tunis');
INSERT IGNORE INTO parkings_demo (id,nom,niveaux,ville) VALUES ('224646481','Tozeur · Parking Les Terrasses','3','Tozeur');
INSERT IGNORE INTO parkings_demo (id,nom,niveaux,ville) VALUES ('224648711','Tabarka · Parking Les Terrasses','3','Tabarka');
INSERT IGNORE INTO parkings_demo (id,nom,niveaux,ville) VALUES ('224649152','Sousse · Parking Les Oliviers','1','Sousse');
INSERT IGNORE INTO parkings_demo (id,nom,niveaux,ville) VALUES ('224674544','Sfax · Parking Les Arcades','1','Sfax');
INSERT IGNORE INTO parkings_demo (id,nom,niveaux,ville) VALUES ('224678151','Radès · Parking Les Terrasses','3','Radès');
INSERT IGNORE INTO parkings_demo (id,nom,niveaux,ville) VALUES ('224678152','Radès · Parking Les Oliviers','1','Radès');
INSERT IGNORE INTO parkings_demo (id,nom,niveaux,ville) VALUES ('224683696','Gabès · Parking Le Jardin','3','Gabès');
INSERT IGNORE INTO parkings_demo (id,nom,niveaux,ville) VALUES ('224685793','Nabeul · Parking L’Esplanade','2','Nabeul');
INSERT IGNORE INTO parkings_demo (id,nom,niveaux,ville) VALUES ('224727065','Bizerte · Parking Le Belvédère','1','Bizerte');
INSERT IGNORE INTO parkings_demo (id,nom,niveaux,ville) VALUES ('224727742','Béja · Parking Les Oliviers','1','Béja');
INSERT IGNORE INTO parkings_demo (id,nom,niveaux,ville) VALUES ('224734498','Kairouan · Parking Les Palmiers','2','Kairouan');
INSERT IGNORE INTO parkings_demo (id,nom,niveaux,ville) VALUES ('224734933','Monastir · Parking L’Esplanade','2','Monastir');
INSERT IGNORE INTO parkings_demo (id,nom,niveaux,ville) VALUES ('225863700','Ez Zahra · Parking Le Parvis','1','Ez Zahra');
INSERT IGNORE INTO parkings_demo (id,nom,niveaux,ville) VALUES ('290000011','Les Berges du Lac · Parking Les Terrasses','3','Les Berges du Lac');
INSERT IGNORE INTO evenements (id,titre,lieu,date_debut,date_fin,capacite,statut,image_url,parking_propose_id,categorie) VALUES ('38','Jazz sur les toits','Tunis',TIMESTAMPADD(DAY, @decalage_demo, '2026-12-28 20:00:00'),TIMESTAMPADD(DAY, @decalage_demo, '2026-12-28 21:00:00'),'10','publie','images/demo/jazz.jpg','2','musique');
INSERT IGNORE INTO evenements (id,titre,lieu,date_debut,date_fin,capacite,statut,image_url,parking_propose_id,categorie) VALUES ('39','Course du littoral','Sousse',TIMESTAMPADD(DAY, @decalage_demo, '2026-12-29 08:15:00'),TIMESTAMPADD(DAY, @decalage_demo, '2026-12-29 10:15:00'),'23','publie','images/demo/course.jpg','224649152','sport');
INSERT IGNORE INTO evenements (id,titre,lieu,date_debut,date_fin,capacite,statut,image_url,parking_propose_id,categorie) VALUES ('15','Mariage','Radès',TIMESTAMPADD(DAY, @decalage_demo, '2026-12-30 18:15:00'),TIMESTAMPADD(DAY, @decalage_demo, '2026-12-30 22:00:00'),'20','publie','','224678151','');
INSERT IGNORE INTO evenements (id,titre,lieu,date_debut,date_fin,capacite,statut,image_url,parking_propose_id,categorie) VALUES ('40','Initiation à la poterie','Nabeul',TIMESTAMPADD(DAY, @decalage_demo, '2026-12-31 10:30:00'),TIMESTAMPADD(DAY, @decalage_demo, '2026-12-31 13:30:00'),'36','publie','images/demo/poterie.jpg','224685793','autre');
INSERT IGNORE INTO evenements (id,titre,lieu,date_debut,date_fin,capacite,statut,image_url,parking_propose_id,categorie) VALUES ('24','Lecture','Ez Zahra',TIMESTAMPADD(DAY, @decalage_demo, '2026-12-31 14:00:00'),TIMESTAMPADD(DAY, @decalage_demo, '2026-12-31 15:30:00'),'10','publie','','225863700','autre');
INSERT IGNORE INTO evenements (id,titre,lieu,date_debut,date_fin,capacite,statut,image_url,parking_propose_id,categorie) VALUES ('41','Les cordes de la médina','Sfax',TIMESTAMPADD(DAY, @decalage_demo, '2027-01-02 19:00:00'),TIMESTAMPADD(DAY, @decalage_demo, '2027-01-02 23:00:00'),'49','publie','images/demo/cordes.jpg','224674544','musique');
INSERT IGNORE INTO evenements (id,titre,lieu,date_debut,date_fin,capacite,statut,image_url,parking_propose_id,categorie) VALUES ('42','Régate du vieux port','Bizerte',TIMESTAMPADD(DAY, @decalage_demo, '2027-01-04 09:15:00'),TIMESTAMPADD(DAY, @decalage_demo, '2027-01-04 10:15:00'),'16','publie','images/demo/regate.jpg','224727065','sport');
INSERT IGNORE INTO evenements (id,titre,lieu,date_debut,date_fin,capacite,statut,image_url,parking_propose_id,categorie) VALUES ('43','Noces dans la palmeraie','Gabès',TIMESTAMPADD(DAY, @decalage_demo, '2027-01-06 17:30:00'),TIMESTAMPADD(DAY, @decalage_demo, '2027-01-06 19:30:00'),'29','publie','images/demo/palmeraie.jpg','224683696','mariage');
INSERT IGNORE INTO evenements (id,titre,lieu,date_debut,date_fin,capacite,statut,image_url,parking_propose_id,categorie) VALUES ('44','Cinéma sous les étoiles','Monastir',TIMESTAMPADD(DAY, @decalage_demo, '2027-01-08 21:00:00'),TIMESTAMPADD(DAY, @decalage_demo, '2027-01-09 00:00:00'),'42','publie','images/demo/cinema.jpg','224734933','autre');
INSERT IGNORE INTO evenements (id,titre,lieu,date_debut,date_fin,capacite,statut,image_url,parking_propose_id,categorie) VALUES ('45','Rencontre des artisans du tapis','Kairouan',TIMESTAMPADD(DAY, @decalage_demo, '2027-01-10 11:15:00'),TIMESTAMPADD(DAY, @decalage_demo, '2027-01-10 15:15:00'),'55','publie','images/demo/tapis.jpg','224734498','autre');
INSERT IGNORE INTO evenements (id,titre,lieu,date_debut,date_fin,capacite,statut,image_url,parking_propose_id,categorie) VALUES ('47','Trail des oasis','Tozeur',TIMESTAMPADD(DAY, @decalage_demo, '2027-01-14 07:00:00'),TIMESTAMPADD(DAY, @decalage_demo, '2027-01-14 09:00:00'),'35','publie','images/demo/trail.jpg','224646481','sport');
INSERT IGNORE INTO evenements (id,titre,lieu,date_debut,date_fin,capacite,statut,image_url,parking_propose_id,categorie) VALUES ('49','Marché des producteurs','Béja',TIMESTAMPADD(DAY, @decalage_demo, '2027-01-18 09:30:00'),TIMESTAMPADD(DAY, @decalage_demo, '2027-01-18 13:30:00'),'15','publie','images/demo/marche.jpg','224727742','autre');
INSERT IGNORE INTO evenements (id,titre,lieu,date_debut,date_fin,capacite,statut,image_url,parking_propose_id,categorie) VALUES ('50','Blues entre mer et forêt','Tabarka',TIMESTAMPADD(DAY, @decalage_demo, '2027-01-20 19:00:00'),TIMESTAMPADD(DAY, @decalage_demo, '2027-01-20 20:00:00'),'28','publie','images/demo/blues.jpg','224648711','musique');
INSERT IGNORE INTO evenements (id,titre,lieu,date_debut,date_fin,capacite,statut,image_url,parking_propose_id,categorie) VALUES ('51','Finale de basket universitaire','Radès',TIMESTAMPADD(DAY, @decalage_demo, '2027-01-22 16:15:00'),TIMESTAMPADD(DAY, @decalage_demo, '2027-01-22 18:15:00'),'41','publie','images/demo/basket.jpg','224678152','sport');
INSERT IGNORE INTO evenements (id,titre,lieu,date_debut,date_fin,capacite,statut,image_url,parking_propose_id,categorie) VALUES ('14','Car ShowCase','Les Berges du Lac',TIMESTAMPADD(DAY, @decalage_demo, '2027-02-05 21:00:00'),TIMESTAMPADD(DAY, @decalage_demo, '2027-02-05 23:00:00'),'16','publie','','290000011','');
INSERT IGNORE INTO quotas_parking (id,evenement_id,parking_id,debut,fin,total_millimes,lien) VALUES ('7','14','290000011',TIMESTAMPADD(DAY, @decalage_demo, '2027-02-05 21:00:00'),TIMESTAMPADD(DAY, @decalage_demo, '2027-02-05 23:00:00'),'96000','cd41536118dcd7c18eda13f5fecdc0d2bf5e572488f89cfa');
INSERT IGNORE INTO quotas_parking (id,evenement_id,parking_id,debut,fin,total_millimes,lien) VALUES ('8','15','224678151',TIMESTAMPADD(DAY, @decalage_demo, '2026-12-30 18:15:00'),TIMESTAMPADD(DAY, @decalage_demo, '2026-12-30 22:00:00'),'225000','4c2311daeb652a778f74a1882b63d7f4bf32758bb82d4a95');
INSERT IGNORE INTO quotas_parking (id,evenement_id,parking_id,debut,fin,total_millimes,lien) VALUES ('16','24','225863700',TIMESTAMPADD(DAY, @decalage_demo, '2026-12-31 14:00:00'),TIMESTAMPADD(DAY, @decalage_demo, '2026-12-31 15:30:00'),'30000','d504ca9f18e38cd40eb34b365cbce4caf0a4b6d1b72ea30a');
INSERT IGNORE INTO quotas_parking (id,evenement_id,parking_id,debut,fin,total_millimes,lien) VALUES ('29','38','2',TIMESTAMPADD(DAY, @decalage_demo, '2026-12-28 20:00:00'),TIMESTAMPADD(DAY, @decalage_demo, '2026-12-28 21:00:00'),'30000','e7e576d5c9a18e46394aaaff0aeb3cb822b6998bc0a43a71');
INSERT IGNORE INTO quotas_parking (id,evenement_id,parking_id,debut,fin,total_millimes,lien) VALUES ('30','39','224649152',TIMESTAMPADD(DAY, @decalage_demo, '2026-12-29 08:15:00'),TIMESTAMPADD(DAY, @decalage_demo, '2026-12-29 10:15:00'),'92000','da254a98bec73ea1ca055cb020d993cb025704307eb283f2');
INSERT IGNORE INTO quotas_parking (id,evenement_id,parking_id,debut,fin,total_millimes,lien) VALUES ('31','40','224685793',TIMESTAMPADD(DAY, @decalage_demo, '2026-12-31 10:30:00'),TIMESTAMPADD(DAY, @decalage_demo, '2026-12-31 13:30:00'),'324000','ba879dab9c3a059758a81d253ed9b309ebeb2e4e545621e5');
INSERT IGNORE INTO quotas_parking (id,evenement_id,parking_id,debut,fin,total_millimes,lien) VALUES ('32','41','224674544',TIMESTAMPADD(DAY, @decalage_demo, '2027-01-02 19:00:00'),TIMESTAMPADD(DAY, @decalage_demo, '2027-01-02 23:00:00'),'392000','d642d2c44bde619407842639320df807910cd88c87c539a2');
INSERT IGNORE INTO quotas_parking (id,evenement_id,parking_id,debut,fin,total_millimes,lien) VALUES ('33','42','224727065',TIMESTAMPADD(DAY, @decalage_demo, '2027-01-04 09:15:00'),TIMESTAMPADD(DAY, @decalage_demo, '2027-01-04 10:15:00'),'32000','4debc7d41696ef80f6fc0d57846008d4cc61c9388504ddf3');
INSERT IGNORE INTO quotas_parking (id,evenement_id,parking_id,debut,fin,total_millimes,lien) VALUES ('34','43','224683696',TIMESTAMPADD(DAY, @decalage_demo, '2027-01-06 17:30:00'),TIMESTAMPADD(DAY, @decalage_demo, '2027-01-06 19:30:00'),'174000','f16806a0214e5f8d17b3d2b5eefedb60c605be3513bc94ed');
INSERT IGNORE INTO quotas_parking (id,evenement_id,parking_id,debut,fin,total_millimes,lien) VALUES ('35','44','224734933',TIMESTAMPADD(DAY, @decalage_demo, '2027-01-08 21:00:00'),TIMESTAMPADD(DAY, @decalage_demo, '2027-01-09 00:00:00'),'378000','634327bf1632d68afecb4fb5d629080cbdf281e0119eca6d');
INSERT IGNORE INTO quotas_parking (id,evenement_id,parking_id,debut,fin,total_millimes,lien) VALUES ('36','45','224734498',TIMESTAMPADD(DAY, @decalage_demo, '2027-01-10 11:15:00'),TIMESTAMPADD(DAY, @decalage_demo, '2027-01-10 15:15:00'),'660000','999ea6cb85e0ff864198027db8c4d54641979eb2eaee8332');
INSERT IGNORE INTO quotas_parking (id,evenement_id,parking_id,debut,fin,total_millimes,lien) VALUES ('38','47','224646481',TIMESTAMPADD(DAY, @decalage_demo, '2027-01-14 07:00:00'),TIMESTAMPADD(DAY, @decalage_demo, '2027-01-14 09:00:00'),'210000','c1807cec90f4f951abaf894af794892d9cbd458b849f383c');
INSERT IGNORE INTO quotas_parking (id,evenement_id,parking_id,debut,fin,total_millimes,lien) VALUES ('40','49','224727742',TIMESTAMPADD(DAY, @decalage_demo, '2027-01-18 09:30:00'),TIMESTAMPADD(DAY, @decalage_demo, '2027-01-18 13:30:00'),'120000','025c69685c045ec916dfe670ecab44b491c1da70d663481f');
INSERT IGNORE INTO quotas_parking (id,evenement_id,parking_id,debut,fin,total_millimes,lien) VALUES ('41','50','224648711',TIMESTAMPADD(DAY, @decalage_demo, '2027-01-20 19:00:00'),TIMESTAMPADD(DAY, @decalage_demo, '2027-01-20 20:00:00'),'84000','79c4bc961bec8fea69dabb0d03d10e27a25d1e256fb9ac74');
INSERT IGNORE INTO quotas_parking (id,evenement_id,parking_id,debut,fin,total_millimes,lien) VALUES ('42','51','224678152',TIMESTAMPADD(DAY, @decalage_demo, '2027-01-22 16:15:00'),TIMESTAMPADD(DAY, @decalage_demo, '2027-01-22 18:15:00'),'164000','8c36e7a436f8ad5f00f85e70bbe5bfa50066baf88ca748fd');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('7','0','1','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('7','0','2','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('7','0','3','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('7','0','4','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('7','0','5','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('7','0','6','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('7','0','7','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('7','0','8','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('7','0','9','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('7','0','10','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('7','0','15','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('7','0','16','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('7','0','17','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('7','0','18','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('7','0','19','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('7','0','20','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('8','0','1','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('8','0','2','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('8','0','3','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('8','0','4','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('8','0','11','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('8','0','12','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('8','0','13','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('8','0','14','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('8','0','21','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('8','0','22','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('8','0','23','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('8','0','31','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('8','0','32','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('8','0','33','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('8','0','41','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('8','0','42','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('8','0','43','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('8','0','51','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('8','0','52','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('8','0','53','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('16','0','1','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('16','0','2','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('16','0','3','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('16','0','4','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('16','0','11','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('16','0','12','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('16','0','13','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('16','0','21','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('16','0','22','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('16','0','23','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('29','0','19','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('29','0','41','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('29','1','28','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('29','1','29','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('29','1','35','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('29','1','43','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('29','2','4','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('29','2','9','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('29','2','21','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('29','2','56','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','3','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','7','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','8','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','9','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','13','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','15','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','21','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','22','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','23','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','24','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','25','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','30','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','31','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','33','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','37','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','43','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','45','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','46','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','47','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','51','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','52','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','59','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('30','0','60','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','5','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','7','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','9','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','11','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','14','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','15','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','17','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','18','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','21','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','24','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','26','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','28','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','37','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','39','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','41','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','44','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','45','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','50','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','51','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','54','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','55','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','57','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','0','59','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','1','1','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','1','3','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','1','4','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','1','6','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','1','8','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','1','16','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','1','21','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','1','22','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','1','28','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','1','33','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','1','50','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','1','51','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('31','1','58','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','1','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','2','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','3','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','4','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','5','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','6','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','7','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','9','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','11','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','12','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','14','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','15','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','16','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','17','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','18','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','19','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','20','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','21','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','22','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','23','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','24','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','25','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','26','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','28','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','29','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','32','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','33','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','34','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','35','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','38','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','39','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','41','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','42','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','43','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','46','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','47','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','48','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','49','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','50','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','51','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','52','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','53','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','54','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','55','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','56','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','57','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','58','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','59','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('32','0','60','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('33','0','6','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('33','0','12','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('33','0','15','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('33','0','17','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('33','0','26','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('33','0','27','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('33','0','28','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('33','0','29','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('33','0','30','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('33','0','31','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('33','0','35','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('33','0','38','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('33','0','39','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('33','0','44','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('33','0','46','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('33','0','56','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','0','5','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','0','9','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','0','12','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','0','19','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','0','36','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','0','37','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','0','47','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','0','52','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','0','57','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','0','60','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','1','12','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','1','13','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','1','14','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','1','20','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','1','22','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','1','24','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','1','26','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','1','27','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','1','30','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','1','41','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','1','45','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','1','52','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','1','55','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','2','2','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','2','16','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','2','31','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','2','38','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','2','50','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('34','2','53','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','0','1','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','0','5','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','0','6','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','0','11','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','0','18','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','0','20','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','0','22','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','0','23','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','0','26','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','0','27','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','0','31','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','0','32','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','0','33','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','0','35','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','0','38','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','0','42','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','0','43','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','0','48','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','0','55','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','0','56','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','0','60','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','1','1','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','1','2','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','1','5','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','1','9','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','1','14','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','1','17','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','1','20','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','1','23','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','1','24','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','1','25','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','1','29','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','1','32','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','1','33','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','1','34','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','1','35','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','1','45','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','1','46','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','1','49','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','1','51','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','1','52','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('35','1','60','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','1','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','2','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','3','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','5','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','6','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','7','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','8','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','10','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','12','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','13','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','14','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','19','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','20','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','25','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','28','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','30','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','33','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','35','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','37','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','39','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','42','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','44','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','45','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','46','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','47','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','50','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','0','56','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','1','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','2','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','3','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','8','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','10','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','12','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','13','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','15','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','17','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','18','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','19','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','20','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','23','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','26','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','31','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','33','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','35','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','37','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','39','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','41','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','46','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','47','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','48','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','50','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','55','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','56','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','58','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('36','1','59','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','0','1','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','0','3','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','0','6','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','0','17','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','0','18','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','0','24','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','0','25','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','0','30','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','0','31','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','0','32','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','0','34','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','0','44','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','0','48','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','0','49','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','1','16','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','1','19','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','1','22','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','1','25','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','1','33','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','1','37','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','1','43','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','1','51','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','1','52','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','1','56','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','1','57','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','1','58','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','2','7','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','2','9','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','2','17','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','2','19','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','2','22','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','2','23','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','2','31','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','2','32','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('38','2','46','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('40','0','6','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('40','0','13','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('40','0','14','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('40','0','15','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('40','0','20','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('40','0','25','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('40','0','26','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('40','0','27','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('40','0','35','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('40','0','38','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('40','0','41','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('40','0','44','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('40','0','50','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('40','0','53','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('40','0','54','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','0','2','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','0','4','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','0','8','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','0','15','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','0','16','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','0','19','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','0','27','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','0','31','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','0','34','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','0','38','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','0','48','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','0','51','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','0','54','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','1','1','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','1','12','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','1','13','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','1','16','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','1','18','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','1','27','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','1','51','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','1','54','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','1','57','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','2','5','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','2','13','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','2','29','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','2','31','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','2','38','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('41','2','47','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','1','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','3','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','4','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','5','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','6','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','8','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','11','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','12','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','13','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','14','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','15','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','16','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','17','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','18','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','19','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','20','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','21','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','23','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','24','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','26','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','27','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','28','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','30','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','31','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','32','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','33','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','34','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','35','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','37','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','39','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','41','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','42','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','43','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','44','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','46','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','47','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','50','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','53','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','56','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','58','');
INSERT IGNORE INTO places_evenement (quota_id,niveau,numero,equipement) VALUES ('42','0','59','');
-- Une description pour chaque événement qui n’en a pas encore. Les textes déjà écrits ne changent pas.
UPDATE evenements SET description='Un rendez-vous pour les passionnés d’automobile aux Berges du Lac. Venez admirer les voitures exposées, comparer les modèles et échanger avec d’autres amateurs, le temps d’une soirée au bord du lac.' WHERE titre='Car ShowCase' AND lieu='Les Berges du Lac' AND description='';
UPDATE evenements SET description='Une célébration de mariage à Radès, à partager en famille et entre amis. Une soirée pour entourer les mariés, fêter leur bonheur et danser ensemble.' WHERE titre='Mariage' AND lieu='Radès' AND description='';
UPDATE evenements SET description='Un moment calme autour des livres à Sidi Bouzid. Venez écouter des textes, découvrir de nouvelles lectures et parler de celles que vous aimez.' WHERE titre='Lecture' AND lieu='Sidi Bouzid' AND description='';
UPDATE evenements SET description='Un après-midi de lecture à Ez Zahra, ouvert aux curieux comme aux grands lecteurs. Installez-vous, écoutez des extraits et échangez vos idées de livres avec les autres participants.' WHERE titre='Lecture' AND lieu='Ez Zahra' AND description='';
UPDATE evenements SET description='Le jazz prend de la hauteur à Tunis. Installez-vous sur les toits de la ville et laissez-vous porter par la musique, dans une ambiance intime faite pour l’écoute et les conversations tranquilles.' WHERE titre='Jazz sur les toits' AND lieu='Tunis' AND description='';
UPDATE evenements SET description='Une course à pied le long de la mer, à Sousse. Que vous visiez un bon temps ou le simple plaisir de courir face aux vagues, trouvez votre rythme et profitez de l’air du matin.' WHERE titre='Course du littoral' AND lieu='Sousse' AND description='';
UPDATE evenements SET description='Mettez les mains dans l’argile à Nabeul, ville connue pour sa céramique. Cet atelier s’adresse aux débutants : vous découvrez les gestes de base et donnez forme à votre propre pièce.' WHERE titre='Initiation à la poterie' AND lieu='Nabeul' AND description='';
UPDATE evenements SET description='Une soirée dédiée aux instruments à cordes, au cœur de Sfax. Laissez-vous guider par leurs sonorités, entre douceur et énergie, dans l’atmosphère de la médina.' WHERE titre='Les cordes de la médina' AND lieu='Sfax' AND description='';
UPDATE evenements SET description='Les voiliers se retrouvent au vieux port de Bizerte pour une matinée de régate. Suivez les départs et les manœuvres depuis les quais, et profitez du spectacle des voiles sur l’eau.' WHERE titre='Régate du vieux port' AND lieu='Bizerte' AND description='';
UPDATE evenements SET description='Une célébration de mariage à l’ombre des palmiers, à Gabès. Rejoignez les mariés et leurs proches pour une fin de journée chaleureuse, dans le décor paisible de la palmeraie.' WHERE titre='Noces dans la palmeraie' AND lieu='Gabès' AND description='';
UPDATE evenements SET description='Une séance de cinéma en plein air à Monastir. Installez-vous confortablement, levez les yeux vers l’écran et partagez le film à la belle étoile, en famille ou entre amis.' WHERE titre='Cinéma sous les étoiles' AND lieu='Monastir' AND description='';
UPDATE evenements SET description='Kairouan met à l’honneur le savoir-faire du tapis. Rencontrez les artisans, observez leur travail de près et découvrez les motifs, les couleurs et les gestes qui font la réputation de la ville.' WHERE titre='Rencontre des artisans du tapis' AND lieu='Kairouan' AND description='';
UPDATE evenements SET description='Une célébration de mariage dans un jardin parfumé, à Hammamet. Les mariés y retrouvent leurs proches pour partager un moment de joie au milieu des jasmins.' WHERE titre='Mariage au jardin des jasmins' AND lieu='Hammamet' AND description='';
UPDATE evenements SET description='Une course nature à travers les paysages de Tozeur. Au départ, la fraîcheur du matin ; sur le chemin, les palmiers et les sentiers des oasis. Un beau défi pour les amateurs de trail.' WHERE titre='Trail des oasis' AND lieu='Tozeur' AND description='';
UPDATE evenements SET description='Le meilleur de la région se retrouve à Béja. Parcourez les étals, discutez avec les producteurs et repartez avec des produits choisis directement auprès de ceux qui les cultivent.' WHERE titre='Marché des producteurs' AND lieu='Béja' AND description='';
UPDATE evenements SET description='Le blues s’invite à Tabarka, entre la mer et les collines boisées. Une soirée de concert à savourer sans se presser, portée par des mélodies profondes et un cadre naturel.' WHERE titre='Blues entre mer et forêt' AND lieu='Tabarka' AND description='';
UPDATE evenements SET description='Deux équipes universitaires se disputent le titre à Radès. Venez vivre la tension d’une finale de basket, encourager votre camp et partager l’ambiance des tribunes.' WHERE titre='Finale de basket universitaire' AND lieu='Radès' AND description='';
UPDATE evenements SET description='Une cérémonie de mariage avec la mer pour horizon, à La Marsa. Un moment d’émotion à vivre auprès des mariés, entourés de leur famille et de leurs amis.' WHERE titre='Cérémonie face à la mer' AND lieu='La Marsa' AND description='';
UPDATE evenements SET description='À Gafsa, un forum pour celles et ceux qui ont envie de créer leur projet. Venez présenter vos idées, poser vos questions et rencontrer d’autres jeunes qui se lancent.' WHERE titre='Forum des jeunes entrepreneurs' AND lieu='Gafsa' AND description='';
UPDATE evenements SET description='Un défi à vélo aux portes du désert, à Douz. Mesurez-vous aux autres participants ou roulez à votre rythme, avec les grands espaces du Sud pour décor.' WHERE titre='Défi vélo' AND lieu='Douz' AND description='';
UPDATE evenements SET description='Une célébration de mariage à la lumière du soir, à Zarzis. Partagez avec les mariés un moment tendre et festif, au moment où le soleil descend sur l’horizon.' WHERE titre='Noces au coucher du soleil' AND lieu='Zarzis' AND description='';
UPDATE evenements SET description='Comment l’intelligence artificielle change-t-elle nos déplacements ? Cet atelier à Tunis vous aide à comprendre ses usages, du stationnement aux trajets quotidiens, et à en discuter avec les autres participants.' WHERE titre='Atelier IA et mobilité' AND lieu='Tunis' AND description='';
UPDATE evenements SET description='Un tournoi de padel à jouer à deux, à Sfax. Formez votre équipe, enchaînez les échanges et profitez d’une compétition conviviale, sur le terrain comme au bord des vitres.' WHERE titre='Tournoi de padel en double' AND lieu='Sfax' AND description='';
UPDATE evenements SET description='Une soirée traditionnelle avant le mariage, à Kairouan. Autour de la mariée, on prépare le henné, on chante et on partage un moment de fête entre proches.' WHERE titre='Soirée du henné' AND lieu='Kairouan' AND description='';
COMMIT;
