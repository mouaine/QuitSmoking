-- ERP DR SUD - SUPRATOURS - Schéma Base de Données
-- Version V11

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- TABLE: users
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(200) NOT NULL,
  `email` VARCHAR(200),
  `role` ENUM('ADMIN','AGENCY','COMMERCIAL_LOCATION','COMMERCIAL_MESSAGERIE','CENTER') NOT NULL,
  `entity_id` INT DEFAULT NULL COMMENT 'agence_id OR commercial_id OR center_id',
  `is_active` TINYINT(1) DEFAULT 1,
  `last_login` DATETIME,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: agences
-- ============================================================
CREATE TABLE IF NOT EXISTS `agences` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(20) NOT NULL UNIQUE,
  `nom` VARCHAR(200) NOT NULL,
  `ville` VARCHAR(100),
  `region` VARCHAR(100) DEFAULT 'SUD',
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: commerciaux
-- ============================================================
CREATE TABLE IF NOT EXISTS `commerciaux` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nom` VARCHAR(200) NOT NULL,
  `prenom` VARCHAR(200),
  `type` ENUM('LOCATION','MESSAGERIE') NOT NULL,
  `zone` VARCHAR(100),
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: centres_qualite
-- ============================================================
CREATE TABLE IF NOT EXISTS `centres_qualite` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nom` VARCHAR(200) NOT NULL,
  `responsable` VARCHAR(200),
  `is_active` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: saisies_agences (saisie par décade)
-- ============================================================
CREATE TABLE IF NOT EXISTS `saisies_agences` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `agence_id` INT NOT NULL,
  `annee` YEAR NOT NULL,
  `mois` TINYINT NOT NULL COMMENT '1-12',
  `decade` TINYINT NOT NULL COMMENT '1, 2 ou 3',
  `date_debut` DATE,
  `date_fin` DATE,

  -- Données de recettes
  `siv_espece` DECIMAL(15,2) DEFAULT 0,
  `vte_tpe` DECIMAL(15,2) DEFAULT 0,
  `rr_pp_espece` DECIMAL(15,2) DEFAULT 0,
  `bezs` DECIMAL(15,2) DEFAULT 0,
  `sntl` DECIMAL(15,2) DEFAULT 0,
  `req_far` DECIMAL(15,2) DEFAULT 0,
  `almousafir` DECIMAL(15,2) DEFAULT 0,
  `benc` DECIMAL(15,2) DEFAULT 0,
  `bcne` DECIMAL(15,2) DEFAULT 0,
  `net_rembourse` DECIMAL(15,2) DEFAULT 0,

  -- Débiteurs / Dépôts
  `debiteur` DECIMAL(15,2) DEFAULT 0,
  `enc_debiteur` DECIMAL(15,2) DEFAULT 0,
  `am_deposit` DECIMAL(15,2) DEFAULT 0,
  `enc_deposit` DECIMAL(15,2) DEFAULT 0,
  `reg_en_sntl` DECIMAL(15,2) DEFAULT 0,

  -- Bagage
  `cado` DECIMAL(15,2) DEFAULT 0,
  `bagage` DECIMAL(15,2) DEFAULT 0,
  `montant_verse_bagage` DECIMAL(15,2) DEFAULT 0,
  `tpe_bagage` DECIMAL(15,2) DEFAULT 0,
  `nbr_bordereau` INT DEFAULT 0,

  -- Messagerie
  `ca_messagerie` DECIMAL(15,2) DEFAULT 0,
  `enc_messagerie` DECIMAL(15,2) DEFAULT 0,
  `montant_verse_messagerie` DECIMAL(15,2) DEFAULT 0,

  -- Champs calculés (stockés pour performance)
  `interurbain` DECIMAL(15,2) GENERATED ALWAYS AS (
    `siv_espece` + `vte_tpe` + `rr_pp_espece` + `bezs` + `sntl` +
    `req_far` + `almousafir` + `benc` + `bcne` - `net_rembourse`
  ) STORED,
  `total_ca` DECIMAL(15,2) GENERATED ALWAYS AS (
    (`siv_espece` + `vte_tpe` + `rr_pp_espece` + `bezs` + `sntl` +
    `req_far` + `almousafir` + `benc` + `bcne` - `net_rembourse`) +
    `bagage` + `ca_messagerie`
  ) STORED,
  `ecart_bagage` DECIMAL(15,2) GENERATED ALWAYS AS (`bagage` - `montant_verse_bagage`) STORED,
  `ecart_messagerie` DECIMAL(15,2) GENERATED ALWAYS AS (`ca_messagerie` - `montant_verse_messagerie`) STORED,
  `taux_enc_debiteur` DECIMAL(8,4) GENERATED ALWAYS AS (
    CASE WHEN `debiteur` > 0 THEN (`enc_debiteur` / `debiteur` * 100) ELSE 0 END
  ) STORED,
  `taux_enc_deposit` DECIMAL(8,4) GENERATED ALWAYS AS (
    CASE WHEN `am_deposit` > 0 THEN (`enc_deposit` / `am_deposit` * 100) ELSE 0 END
  ) STORED,

  -- Workflow
  `statut` ENUM('DRAFT','SUBMITTED','VALIDATED','LOCKED','REJECTED') DEFAULT 'DRAFT',
  `submitted_by` INT,
  `submitted_at` DATETIME,
  `validated_by` INT,
  `validated_at` DATETIME,
  `rejection_reason` TEXT,

  `created_by` INT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  UNIQUE KEY `unique_saisie` (`agence_id`, `annee`, `mois`, `decade`),
  FOREIGN KEY (`agence_id`) REFERENCES `agences`(`id`),
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`),
  FOREIGN KEY (`submitted_by`) REFERENCES `users`(`id`),
  FOREIGN KEY (`validated_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: saisies_commercial
