<?php
$page_title = 'Réinscriptions';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Secrétaire Académique']);

$etudiants = $pdo->query("SELECT id, matricule, nom, postnom, prenom FROM etudiant WHERE statut = 'Actif' ORDER BY nom")->fetchAll();
$promotions = $pdo->query("SELECT p.*, d.code as dept_code FROM promotion p JOIN departement d ON p.departement_id = d.id ORDER BY d.nom, p.niveau")->fetchAll();
$annees = $pdo->query("SELECT * FROM annee_academique ORDER BY libelle DESC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token invalide.');
        redirect('modules/etudiants/reinscriptions.php');
    }

    $etudiant_id = intval($_POST['etudiant_id']);
    $promotion_id = intval($_POST['promotion_id']);
    $annee_id = intval($_POST['annee_academique_id']);

    $stmt = $pdo->prepare("SELECT frais_inscription FROM promotion WHERE id = ?");
    $stmt->execute([$promotion_id]);
    $frais = $stmt->fetch()['frais_inscription'] ?? 0;

    $stmt = $pdo->prepare("INSERT INTO inscription (etudiant_id, promotion_id, annee_academique_id, date_inscription, type_inscription, frais_inscription, est_complete)
                           VALUES (?, ?, ?, CURDATE(), 'Réinscription', ?, 1)");
    $stmt->execute([$etudiant_id, $promotion_id, $annee_id, $frais]);

    logAudit($pdo, 'REINSCRIPTION', 'etudiant', $etudiant_id, 'Réinscription enregistrée');
    setFlash('success', 'Réinscription enregistrée.');
    redirect('modules/etudiants/');
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-arrow-repeat me-2 text-primary"></i>Réinscriptions</h2>
        <a href="./" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Retour</a>
    </div>

    <?php $flash = getFlash(); if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show"><?php echo $flash['message']; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Étudiant</label>
                        <select name="etudiant_id" class="form-select" required>
                            <?php foreach ($etudiants as $et): ?>
                            <option value="<?php echo $et['id']; ?>"><?php echo $et['matricule'] . ' - ' . $et['prenom'] . ' ' . $et['nom'] . ' ' . $et['postnom']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Promotion</label>
                        <select name="promotion_id" class="form-select" required>
                            <?php foreach ($promotions as $promo): ?>
                            <option value="<?php echo $promo['id']; ?>"><?php echo $promo['dept_code'] . ' - ' . $promo['nom']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Année académique</label>
                        <select name="annee_academique_id" class="form-select" required>
                            <?php foreach ($annees as $annee): ?>
                            <option value="<?php echo $annee['id']; ?>"><?php echo $annee['libelle']; ?></option>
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
