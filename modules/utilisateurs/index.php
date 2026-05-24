<?php
$page_title = 'Gestion des Utilisateurs';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur']);

// Récupération utilisateurs avec pagination
$result = paginate($pdo, "SELECT u.*, r.nom as role_nom FROM utilisateurs u JOIN roles r ON u.role_id = r.id ORDER BY u.created_at DESC", [], 15);
$users = $result['data'];

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-shield-lock me-2 text-primary"></i>Gestion des Utilisateurs</h2>
        <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Nouvel utilisateur</a>
    </div>

    <?php $flash = getFlash(); if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show"><?php echo $flash['message']; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-4">
                    <input type="text" class="form-control table-search" data-table="usersTable" placeholder="Rechercher un utilisateur...">
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover" id="usersTable">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Rôle</th>
                            <th>Téléphone</th>
                            <th>Statut</th>
                            <th>Dernière connexion</th>
                            <th class="no-print">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?php echo $u['id']; ?></td>
                            <td><?php echo $u['prenom'] . ' ' . $u['nom']; ?></td>
                            <td><?php echo $u['email']; ?></td>
                            <td><span class="badge bg-info"><?php echo $u['role_nom']; ?></span></td>
                            <td><?php echo $u['telephone'] ?? '-'; ?></td>
                            <td>
                                <?php if ($u['est_actif']): ?>
                                <span class="badge bg-success">Actif</span>
                                <?php else: ?>
                                <span class="badge bg-danger">Inactif</span>
                                <?php endif; ?>
                            </td>
                            <td><small><?php echo $u['derniere_connexion'] ? formatDate($u['derniere_connexion'], 'd/m/Y H:i') : 'Jamais'; ?></small></td>
                            <td class="no-print">
                                <a href="form.php?id=<?php echo $u['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                <a href="delete.php?id=<?php echo $u['id']; ?>&csrf=<?php echo generateCsrfToken(); ?>" class="btn btn-sm btn-outline-danger btn-delete"><i class="bi bi-trash"></i></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($result['pages'] > 1): ?>
            <nav class="mt-3">
                <ul class="pagination justify-content-center">
                    <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
                    <li class="page-item <?php echo $i == $result['page'] ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    </li>
                    <?php endfor; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
