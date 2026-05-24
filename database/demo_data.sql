-- =====================================================
-- ISECOF Scolarite - Donnees de demonstration
-- Importable plusieurs fois sans creer de doublons majeurs.
-- Prerequis: database/isecof_scolarite.sql deja importe.
-- =====================================================

USE isecof_scolarite;

START TRANSACTION;

INSERT IGNORE INTO annee_academique (libelle, date_debut, date_fin, est_active) VALUES
('2024-2025', '2024-09-01', '2025-07-31', FALSE),
('2026-2027', '2026-09-01', '2027-07-31', FALSE);

INSERT IGNORE INTO departement (code, nom, description) VALUES
('INFO', 'Informatique de Gestion', 'Systemes d information, programmation et gestion numerique'),
('FIN', 'Finance et Banque', 'Finance, comptabilite, banque et fiscalite');

INSERT IGNORE INTO promotion (code, nom, departement_id, niveau, frais_inscription, frais_minerval)
SELECT 'L2-FDR', 'Licence 2', d.id, 2, 150.00, 320.00 FROM departement d WHERE d.code = 'FDR';
INSERT IGNORE INTO promotion (code, nom, departement_id, niveau, frais_inscription, frais_minerval)
SELECT 'L2-FSE', 'Licence 2', d.id, 2, 150.00, 330.00 FROM departement d WHERE d.code = 'FSE';
INSERT IGNORE INTO promotion (code, nom, departement_id, niveau, frais_inscription, frais_minerval)
SELECT 'L1-INFO', 'Licence 1', d.id, 1, 160.00, 350.00 FROM departement d WHERE d.code = 'INFO';
INSERT IGNORE INTO promotion (code, nom, departement_id, niveau, frais_inscription, frais_minerval)
SELECT 'L1-FIN', 'Licence 1', d.id, 1, 155.00, 340.00 FROM departement d WHERE d.code = 'FIN';

INSERT IGNORE INTO utilisateurs (email, password_hash, role_id, nom, prenom, telephone, est_actif)
SELECT 'secretaire@isecof.edu', '$2y$10$2pccNDwbjFw/9pDkeoPcc.mzuEqeA7R.CKqizRoRzcj0vSfTWiB3G', r.id, 'Mugisho', 'Aline', '+243970000101', TRUE
FROM roles r WHERE r.nom = 'Secretaire Academique' OR r.nom = 'Secrétaire Académique';
INSERT IGNORE INTO utilisateurs (email, password_hash, role_id, nom, prenom, telephone, est_actif)
SELECT 'comptable@isecof.edu', '$2y$10$2pccNDwbjFw/9pDkeoPcc.mzuEqeA7R.CKqizRoRzcj0vSfTWiB3G', r.id, 'Balume', 'Patrick', '+243970000102', TRUE
FROM roles r WHERE r.nom = 'Comptable';
INSERT IGNORE INTO utilisateurs (email, password_hash, role_id, nom, prenom, telephone, est_actif)
SELECT 'doyen@isecof.edu', '$2y$10$2pccNDwbjFw/9pDkeoPcc.mzuEqeA7R.CKqizRoRzcj0vSfTWiB3G', r.id, 'Cirimwami', 'Emmanuel', '+243970000103', TRUE
FROM roles r WHERE r.nom = 'Doyen';

INSERT IGNORE INTO enseignant (matricule_ens, nom, prenom, grade, specialite, telephone, email, departement_id)
SELECT 'ENS-2026-001', 'Munyakazi', 'Jean', 'Professeur', 'Comptabilite generale', '+243970001001', 'j.munyakazi@isecof.edu', d.id FROM departement d WHERE d.code = 'FCG';
INSERT IGNORE INTO enseignant (matricule_ens, nom, prenom, grade, specialite, telephone, email, departement_id)
SELECT 'ENS-2026-002', 'Bisimwa', 'Clarisse', 'Chef de Travaux', 'Droit civil', '+243970001002', 'c.bisimwa@isecof.edu', d.id FROM departement d WHERE d.code = 'FDR';
INSERT IGNORE INTO enseignant (matricule_ens, nom, prenom, grade, specialite, telephone, email, departement_id)
SELECT 'ENS-2026-003', 'Kambale', 'David', 'Assistant', 'Microeconomie', '+243970001003', 'd.kambale@isecof.edu', d.id FROM departement d WHERE d.code = 'FSE';
INSERT IGNORE INTO enseignant (matricule_ens, nom, prenom, grade, specialite, telephone, email, departement_id)
SELECT 'ENS-2026-004', 'Namwezi', 'Grace', 'Chef de Travaux', 'Programmation web', '+243970001004', 'g.namwezi@isecof.edu', d.id FROM departement d WHERE d.code = 'INFO';