-- ============================================================
CREATE TABLE IF NOT EXISTS `saisies_commercial` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `commercial_id` INT NOT NULL,
  `annee` YEAR NOT NULL,
  `mois` TINYINT NOT NULL,
  `decade` TINYINT NOT NULL,

  -- Prospection
  `nouveaux_gold` INT DEFAULT 0,
  `nouveaux_silver` INT DEFAULT 0,
  `nouveaux_bronze` INT DEFAULT 0,
  `realisation_gold` DECIMAL(15,2) DEFAULT 0,
  `realisation_silver` DECIMAL(15,2) DEFAULT 0,
  `realisation_bronze` DECIMAL(15,2) DEFAULT 0,

  -- Conversion
  `nbr_devis` INT DEFAULT 0,
  `nbr_contrats` INT DEFAULT 0,

  -- Recouvrement Interurbain
  `recouvrement_interurbain_echu` DECIMAL(15,2) DEFAULT 0,
  `recouvrement_interurbain_encaisse` DECIMAL(15,2) DEFAULT 0,

  -- Recouvrement Touristique
  `recouvrement_touristique_echu` DECIMAL(15,2) DEFAULT 0,
  `recouvrement_touristique_encaisse` DECIMAL(15,2) DEFAULT 0,

  -- Recouvrement Messagerie
  `recouvrement_messagerie_echu` DECIMAL(15,2) DEFAULT 0,
  `recouvrement_messagerie_encaisse` DECIMAL(15,2) DEFAULT 0,

  -- Statut
  `statut` ENUM('DRAFT','SUBMITTED','VALIDATED','LOCKED','REJECTED') DEFAULT 'DRAFT',
  `submitted_by` INT,
  `submitted_at` DATETIME,
  `validated_by` INT,
  `validated_at` DATETIME,

  `created_by` INT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  UNIQUE KEY `unique_saisie_commercial` (`commercial_id`, `annee`, `mois`, `decade`),
  FOREIGN KEY (`commercial_id`) REFERENCES `commerciaux`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: clients
-- ============================================================
CREATE TABLE IF NOT EXISTS `clients` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `commercial_id` INT NOT NULL,
  `nom` VARCHAR(200) NOT NULL,
  `type` ENUM('TOURISTIQUE','MESSAGERIE','ENTREPRISE') NOT NULL,
  `potentiel` ENUM('FAIBLE','MOYEN','FORT','STRATEGIQUE') NOT NULL,
  `statut` ENUM('NOUVEAU','ANCIEN') DEFAULT 'NOUVEAU',
  `telephone` VARCHAR(20),
  `email` VARCHAR(200),
  `adresse` TEXT,
  `notes` TEXT,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`commercial_id`) REFERENCES `commerciaux`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: ca_clients (CA par période)
-- ============================================================
CREATE TABLE IF NOT EXISTS `ca_clients` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `client_id` INT NOT NULL,
  `annee` YEAR NOT NULL,
  `mois` TINYINT NOT NULL,
  `decade` TINYINT NOT NULL,
  `ca_facture` DECIMAL(15,2) DEFAULT 0,
  `ca_encaisse` DECIMAL(15,2) DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`client_id`) REFERENCES `clients`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: saisies_qualite
-- ============================================================
CREATE TABLE IF NOT EXISTS `saisies_qualite` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `centre_id` INT NOT NULL,
  `annee` YEAR NOT NULL,
  `mois` TINYINT NOT NULL,
  `decade` TINYINT NOT NULL,

  -- Réclamations
  `reclamations_formulees` INT DEFAULT 0,
  `reclamations_traitees` INT DEFAULT 0,
  `actions_correctives` TEXT,

  -- Veille
  `veille_concurrentielle` TEXT,

  -- Incidents
  `incidents` TEXT,

  -- Prévisions S+1
  `evenements_s1` TEXT,

  `statut` ENUM('DRAFT','SUBMITTED','VALIDATED','LOCKED','REJECTED') DEFAULT 'DRAFT',
  `submitted_by` INT,
  `validated_by` INT,
  `validated_at` DATETIME,

  `created_by` INT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  FOREIGN KEY (`centre_id`) REFERENCES `centres_qualite`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: evenements
