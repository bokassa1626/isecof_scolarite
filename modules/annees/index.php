<?php
$page_title = 'Années Académiques';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Doyen']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token invalide.');
        redirect('modules/annees/');
    }

    $libelle = clean($_POST['libelle']);
    $date_debut = $_POST['date_debut'];
    $date_fin = $_POST['date_fin'];
    $est_active = isset($_POST['est_active']) ? 1 : 0;

    // Si on active cette année, désactiver les autres
    if ($est_active) {
        $pdo->query("UPDATE annee_academique SET est_active = 0");
    }

    $stmt = $pdo->prepare("INSERT INTO annee_academique (libelle, date_debut, date_fin, est_active) VALUES (?, ?, ?, ?)");
    $stmt->execute([$libelle, $date_debut, $date_fin, $est_active]);

    logAudit($pdo, 'CREATION', 'annee_academique', $pdo->lastInsertId(), 'Nouvelle année académique');
    setFlash('success', 'Année académique créée avec succès.');
    redirect('modules/annees/');
}

$stmt = $pdo->query("SELECT aa.*, 
                      (SELECT COUNT(*) FROM inscription WHERE annee_academique_id = aa.id) as nb_inscriptions
                      FROM annee_academique aa ORDER BY aa.libelle DESC");
$annees = $stmt->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-calendar-year me-2 text-primary"></i>Années Académiques</h2>
    </div>

    <?php $flash = getFlash(); if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show"><?php echo $flash['message']; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header bg-white"><h5 class="mb-0">Nouvelle Année</h5></div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                        <div class="mb-3">
                            <label class="form-label">Libellé (ex: 2026-2027)</label>
                            <input type="text" name="libelle" class="form-control" required pattern="\d{4}-\d{4}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Date début</label>
                            <input type="date" name="date_debut" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Date fin</label>
                            <input type="date" name="date_fin" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input type="checkbox" name="est_active" class="form-check-input" id="est_active">
                                <label class="form-check-label" for="est_active">Définir comme année active</label>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i>Créer</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr><th>Libellé</th><th>Début</th><th>Fin</th><th>Inscriptions</th><th>Statut</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($annees as $a): ?>
                                <tr class="<?php echo $a['est_active'] ? 'table-primary' : ''; ?>">
                                    <td><strong><?php echo $a['libelle']; ?></strong></td>
                                    <td><?php echo formatDate($a['date_debut']); ?></td>
                                    <td><?php echo formatDate($a['date_fin']); ?></td>
                                    <td><span class="badge bg-info"><?php echo $a['nb_inscriptions']; ?></span></td>
                                    <td>
                                        <?php if ($a['est_active']): ?>
                                        <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Active</span>
                                        <?php else: ?>
                                        <span class="badge bg-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
