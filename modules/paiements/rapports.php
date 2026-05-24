<?php
$page_title = 'Rapports Financiers';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Comptable', 'Doyen']);

$annee = $_GET['annee'] ?? date('Y');

$stmt = $pdo->prepare("SELECT type_frais, statut, COUNT(*) as nombre, COALESCE(SUM(montant), 0) as total
                       FROM paiement
                       WHERE YEAR(date_paiement) = ?
                       GROUP BY type_frais, statut
                       ORDER BY type_frais, statut");
$stmt->execute([$annee]);
$lignes = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT DATE_FORMAT(date_paiement, '%Y-%m') as mois, COALESCE(SUM(montant), 0) as total
                       FROM paiement
                       WHERE YEAR(date_paiement) = ? AND statut = 'Validé'
                       GROUP BY DATE_FORMAT(date_paiement, '%Y-%m')
                       ORDER BY mois");
$stmt->execute([$annee]);
$mensuels = $stmt->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-graph-up me-2 text-primary"></i>Rapports Financiers</h2>
        <div class="d-flex gap-2">
            <a href="export_rapport.php?annee=<?php echo urlencode($annee); ?>" class="btn btn-outline-success">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i>Exporter CSV
            </a>
            <a href="./" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Retour</a>
        </div>
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-3">
            <input type="number" name="annee" class="form-control" value="<?php echo clean($annee); ?>" min="2000" max="2100">
        </div>
        <div class="col-md-2">
            <button class="btn btn-primary w-100" type="submit"><i class="bi bi-search me-1"></i>Afficher</button>
        </div>
    </form>

    <div class="row g-3">
        <div class="col-md-7">
            <div class="card shadow-sm">
                <div class="card-header bg-white"><h5 class="mb-0">Synthèse par frais</h5></div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light"><tr><th>Type</th><th>Statut</th><th>Nombre</th><th>Total</th></tr></thead>
                        <tbody>
                            <?php foreach ($lignes as $ligne): ?>
                            <tr>
                                <td><?php echo $ligne['type_frais']; ?></td>
                                <td><?php echo $ligne['statut']; ?></td>
                                <td><?php echo $ligne['nombre']; ?></td>
                                <td class="fw-bold"><?php echo formatMontant($ligne['total']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-5">
            <div class="card shadow-sm">
                <div class="card-header bg-white"><h5 class="mb-0">Recettes validées par mois</h5></div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light"><tr><th>Mois</th><th>Total</th></tr></thead>
                        <tbody>
                            <?php foreach ($mensuels as $mois): ?>
                            <tr><td><?php echo $mois['mois']; ?></td><td class="fw-bold"><?php echo formatMontant($mois['total']); ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