-- ============================================================
CREATE TABLE IF NOT EXISTS `evenements` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `titre` VARCHAR(300) NOT NULL,
  `type` ENUM('GREVE','PANNE','CONCURRENCE','METEO','AUTRE') NOT NULL,
  `impact_niveau` ENUM('FAIBLE','MOYEN','CRITIQUE') NOT NULL,
  `impact_activite` ENUM('POSITIF','NEGATIF') NOT NULL,
  `description` TEXT,
  `date_debut` DATE NOT NULL,
  `date_fin` DATE,
  `agences_concernees` TEXT COMMENT 'JSON array of agence IDs',
  `created_by` INT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: demandes_modification
-- ============================================================
CREATE TABLE IF NOT EXISTS `demandes_modification` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `module` ENUM('AGENCE','COMMERCIAL','QUALITE') NOT NULL,
  `record_id` INT NOT NULL,
  `champ` VARCHAR(100) NOT NULL,
  `valeur_ancienne` TEXT,
  `valeur_nouvelle` TEXT NOT NULL,
  `justification` TEXT NOT NULL,
  `statut` ENUM('PENDING','APPROVED','REFUSED') DEFAULT 'PENDING',
  `requested_by` INT NOT NULL,
  `requested_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `processed_by` INT,
  `processed_at` DATETIME,
  `refus_raison` TEXT,
  FOREIGN KEY (`requested_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: permissions
-- ============================================================
CREATE TABLE IF NOT EXISTS `permissions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `role` ENUM('ADMIN','AGENCY','COMMERCIAL_LOCATION','COMMERCIAL_MESSAGERIE','CENTER') NOT NULL,
  `module` VARCHAR(50) NOT NULL,
  `can_view` TINYINT(1) DEFAULT 0,
  `can_create` TINYINT(1) DEFAULT 0,
  `can_edit` TINYINT(1) DEFAULT 0,
  `can_validate` TINYINT(1) DEFAULT 0,
  `can_export` TINYINT(1) DEFAULT 0,
  UNIQUE KEY `role_module` (`role`, `module`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: audit_log
-- ============================================================
CREATE TABLE IF NOT EXISTS `audit_log` (
  `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT,
  `username` VARCHAR(100),
  `action` VARCHAR(50) NOT NULL,
  `module` VARCHAR(50),
  `record_id` INT,
  `champ` VARCHAR(100),
  `valeur_avant` TEXT,
  `valeur_apres` TEXT,
  `ip_address` VARCHAR(45),
  `user_agent` VARCHAR(500),
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user` (`user_id`),
  INDEX `idx_module` (`module`),
  INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: backup_log
-- ============================================================
CREATE TABLE IF NOT EXISTS `backup_log` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `filename` VARCHAR(300) NOT NULL,
  `size_bytes` BIGINT,
  `type` ENUM('MANUAL','AUTO') DEFAULT 'MANUAL',
  `created_by` INT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: objectifs
-- ============================================================
CREATE TABLE IF NOT EXISTS `objectifs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `agence_id` INT,
  `commercial_id` INT,
  `annee` YEAR NOT NULL,
  `mois` TINYINT NOT NULL,
  `objectif_ca` DECIMAL(15,2) DEFAULT 0,
  `objectif_messagerie` DECIMAL(15,2) DEFAULT 0,
  `objectif_bagage` DECIMAL(15,2) DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- DONNÉES INITIALES
-- ============================================================

-- Agences DR SUD
INSERT INTO `agences` (`code`, `nom`, `ville`, `region`) VALUES
('AGA', 'Agadir Centre', 'Agadir', 'SUD'),
('TIZ', 'Tiznit', 'Tiznit', 'SUD'),
('GOU', 'Goulimine', 'Goulimine', 'SUD'),
('TAN', 'Tan-Tan', 'Tan-Tan', 'SUD'),
('LAA', 'Laâyoune', 'Laâyoune', 'SUD'),
('DAK', 'Dakhla', 'Dakhla', 'SUD'),
('TZT', 'Taroudant', 'Taroudant', 'SUD'),
('OUA', 'Ouarzazate', 'Ouarzazate', 'SUD'),
('ZAG', 'Zagora', 'Zagora', 'SUD'),
('IFN', 'Ifni / Sidi Ifni', 'Sidi Ifni', 'SUD');