INSERT IGNORE INTO cours (code, intitule, credits, volume_horaire, departement_id, enseignant_id)
SELECT 'FCG101', 'Comptabilite generale I', 4, 45, d.id, e.id FROM departement d LEFT JOIN enseignant e ON e.matricule_ens = 'ENS-2026-001' WHERE d.code = 'FCG';
INSERT IGNORE INTO cours (code, intitule, credits, volume_horaire, departement_id, enseignant_id)
SELECT 'FDR101', 'Introduction au droit civil', 4, 45, d.id, e.id FROM departement d LEFT JOIN enseignant e ON e.matricule_ens = 'ENS-2026-002' WHERE d.code = 'FDR';
INSERT IGNORE INTO cours (code, intitule, credits, volume_horaire, departement_id, enseignant_id)
SELECT 'FSE101', 'Microeconomie I', 4, 45, d.id, e.id FROM departement d LEFT JOIN enseignant e ON e.matricule_ens = 'ENS-2026-003' WHERE d.code = 'FSE';
INSERT IGNORE INTO cours (code, intitule, credits, volume_horaire, departement_id, enseignant_id)
SELECT 'INFO101', 'Algorithmique et programmation', 5, 60, d.id, e.id FROM departement d LEFT JOIN enseignant e ON e.matricule_ens = 'ENS-2026-004' WHERE d.code = 'INFO';

INSERT IGNORE INTO etudiant (matricule, nom, postnom, prenom, sexe, date_naissance, lieu_naissance, telephone, email, adresse, contact_urgence_nom, contact_urgence_tel, statut) VALUES
('ISECOF/2026/0101', 'Mushagalusa', 'Mwira', 'Cedrick', 'M', '2003-04-12', 'Bukavu', '+243970010101', 'cedrick.mushagalusa@example.com', 'Ibanda, Bukavu', 'Mwira Pascal', '+243970020101', 'Actif'),
('ISECOF/2026/0102', 'Nsimire', 'Bahati', 'Esther', 'F', '2004-08-20', 'Kabare', '+243970010102', 'esther.nsimire@example.com', 'Kadutu, Bukavu', 'Bahati Jeanne', '+243970020102', 'Actif'),
('ISECOF/2026/0103', 'Mugisha', 'Ciza', 'Daniel', 'M', '2002-11-03', 'Walungu', '+243970010103', 'daniel.mugisha@example.com', 'Bagira, Bukavu', 'Ciza Albert', '+243970020103', 'Actif'),
('ISECOF/2026/0104', 'Amani', 'Zawadi', 'Sarah', 'F', '2005-01-18', 'Bukavu', '+243970010104', 'sarah.amani@example.com', 'Nguba, Bukavu', 'Zawadi Chantal', '+243970020104', 'Actif'),
('ISECOF/2026/0105', 'Byamungu', 'Lukusa', 'Joel', 'M', '2001-06-09', 'Uvira', '+243970010105', 'joel.byamungu@example.com', 'Panzi, Bukavu', 'Lukusa Moise', '+243970020105', 'Suspendu'),
('ISECOF/2026/0106', 'Mwanamungu', 'Safari', 'Rebecca', 'F', '2003-09-27', 'Bukavu', '+243970010106', 'rebecca.mwanamungu@example.com', 'Muhungu, Bukavu', 'Safari Noella', '+243970020106', 'Actif');

