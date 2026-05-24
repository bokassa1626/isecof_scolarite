USE isecof_scolarite;

CREATE TABLE IF NOT EXISTS inscription (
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

CREATE TABLE IF NOT EXISTS evaluation (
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

CREATE TABLE IF NOT EXISTS note (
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

CREATE TABLE IF NOT EXISTS paiement (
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

CREATE TABLE IF NOT EXISTS document (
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

CREATE TABLE IF NOT EXISTS presence (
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

CREATE OR REPLACE VIEW vue_etudiants_actifs AS
SELECT e.*, p.nom as promotion_nom, d.nom as departement_nom, aa.libelle as annee_academique
FROM etudiant e
LEFT JOIN inscription i ON e.id = i.etudiant_id AND i.est_complete = TRUE
LEFT JOIN promotion p ON i.promotion_id = p.id
LEFT JOIN departement d ON p.departement_id = d.id
LEFT JOIN annee_academique aa ON i.annee_academique_id = aa.id
WHERE e.statut = 'Actif';

CREATE OR REPLACE VIEW vue_notes_valides AS
SELECT n.*, e.matricule, ev.type as type_evaluation, c.intitule as cours_intitule, c.code as cours_code
FROM note n
JOIN etudiant e ON n.etudiant_id = e.id
JOIN evaluation ev ON n.evaluation_id = ev.id
JOIN cours c ON ev.cours_id = c.id
WHERE n.est_validee = TRUE;

UPDATE utilisateurs
SET password_hash = '$2y$10$2pccNDwbjFw/9pDkeoPcc.mzuEqeA7R.CKqizRoRzcj0vSfTWiB3G'
WHERE email = 'admin@isecof.edu';
