<?php
$page_title = 'Gestion des Paiements';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Comptable', 'Secrétaire Académique', 'Doyen']);

$search = $_GET['search'] ?? '';
$statut = $_GET['statut'] ?? '';

$params = [];
$sql = "SELECT p.*, e.matricule, e.nom, e.prenom, e.postnom, u.nom as valide_par_nom
        FROM paiement p
        JOIN etudiant e ON p.etudiant_id = e.id
        LEFT JOIN utilisateurs u ON p.valide_par = u.id
        WHERE 1=1";

if ($search) {
    $sql .= " AND (e.nom LIKE ? OR e.matricule LIKE ? OR p.reference LIKE ?)";
    $params = array_fill(0, 3, "%$search%");
}
if ($statut) {
    $sql .= " AND p.statut = ?";
    $params[] = $statut;
}

$sql .= " ORDER BY p.date_paiement DESC";

$result = paginate($pdo, $sql, $params, 20);
$paiements = $result['data'];

// Totaux
$stmt = $pdo->query("SELECT COALESCE(SUM(montant), 0) as total FROM paiement WHERE statut = 'Validé'");
$total_general = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COALESCE(SUM(montant), 0) as total FROM paiement WHERE statut = 'Validé' AND MONTH(date_paiement) = MONTH(CURRENT_DATE()) AND YEAR(date_paiement) = YEAR(CURRENT_DATE())");
$stmt->execute();
$total_mois = $stmt->fetch()['total'];

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-cash-coin me-2 text-primary"></i>Gestion des Paiements</h2>
        <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Nouveau Paiement</a>
    </div>

    <?php $flash = getFlash(); if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show"><?php echo $flash['message']; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h6>Total Validé</h6>
                    <h4><?php echo formatMontant($total_general); ?></h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h6>Mois en cours</h6>
                    <h4><?php echo formatMontant($total_mois); ?></h4>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Rechercher..." value="<?php echo $search; ?>">
                </div>
                <div class="col-md-3">
                    <select name="statut" class="form-select">
                        <option value="">Tous les statuts</option>
                        <option value="En attente" <?php echo $statut == 'En attente' ? 'selected' : ''; ?>>En attente</option>
                        <option value="Validé" <?php echo $statut == 'Validé' ? 'selected' : ''; ?>>Validé</option>
                        <option value="Rejeté" <?php echo $statut == 'Rejeté' ? 'selected' : ''; ?>>Rejeté</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-primary w-100">Filtrer</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Référence</th>
                            <th>Étudiant</th>
                            <th>Type</th>
                            <th>Montant</th>
                            <th>Date</th>
                            <th>Mode</th>
                            <th>Statut</th>
                            <th class="no-print">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($paiements as $p): ?>
                        <tr>
                            <td><?php echo e($p['reference'] ?? '-'); ?></td>
                            <td><?php echo e($p['prenom'] . ' ' . $p['nom']); ?><br><small class="text-muted"><?php echo e($p['matricule']); ?></small></td>
                            <td><?php echo e($p['type_frais']); ?></td>
                            <td class="fw-bold"><?php echo formatMontant($p['montant']); ?></td>
                            <td><?php echo formatDate($p['date_paiement']); ?></td>
                            <td><?php echo e($p['mode_paiement']); ?></td>
                            <td><span class="badge bg-<?php echo statutBadgeClass($p['statut']); ?>"><?php echo e($p['statut']); ?></span></td>
                            <td class="no-print">
                                <a href="recu.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-dark" title="Imprimer le reçu"><i class="bi bi-receipt"></i></a>
                                <?php if ($p['statut'] == 'En attente' && hasAnyPermission(['Comptable', 'Administrateur'])): ?>
                                <form method="POST" action="valider.php" class="d-inline">
                                    <?php echo csrfInput(); ?>
                                    <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-success" title="Valider"><i class="bi bi-check-lg"></i></button>
                                </form>
                                <form method="POST" action="rejeter.php" class="d-inline">
                                    <?php echo csrfInput(); ?>
                                    <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" title="Rejeter"><i class="bi bi-x-lg"></i></button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($result['pages'] > 1): ?>
            <nav class="mt-3">
                <ul class="pagination justify-content-center">
                    <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
                    <li class="page-item <?php echo $i == $result['page'] ? 'active' : ''; ?>"><a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo $search; ?>&statut=<?php echo $statut; ?>"><?php echo $i; ?></a></li>
                    <?php endfor; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
