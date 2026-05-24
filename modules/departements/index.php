<?php
$page_title = 'Départements';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Doyen', 'Chef de Département']);

$stmt = $pdo->query("SELECT d.*, u.nom as chef_nom, u.prenom as chef_prenom, 
                    (SELECT COUNT(*) FROM promotion WHERE departement_id = d.id) as nb_promotions,
                    (SELECT COUNT(*) FROM enseignant WHERE departement_id = d.id AND est_actif = 1) as nb_enseignants
                    FROM departement d 
                    LEFT JOIN utilisateurs u ON d.chef_dept_id = u.id 
                    ORDER BY d.nom");
$departements = $stmt->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-building me-2 text-primary"></i>Gestion des Départements</h2>
        <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Nouveau</a>
    </div>

    <?php $flash = getFlash(); if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show"><?php echo $flash['message']; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="row g-3">
        <?php foreach ($departements as $dept): ?>
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="bg-primary text-white rounded px-2 py-1">
                            <strong><?php echo $dept['code']; ?></strong>
                        </div>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-link text-dark" data-bs-toggle="dropdown"><i class="bi bi-three-dots-vertical"></i></button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="form.php?id=<?php echo $dept['id']; ?>"><i class="bi bi-pencil me-2"></i>Modifier</a></li>
                            </ul>
                        </div>
                    </div>
                    <h5 class="card-title mt-2"><?php echo $dept['nom']; ?></h5>
                    <p class="card-text text-muted small"><?php echo $dept['description'] ?? 'Aucune description'; ?></p>
                    <hr>
                    <div class="d-flex justify-content-between text-center">
                        <div><span class="badge bg-info"><?php echo $dept['nb_promotions']; ?></span><br><small>Promotions</small></div>
                        <div><span class="badge bg-success"><?php echo $dept['nb_enseignants']; ?></span><br><small>Enseignants</small></div>
                    </div>
                    <div class="mt-2 text-muted small">
                        <i class="bi bi-person-badge me-1"></i>Chef: <?php echo ($dept['chef_prenom'] ?? '-') . ' ' . ($dept['chef_nom'] ?? 'Non assigné'); ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
