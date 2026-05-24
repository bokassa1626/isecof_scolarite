-- =====================================================
-- ISECOF BUKAVU - SYSTÈME DE SUIVI DE SCOLARITÉ
-- Base de données MySQL - Version 1.0
-- =====================================================

CREATE DATABASE IF NOT EXISTS isecof_scolarite 
    CHARACTER SET utf8mb4 
    COLLATE utf8mb4_unicode_ci;

USE isecof_scolarite;

CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL UNIQUE,
    description VARCHAR(255),
    niveau_permission INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role_id INT NOT NULL,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100),
    telephone VARCHAR(20),
    photo_url VARCHAR(255),
    est_actif BOOLEAN DEFAULT TRUE,
    derniere_connexion TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id)
);

CREATE TABLE annee_academique (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(20) NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    est_active BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE departement (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE,
    nom VARCHAR(100) NOT NULL,
    description TEXT,
    chef_dept_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE promotion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(10) NOT NULL,
    nom VARCHAR(100) NOT NULL,
    departement_id INT NOT NULL,
    niveau INT NOT NULL,
    frais_inscription DECIMAL(10,2) DEFAULT 0,
    frais_minerval DECIMAL(10,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (departement_id) REFERENCES departement(id) ON DELETE CASCADE,
    UNIQUE KEY unique_promo_dept (code, departement_id)
);

CREATE TABLE etudiant (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matricule VARCHAR(20) NOT NULL UNIQUE,
    nom VARCHAR(100) NOT NULL,
    postnom VARCHAR(100),
    prenom VARCHAR(100),
    sexe ENUM('M', 'F') NOT NULL,
    date_naissance DATE,
    lieu_naissance VARCHAR(100),
    nationalite VARCHAR(50) DEFAULT 'Congolaise',
    etat_civil ENUM('Célibataire', 'Marié', 'Divorcé', 'Veuf') DEFAULT 'Célibataire',
    telephone VARCHAR(20),
    email VARCHAR(100),
    adresse TEXT,
    photo_url VARCHAR(255),
    contact_urgence_nom VARCHAR(100),
    contact_urgence_tel VARCHAR(20),
    statut ENUM('Actif', 'Suspendu', 'Diplômé', 'Abandon', 'Transféré') DEFAULT 'Actif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE inscription (
    id INT AUTO_INCREMENT PRIMARY KEY,
    etudiant_id INT NOT NULL,
    promotion_id INT NOT NULL,
    annee_academique_id INT NOT NULL,
    date_inscription DATE NOT NULL,
    type_inscription ENUM('Nouvelle', 'Réinscription', 'Transfert') DEFAULT 'Nouvelle',
    frais_inscription DECIMAL(10,2) DEFAULT 0,
    frais_paye DECIMAL(10,2) DEFAULT 0,
    est_complete BOOLEAN DEFAULT FALSE,
    valide_par INT NULL,
    date_validation TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (etudiant_id) REFERENCES etudiant(id) ON DELETE CASCADE,
    FOREIGN KEY (promotion_id) REFERENCES promotion(id) ON DELETE CASCADE,
    FOREIGN KEY (annee_academique_id) REFERENCES annee_academique(id) ON DELETE CASCADE,
    FOREIGN KEY (valide_par) REFERENCES utilisateurs(id),
    UNIQUE KEY unique_inscription (etudiant_id, promotion_id, annee_academique_id)
);

CREATE TABLE enseignant (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matricule_ens VARCHAR(20) NOT NULL UNIQUE,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100),
    grade ENUM('Assistant', 'Chef de Travaux', 'Professeur') DEFAULT 'Assistant',
    specialite VARCHAR(100),
    telephone VARCHAR(20),
    email VARCHAR(100),
    departement_id INT,
    est_actif BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (departement_id) REFERENCES departement(id) ON DELETE SET NULL
);

CREATE TABLE cours (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    intitule VARCHAR(200) NOT NULL,
    credits INT DEFAULT 3,
    volume_horaire INT DEFAULT 30,
    departement_id INT NOT NULL,
    enseignant_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (departement_id) REFERENCES departement(id) ON DELETE CASCADE,
    FOREIGN KEY (enseignant_id) REFERENCES enseignant(id) ON DELETE SET NULL
);

CREATE TABLE programme_cours (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cours_id INT NOT NULL,
    promotion_id INT NOT NULL,
    annee_academique_id INT NOT NULL,
    semestre ENUM('1', '2') NOT NULL,
    ponderation_devoir DECIMAL(5,2) DEFAULT 40.00,
    ponderation_examen DECIMAL(5,2) DEFAULT 60.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cours_id) REFERENCES cours(id) ON DELETE CASCADE,
    FOREIGN KEY (promotion_id) REFERENCES promotion(id) ON DELETE CASCADE,
    FOREIGN KEY (annee_academique_id) REFERENCES annee_academique(id) ON DELETE CASCADE,
    UNIQUE KEY unique_programme (cours_id, promotion_id, annee_academique_id, semestre)
);

