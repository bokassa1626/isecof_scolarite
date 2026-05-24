<?php
$page_title = 'Upload Documents';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Secrétaire Académique']);

$search = trim($_GET['search'] ?? '');
$type_filter = $_GET['type'] ?? '';
$signed_filter = $_GET['signed'] ?? '';

$etudiants = $pdo->query("SELECT id, matricule, nom, postnom, prenom FROM etudiant ORDER BY nom")->fetchAll();
$document_types = [
    'Attestation inscription',
    'Carte étudiant',
    'Relevé provisoire',
    'Relevé définitif',
    'Bulletin',
    'Attestation réussite',
    'Diplôme',
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token invalide.');
        redirect('modules/documents/upload.php');
    }

    if (empty($_FILES['document_file']['name'])) {
        setFlash('danger', 'Veuillez sélectionner un fichier.');
        redirect('modules/documents/upload.php');
    }

    $path = uploadFile($_FILES['document_file'], 'documents/', ['image/jpeg', 'image/png', 'image/gif', 'application/pdf']);
    if (!$path) {
        setFlash('danger', 'Fichier invalide. Formats acceptés: PDF, JPG, PNG ou GIF, taille maximum 5 Mo.');
        redirect('modules/documents/upload.php');
    }

    $stmt = $pdo->prepare("INSERT INTO document (etudiant_id, type, chemin_fichier, numero_document, est_signe, generated_by) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        intval($_POST['etudiant_id']),
        $_POST['type'],
        $path,
        clean($_POST['numero_document'] ?? ''),
        isset($_POST['est_signe']) ? 1 : 0,
        $_SESSION['user_id']
    ]);

    logAudit($pdo, 'UPLOAD_DOCUMENT', 'document', $pdo->lastInsertId(), 'Document étudiant uploadé');
    setFlash('success', 'Document uploadé avec succès.');
    redirect('modules/documents/upload.php');
}

$params = [];
$sql = "SELECT d.*, e.matricule, e.nom, e.postnom, e.prenom
        FROM document d
        JOIN etudiant e ON d.etudiant_id = e.id
        WHERE 1=1";

if ($search !== '') {
    $sql .= " AND (e.matricule LIKE ? OR e.nom LIKE ? OR e.postnom LIKE ? OR e.prenom LIKE ? OR d.numero_document LIKE ?)";
    $params = array_fill(0, 5, "%$search%");
}

if ($type_filter !== '' && in_array($type_filter, $document_types, true)) {
    $sql .= " AND d.type = ?";
    $params[] = $type_filter;
}

if ($signed_filter === '1' || $signed_filter === '0') {
    $sql .= " AND d.est_signe = ?";
    $params[] = intval($signed_filter);
}

$sql .= " ORDER BY d.date_generation DESC LIMIT 100";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$documents = $stmt->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-cloud-upload me-2 text-primary"></i>Documents</h2>
        <div class="d-flex gap-2">
            <a href="export.php?search=<?php echo urlencode($search); ?>&type=<?php echo urlencode($type_filter); ?>&signed=<?php echo urlencode($signed_filter); ?>" class="btn btn-outline-success">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i>Exporter CSV
            </a>
            <a href="attestations.php" class="btn btn-outline-secondary"><i class="bi bi-file-earmark-text me-1"></i>Attestations</a>
        </div>
    </div>

    <?php $flash = getFlash(); if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show"><?php echo $flash['message']; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header bg-white"><h5 class="mb-0">Déposer un fichier</h5></div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                        <div class="mb-3">
                            <label class="form-label">Étudiant</label>
                            <select name="etudiant_id" class="form-select" required>
                                <option value="">Sélectionner...</option>
                                <?php foreach ($etudiants as $et): ?>
                                <option value="<?php echo $et['id']; ?>"><?php echo $et['matricule'] . ' - ' . $et['prenom'] . ' ' . $et['nom'] . ' ' . $et['postnom']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Type de document</label>
                            <select name="type" class="form-select" required>
                                <?php foreach ($document_types as $doc_type): ?>
                                <option value="<?php echo e($doc_type); ?>"><?php echo e($doc_type); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Numéro document</label>
                            <input type="text" name="numero_document" class="form-control" placeholder="Ex: ISECOF/DOC/2026/001">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Fichier</label>
                            <input type="file" name="document_file" class="form-control" accept="application/pdf,image/jpeg,image/png,image/gif" required>
                            <small class="text-muted">PDF, JPG, PNG ou GIF, maximum 5 Mo.</small>
                        </div>
                        <div class="form-check mb-3">
                            <input type="checkbox" name="est_signe" class="form-check-input" id="est_signe">
                            <label class="form-check-label" for="est_signe">Document signé</label>
                        </div>
                        <button class="btn btn-primary w-100" type="submit"><i class="bi bi-cloud-upload me-1"></i>Uploader</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header bg-white"><h5 class="mb-0">Registre documentaire</h5></div>
                <div class="card-body border-bottom">
                    <form method="GET" class="row g-2">
                        <div class="col-md-5">
                            <input type="text" name="search" class="form-control" placeholder="Matricule, nom, numéro..." value="<?php echo e($search); ?>">
                        </div>
                        <div class="col-md-3">
                            <select name="type" class="form-select">
                                <option value="">Tous les types</option>
                                <?php foreach ($document_types as $doc_type): ?>
                                <option value="<?php echo e($doc_type); ?>" <?php echo $type_filter === $doc_type ? 'selected' : ''; ?>><?php echo e($doc_type); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="signed" class="form-select">
                                <option value="">Tous</option>
                                <option value="1" <?php echo $signed_filter === '1' ? 'selected' : ''; ?>>Signés</option>
                                <option value="0" <?php echo $signed_filter === '0' ? 'selected' : ''; ?>>Non signés</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-search me-1"></i>Filtrer</button>
                        </div>
                    </form>
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light"><tr><th>Étudiant</th><th>Type</th><th>Numéro</th><th>Fichier</th><th>Date</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php foreach ($documents as $doc): ?>
                            <tr>
                                <td><?php echo e(trim($doc['prenom'] . ' ' . $doc['nom'] . ' ' . $doc['postnom'])); ?><br><small class="text-muted"><?php echo e($doc['matricule']); ?></small></td>
                                <td><?php echo e($doc['type']); ?><?php if ($doc['est_signe']): ?><br><span class="badge bg-success">Signé</span><?php endif; ?></td>
                                <td><?php echo e($doc['numero_document'] ?: '-'); ?></td>
                                <td>
                                    <?php if (!empty($doc['chemin_fichier'])): ?>
                                    <a href="<?php echo BASE_URL . e($doc['chemin_fichier']); ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye me-1"></i>Voir</a>
                                    <?php else: ?>
                                    <span class="badge bg-info">Généré</span>
                                    <?php endif; ?>
                                </td>
                                <td><small><?php echo formatDate($doc['date_generation'], 'd/m/Y H:i'); ?></small></td>
                                <td>
                                    <a href="edit.php?id=<?php echo $doc['id']; ?>" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-pencil me-1"></i>Éditer
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
