<?php
$page_title = 'Validation des Notes';
require_once '../../includes/auth_check.php';
requirePermission(['Chef de Département', 'Doyen', 'Administrateur']);

$action = $_GET['action'] ?? '';
$note_id = $_GET['note_id'] ?? null;

if ($action && $note_id) {
    if (!verifyCsrfToken($_GET['csrf'] ?? '')) {
        setFlash('danger', 'Token invalide.');
        redirect('modules/notes/validation.php');
    }

    $est_validee = ($action == 'valider') ? 1 : 0;
    $stmt = $pdo->prepare("UPDATE note SET est_validee = ?, valide_par = ?, date_validation = NOW() WHERE id = ?");
    $stmt->execute([$est_validee, $_SESSION['user_id'], $note_id]);

    logAudit($pdo, $action == 'valider' ? 'VALIDATION_NOTE' : 'REJET_NOTE', 'note', $note_id, 'Validation/Rejet par ' . $_SESSION['nom']);
    setFlash('success', $action == 'valider' ? 'Note validée.' : 'Note rejetée.');
    redirect('modules/notes/validation.php');
}

// Récupérer notes en attente de validation
$stmt = $pdo->query("SELECT n.*, e.matricule, e.nom, e.postnom, e.prenom, 
                     c.intitule as cours, ev.type, ev.session, ev.max_points,
                     u_saisi.nom as saisi_par_nom, u_saisi.prenom as saisi_par_prenom
                     FROM note n
                     JOIN etudiant e ON n.etudiant_id = e.id
                     JOIN evaluation ev ON n.evaluation_id = ev.id
                     JOIN cours c ON ev.cours_id = c.id
                     JOIN utilisateurs u_saisi ON n.saisi_par = u_saisi.id
                     WHERE n.est_validee = 0
                     ORDER BY n.date_saisie DESC");
$notes_attente = $stmt->fetchAll();

// Notes déjà validées (dernières 50)
$stmt = $pdo->query("SELECT n.*, e.matricule, e.nom, e.postnom, e.prenom, 
                     c.intitule as cours, ev.type,
                     u_valide.nom as valide_par_nom
                     FROM note n
                     JOIN etudiant e ON n.etudiant_id = e.id
                     JOIN evaluation ev ON n.evaluation_id = ev.id
                     JOIN cours c ON ev.cours_id = c.id
                     LEFT JOIN utilisateurs u_valide ON n.valide_par = u_valide.id
                     WHERE n.est_validee = 1
                     ORDER BY n.date_validation DESC
                     LIMIT 50");
$notes_validees = $stmt->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-check-circle me-2 text-primary"></i>Validation des Notes</h2>
    </div>

    <?php $flash = getFlash(); if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show"><?php echo $flash['message']; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card shadow-sm border-warning">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0"><i class="bi bi-hourglass-split me-2"></i>En attente de validation (<?php echo count($notes_attente); ?>)</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr><th>Étudiant</th><th>Cours</th><th>Note</th><th>Saisi par</th><th>Action</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($notes_attente as $n): ?>
                                <tr>
                                    <td><?php echo $n['prenom'] . ' ' . $n['nom']; ?><br><small class="text-muted"><?php echo $n['matricule']; ?></small></td>
                                    <td><?php echo $n['cours']; ?><br><small class="text-muted"><?php echo $n['type']; ?> S<?php echo $n['session']; ?></small></td>
                                    <td><span class="badge bg-<?php echo ($n['valeur'] / $n['max_points'] * 20) >= 10 ? 'success' : 'danger'; ?> fs-6"><?php echo $n['valeur']; ?>/<?php echo $n['max_points']; ?></span></td>
                                    <td><small><?php echo $n['saisi_par_prenom'] . ' ' . $n['saisi_par_nom']; ?><br><?php echo formatDate($n['date_saisie'], 'd/m H:i'); ?></small></td>
                                    <td>
                                        <a href="?action=valider&note_id=<?php echo $n['id']; ?>&csrf=<?php echo generateCsrfToken(); ?>" class="btn btn-sm btn-success mb-1"><i class="bi bi-check-lg"></i></a>
                                        <a href="?action=rejeter&note_id=<?php echo $n['id']; ?>&csrf=<?php echo generateCsrfToken(); ?>" class="btn btn-sm btn-danger"><i class="bi bi-x-lg"></i></a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm border-success">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-check-circle-fill me-2"></i>Dernières notes validées</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr><th>Étudiant</th><th>Cours</th><th>Note</th><th>Validé par</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($notes_validees as $n): ?>
                                <tr>
                                    <td><?php echo $n['prenom'] . ' ' . $n['nom']; ?></td>
                                    <td><?php echo $n['cours']; ?></td>
                                    <td><span class="badge bg-success"><?php echo $n['valeur']; ?></span></td>
                                    <td><small><?php echo ($n['valide_par_nom'] ?? 'Système') . '<br>' . formatDate($n['date_validation'], 'd/m H:i'); ?></small></td>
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
