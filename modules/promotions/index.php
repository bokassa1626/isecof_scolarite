<?php
$page_title = 'Promotions';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Doyen', 'Chef de Département']);

$stmt = $pdo->query("SELECT p.*, d.nom as dept_nom, d.code as dept_code,
                    (SELECT COUNT(*) FROM inscription WHERE promotion_id = p.id) as nb_inscrits
                    FROM promotion p 
                    JOIN departement d ON p.departement_id = d.id 
                    ORDER BY d.nom, p.niveau");
$promotions = $stmt->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-layers me-2 text-primary"></i>Gestion des Promotions</h2>
        <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Nouvelle</a>
    </div>

    <?php $flash = getFlash(); if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show"><?php echo $flash['message']; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Code</th>
                            <th>Nom</th>
                            <th>Département</th>
                            <th>Niveau</th>
                            <th>Frais Insc.</th>
                            <th>Frais Minerval</th>
                            <th>Inscrits</th>
                            <th class="no-print">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($promotions as $pr): ?>
                        <tr>
                            <td><span class="badge bg-secondary"><?php echo $pr['code']; ?></span></td>
                            <td><?php echo $pr['nom']; ?></td>
                            <td><?php echo $pr['dept_nom']; ?></td>
                            <td>L<?php echo $pr['niveau']; ?></td>
                            <td><?php echo formatMontant($pr['frais_inscription']); ?></td>
                            <td><?php echo formatMontant($pr['frais_minerval']); ?></td>
                            <td><span class="badge bg-primary"><?php echo $pr['nb_inscrits']; ?></span></td>
                            <td class="no-print">
                                <a href="form.php?id=<?php echo $pr['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