-- Commerciaux
INSERT INTO `commerciaux` (`nom`, `prenom`, `type`, `zone`) VALUES
('Commercial Location 1', 'Prénom', 'LOCATION', 'Zone Nord'),
('Commercial Location 2', 'Prénom', 'LOCATION', 'Zone Sud'),
('Commercial Messagerie 1', 'Prénom', 'MESSAGERIE', 'Zone Agadir'),
('Commercial Messagerie 2', 'Prénom', 'MESSAGERIE', 'Zone Sud');

-- Centres qualité
INSERT INTO `centres_qualite` (`nom`, `responsable`) VALUES
('Centre Qualité Agadir', 'MOULOUD'),
('Centre Qualité Sud', 'AAROUB RIFI HICHAM'),
('Centre Qualité Sahara', 'SAADAOUI SADI');

-- Utilisateurs (mot de passe: admin123 -> hashé)
INSERT INTO `users` (`username`, `password`, `full_name`, `role`, `entity_id`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrateur DR SUD', 'ADMIN', NULL),
('agence_aga', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Chef Agence Agadir', 'AGENCY', 1),
('agence_tiz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Chef Agence Tiznit', 'AGENCY', 2),
('com_loc_1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Commercial Location 1', 'COMMERCIAL_LOCATION', 1),
('com_msg_1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Commercial Messagerie 1', 'COMMERCIAL_MESSAGERIE', 3),
('qualite_1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'MOULOUD', 'CENTER', 1);

-- Permissions par défaut
INSERT INTO `permissions` (`role`, `module`, `can_view`, `can_create`, `can_edit`, `can_validate`, `can_export`) VALUES
('ADMIN', 'dashboard', 1, 1, 1, 1, 1),
('ADMIN', 'agences', 1, 1, 1, 1, 1),
('ADMIN', 'commercial', 1, 1, 1, 1, 1),
('ADMIN', 'qualite', 1, 1, 1, 1, 1),
('ADMIN', 'evenements', 1, 1, 1, 1, 1),
('ADMIN', 'validation', 1, 0, 0, 1, 1),
('ADMIN', 'rapports', 1, 1, 1, 1, 1),
('ADMIN', 'admin', 1, 1, 1, 1, 1),
('AGENCY', 'dashboard', 1, 0, 0, 0, 1),
('AGENCY', 'agences', 1, 1, 1, 0, 1),
('AGENCY', 'commercial', 0, 0, 0, 0, 0),
('AGENCY', 'qualite', 0, 0, 0, 0, 0),
('AGENCY', 'evenements', 1, 0, 0, 0, 0),
('AGENCY', 'validation', 1, 0, 0, 0, 0),
('AGENCY', 'rapports', 1, 0, 0, 0, 1),
('AGENCY', 'admin', 0, 0, 0, 0, 0),
('COMMERCIAL_LOCATION', 'dashboard', 1, 0, 0, 0, 0),
('COMMERCIAL_LOCATION', 'agences', 0, 0, 0, 0, 0),
('COMMERCIAL_LOCATION', 'commercial', 1, 1, 1, 0, 1),
('COMMERCIAL_LOCATION', 'qualite', 0, 0, 0, 0, 0),
('COMMERCIAL_LOCATION', 'evenements', 1, 0, 0, 0, 0),
('COMMERCIAL_LOCATION', 'validation', 1, 0, 0, 0, 0),
('COMMERCIAL_LOCATION', 'rapports', 1, 0, 0, 0, 1),
('COMMERCIAL_LOCATION', 'admin', 0, 0, 0, 0, 0),
('COMMERCIAL_MESSAGERIE', 'dashboard', 1, 0, 0, 0, 0),
('COMMERCIAL_MESSAGERIE', 'agences', 0, 0, 0, 0, 0),
('COMMERCIAL_MESSAGERIE', 'commercial', 1, 1, 1, 0, 1),
('COMMERCIAL_MESSAGERIE', 'qualite', 0, 0, 0, 0, 0),
('COMMERCIAL_MESSAGERIE', 'evenements', 1, 0, 0, 0, 0),
('COMMERCIAL_MESSAGERIE', 'validation', 1, 0, 0, 0, 0),
('COMMERCIAL_MESSAGERIE', 'rapports', 1, 0, 0, 0, 1),
('COMMERCIAL_MESSAGERIE', 'admin', 0, 0, 0, 0, 0),
('CENTER', 'dashboard', 1, 0, 0, 0, 0),
('CENTER', 'agences', 0, 0, 0, 0, 0),
('CENTER', 'commercial', 0, 0, 0, 0, 0),
('CENTER', 'qualite', 1, 1, 1, 0, 1),
('CENTER', 'evenements', 1, 0, 0, 0, 0),
('CENTER', 'validation', 1, 0, 0, 0, 0),
('CENTER', 'rapports', 1, 0, 0, 0, 1),
('CENTER', 'admin', 0, 0, 0, 0, 0);

SET FOREIGN_KEY_CHECKS = 1;