CREATE TABLE evaluation (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cours_id INT NOT NULL,
    programme_id INT NOT NULL,
    type ENUM('Devoir', 'Examen', 'Rattrapage') NOT NULL,
    session ENUM('1', '2') NOT NULL,
    date_evaluation DATE,
    max_points DECIMAL(5,2) DEFAULT 20.00,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cours_id) REFERENCES cours(id) ON DELETE CASCADE,
    FOREIGN KEY (programme_id) REFERENCES programme_cours(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES utilisateurs(id)
);

CREATE TABLE note (
    id INT AUTO_INCREMENT PRIMARY KEY,
    etudiant_id INT NOT NULL,
    evaluation_id INT NOT NULL,
    valeur DECIMAL(5,2) NOT NULL,
    mention VARCHAR(20),
    date_saisie TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    saisi_par INT NOT NULL,
    valide_par INT,
    est_validee BOOLEAN DEFAULT FALSE,
    date_validation TIMESTAMP NULL,
    justification_modif TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (etudiant_id) REFERENCES etudiant(id) ON DELETE CASCADE,
    FOREIGN KEY (evaluation_id) REFERENCES evaluation(id) ON DELETE CASCADE,
    FOREIGN KEY (saisi_par) REFERENCES utilisateurs(id),
    FOREIGN KEY (valide_par) REFERENCES utilisateurs(id),
    UNIQUE KEY unique_note (etudiant_id, evaluation_id)
);

CREATE TABLE paiement (
    id INT AUTO_INCREMENT PRIMARY KEY,
    etudiant_id INT NOT NULL,
    inscription_id INT,
    type_frais ENUM('Inscription', 'Minerval', 'Examen', 'Autre') NOT NULL,
    montant DECIMAL(10,2) NOT NULL,
    date_paiement DATE NOT NULL,
    reference VARCHAR(50),
    mode_paiement ENUM('Cash', 'Mobile Money', 'Virement', 'Banque') DEFAULT 'Cash',
    statut ENUM('En attente', 'Validé', 'Rejeté') DEFAULT 'En attente',
    valide_par INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (etudiant_id) REFERENCES etudiant(id) ON DELETE CASCADE,
    FOREIGN KEY (inscription_id) REFERENCES inscription(id) ON DELETE SET NULL,
    FOREIGN KEY (valide_par) REFERENCES utilisateurs(id)
);

CREATE TABLE document (
    id INT AUTO_INCREMENT PRIMARY KEY,
    etudiant_id INT NOT NULL,
    type ENUM('Attestation inscription', 'Carte étudiant', 'Relevé provisoire', 'Relevé définitif', 'Bulletin', 'Attestation réussite', 'Diplôme') NOT NULL,
    chemin_fichier VARCHAR(255),
    numero_document VARCHAR(50),
    date_generation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    est_signe BOOLEAN DEFAULT FALSE,
    generated_by INT,
    FOREIGN KEY (etudiant_id) REFERENCES etudiant(id) ON DELETE CASCADE,
    FOREIGN KEY (generated_by) REFERENCES utilisateurs(id)
);

CREATE TABLE presence (
    id INT AUTO_INCREMENT PRIMARY KEY,
    etudiant_id INT NOT NULL,
    cours_id INT NOT NULL,
    date_presence DATE NOT NULL,
    statut ENUM('Présent', 'Absent', 'Justifié') DEFAULT 'Présent',
    justification TEXT,
    enregistre_par INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (etudiant_id) REFERENCES etudiant(id) ON DELETE CASCADE,
    FOREIGN KEY (cours_id) REFERENCES cours(id) ON DELETE CASCADE,
    FOREIGN KEY (enregistre_par) REFERENCES utilisateurs(id)
);

