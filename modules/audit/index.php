<?php
$page_title = "Journal d'Audit";
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur']);

// Récupération des filtres
$where = [];
$params = [];

if (!empty($_GET['action_filter'])) {
    $where[] = "a.action = ?";
    $params[] = $_GET['action_filter'];
}

if (!empty($_GET['user_filter'])) {
    $where[] = "a.utilisateur_id = ?";
    $params[] = intval($_GET['user_filter']);
}

if (!empty($_GET['search_filter'])) {
    $where[] = "(a.action LIKE ? OR a.entite LIKE ? OR a.details LIKE ? OR a.ip_address LIKE ?)";
    $s = "%" . $_GET['search_filter'] . "%";
    $params[] = $s;
    $params[] = $s;
    $params[] = $s;
    $params[] = $s;
}

$where_clause = "";
if (count($where) > 0) {
    $where_clause = " WHERE " . implode(" AND ", $where);
}

$query = "SELECT a.*, u.nom, u.prenom FROM audit_log a LEFT JOIN utilisateurs u ON a.utilisateur_id = u.id" . $where_clause . " ORDER BY a.date_action DESC";
$result = paginate($pdo, $query, $params, 20);
$logs = $result['data'];

// Données pour les filtres
$users_list = $pdo->query("SELECT id, nom, prenom FROM utilisateurs ORDER BY nom, prenom")->fetchAll();
$actions_list = $pdo->query("SELECT DISTINCT action FROM audit_log ORDER BY action")->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="bi bi-clock-history me-2 text-primary"></i>Journal d'Audit</h2>
            <p class="text-muted mb-0">Historique des actions système effectuées par les utilisateurs.</p>
        </div>
        <div>
            <button onclick="exportTableToCSV('auditTable', 'journal_audit_<?php echo date('Ymd'); ?>.csv')" class="btn btn-outline-secondary">
                <i class="bi bi-file-earmark-excel me-1"></i>Exporter CSV
            </button>
        </div>
    </div>

    <!-- Zone de Filtres -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Utilisateur</label>
                    <select name="user_filter" class="form-select">
                        <option value="">Tous les utilisateurs</option>
                        <?php foreach ($users_list as $user_item): ?>
                        <option value="<?php echo $user_item['id']; ?>" <?php echo isset($_GET['user_filter']) && $_GET['user_filter'] == $user_item['id'] ? 'selected' : ''; ?>>
                            <?php echo e($user_item['prenom'] . ' ' . $user_item['nom']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Action</label>
                    <select name="action_filter" class="form-select">
                        <option value="">Toutes les actions</option>
                        <?php foreach ($actions_list as $act_item): ?>
                        <option value="<?php echo e($act_item['action']); ?>" <?php echo isset($_GET['action_filter']) && $_GET['action_filter'] === $act_item['action'] ? 'selected' : ''; ?>>
                            <?php echo e($act_item['action']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Recherche libre</label>
                    <input type="text" name="search_filter" class="form-control" placeholder="Action, entité, détails, IP..." value="<?php echo e($_GET['search_filter'] ?? ''); ?>">
                </div>
                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-filter me-1"></i>Filtrer</button>
                    <a href="index.php" class="btn btn-outline-secondary" title="Réinitialiser"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- Table -->
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="auditTable">
                    <thead class="table-light">
                        <tr>
                            <th>Date & Heure</th>
                            <th>Utilisateur</th>
                            <th>Action</th>
                            <th>Entité</th>
                            <th>ID Entité</th>
                            <th>Détails</th>
                            <th>Adresse IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="bi bi-info-circle fs-3 d-block mb-2"></i>
                                Aucun log trouvé correspondant aux critères.
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><small class="fw-bold"><?php echo formatDate($log['date_action'], 'd/m/Y H:i:s'); ?></small></td>
                                <td>
                                    <?php if ($log['utilisateur_id']): ?>
                                        <span class="badge bg-light text-dark border">
                                            <i class="bi bi-person me-1"></i><?php echo e($log['prenom'] . ' ' . $log['nom']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Système</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php 
                                    $action_class = 'bg-secondary';
                                    if (strpos($log['action'], 'CONNEXION') !== false) $action_class = 'bg-info';
                                    elseif (strpos($log['action'], 'AJOUT') !== false || strpos($log['action'], 'CREATION') !== false) $action_class = 'bg-success';
                                    elseif (strpos($log['action'], 'MODIF') !== false) $action_class = 'bg-warning text-dark';
                                    elseif (strpos($log['action'], 'SUPPR') !== false || strpos($log['action'], 'ECHEC') !== false) $action_class = 'bg-danger';
                                    ?>
                                    <span class="badge <?php echo $action_class; ?>"><?php echo e($log['action']); ?></span>
                                </td>
                                <td><code><?php echo e($log['entite']); ?></code></td>
                                <td>#<?php echo e($log['entite_id']); ?></td>
                                <td><small class="text-muted"><?php echo e($log['details']); ?></small></td>
                                <td><code><?php echo e($log['ip_address']); ?></code></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($result['pages'] > 1): ?>
            <div class="card-footer bg-white border-top-0 py-3">
                <nav>
                    <ul class="pagination justify-content-center mb-0">
                        <?php 
                        // Construire la query string pour les filtres lors du changement de page
                        $query_params = $_GET;
                        ?>
                        <li class="page-item <?php echo $result['page'] <= 1 ? 'disabled' : ''; ?>">
                            <?php $query_params['page'] = $result['page'] - 1; ?>
                            <a class="page-link" href="?<?php echo http_build_query($query_params); ?>"><i class="bi bi-chevron-left"></i></a>
                        </li>
                        
                        <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
                            <?php $query_params['page'] = $i; ?>
                            <li class="page-item <?php echo $i == $result['page'] ? 'active' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query($query_params); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <li class="page-item <?php echo $result['page'] >= $result['pages'] ? 'disabled' : ''; ?>">
                            <?php $query_params['page'] = $result['page'] + 1; ?>
                            <a class="page-link" href="?<?php echo http_build_query($query_params); ?>"><i class="bi bi-chevron-right"></i></a>
                        </li>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
