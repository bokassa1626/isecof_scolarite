<?php
$page_title = 'Modifier Document';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Secrétaire Académique']);

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    setFlash('danger', 'Document introuvable.');
    redirect('modules/documents/upload.php');
}

$stmt = $pdo->prepare("SELECT d.*, e.matricule, e.nom, e.postnom, e.prenom
                       FROM document d
                       JOIN etudiant e ON d.etudiant_id = e.id
                       WHERE d.id = ?");
$stmt->execute([$id]);
$document = $stmt->fetch();

if (!$document) {
    setFlash('danger', 'Document introuvable.');
    redirect('modules/documents/upload.php');
}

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token invalide.');
        redirect('modules/documents/edit.php?id=' . $id);
    }

    $etudiant_id = intval($_POST['etudiant_id'] ?? 0);
    $type = $_POST['type'] ?? '';
    $numero_document = clean($_POST['numero_document'] ?? '');
    $est_signe = isset($_POST['est_signe']) ? 1 : 0;

    if (!$etudiant_id || !in_array($type, $document_types, true)) {
        setFlash('danger', 'Veuillez vérifier les informations du document.');
        redirect('modules/documents/edit.php?id=' . $id);
    }

    $path = $document['chemin_fichier'];
    if (!empty($_FILES['document_file']['name'])) {
        $uploaded = uploadFile($_FILES['document_file'], 'documents/', ['image/jpeg', 'image/png', 'image/gif', 'application/pdf']);
        if (!$uploaded) {
            setFlash('danger', 'Fichier invalide. Formats acceptés: PDF, JPG, PNG ou GIF, taille maximum 5 Mo.');
            redirect('modules/documents/edit.php?id=' . $id);
        }
        $path = $uploaded;
    }

    $stmt = $pdo->prepare("UPDATE document
                           SET etudiant_id = ?, type = ?, chemin_fichier = ?, numero_document = ?, est_signe = ?
                           WHERE id = ?");
    $stmt->execute([$etudiant_id, $type, $path, $numero_document, $est_signe, $id]);

    logAudit($pdo, 'MODIFICATION_DOCUMENT', 'document', $id, 'Modification document étudiant');
    setFlash('success', 'Document modifié avec succès.');
    redirect('modules/documents/upload.php');
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-pencil-square me-2 text-primary"></i>Modifier Document</h2>
        <a href="upload.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Retour</a>
    </div>

    <?php $flash = getFlash(); if ($flash): ?>
    <div class="alert alert-<?php echo e($flash['type']); ?> alert-dismissible fade show"><?php echo e($flash['message']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h5 class="mb-0"><?php echo e($document['numero_document'] ?: 'Document #' . $document['id']); ?></h5>
        </div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data" class="row g-3">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">

                <div class="col-md-6">
                    <label class="form-label">Étudiant</label>
                    <select name="etudiant_id" class="form-select" required>
                        <?php foreach ($etudiants as $et): ?>
                        <option value="<?php echo $et['id']; ?>" <?php echo $document['etudiant_id'] == $et['id'] ? 'selected' : ''; ?>>
                            <?php echo e($et['matricule'] . ' - ' . trim($et['prenom'] . ' ' . $et['nom'] . ' ' . $et['postnom'])); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Type de document</label>
                    <select name="type" class="form-select" required>
                        <?php foreach ($document_types as $type): ?>
                        <option value="<?php echo e($type); ?>" <?php echo $document['type'] === $type ? 'selected' : ''; ?>><?php echo e($type); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Numéro document</label>
                    <input type="text" name="numero_document" class="form-control" value="<?php echo e($document['numero_document']); ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Remplacer le fichier</label>
                    <input type="file" name="document_file" class="form-control" accept="application/pdf,image/jpeg,image/png,image/gif">
                    <small class="text-muted">Laissez vide pour conserver le fichier actuel.</small>
                </div>

                <div class="col-md-12">
                    <div class="form-check">
                        <input type="checkbox" name="est_signe" class="form-check-input" id="est_signe" <?php echo $document['est_signe'] ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="est_signe">Document signé</label>
                    </div>
                </div>

                <div class="col-md-12 d-flex gap-2">
                    <?php if (!empty($document['chemin_fichier'])): ?>
                    <a href="<?php echo BASE_URL . e($document['chemin_fichier']); ?>" target="_blank" class="btn btn-outline-primary">
                        <i class="bi bi-eye me-1"></i>Voir le fichier actuel
                    </a>
                    <?php endif; ?>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg me-1"></i>Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