ALTER TABLE departement 
    ADD FOREIGN KEY (chef_dept_id) REFERENCES utilisateurs(id) ON DELETE SET NULL;

CREATE TABLE audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT,
    action VARCHAR(50) NOT NULL,
    entite VARCHAR(50) NOT NULL,
    entite_id INT,
    details TEXT,
    ip_address VARCHAR(45),
    date_action TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

CREATE TABLE notification (
    id INT AUTO_INCREMENT PRIMARY KEY,
    destinataire_id INT NOT NULL,
    type ENUM('Info', 'Alerte', 'Rappel', 'Succès') DEFAULT 'Info',
    titre VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    canal ENUM('In-app', 'Email', 'SMS') DEFAULT 'In-app',
    est_lue BOOLEAN DEFAULT FALSE,
    date_envoi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (destinataire_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

-- DONNÉES INITIALES
INSERT INTO roles (nom, description, niveau_permission) VALUES
('Étudiant', 'Consultation notes, inscriptions, paiements', 1),
('Enseignant', 'Saisie notes, gestion cours, présences', 2),
('Secrétaire Académique', 'Gestion inscriptions, dossiers, attestations', 3),
('Chef de Département', 'Validation programmes, supervision', 4),
('Doyen', 'Pilotage académique, statistiques', 5),
('Comptable', 'Gestion financière, paiements', 4),
('Agent Bibliothèque', 'Gestion prêts, réservations', 3),
('Responsable RH', 'Gestion personnel', 4),
('Administrateur', 'Configuration, sécurité, sauvegardes', 10),
('Parent/Tuteur', 'Suivi progression limité', 1),
('Agent Ministère', 'Extraction données statistiques', 2),
('Alumni', 'Accès archives, réseau', 1);

INSERT INTO annee_academique (libelle, date_debut, date_fin, est_active) VALUES
('2025-2026', '2025-09-01', '2026-07-31', TRUE);

INSERT INTO departement (code, nom, description) VALUES
('FCG', 'Faculté de Commerce et Gestion', 'Sciences commerciales et management'),
('FDR', 'Faculté de Droit', 'Sciences juridiques'),
('FSE', 'Faculté des Sciences Économiques', 'Économie et finance');

INSERT INTO promotion (code, nom, departement_id, niveau, frais_inscription, frais_minerval) VALUES
('L1-FCG', 'Licence 1', 1, 1, 150.00, 300.00),
('L2-FCG', 'Licence 2', 1, 2, 150.00, 300.00),
('L3-FCG', 'Licence 3', 1, 3, 150.00, 300.00),
('L1-FDR', 'Licence 1', 2, 1, 150.00, 300.00),
('L1-FSE', 'Licence 1', 3, 1, 150.00, 300.00);

-- Admin par défaut: Admin@2026
INSERT INTO utilisateurs (email, password_hash, role_id, nom, prenom, est_actif) VALUES
('admin@isecof.edu', '$2y$10$2pccNDwbjFw/9pDkeoPcc.mzuEqeA7R.CKqizRoRzcj0vSfTWiB3G', 9, 'Administrateur', 'Système', TRUE);

-- VUES
CREATE VIEW vue_etudiants_actifs AS
SELECT e.*, p.nom as promotion_nom, d.nom as departement_nom, aa.libelle as annee_academique
FROM etudiant e
LEFT JOIN inscription i ON e.id = i.etudiant_id AND i.est_complete = TRUE
LEFT JOIN promotion p ON i.promotion_id = p.id
LEFT JOIN departement d ON p.departement_id = d.id
LEFT JOIN annee_academique aa ON i.annee_academique_id = aa.id
WHERE e.statut = 'Actif';

CREATE VIEW vue_notes_valides AS
SELECT n.*, e.matricule, ev.type as type_evaluation, c.intitule as cours_intitule, c.code as cours_code
FROM note n
JOIN etudiant e ON n.etudiant_id = e.id
JOIN evaluation ev ON n.evaluation_id = ev.id
JOIN cours c ON ev.cours_id = c.id
WHERE n.est_validee = TRUE;
