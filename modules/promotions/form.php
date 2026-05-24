<?php
$page_title = 'Promotion';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Doyen', 'Chef de Département']);

$id = intval($_GET['id'] ?? 0);
$promotion = null;
$departements = $pdo->query("SELECT id, code, nom FROM departement ORDER BY nom")->fetchAll();

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM promotion WHERE id = ?");
    $stmt->execute([$id]);
    $promotion = $stmt->fetch();
    if (!$promotion) {
        setFlash('danger', 'Promotion introuvable.');
        redirect('modules/promotions/');
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token invalide.');
        redirect('modules/promotions/');
    }

    $data = [
        clean($_POST['code']),
        clean($_POST['nom']),
        intval($_POST['departement_id']),
        intval($_POST['niveau']),
        floatval($_POST['frais_inscription']),
        floatval($_POST['frais_minerval'])
    ];

    if ($id) {
        $stmt = $pdo->prepare("UPDATE promotion SET code = ?, nom = ?, departement_id = ?, niveau = ?, frais_inscription = ?, frais_minerval = ? WHERE id = ?");
        $stmt->execute([...$data, $id]);
        logAudit($pdo, 'MODIFICATION', 'promotion', $id, 'Mise à jour promotion');
        setFlash('success', 'Promotion mise à jour.');
    } else {
        $stmt = $pdo->prepare("INSERT INTO promotion (code, nom, departement_id, niveau, frais_inscription, frais_minerval) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute($data);
        logAudit($pdo, 'CREATION', 'promotion', $pdo->lastInsertId(), 'Nouvelle promotion');
        setFlash('success', 'Promotion créée.');
    }
    redirect('modules/promotions/');
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-layers me-2 text-primary"></i><?php echo $id ? 'Modifier' : 'Nouvelle'; ?> Promotion</h2>
        <a href="./" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Retour</a>
    </div>
    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                <div class="row g-3">
                    <div class="col-md-3"><label class="form-label">Code</label><input name="code" class="form-control" value="<?php echo $promotion['code'] ?? ''; ?>" required></div>
                    <div class="col-md-5"><label class="form-label">Nom</label><input name="nom" class="form-control" value="<?php echo $promotion['nom'] ?? ''; ?>" required></div>
                    <div class="col-md-4">
                        <label class="form-label">Département</label>
                        <select name="departement_id" class="form-select" required>
                            <?php foreach ($departements as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>" <?php echo ($promotion['departement_id'] ?? '') == $dept['id'] ? 'selected' : ''; ?>><?php echo $dept['code'] . ' - ' . $dept['nom']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label">Niveau</label><input type="number" name="niveau" class="form-control" min="1" value="<?php echo $promotion['niveau'] ?? 1; ?>" required></div>
                    <div class="col-md-4"><label class="form-label">Frais inscription</label><input type="number" step="0.01" name="frais_inscription" class="form-control" value="<?php echo $promotion['frais_inscription'] ?? 0; ?>"></div>
                    <div class="col-md-4"><label class="form-label">Frais minerval</label><input type="number" step="0.01" name="frais_minerval" class="form-control" value="<?php echo $promotion['frais_minerval'] ?? 0; ?>"></div>
                </div>
                <button class="btn btn-primary mt-4" type="submit"><i class="bi bi-check-lg me-1"></i>Enregistrer</button>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
