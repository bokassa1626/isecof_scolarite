<?php
$page_title = 'Cours';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Doyen', 'Chef de Département']);

$id = intval($_GET['id'] ?? 0);
$cours = null;
$departements = $pdo->query("SELECT id, nom FROM departement ORDER BY nom")->fetchAll();
$enseignants = $pdo->query("SELECT id, nom, prenom FROM enseignant WHERE est_actif = 1 ORDER BY nom")->fetchAll();

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM cours WHERE id = ?");
    $stmt->execute([$id]);
    $cours = $stmt->fetch();
    if (!$cours) {
        setFlash('danger', 'Cours introuvable.');
        redirect('modules/cours/');
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token invalide.');
        redirect('modules/cours/');
    }

    $data = [
        clean($_POST['code']),
        clean($_POST['intitule']),
        intval($_POST['credits']),
        intval($_POST['volume_horaire']),
        intval($_POST['departement_id']),
        !empty($_POST['enseignant_id']) ? intval($_POST['enseignant_id']) : null
    ];

    if ($id) {
        $stmt = $pdo->prepare("UPDATE cours SET code = ?, intitule = ?, credits = ?, volume_horaire = ?, departement_id = ?, enseignant_id = ? WHERE id = ?");
        $stmt->execute([...$data, $id]);
        logAudit($pdo, 'MODIFICATION', 'cours', $id, 'Mise à jour cours');
        setFlash('success', 'Cours mis à jour.');
    } else {
        $stmt = $pdo->prepare("INSERT INTO cours (code, intitule, credits, volume_horaire, departement_id, enseignant_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute($data);
        logAudit($pdo, 'CREATION', 'cours', $pdo->lastInsertId(), 'Nouveau cours');
        setFlash('success', 'Cours créé.');
    }
    redirect('modules/cours/');
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-book me-2 text-primary"></i><?php echo $id ? 'Modifier' : 'Nouveau'; ?> Cours</h2>
        <a href="./" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Retour</a>
    </div>
    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                <div class="row g-3">
                    <div class="col-md-3"><label class="form-label">Code</label><input name="code" class="form-control" value="<?php echo $cours['code'] ?? ''; ?>" required></div>
                    <div class="col-md-5"><label class="form-label">Intitulé</label><input name="intitule" class="form-control" value="<?php echo $cours['intitule'] ?? ''; ?>" required></div>
                    <div class="col-md-2"><label class="form-label">Crédits</label><input type="number" name="credits" class="form-control" min="1" value="<?php echo $cours['credits'] ?? 3; ?>"></div>
                    <div class="col-md-2"><label class="form-label">Volume horaire</label><input type="number" name="volume_horaire" class="form-control" min="1" value="<?php echo $cours['volume_horaire'] ?? 30; ?>"></div>
                    <div class="col-md-6">
                        <label class="form-label">Département</label>
                        <select name="departement_id" class="form-select" required>
                            <?php foreach ($departements as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>" <?php echo ($cours['departement_id'] ?? '') == $dept['id'] ? 'selected' : ''; ?>><?php echo $dept['nom']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Enseignant</label>
                        <select name="enseignant_id" class="form-select">
                            <option value="">Non assigné</option>
                            <?php foreach ($enseignants as $ens): ?>
                            <option value="<?php echo $ens['id']; ?>" <?php echo ($cours['enseignant_id'] ?? '') == $ens['id'] ? 'selected' : ''; ?>><?php echo $ens['prenom'] . ' ' . $ens['nom']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <button class="btn btn-primary mt-4" type="submit"><i class="bi bi-check-lg me-1"></i>Enregistrer</button>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
