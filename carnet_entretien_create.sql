USE kernindsql001;


-- carnet_entretien_final.sql
-- Désactiver temporairement les vérifications de clés étrangères
SET FOREIGN_KEY_CHECKS = 0;

-- Suppression des tables existantes dans l'ordre inverse
DROP TABLE IF EXISTS c_garanties_contrat;
DROP TABLE IF EXISTS c_contrats_assurance;
DROP TABLE IF EXISTS c_entretiens;
DROP TABLE IF EXISTS c_vehicules;
DROP TABLE IF EXISTS c_adresses;
DROP TABLE IF EXISTS c_types_garantie;
DROP TABLE IF EXISTS c_users;

-- Réactiver les vérifications de clés étrangères
SET FOREIGN_KEY_CHECKS = 1;

-- Table des utilisateurs
CREATE TABLE IF NOT EXISTS c_users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(255) NOT NULL,
    login_code VARCHAR(6) NULL,
    login_code_expires DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des types de garanties
CREATE TABLE IF NOT EXISTS c_types_garantie (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    description TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertion des types de garanties standards
INSERT IGNORE INTO c_types_garantie (nom, description) VALUES
('Responsabilité Civile', 'Garantie obligatoire couvrant les dommages causés à autrui'),
('Dommages Tous Accidents', 'Couvre les dommages à votre véhicule, même en cas de responsabilité'),
('Vol et Incendie', 'Protection contre le vol et l\'incendie du véhicule'),
('Bris de Glace', 'Couvre la réparation ou le remplacement des vitres'),
('Assistance 0km', 'Assistance en cas de panne, même à domicile'),
('Protection Juridique', 'Aide pour les litiges liés à l\'usage du véhicule'),
('Conducteur Occasionnel', 'Couvre les conducteurs non déclarés au contrat'),
('Objets Personnels', 'Couvre le vol ou la détérioration des objets dans le véhicule');

-- Table des adresses (garages et assureurs)
CREATE TABLE IF NOT EXISTS c_adresses (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    nom VARCHAR(255) NOT NULL,
    type ENUM('garage', 'assureur', 'autre') NOT NULL DEFAULT 'garage',
    adresse VARCHAR(255) NOT NULL,
    ville VARCHAR(100) NOT NULL,
    code_postal VARCHAR(20) NOT NULL,
    telephone VARCHAR(20) NULL,
    email VARCHAR(255) NULL,
    site_web VARCHAR(512) NULL,
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_adresse_user
        FOREIGN KEY (user_id)
        REFERENCES c_users (id)
        ON DELETE CASCADE,
    CONSTRAINT chk_adresse_telephone
        CHECK (telephone IS NULL OR telephone REGEXP '^[0-9 +-().]{10,20}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des véhicules
CREATE TABLE IF NOT EXISTS c_vehicules (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    marque VARCHAR(100) NOT NULL,
    modele VARCHAR(100) NOT NULL,
    motorisation VARCHAR(100) NOT NULL,
    immatriculation VARCHAR(50) NOT NULL,
    kilometrage INT UNSIGNED NOT NULL,
    annee INT NULL,
    contrat_assurance_id INT UNSIGNED NULL,
    controle_technique_date DATE NULL,
    controle_technique_prochain_date DATE NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_vehicule_user
        FOREIGN KEY (user_id)
        REFERENCES c_users (id)
        ON DELETE CASCADE,
    CONSTRAINT chk_vehicule_annee
        CHECK (annee IS NULL OR (annee >= 1900 AND annee <= 2100)),
    CONSTRAINT chk_vehicule_immatriculation
        CHECK (immatriculation REGEXP '^[A-Z0-9 -]{1,50}$'),
    UNIQUE KEY uk_vehicule_immatriculation (user_id, immatriculation)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des contrats d'assurance
CREATE TABLE IF NOT EXISTS c_contrats_assurance (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    vehicule_id INT UNSIGNED NOT NULL,
    assureur_id INT UNSIGNED NOT NULL,
    numero_contrat VARCHAR(50) NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    montant_cotisation DECIMAL(10, 2) UNSIGNED NOT NULL,
    frequence_paiement ENUM('mensuelle', 'trimestrielle', 'semestrielle', 'annuelle') NOT NULL DEFAULT 'annuelle',
    mode_paiement ENUM('prélèvement', 'carte', 'chèque', 'virement') NOT NULL DEFAULT 'prélèvement',
    bonus_malus INT DEFAULT 50,
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_contrat_vehicule
        FOREIGN KEY (vehicule_id)
        REFERENCES c_vehicules (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_contrat_assureur
        FOREIGN KEY (assureur_id)
        REFERENCES c_adresses (id)
        ON DELETE CASCADE,
    CONSTRAINT chk_contrat_bonus_malus
        CHECK (bonus_malus BETWEEN 0 AND 100),
    CONSTRAINT chk_contrat_montant
        CHECK (montant_cotisation > 0),
    CONSTRAINT chk_contrat_dates
        CHECK (date_debut <= date_fin),
    UNIQUE KEY uk_contrat_vehicule (vehicule_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des garanties du contrat
CREATE TABLE IF NOT EXISTS c_garanties_contrat (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    contrat_id INT UNSIGNED NOT NULL,
    type_garantie_id INT UNSIGNED NOT NULL,
    franchise DECIMAL(10, 2) UNSIGNED NULL,
    plafond DECIMAL(10, 2) UNSIGNED NULL,
    inclus BOOLEAN NOT NULL DEFAULT TRUE,
    details TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_garantie_contrat
        FOREIGN KEY (contrat_id)
        REFERENCES c_contrats_assurance (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_garantie_type
        FOREIGN KEY (type_garantie_id)
        REFERENCES c_types_garantie (id)
        ON DELETE CASCADE,
    CONSTRAINT chk_garantie_franchise
        CHECK (franchise IS NULL OR franchise >= 0),
    CONSTRAINT chk_garantie_plafond
        CHECK (plafond IS NULL OR plafond > 0),
    UNIQUE KEY uk_garantie_contrat_type (contrat_id, type_garantie_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des entretiens
CREATE TABLE IF NOT EXISTS c_entretiens (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    vehicule_id INT UNSIGNED NOT NULL,
    adresse_id INT UNSIGNED NULL,
    date DATE NOT NULL,
    objet VARCHAR(255) NOT NULL,
    montant DECIMAL(10, 2) UNSIGNED NOT NULL,
    kilometrage INT UNSIGNED NOT NULL,
    facture_url VARCHAR(512) NULL,
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_entretien_vehicule
        FOREIGN KEY (vehicule_id)
        REFERENCES c_vehicules (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_entretien_adresse
        FOREIGN KEY (adresse_id)
        REFERENCES c_adresses (id)
        ON DELETE SET NULL,
    CONSTRAINT chk_entretien_montant
        CHECK (montant > 0),
    CONSTRAINT chk_entretien_kilometrage
        CHECK (kilometrage >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ajout de la contrainte de clé étrangère pour le contrat d'assurance
ALTER TABLE c_vehicules
ADD CONSTRAINT fk_vehicule_contrat
    FOREIGN KEY (contrat_assurance_id)
    REFERENCES c_contrats_assurance (id)
    ON DELETE SET NULL;
