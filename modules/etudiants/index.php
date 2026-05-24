<?php
$page_title = 'Gestion des Étudiants';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Secrétaire Académique', 'Doyen', 'Chef de Département']);

// Filtres
$search = $_GET['search'] ?? '';
$promotion_id = $_GET['promotion_id'] ?? '';

$params = [];
$sql = "SELECT e.*, p.nom as promotion_nom, d.nom as departement_nom, aa.libelle as annee_academique 
       FROM etudiant e 
       LEFT JOIN inscription i ON e.id = i.etudiant_id AND i.est_complete = 1
       LEFT JOIN promotion p ON i.promotion_id = p.id
       LEFT JOIN departement d ON p.departement_id = d.id
       LEFT JOIN annee_academique aa ON i.annee_academique_id = aa.id
       WHERE 1=1";

if ($search) {
    $sql .= " AND (e.nom LIKE ? OR e.postnom LIKE ? OR e.matricule LIKE ? OR e.email LIKE ?)";
    $params = array_fill(0, 4, "%$search%");
}
if ($promotion_id) {
    $sql .= " AND i.promotion_id = ?";
    $params[] = $promotion_id;
}

$sql .= " ORDER BY e.created_at DESC";

$result = paginate($pdo, $sql, $params, 20);
$etudiants = $result['data'];

// Liste promotions pour filtre
$promotions = $pdo->query("SELECT p.*, d.nom as dept_nom FROM promotion p JOIN departement d ON p.departement_id = d.id ORDER BY d.nom, p.niveau")->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-people me-2 text-primary"></i>Gestion des Étudiants</h2>
        <div class="d-flex gap-2">
            <a href="export.php?search=<?php echo urlencode($search); ?>&promotion_id=<?php echo urlencode($promotion_id); ?>" class="btn btn-outline-success">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i>Exporter CSV
            </a>
            <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Nouvelle Inscription</a>
        </div>
    </div>

    <?php $flash = getFlash(); if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show"><?php echo $flash['message']; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Rechercher (nom, matricule, email)..." value="<?php echo e($search); ?>">
                </div>
                <div class="col-md-3">
                    <select name="promotion_id" class="form-select">
                        <option value="">Toutes les promotions</option>
                        <?php foreach ($promotions as $pr): ?>
                        <option value="<?php echo $pr['id']; ?>" <?php echo $promotion_id == $pr['id'] ? 'selected' : ''; ?>>
                            <?php echo e($pr['dept_nom'] . ' - ' . $pr['nom']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-primary w-100"><i class="bi bi-search me-1"></i>Filtrer</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover" id="etudiantsTable">
                    <thead class="table-light">
                        <tr>
                            <th>Matricule</th>
                            <th>Nom complet</th>
                            <th>Promotion</th>
                            <th>Département</th>
                            <th>Téléphone</th>
                            <th>Statut</th>
                            <th class="no-print">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($etudiants as $et): ?>
                        <tr>
                            <td><span class="badge bg-dark"><?php echo e($et['matricule']); ?></span></td>
                            <td><?php echo e($et['prenom'] . ' ' . $et['nom'] . ' ' . $et['postnom']); ?></td>
                            <td><?php echo e($et['promotion_nom'] ?? '-'); ?></td>
                            <td><?php echo e($et['departement_nom'] ?? '-'); ?></td>
                            <td><?php echo e($et['telephone'] ?? '-'); ?></td>
                            <td><span class="badge bg-<?php echo statutBadgeClass($et['statut']); ?>"><?php echo e($et['statut']); ?></span></td>
                            <td class="no-print">
                                <a href="view.php?id=<?php echo $et['id']; ?>" class="btn btn-sm btn-outline-info"><i class="bi bi-eye"></i></a>
                                <a href="form.php?id=<?php echo $et['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                <a href="carte.php?id=<?php echo $et['id']; ?>" class="btn btn-sm btn-outline-success" title="Carte"><i class="bi bi-card-text"></i></a>
                                <?php if (hasAnyPermission(['Administrateur', 'Secrétaire Académique'])): ?>
                                <form method="POST" action="statut.php" class="status-action-form">
                                    <?php echo csrfInput(); ?>
                                    <input type="hidden" name="id" value="<?php echo $et['id']; ?>">
                                    <select name="statut" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Changer le statut">
                                        <?php foreach (['Actif', 'Suspendu', 'Diplômé', 'Abandon', 'Transféré'] as $statut_option): ?>
                                        <option value="<?php echo $statut_option; ?>" <?php echo $et['statut'] === $statut_option ? 'selected' : ''; ?>><?php echo $statut_option; ?></option>
                                        <?php endforeach; ?>
                                    </select>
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
                    <li class="page-item <?php echo $i == $result['page'] ? 'active' : ''; ?>"><a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&promotion_id=<?php echo urlencode($promotion_id); ?>"><?php echo $i; ?></a></li>
                    <?php endfor; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
