<?php
$page_title = 'Programme du Cours';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Doyen', 'Chef de Département']);

$cours_id = intval($_GET['cours_id'] ?? 0);
if (!$cours_id) redirect('modules/cours/');

$stmt = $pdo->prepare("SELECT * FROM cours WHERE id = ?");
$stmt->execute([$cours_id]);
$cours = $stmt->fetch();
if (!$cours) {
    setFlash('danger', 'Cours introuvable.');
    redirect('modules/cours/');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token invalide.');
        redirect("modules/cours/programme.php?cours_id=$cours_id");
    }

    $stmt = $pdo->prepare("INSERT INTO programme_cours (cours_id, promotion_id, annee_academique_id, semestre, ponderation_devoir, ponderation_examen)
                           VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $cours_id,
        intval($_POST['promotion_id']),
        intval($_POST['annee_academique_id']),
        $_POST['semestre'],
        floatval($_POST['ponderation_devoir']),
        floatval($_POST['ponderation_examen'])
    ]);
    logAudit($pdo, 'CREATION', 'programme_cours', $pdo->lastInsertId(), 'Affectation cours/promotion');
    setFlash('success', 'Programme ajouté.');
    redirect("modules/cours/programme.php?cours_id=$cours_id");
}

$promotions = $pdo->query("SELECT p.*, d.code as dept_code FROM promotion p JOIN departement d ON p.departement_id = d.id ORDER BY d.nom, p.niveau")->fetchAll();
$annees = $pdo->query("SELECT * FROM annee_academique ORDER BY libelle DESC")->fetchAll();

$stmt = $pdo->prepare("SELECT pc.*, p.nom as promotion_nom, d.code as dept_code, aa.libelle
                       FROM programme_cours pc
                       JOIN promotion p ON pc.promotion_id = p.id
                       JOIN departement d ON p.departement_id = d.id
                       JOIN annee_academique aa ON pc.annee_academique_id = aa.id
                       WHERE pc.cours_id = ?
                       ORDER BY aa.libelle DESC, pc.semestre");
$stmt->execute([$cours_id]);
$programmes = $stmt->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-list-check me-2 text-primary"></i>Programme: <?php echo $cours['intitule']; ?></h2>
        <a href="./" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Retour</a>
    </div>

    <?php $flash = getFlash(); if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show"><?php echo $flash['message']; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header bg-white"><h5 class="mb-0">Ajouter au programme</h5></div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                        <div class="mb-3">
                            <label class="form-label">Promotion</label>
                            <select name="promotion_id" class="form-select" required>
                                <?php foreach ($promotions as $promo): ?>
                                <option value="<?php echo $promo['id']; ?>"><?php echo $promo['dept_code'] . ' - ' . $promo['nom']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Année académique</label>
                            <select name="annee_academique_id" class="form-select" required>
                                <?php foreach ($annees as $annee): ?>
                                <option value="<?php echo $annee['id']; ?>"><?php echo $annee['libelle']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4"><label class="form-label">Semestre</label><select name="semestre" class="form-select"><option value="1">1</option><option value="2">2</option></select></div>
                            <div class="col-md-4"><label class="form-label">Devoir</label><input type="number" step="0.01" name="ponderation_devoir" class="form-control" value="40"></div>
                            <div class="col-md-4"><label class="form-label">Examen</label><input type="number" step="0.01" name="ponderation_examen" class="form-control" value="60"></div>
                        </div>
                        <button class="btn btn-primary w-100 mt-3" type="submit"><i class="bi bi-plus-lg me-1"></i>Ajouter</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white"><h5 class="mb-0">Affectations existantes</h5></div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light"><tr><th>Promotion</th><th>Année</th><th>Semestre</th><th>Pondération</th></tr></thead>
                        <tbody>
                            <?php foreach ($programmes as $programme): ?>
                            <tr>
                                <td><?php echo $programme['dept_code'] . ' - ' . $programme['promotion_nom']; ?></td>
                                <td><?php echo $programme['libelle']; ?></td>
                                <td><?php echo $programme['semestre']; ?></td>
                                <td><?php echo $programme['ponderation_devoir']; ?>% / <?php echo $programme['ponderation_examen']; ?>%</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
