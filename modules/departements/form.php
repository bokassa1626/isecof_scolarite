<?php
$page_title = 'Département';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Doyen']);

$id = intval($_GET['id'] ?? 0);
$departement = null;
$chefs = $pdo->query("SELECT u.id, u.nom, u.prenom FROM utilisateurs u JOIN roles r ON u.role_id = r.id WHERE r.nom IN ('Chef de Département', 'Doyen', 'Administrateur') AND u.est_actif = 1 ORDER BY u.nom")->fetchAll();

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM departement WHERE id = ?");
    $stmt->execute([$id]);
    $departement = $stmt->fetch();
    if (!$departement) {
        setFlash('danger', 'Département introuvable.');
        redirect('modules/departements/');
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token invalide.');
        redirect('modules/departements/');
    }

    $data = [
        'code' => clean($_POST['code']),
        'nom' => clean($_POST['nom']),
        'description' => clean($_POST['description'] ?? ''),
        'chef_dept_id' => !empty($_POST['chef_dept_id']) ? intval($_POST['chef_dept_id']) : null
    ];

    if ($id) {
        $stmt = $pdo->prepare("UPDATE departement SET code = ?, nom = ?, description = ?, chef_dept_id = ? WHERE id = ?");
        $stmt->execute([$data['code'], $data['nom'], $data['description'], $data['chef_dept_id'], $id]);
        logAudit($pdo, 'MODIFICATION', 'departement', $id, 'Mise à jour département');
        setFlash('success', 'Département mis à jour.');
    } else {
        $stmt = $pdo->prepare("INSERT INTO departement (code, nom, description, chef_dept_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$data['code'], $data['nom'], $data['description'], $data['chef_dept_id']]);
        logAudit($pdo, 'CREATION', 'departement', $pdo->lastInsertId(), 'Nouveau département');
        setFlash('success', 'Département créé.');
    }
    redirect('modules/departements/');
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-building me-2 text-primary"></i><?php echo $id ? 'Modifier' : 'Nouveau'; ?> Département</h2>
        <a href="./" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Retour</a>
    </div>
    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Code</label>
                        <input name="code" class="form-control" value="<?php echo $departement['code'] ?? ''; ?>" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Nom</label>
                        <input name="nom" class="form-control" value="<?php echo $departement['nom'] ?? ''; ?>" required>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Chef de département</label>
                        <select name="chef_dept_id" class="form-select">
                            <option value="">Non assigné</option>
                            <?php foreach ($chefs as $chef): ?>
                            <option value="<?php echo $chef['id']; ?>" <?php echo ($departement['chef_dept_id'] ?? '') == $chef['id'] ? 'selected' : ''; ?>>
                                <?php echo $chef['prenom'] . ' ' . $chef['nom']; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="4"><?php echo $departement['description'] ?? ''; ?></textarea>
                    </div>
                </div>
                <button class="btn btn-primary mt-4" type="submit"><i class="bi bi-check-lg me-1"></i>Enregistrer</button>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
