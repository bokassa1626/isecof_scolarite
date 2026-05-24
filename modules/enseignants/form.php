<?php
$page_title = 'Enseignant';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Responsable RH', 'Doyen']);

$id = intval($_GET['id'] ?? 0);
$enseignant = null;
$departements = $pdo->query("SELECT id, nom FROM departement ORDER BY nom")->fetchAll();

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM enseignant WHERE id = ?");
    $stmt->execute([$id]);
    $enseignant = $stmt->fetch();
    if (!$enseignant) {
        setFlash('danger', 'Enseignant introuvable.');
        redirect('modules/enseignants/');
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token invalide.');
        redirect('modules/enseignants/');
    }

    $data = [
        clean($_POST['matricule_ens']),
        clean($_POST['nom']),
        clean($_POST['prenom'] ?? ''),
        $_POST['grade'],
        clean($_POST['specialite'] ?? ''),
        clean($_POST['telephone'] ?? ''),
        clean($_POST['email'] ?? ''),
        !empty($_POST['departement_id']) ? intval($_POST['departement_id']) : null,
        isset($_POST['est_actif']) ? 1 : 0
    ];

    if ($id) {
        $stmt = $pdo->prepare("UPDATE enseignant SET matricule_ens = ?, nom = ?, prenom = ?, grade = ?, specialite = ?, telephone = ?, email = ?, departement_id = ?, est_actif = ? WHERE id = ?");
        $stmt->execute([...$data, $id]);
        logAudit($pdo, 'MODIFICATION', 'enseignant', $id, 'Mise à jour enseignant');
        setFlash('success', 'Enseignant mis à jour.');
    } else {
        $stmt = $pdo->prepare("INSERT INTO enseignant (matricule_ens, nom, prenom, grade, specialite, telephone, email, departement_id, est_actif) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute($data);
        logAudit($pdo, 'CREATION', 'enseignant', $pdo->lastInsertId(), 'Nouvel enseignant');
        setFlash('success', 'Enseignant créé.');
    }
    redirect('modules/enseignants/');
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-person-badge me-2 text-primary"></i><?php echo $id ? 'Modifier' : 'Nouvel'; ?> Enseignant</h2>
        <a href="./" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Retour</a>
    </div>
    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Matricule</label><input name="matricule_ens" class="form-control" value="<?php echo $enseignant['matricule_ens'] ?? ''; ?>" required></div>
                    <div class="col-md-4"><label class="form-label">Nom</label><input name="nom" class="form-control" value="<?php echo $enseignant['nom'] ?? ''; ?>" required></div>
                    <div class="col-md-4"><label class="form-label">Prénom</label><input name="prenom" class="form-control" value="<?php echo $enseignant['prenom'] ?? ''; ?>"></div>
                    <div class="col-md-4">
                        <label class="form-label">Grade</label>
                        <select name="grade" class="form-select">
                            <?php foreach (['Assistant', 'Chef de Travaux', 'Professeur'] as $grade): ?>
                            <option value="<?php echo $grade; ?>" <?php echo ($enseignant['grade'] ?? '') == $grade ? 'selected' : ''; ?>><?php echo $grade; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label">Spécialité</label><input name="specialite" class="form-control" value="<?php echo $enseignant['specialite'] ?? ''; ?>"></div>
                    <div class="col-md-4">
                        <label class="form-label">Département</label>
                        <select name="departement_id" class="form-select">
                            <option value="">Non assigné</option>
                            <?php foreach ($departements as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>" <?php echo ($enseignant['departement_id'] ?? '') == $dept['id'] ? 'selected' : ''; ?>><?php echo $dept['nom']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label">Téléphone</label><input name="telephone" class="form-control" value="<?php echo $enseignant['telephone'] ?? ''; ?>"></div>
                    <div class="col-md-4"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?php echo $enseignant['email'] ?? ''; ?>"></div>
                    <div class="col-md-12">
                        <div class="form-check">
                            <input type="checkbox" name="est_actif" class="form-check-input" id="est_actif" <?php echo ($enseignant['est_actif'] ?? 1) ? 'checked' : ''; ?>>
                            <label for="est_actif" class="form-check-label">Actif</label>
                        </div>
                    </div>
                </div>
                <button class="btn btn-primary mt-4" type="submit"><i class="bi bi-check-lg me-1"></i>Enregistrer</button>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
