-- =====================================================================
--  CABINET DENTAIRE : schéma de la base de données + données de test
--  Compatible MySQL 5.7+/8 et MariaDB 10.4+ (XAMPP)
--  Import : phpMyAdmin > Importer, ou : mysql -u root < database/schema.sql
--  ATTENTION : ce script SUPPRIME puis recrée toutes les tables.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS cabinet_dentaire
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cabinet_dentaire;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS rendez_vous_soins;
DROP TABLE IF EXISTS utilisateurs;
DROP TABLE IF EXISTS rendez_vous;
DROP TABLE IF EXISTS soins;
DROP TABLE IF EXISTS praticiens;
DROP TABLE IF EXISTS patients;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- patients
-- ---------------------------------------------------------------------
CREATE TABLE patients (
    id             INT          NOT NULL AUTO_INCREMENT,
    nom            VARCHAR(80)  NOT NULL,
    prenom         VARCHAR(80)  NOT NULL,
    date_naissance DATE         NULL,
    telephone      VARCHAR(20)  NULL,
    email          VARCHAR(120) NULL,
    PRIMARY KEY (id),
    KEY idx_patients_nom_prenom (nom, prenom)      -- accélère la recherche par nom
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- praticiens
-- ---------------------------------------------------------------------
CREATE TABLE praticiens (
    id         INT         NOT NULL AUTO_INCREMENT,
    nom        VARCHAR(80) NOT NULL,
    specialite VARCHAR(80) NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- soins (catalogue des actes et tarifs)
-- ---------------------------------------------------------------------
CREATE TABLE soins (
    id      INT           NOT NULL AUTO_INCREMENT,
    libelle VARCHAR(120)  NOT NULL,
    tarif   DECIMAL(8,2)  NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT chk_soins_tarif CHECK (tarif >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- rendez_vous
-- AJOUT par rapport au TP : date_fin (nécessaire pour détecter les chevauchements).
-- ---------------------------------------------------------------------
CREATE TABLE rendez_vous (
    id           INT          NOT NULL AUTO_INCREMENT,
    patient_id   INT          NOT NULL,
    praticien_id INT          NOT NULL,
    date_rdv     DATETIME     NOT NULL,
    date_fin     DATETIME     NOT NULL,
    motif        VARCHAR(200) NULL,
    statut       ENUM('prevu','realise','annule') NOT NULL DEFAULT 'prevu',
    PRIMARY KEY (id),
    KEY idx_rdv_praticien_periode (praticien_id, date_rdv, date_fin), -- contrôle de chevauchement
    KEY idx_rdv_date (date_rdv),                                       -- agenda
    KEY idx_rdv_statut_date (statut, date_rdv),                        -- statistiques
    KEY idx_rdv_patient (patient_id),
    CONSTRAINT fk_rdv_patient   FOREIGN KEY (patient_id)   REFERENCES patients (id)   ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_rdv_praticien FOREIGN KEY (praticien_id) REFERENCES praticiens (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_rdv_dates CHECK (date_fin > date_rdv)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- rendez_vous_soins (table d'association N-N)
-- AJOUT par rapport au TP : tarif_applique (tarif "photographié" au moment de la facturation).
-- ---------------------------------------------------------------------
CREATE TABLE rendez_vous_soins (
    rdv_id         INT          NOT NULL,
    soin_id        INT          NOT NULL,
    tarif_applique DECIMAL(8,2) NOT NULL,
    PRIMARY KEY (rdv_id, soin_id),
    KEY idx_rvs_soin (soin_id),
    CONSTRAINT fk_rvs_rdv  FOREIGN KEY (rdv_id)  REFERENCES rendez_vous (id) ON DELETE CASCADE  ON UPDATE CASCADE,
    CONSTRAINT fk_rvs_soin FOREIGN KEY (soin_id) REFERENCES soins (id)       ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- utilisateurs (authentification du personnel)
-- Un compte "praticien" DOIT être lié à une fiche praticien ; une "secretaire" ne l'est jamais.
-- ---------------------------------------------------------------------
CREATE TABLE utilisateurs (
    id                INT          NOT NULL AUTO_INCREMENT,
    nom               VARCHAR(80)  NOT NULL,
    email             VARCHAR(120) NOT NULL,
    mot_de_passe_hash VARCHAR(255) NOT NULL,
    role              ENUM('secretaire','praticien') NOT NULL,
    praticien_id      INT          NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_utilisateurs_email (email),
    KEY idx_utilisateurs_praticien (praticien_id),
    -- Pas de clause ON UPDATE/ON DELETE ici : MySQL/MariaDB les interdisent sur une colonne utilisée dans un CHECK.
    -- Le comportement par défaut (RESTRICT) est justement celui voulu.
    CONSTRAINT fk_utilisateurs_praticien FOREIGN KEY (praticien_id) REFERENCES praticiens (id),
    CONSTRAINT chk_utilisateurs_role CHECK (
        (role = 'praticien' AND praticien_id IS NOT NULL) OR (role = 'secretaire' AND praticien_id IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  DONNÉES DE TEST
-- =====================================================================

INSERT INTO praticiens (id, nom, specialite) VALUES
 (1, 'Benali Karim',    'Chirurgie dentaire générale'),
 (2, 'Haddad Nadia',    'Orthodontie'),
 (3, 'Messaoud Yacine', 'Endodontie');

-- Comptes de démonstration (mots de passe : voir README.md). Hash générés avec password_hash().
INSERT INTO utilisateurs (id, nom, email, mot_de_passe_hash, role, praticien_id) VALUES
 (1, 'Amina Bouzid',    'secretaire@cabinet.dz',  '$2y$10$ux36d1kLWeLX09e1hx8ti.TrEqY89D72dZ2vIAKby5pru3DCNoHb.', 'secretaire', NULL),
 (2, 'Karim Benali',    'dr.benali@cabinet.dz',   '$2y$10$sc0pwzFUykapNeAnJWTl5./jPta8WGkKYmgrWzB2AopDLrjPRIXLW', 'praticien',  1),
 (3, 'Nadia Haddad',    'dr.haddad@cabinet.dz',   '$2y$10$sc0pwzFUykapNeAnJWTl5./jPta8WGkKYmgrWzB2AopDLrjPRIXLW', 'praticien',  2),
 (4, 'Yacine Messaoud', 'dr.messaoud@cabinet.dz', '$2y$10$sc0pwzFUykapNeAnJWTl5./jPta8WGkKYmgrWzB2AopDLrjPRIXLW', 'praticien',  3);

INSERT INTO patients (id, nom, prenom, date_naissance, telephone, email) VALUES
 (1,  'Bensalem', 'Samir',   '1985-03-12', '0550123456', 'samir.bensalem@example.com'),
 (2,  'Cherif',   'Lina',    '1992-07-25', '0661234567', 'lina.cherif@example.com'),
 (3,  'Djebbar',  'Mehdi',   '1978-11-02', '0770345678', NULL),
 (4,  'Ferhat',   'Sarah',   '2001-01-18', '0551456789', 'sarah.ferhat@example.com'),
 (5,  'Gacem',    'Anis',    '2010-09-09', '0662567890', NULL),
 (6,  'Hamidi',   'Imane',   '1969-05-30', '0773678901', 'imane.hamidi@example.com'),
 (7,  'Kaci',     'Rachid',  '1990-12-14', '0554789012', NULL),
 (8,  'Larbi',    'Meriem',  '1996-04-04', '0665890123', 'meriem.larbi@example.com'),
 (9,  'Mansouri', 'Walid',   '1983-08-21', '0776901234', NULL),
 (10, 'Naceri',   'Yasmine', '2005-02-27', '0557012345', 'yasmine.naceri@example.com'),
 (11, 'Ouali',    'Farid',   '1975-10-10', NULL,         NULL),
 (12, 'Rahmani',  'Khadija', '1988-06-16', '0668123450', 'khadija.rahmani@example.com');

INSERT INTO soins (id, libelle, tarif) VALUES
 (1,  'Consultation',                 2000.00),
 (2,  'Détartrage',                   4000.00),
 (3,  'Soin de carie',                5000.00),
 (4,  'Dévitalisation',              12000.00),
 (5,  'Extraction simple',            5000.00),
 (6,  'Extraction dent de sagesse',  15000.00),
 (7,  'Radiographie panoramique',     3000.00),
 (8,  'Blanchiment',                 25000.00),
 (9,  'Couronne céramique',          35000.00),
 (10, 'Contrôle orthodontique',       4000.00);

-- Dates RELATIVES à aujourd'hui : les données de test restent cohérentes quel que soit le jour d'import.
SET @aujourdhui = CURDATE();
SET @debut_mois = CAST(DATE_FORMAT(CURDATE(), '%Y-%m-01') AS DATE);

INSERT INTO rendez_vous (id, patient_id, praticien_id, date_rdv, date_fin, motif, statut)
SELECT id, patient_id, praticien_id, d, d + INTERVAL duree MINUTE, motif, statut FROM (
    -- Historique des mois précédents (réalisés)
              SELECT 1  AS id, 1  AS patient_id, 1 AS praticien_id, TIMESTAMP(@debut_mois - INTERVAL 1 MONTH + INTERVAL 3 DAY,  '09:00:00') AS d, 30 AS duree, 'Détartrage annuel'        AS motif, 'realise' AS statut
    UNION ALL SELECT 2,  2,  2, TIMESTAMP(@debut_mois - INTERVAL 1 MONTH + INTERVAL 5 DAY,  '10:00:00'), 60, 'Contrôle appareil',          'realise'
    UNION ALL SELECT 3,  3,  3, TIMESTAMP(@debut_mois - INTERVAL 1 MONTH + INTERVAL 9 DAY,  '11:00:00'), 45, 'Douleur molaire',            'realise'
    UNION ALL SELECT 4,  4,  1, TIMESTAMP(@debut_mois - INTERVAL 2 MONTH + INTERVAL 4 DAY,  '09:00:00'), 30, 'Carie',                      'realise'
    UNION ALL SELECT 5,  5,  2, TIMESTAMP(@debut_mois - INTERVAL 2 MONTH + INTERVAL 8 DAY,  '14:00:00'), 60, 'Contrôle orthodontique',     'realise'
    UNION ALL SELECT 6,  6,  1, TIMESTAMP(@debut_mois - INTERVAL 3 MONTH + INTERVAL 6 DAY,  '10:00:00'), 30, 'Détartrage',                'realise'
    UNION ALL SELECT 7,  7,  3, TIMESTAMP(@debut_mois - INTERVAL 3 MONTH + INTERVAL 12 DAY, '15:00:00'), 60, 'Retraitement canalaire',     'realise'
    -- Mois courant (réalisés)
    UNION ALL SELECT 8,  8,  1, TIMESTAMP(@debut_mois,                       '08:30:00'), 30, 'Consultation',              'realise'
    UNION ALL SELECT 9,  9,  2, TIMESTAMP(@debut_mois,                       '09:30:00'), 45, 'Contrôle orthodontique',    'realise'
    UNION ALL SELECT 10, 10, 3, TIMESTAMP(@debut_mois,                       '10:30:00'), 60, 'Dévitalisation',            'realise'
    UNION ALL SELECT 11, 1,  1, TIMESTAMP(@aujourdhui - INTERVAL 1 DAY,      '09:00:00'), 30, 'Détartrage',                'realise'
    UNION ALL SELECT 12, 2,  1, TIMESTAMP(@aujourdhui - INTERVAL 1 DAY,      '10:00:00'), 30, 'Soin de carie',             'realise'
    -- Aujourd'hui
    UNION ALL SELECT 13, 3,  1, TIMESTAMP(@aujourdhui,                       '12:00:00'), 30, 'Contrôle',                  'prevu'
    UNION ALL SELECT 14, 4,  1, TIMESTAMP(@aujourdhui,                       '10:00:00'), 30, 'Douleur dentaire',          'prevu'
    UNION ALL SELECT 15, 5,  2, TIMESTAMP(@aujourdhui,                       '11:00:00'), 60, 'Contrôle orthodontie',      'prevu'
    UNION ALL SELECT 16, 6,  3, TIMESTAMP(@aujourdhui,                       '14:00:00'), 45, 'Consultation endodontie',   'prevu'
    UNION ALL SELECT 17, 7,  2, TIMESTAMP(@aujourdhui,                       '15:00:00'), 30, 'Réglage appareil',          'prevu'
    UNION ALL SELECT 18, 8,  1, TIMESTAMP(@aujourdhui,                       '11:00:00'), 30, 'Détartrage',                'annule'
    -- À venir
    UNION ALL SELECT 19, 9,  1, TIMESTAMP(@aujourdhui + INTERVAL 1 DAY,      '09:00:00'), 30, 'Contrôle',                  'prevu'
    UNION ALL SELECT 20, 10, 2, TIMESTAMP(@aujourdhui + INTERVAL 1 DAY,      '10:00:00'), 60, 'Pose de bagues',            'prevu'
    UNION ALL SELECT 21, 11, 3, TIMESTAMP(@aujourdhui + INTERVAL 2 DAY,      '11:00:00'), 45, 'Douleur persistante',       'prevu'
    UNION ALL SELECT 22, 12, 1, TIMESTAMP(@aujourdhui + INTERVAL 3 DAY,      '09:30:00'), 30, 'Consultation',              'prevu'
    UNION ALL SELECT 23, 1,  2, TIMESTAMP(@aujourdhui + INTERVAL 3 DAY,      '14:00:00'), 60, 'Contrôle orthodontique',    'prevu'
    UNION ALL SELECT 24, 3,  1, TIMESTAMP(@aujourdhui + INTERVAL 5 DAY,      '10:00:00'), 30, 'Extraction',                'prevu'
    UNION ALL SELECT 25, 2,  3, TIMESTAMP(@aujourdhui + INTERVAL 6 DAY,      '09:00:00'), 60, 'Dévitalisation',            'prevu'
) AS seed;

-- Soins associés. Le tarif courant du catalogue est copié dans tarif_applique.
INSERT INTO rendez_vous_soins (rdv_id, soin_id, tarif_applique)
SELECT x.rdv_id, s.id, s.tarif
FROM (
              SELECT 1 AS rdv_id, 1 AS soin_id UNION ALL SELECT 1, 2
    UNION ALL SELECT 2, 10
    UNION ALL SELECT 3, 4  UNION ALL SELECT 3, 7
    UNION ALL SELECT 4, 1  UNION ALL SELECT 4, 3
    UNION ALL SELECT 5, 10
    UNION ALL SELECT 6, 2
    UNION ALL SELECT 7, 4
    UNION ALL SELECT 8, 1  UNION ALL SELECT 8, 7
    UNION ALL SELECT 9, 10 UNION ALL SELECT 9, 1
    UNION ALL SELECT 10, 4
    UNION ALL SELECT 11, 2
    UNION ALL SELECT 12, 1 UNION ALL SELECT 12, 3
    UNION ALL SELECT 14, 1
    UNION ALL SELECT 15, 10
) AS x
JOIN soins s ON s.id = x.soin_id;