INSERT IGNORE INTO inscription (etudiant_id, promotion_id, annee_academique_id, date_inscription, type_inscription, frais_inscription, frais_paye, est_complete)
SELECT e.id, p.id, aa.id, '2025-09-10', 'Nouvelle', p.frais_inscription, p.frais_inscription, TRUE
FROM etudiant e JOIN promotion p ON p.code = 'L1-FCG' JOIN annee_academique aa ON aa.libelle = '2025-2026'
WHERE e.matricule IN ('ISECOF/2026/0101', 'ISECOF/2026/0102');
INSERT IGNORE INTO inscription (etudiant_id, promotion_id, annee_academique_id, date_inscription, type_inscription, frais_inscription, frais_paye, est_complete)
SELECT e.id, p.id, aa.id, '2025-09-12', 'Nouvelle', p.frais_inscription, p.frais_inscription, TRUE
FROM etudiant e JOIN promotion p ON p.code = 'L1-FDR' JOIN annee_academique aa ON aa.libelle = '2025-2026'
WHERE e.matricule = 'ISECOF/2026/0103';
INSERT IGNORE INTO inscription (etudiant_id, promotion_id, annee_academique_id, date_inscription, type_inscription, frais_inscription, frais_paye, est_complete)
SELECT e.id, p.id, aa.id, '2025-09-15', 'Nouvelle', p.frais_inscription, p.frais_inscription, TRUE
FROM etudiant e JOIN promotion p ON p.code = 'L1-FSE' JOIN annee_academique aa ON aa.libelle = '2025-2026'
WHERE e.matricule = 'ISECOF/2026/0104';
INSERT IGNORE INTO inscription (etudiant_id, promotion_id, annee_academique_id, date_inscription, type_inscription, frais_inscription, frais_paye, est_complete)
SELECT e.id, p.id, aa.id, '2025-09-17', 'Transfert', p.frais_inscription, 75.00, FALSE
FROM etudiant e JOIN promotion p ON p.code = 'L1-INFO' JOIN annee_academique aa ON aa.libelle = '2025-2026'
WHERE e.matricule IN ('ISECOF/2026/0105', 'ISECOF/2026/0106');

INSERT IGNORE INTO programme_cours (cours_id, promotion_id, annee_academique_id, semestre)
SELECT c.id, p.id, aa.id, '1' FROM cours c JOIN promotion p ON p.code = 'L1-FCG' JOIN annee_academique aa ON aa.libelle = '2025-2026' WHERE c.code = 'FCG101';
INSERT IGNORE INTO programme_cours (cours_id, promotion_id, annee_academique_id, semestre)
SELECT c.id, p.id, aa.id, '1' FROM cours c JOIN promotion p ON p.code = 'L1-FDR' JOIN annee_academique aa ON aa.libelle = '2025-2026' WHERE c.code = 'FDR101';
INSERT IGNORE INTO programme_cours (cours_id, promotion_id, annee_academique_id, semestre)
SELECT c.id, p.id, aa.id, '1' FROM cours c JOIN promotion p ON p.code = 'L1-FSE' JOIN annee_academique aa ON aa.libelle = '2025-2026' WHERE c.code = 'FSE101';
INSERT IGNORE INTO programme_cours (cours_id, promotion_id, annee_academique_id, semestre)
SELECT c.id, p.id, aa.id, '1' FROM cours c JOIN promotion p ON p.code = 'L1-INFO' JOIN annee_academique aa ON aa.libelle = '2025-2026' WHERE c.code = 'INFO101';

INSERT INTO evaluation (cours_id, programme_id, type, session, date_evaluation, max_points, created_by)
SELECT c.id, pc.id, 'Devoir', '1', '2026-03-15', 20.00, u.id
FROM cours c JOIN programme_cours pc ON pc.cours_id = c.id LEFT JOIN utilisateurs u ON u.email = 'admin@isecof.edu'
WHERE c.code = 'FCG101' AND NOT EXISTS (SELECT 1 FROM evaluation ev WHERE ev.programme_id = pc.id AND ev.type = 'Devoir' AND ev.session = '1');
INSERT INTO evaluation (cours_id, programme_id, type, session, date_evaluation, max_points, created_by)
SELECT c.id, pc.id, 'Examen', '1', '2026-04-20', 20.00, u.id
FROM cours c JOIN programme_cours pc ON pc.cours_id = c.id LEFT JOIN utilisateurs u ON u.email = 'admin@isecof.edu'
WHERE c.code = 'FCG101' AND NOT EXISTS (SELECT 1 FROM evaluation ev WHERE ev.programme_id = pc.id AND ev.type = 'Examen' AND ev.session = '1');

