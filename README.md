# ISECOF BUKAVU - Système de Suivi de Scolarité

## Version 1.0 - PHP/MySQL/Bootstrap

---

## Description

Système de gestion académique complet pour l'ISECOF Bukavu (Institut Supérieur d'Études Commerciales, Organisation et Financières). Digitalise l'ensemble du cycle de vie de l'étudiant de l'inscription à la délivrance du diplôme.

## Stack Technologique

- **Backend** : PHP 8+ (procédural/POO mixte)
- **Base de données** : MySQL 8+ / MariaDB
- **Frontend** : HTML5, CSS3, JavaScript vanilla
- **UI Framework** : Bootstrap 5.3 + Bootstrap Icons
- **Sécurité** : JWT-like sessions, CSRF tokens, PDO prepared statements, Argon2 password hashing

## Structure du Projet

```
isecof-scolarite/
├── config/
│   └── database.php          # Connexion PDO + session + constantes
├── includes/
│   ├── functions.php         # Fonctions utilitaires globales
│   ├── auth_check.php        # Vérification authentification & rôles
│   ├── header.php            # Template header HTML
│   ├── sidebar.php           # Menu navigation dynamique (RBAC)
│   └── footer.php            # Template footer + scripts
├── modules/
│   ├── utilisateurs/         # CRUD utilisateurs + RBAC
│   ├── etudiants/            # Inscriptions, fiches, cartes étudiant
│   ├── enseignants/          # Gestion personnel enseignant
│   ├── departements/         # CRUD départements
│   ├── promotions/           # CRUD promotions + frais
│   ├── annees/               # Gestion années académiques
│   ├── cours/                # Cours et programmes
│   ├── notes/                # Saisie, validation, bulletins
│   ├── paiements/            # Gestion financière, recettes
│   ├── documents/            # Attestations, cartes, relevés
│   ├── presences/            # Feuilles de présence
│   └── tableau_bord/         # Rapports et statistiques
├── assets/
│   ├── css/custom.css        # Styles personnalisés ISECOF
│   └── js/main.js            # Scripts interactifs
├── database/
│   └── isecof_scolarite.sql  # Structure complète + données initiales
├── uploads/                  # Dossier fichiers uploadés (à créer)
├── index.php                 # Tableau de bord principal
├── login.php                 # Page de connexion
├── logout.php                # Déconnexion
└── .htaccess                 # Sécurité serveur
```

## Installation

### 1. Prérequis
- PHP 8.0+
- MySQL 8.0+ ou MariaDB 10.5+
- Serveur web Apache/Nginx
- Extension PDO MySQL activée

### 2. Configuration Base de Données
```bash
# Créer la base de données
mysql -u root -p < database/isecof_scolarite.sql
```

Ou via phpMyAdmin : importer le fichier `database/isecof_scolarite.sql`

Pour mettre à niveau une base déjà créée sans supprimer les données :
```bash
mysql -u root -p < database/upgrade_missing_tables.sql
```

Pour ajouter un jeu de données de démonstration réaliste :
```bash
mysql -u root -p isecof_scolarite < database/demo_data.sql
```

Ce script ajoute des étudiants, enseignants, cours, inscriptions, paiements, notes et notifications. Il peut être relancé sans créer les principaux doublons.

### 3. Configuration Application
Modifier `config/database.php` :
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'isecof_scolarite');
define('DB_USER', 'votre_utilisateur');
define('DB_PASS', 'votre_mot_de_passe');
define('BASE_URL', '/isecof-scolarite/');  // Adapter selon votre hébergement
```

### 4. Droits Dossiers
```bash
chmod 755 uploads/
chmod 644 config/database.php
```

### 5. Accès Initial
- URL : `http://votre-domaine/isecof-scolarite/login.php`
- Email : `admin@isecof.edu`
- Mot de passe : `Admin@2026`

**Important** : Changer le mot de passe administrateur immédiatement après la première connexion !

## Fonctionnalités Principales

### Modules Opérationnels
| Module | Description | Rôles |
|--------|-------------|-------|
| **Utilisateurs** | Gestion 12 profils utilisateurs, permissions RBAC | Admin |
| **Étudiants** | Inscription, fiche complète, carte étudiant QR | Secrétariat, Admin, Doyen |
| **Enseignants** | Gestion personnel, grades, spécialités | RH, Admin |
| **Départements** | CRUD + assignation chef de département | Admin, Doyen |
| **Promotions** | Niveaux, frais d'inscription/minerval | Admin, Doyen |
| **Cours** | Intitulés, crédits, volume horaire, enseignants | Admin, Doyen, Chef Dept |
| **Notes** | Saisie enseignant → Validation hiérarchique | Enseignant, Chef Dept, Doyen |
| **Paiements** | Multi-mode (cash, mobile money, banque) | Comptable, Admin |
| **Documents** | Attestations, cartes étudiant, relevés | Secrétariat |
| **Présences** | Feuilles par cours et date | Enseignant, Admin |

### Sécurité Implémentée
- ✅ CSRF tokens sur tous les formulaires
- ✅ PDO prepared statements (anti SQL Injection)
- ✅ Password hashing Argon2id
- ✅ Session sécurisée (httponly, secure cookie)
- ✅ Journal d'audit complet (qui, quoi, quand, IP)
- ✅ Contrôle d'accès RBAC par rôle
- ✅ Échappement HTML (XSS protection)
- ✅ Validation numérique notes (min/max)

### Architecture Base de Données
- 16 tables relationnelles
- Clés étrangères avec CASCADE/SET NULL
- Vues SQL pour rapports (étudiants actifs, notes validées)
- Index optimisés pour recherche rapide
- UTF8mb4 pour support caractères spéciaux

## Rôles et Permissions (RBAC)

| Fonctionnalité | Étudiant | Enseignant | Secrétaire | Chef Dept | Doyen | Comptable | Admin |
|----------------|:--------:|:----------:|:----------:|:---------:|:-----:|:---------:|:-----:|
| Consulter notes | ✅ | ❌ | ✅ | ✅ | ✅ | ❌ | ✅ |
| Saisir notes | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Valider notes | ❌ | ❌ | ❌ | ✅ | ✅ | ❌ | ❌ |
| Gérer utilisateurs | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ |
| Voir statistiques | ❌ | ❌ | ❌ | ✅ | ✅ | ✅ | ✅ |
| Gérer paiements | ❌ | ❌ | ✅ | ❌ | ✅ | ✅ | ✅ |
| Configurer années | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ |

## Personnalisation

### Logo et Couleurs
Modifier `assets/css/custom.css` :
```css
/* Couleurs principales ISECOF */
--primary: #1e3c72;
--secondary: #2a5298;
```

### Matricules Auto
Modifier dans `includes/functions.php` :
```php
function genererMatricule($pdo, $annee) {
    return 'ISECOF/' . $annee . '/' . str_pad($count, 4, '0', STR_PAD_LEFT);
}
```

## Maintenance

### Backup Base de Données
```bash
mysqldump -u root -p isecof_scolarite > backup_$(date +%Y%m%d).sql
```

### Logs d'Audit
Consultables via table `audit_log` ou interface admin (à développer).

## Support et Contact

Pour toute question technique ou fonctionnelle :
- Email technique : support@isecof.edu
- Développeur : [Votre nom]

---

**Document rédigé le :** 20 Mai 2026
**Version :** 1.0
**Confidentialité :** Interne ISECOF — Usage strictement réservé
