<?php
$page_title = 'Gestion des Enseignants';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Responsable RH', 'Doyen']);

$stmt = $pdo->query("SELECT e.*, d.nom as dept_nom,
                    (SELECT COUNT(*) FROM cours WHERE enseignant_id = e.id) as nb_cours
                    FROM enseignant e
                    LEFT JOIN departement d ON e.departement_id = d.id
                    ORDER BY e.nom");
$enseignants = $stmt->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-person-badge me-2 text-primary"></i>Gestion des Enseignants</h2>
        <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Nouvel Enseignant</a>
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
                            <th>Matricule</th>
                            <th>Nom complet</th>
                            <th>Grade</th>
                            <th>Spécialité</th>
                            <th>Département</th>
                            <th>Cours</th>
                            <th>Statut</th>
                            <th class="no-print">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($enseignants as $ens): ?>
                        <tr>
                            <td><span class="badge bg-dark"><?php echo $ens['matricule_ens']; ?></span></td>
                            <td><?php echo ($ens['prenom'] ?? '') . ' ' . $ens['nom']; ?></td>
                            <td><span class="badge bg-info"><?php echo $ens['grade']; ?></span></td>
                            <td><?php echo $ens['specialite'] ?? '-'; ?></td>
                            <td><?php echo $ens['dept_nom'] ?? '-'; ?></td>
                            <td><span class="badge bg-primary"><?php echo $ens['nb_cours']; ?></span></td>
                            <td><span class="badge bg-<?php echo $ens['est_actif'] ? 'success' : 'secondary'; ?>"><?php echo $ens['est_actif'] ? 'Actif' : 'Inactif'; ?></span></td>
                            <td class="no-print">
                                <a href="form.php?id=<?php echo $ens['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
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
