<?php
$page_title = 'Étudiant';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Secrétaire Académique']);

$id = $_GET['id'] ?? null;
$etudiant = null;
$inscription = null;

$annees = $pdo->query("SELECT * FROM annee_academique ORDER BY libelle DESC")->fetchAll();
$promotions = $pdo->query("SELECT p.*, d.nom as dept_nom FROM promotion p JOIN departement d ON p.departement_id = d.id ORDER BY d.nom, p.niveau")->fetchAll();

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM etudiant WHERE id = ?");
    $stmt->execute([$id]);
    $etudiant = $stmt->fetch();

    $stmt = $pdo->prepare("SELECT * FROM inscription WHERE etudiant_id = ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$id]);
    $inscription = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token de sécurité invalide.');
        redirect('modules/etudiants/');
    }

    $pdo->beginTransaction();

    try {
        $data = [
            'nom' => clean($_POST['nom']),
            'postnom' => clean($_POST['postnom']),
            'prenom' => clean($_POST['prenom']),
            'sexe' => $_POST['sexe'],
            'date_naissance' => $_POST['date_naissance'],
            'lieu_naissance' => clean($_POST['lieu_naissance']),
            'nationalite' => clean($_POST['nationalite']),
            'etat_civil' => $_POST['etat_civil'],
            'telephone' => clean($_POST['telephone']),
            'email' => clean($_POST['email']),
            'adresse' => clean($_POST['adresse']),
            'contact_urgence_nom' => clean($_POST['contact_urgence_nom']),
            'contact_urgence_tel' => clean($_POST['contact_urgence_tel']),
            'statut' => $_POST['statut']
        ];

        if (!empty($_FILES['photo']['name'])) {
            $photo = uploadFile($_FILES['photo'], 'photos/etudiants/', ['image/jpeg', 'image/png', 'image/gif']);
            if (!$photo) {
                throw new Exception('Photo invalide. Formats acceptés: JPG, PNG ou GIF, taille maximum 5 Mo.');
            }
            $data['photo_url'] = $photo;
        }

        if ($id) {
            // Mise à jour étudiant
            $fields = [];
            $values = [];
            foreach ($data as $k => $v) { $fields[] = "$k = ?"; $values[] = $v; }
            $values[] = $id;
            $stmt = $pdo->prepare("UPDATE etudiant SET " . implode(', ', $fields) . " WHERE id = ?");
            $stmt->execute($values);
            $etudiant_id = $id;
            logAudit($pdo, 'MODIFICATION', 'etudiant', $id, 'Mise à jour étudiant');
        } else {
            // Création étudiant avec matricule auto
            $annee = date('Y');
            $data['matricule'] = genererMatricule($pdo, $annee);

            $fields = implode(', ', array_keys($data));
            $placeholders = implode(', ', array_fill(0, count($data), '?'));
            $stmt = $pdo->prepare("INSERT INTO etudiant ($fields) VALUES ($placeholders)");
            $stmt->execute(array_values($data));
            $etudiant_id = $pdo->lastInsertId();
            logAudit($pdo, 'CREATION', 'etudiant', $etudiant_id, 'Nouvel étudiant inscrit');
        }

        // Gestion inscription
        if (!empty($_POST['promotion_id']) && !empty($_POST['annee_academique_id'])) {
            $promo_id = intval($_POST['promotion_id']);
            $annee_id = intval($_POST['annee_academique_id']);
            $type_insc = clean($_POST['type_inscription']);

            // Récupérer frais de la promotion
            $stmt = $pdo->prepare("SELECT frais_inscription FROM promotion WHERE id = ?");
            $stmt->execute([$promo_id]);
            $frais = $stmt->fetch()['frais_inscription'] ?? 0;

            // Vérifier si inscription existe déjà
            $stmt = $pdo->prepare("SELECT id FROM inscription WHERE etudiant_id = ? AND promotion_id = ? AND annee_academique_id = ?");
            $stmt->execute([$etudiant_id, $promo_id, $annee_id]);
            $existing = $stmt->fetch();

            if ($existing) {
                $stmt = $pdo->prepare("UPDATE inscription SET type_inscription = ?, frais_inscription = ?, est_complete = 1 WHERE id = ?");
                $stmt->execute([$type_insc, $frais, $existing['id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO inscription (etudiant_id, promotion_id, annee_academique_id, date_inscription, type_inscription, frais_inscription, est_complete) VALUES (?, ?, ?, CURDATE(), ?, ?, 1)");
                $stmt->execute([$etudiant_id, $promo_id, $annee_id, $type_insc, $frais]);
            }
        }

        $pdo->commit();
        setFlash('success', $id ? 'Étudiant mis à jour avec succès.' : 'Inscription créée avec succès. Matricule: ' . ($data['matricule'] ?? ''));
        redirect('modules/etudiants/');

    } catch (Exception $e) {
        $pdo->rollBack();
        setFlash('danger', 'Erreur: ' . $e->getMessage());
        redirect('modules/etudiants/form.php' . ($id ? "?id=$id" : ''));
    }
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-person-plus me-2 text-primary"></i><?php echo $id ? 'Modifier' : 'Nouvelle Inscription'; ?></h2>
        <a href="./" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Retour</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">

                <h5 class="text-primary mb-3"><i class="bi bi-person me-2"></i>Informations Personnelles</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-12">
                        <div class="upload-preview d-flex align-items-center gap-3">
                            <?php if (!empty($etudiant['photo_url'])): ?>
                            <img src="<?php echo BASE_URL . $etudiant['photo_url']; ?>" alt="Photo étudiant" class="profile-preview">
                            <?php else: ?>
                            <div class="profile-preview placeholder"><i class="bi bi-person-fill"></i></div>
                            <?php endif; ?>
                            <div class="flex-grow-1">
                                <label class="form-label">Photo de profil</label>
                                <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/gif">
                                <small class="text-muted">JPG, PNG ou GIF, maximum 5 Mo.</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Nom <span class="text-danger">*</span></label>
                        <input type="text" name="nom" class="form-control" value="<?php echo $etudiant['nom'] ?? ''; ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Post-nom</label>
                        <input type="text" name="postnom" class="form-control" value="<?php echo $etudiant['postnom'] ?? ''; ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Prénom</label>
                        <input type="text" name="prenom" class="form-control" value="<?php echo $etudiant['prenom'] ?? ''; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Sexe <span class="text-danger">*</span></label>
                        <select name="sexe" class="form-select" required>
                            <option value="M" <?php echo ($etudiant['sexe'] ?? '') == 'M' ? 'selected' : ''; ?>>Masculin</option>
                            <option value="F" <?php echo ($etudiant['sexe'] ?? '') == 'F' ? 'selected' : ''; ?>>Féminin</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Date de naissance</label>
                        <input type="date" name="date_naissance" class="form-control" value="<?php echo $etudiant['date_naissance'] ?? ''; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Lieu de naissance</label>
                        <input type="text" name="lieu_naissance" class="form-control" value="<?php echo $etudiant['lieu_naissance'] ?? ''; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Nationalité</label>
                        <input type="text" name="nationalite" class="form-control" value="<?php echo $etudiant['nationalite'] ?? 'Congolaise'; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">État civil</label>
                        <select name="etat_civil" class="form-select">
                            <option value="Célibataire" <?php echo ($etudiant['etat_civil'] ?? '') == 'Célibataire' ? 'selected' : ''; ?>>Célibataire</option>
                            <option value="Marié" <?php echo ($etudiant['etat_civil'] ?? '') == 'Marié' ? 'selected' : ''; ?>>Marié</option>
                            <option value="Divorcé" <?php echo ($etudiant['etat_civil'] ?? '') == 'Divorcé' ? 'selected' : ''; ?>>Divorcé</option>
                            <option value="Veuf" <?php echo ($etudiant['etat_civil'] ?? '') == 'Veuf' ? 'selected' : ''; ?>>Veuf</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Téléphone</label>
                        <input type="tel" name="telephone" class="form-control" value="<?php echo $etudiant['telephone'] ?? ''; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?php echo $etudiant['email'] ?? ''; ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Adresse</label>
                        <textarea name="adresse" class="form-control" rows="2"><?php echo $etudiant['adresse'] ?? ''; ?></textarea>
                    </div>
                </div>

                <h5 class="text-primary mb-3"><i class="bi bi-telephone me-2"></i>Contact d'Urgence</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label">Nom du contact</label>
                        <input type="text" name="contact_urgence_nom" class="form-control" value="<?php echo $etudiant['contact_urgence_nom'] ?? ''; ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Téléphone du contact</label>
                        <input type="tel" name="contact_urgence_tel" class="form-control" value="<?php echo $etudiant['contact_urgence_tel'] ?? ''; ?>">
                    </div>
                </div>

                <h5 class="text-primary mb-3"><i class="bi bi-mortarboard me-2"></i>Inscription Académique</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label">Année académique</label>
                        <select name="annee_academique_id" class="form-select">
                            <?php foreach ($annees as $a): ?>
                            <option value="<?php echo $a['id']; ?>" <?php echo ($inscription['annee_academique_id'] ?? '') == $a['id'] ? 'selected' : ''; ?> <?php echo $a['est_active'] ? 'class="fw-bold"' : ''; ?>>
                                <?php echo $a['libelle'] . ($a['est_active'] ? ' (Active)' : ''); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Promotion</label>
                        <select name="promotion_id" class="form-select">
                            <option value="">Sélectionner...</option>
                            <?php foreach ($promotions as $pr): ?>
                            <option value="<?php echo $pr['id']; ?>" <?php echo ($inscription['promotion_id'] ?? '') == $pr['id'] ? 'selected' : ''; ?>>
                                <?php echo $pr['dept_nom'] . ' - ' . $pr['nom']; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Type d'inscription</label>
                        <select name="type_inscription" class="form-select">
                            <option value="Nouvelle" <?php echo ($inscription['type_inscription'] ?? '') == 'Nouvelle' ? 'selected' : ''; ?>>Nouvelle</option>
                            <option value="Réinscription" <?php echo ($inscription['type_inscription'] ?? '') == 'Réinscription' ? 'selected' : ''; ?>>Réinscription</option>
                            <option value="Transfert" <?php echo ($inscription['type_inscription'] ?? '') == 'Transfert' ? 'selected' : ''; ?>>Transfert</option>
                        </select>
                    </div>
                </div>

                <h5 class="text-primary mb-3"><i class="bi bi-gear me-2"></i>Paramètres</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label">Statut</label>
                        <select name="statut" class="form-select">
                            <option value="Actif" <?php echo ($etudiant['statut'] ?? 'Actif') == 'Actif' ? 'selected' : ''; ?>>Actif</option>
                            <option value="Suspendu" <?php echo ($etudiant['statut'] ?? '') == 'Suspendu' ? 'selected' : ''; ?>>Suspendu</option>
                            <option value="Diplômé" <?php echo ($etudiant['statut'] ?? '') == 'Diplômé' ? 'selected' : ''; ?>>Diplômé</option>
                            <option value="Abandon" <?php echo ($etudiant['statut'] ?? '') == 'Abandon' ? 'selected' : ''; ?>>Abandon</option>
                        </select>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-check-lg me-1"></i><?php echo $id ? 'Mettre à jour' : "Enregistrer l'inscription"; ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
