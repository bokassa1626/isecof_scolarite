<?php
$page_title = 'Cours';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Doyen', 'Chef de Département', 'Enseignant']);

$stmt = $pdo->query("SELECT c.*, d.nom as dept_nom, e.nom as ens_nom, e.prenom as ens_prenom,
                    (SELECT COUNT(*) FROM programme_cours WHERE cours_id = c.id) as nb_programmes
                    FROM cours c 
                    JOIN departement d ON c.departement_id = d.id 
                    LEFT JOIN enseignant e ON c.enseignant_id = e.id
                    ORDER BY d.nom, c.intitule");
$cours_list = $stmt->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-book me-2 text-primary"></i>Gestion des Cours</h2>
        <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Nouveau Cours</a>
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
                            <th>Intitulé</th>
                            <th>Département</th>
                            <th>Crédits</th>
                            <th>Volume H.</th>
                            <th>Enseignant</th>
                            <th class="no-print">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cours_list as $c): ?>
                        <tr>
                            <td><span class="badge bg-dark"><?php echo $c['code']; ?></span></td>
                            <td><?php echo $c['intitule']; ?></td>
                            <td><?php echo $c['dept_nom']; ?></td>
                            <td><?php echo $c['credits']; ?></td>
                            <td><?php echo $c['volume_horaire']; ?>h</td>
                            <td><?php echo ($c['ens_prenom'] ?? '-') . ' ' . ($c['ens_nom'] ?? 'Non assigné'); ?></td>
                            <td class="no-print">
                                <a href="form.php?id=<?php echo $c['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                <a href="programme.php?cours_id=<?php echo $c['id']; ?>" class="btn btn-sm btn-outline-info" title="Programme"><i class="bi bi-list-check"></i></a>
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