INSERT IGNORE INTO note (etudiant_id, evaluation_id, valeur, mention, saisi_par, valide_par, est_validee, date_validation)
SELECT e.id, ev.id, 15.50, 'Tres Bien', u.id, u.id, TRUE, NOW()
FROM etudiant e JOIN evaluation ev ON ev.type = 'Devoir' JOIN cours c ON c.id = ev.cours_id AND c.code = 'FCG101' JOIN utilisateurs u ON u.email = 'admin@isecof.edu'
WHERE e.matricule = 'ISECOF/2026/0101';
INSERT IGNORE INTO note (etudiant_id, evaluation_id, valeur, mention, saisi_par, est_validee)
SELECT e.id, ev.id, 12.00, 'Bien', u.id, FALSE
FROM etudiant e JOIN evaluation ev ON ev.type = 'Examen' JOIN cours c ON c.id = ev.cours_id AND c.code = 'FCG101' JOIN utilisateurs u ON u.email = 'admin@isecof.edu'
WHERE e.matricule = 'ISECOF/2026/0102';

INSERT INTO paiement (etudiant_id, inscription_id, type_frais, montant, date_paiement, reference, mode_paiement, statut, valide_par)
SELECT e.id, i.id, 'Inscription', 150.00, '2026-01-12', 'DEMO-INS-0101', 'Mobile Money', 'Validé', u.id
FROM etudiant e JOIN inscription i ON i.etudiant_id = e.id LEFT JOIN utilisateurs u ON u.email = 'comptable@isecof.edu'
WHERE e.matricule = 'ISECOF/2026/0101' AND NOT EXISTS (SELECT 1 FROM paiement p WHERE p.reference = 'DEMO-INS-0101');
INSERT INTO paiement (etudiant_id, inscription_id, type_frais, montant, date_paiement, reference, mode_paiement, statut, valide_par)
SELECT e.id, i.id, 'Minerval', 180.00, '2026-02-08', 'DEMO-MIN-0101', 'Cash', 'Validé', u.id
FROM etudiant e JOIN inscription i ON i.etudiant_id = e.id LEFT JOIN utilisateurs u ON u.email = 'comptable@isecof.edu'
WHERE e.matricule = 'ISECOF/2026/0101' AND NOT EXISTS (SELECT 1 FROM paiement p WHERE p.reference = 'DEMO-MIN-0101');
INSERT INTO paiement (etudiant_id, inscription_id, type_frais, montant, date_paiement, reference, mode_paiement, statut, valide_par)
SELECT e.id, i.id, 'Inscription', 150.00, '2026-01-15', 'DEMO-INS-0102', 'Banque', 'Validé', u.id
FROM etudiant e JOIN inscription i ON i.etudiant_id = e.id LEFT JOIN utilisateurs u ON u.email = 'comptable@isecof.edu'
WHERE e.matricule = 'ISECOF/2026/0102' AND NOT EXISTS (SELECT 1 FROM paiement p WHERE p.reference = 'DEMO-INS-0102');
INSERT INTO paiement (etudiant_id, inscription_id, type_frais, montant, date_paiement, reference, mode_paiement, statut)
SELECT e.id, i.id, 'Minerval', 100.00, '2026-03-02', 'DEMO-MIN-0103', 'Mobile Money', 'En attente'
FROM etudiant e JOIN inscription i ON i.etudiant_id = e.id
WHERE e.matricule = 'ISECOF/2026/0103' AND NOT EXISTS (SELECT 1 FROM paiement p WHERE p.reference = 'DEMO-MIN-0103');
INSERT INTO paiement (etudiant_id, inscription_id, type_frais, montant, date_paiement, reference, mode_paiement, statut, valide_par)
SELECT e.id, i.id, 'Inscription', 150.00, '2026-04-10', 'DEMO-INS-0104', 'Cash', 'Validé', u.id
FROM etudiant e JOIN inscription i ON i.etudiant_id = e.id LEFT JOIN utilisateurs u ON u.email = 'comptable@isecof.edu'
WHERE e.matricule = 'ISECOF/2026/0104' AND NOT EXISTS (SELECT 1 FROM paiement p WHERE p.reference = 'DEMO-INS-0104');

INSERT INTO notification (destinataire_id, type, titre, message, canal)
SELECT u.id, 'Info', 'Donnees demo importees', 'Des etudiants, enseignants, cours et paiements de demonstration sont disponibles.', 'In-app'
FROM utilisateurs u
WHERE u.email = 'admin@isecof.edu'
AND NOT EXISTS (SELECT 1 FROM notification n WHERE n.destinataire_id = u.id AND n.titre = 'Donnees demo importees');

COMMIT;
