<?php
$page_title = 'Attestations';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Secrétaire Académique']);

$documentText = function ($value) {
    return trim(strip_tags((string) $value));
};

$etudiant_id = $_GET['etudiant_id'] ?? null;
$type_doc = $_GET['type'] ?? 'Attestation inscription';
$document_date = $_POST['document_date'] ?? date('Y-m-d');
$form_action = $_POST['form_action'] ?? 'preview';
$lieu_signature = $documentText($_POST['lieu_signature'] ?? 'Bukavu');
$signataire = $documentText($_POST['signataire'] ?? 'Le Secrétaire Académique');
$mention_signature = $documentText($_POST['mention_signature'] ?? 'Signature et cachet');
$intro_text = $documentText($_POST['intro_text'] ?? "Le Secrétariat Académique de l'ISECOF Bukavu atteste que :");
$closing_text = $documentText($_POST['closing_text'] ?? 'En foi de quoi, la présente attestation lui est délivrée pour servir et valoir ce que de droit.');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    setFlash('danger', 'Token invalide.');
    redirect('modules/documents/attestations.php');
}

$etudiants = $pdo->query("SELECT e.id, e.matricule, e.nom, e.postnom, e.prenom, p.nom as promo, d.nom as dept
                          FROM etudiant e
                          LEFT JOIN inscription i ON e.id = i.etudiant_id AND i.est_complete = 1
                          LEFT JOIN promotion p ON i.promotion_id = p.id
                          LEFT JOIN departement d ON p.departement_id = d.id
                          WHERE e.statut = 'Actif'
                          ORDER BY e.nom")->fetchAll();

$document = null;
if ($etudiant_id) {
    $stmt = $pdo->prepare("SELECT e.*, p.nom as promo_nom, d.nom as dept_nom, aa.libelle as annee, i.date_inscription
                          FROM etudiant e
                          LEFT JOIN inscription i ON e.id = i.etudiant_id AND i.est_complete = 1
                          LEFT JOIN promotion p ON i.promotion_id = p.id
                          LEFT JOIN departement d ON p.departement_id = d.id
                          LEFT JOIN annee_academique aa ON i.annee_academique_id = aa.id
                          WHERE e.id = ?");
    $stmt->execute([$etudiant_id]);
    $document = $stmt->fetch();
}

$numero_document = $document ? numeroDocument('DOC', $document['id']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $form_action === 'save_document' && $document) {
    $stmt = $pdo->prepare("SELECT id FROM document WHERE numero_document = ? LIMIT 1");
    $stmt->execute([$numero_document]);
    $existing_document = $stmt->fetch();

    if ($existing_document) {
        setFlash('warning', 'Ce document est déjà enregistré dans le dossier étudiant.');
    } else {
        $stmt = $pdo->prepare("INSERT INTO document (etudiant_id, type, chemin_fichier, numero_document, est_signe, generated_by)
                               VALUES (?, ?, NULL, ?, 0, ?)");
        $stmt->execute([$document['id'], $type_doc, $numero_document, $_SESSION['user_id']]);
        logAudit($pdo, 'GENERATION_DOCUMENT', 'document', $pdo->lastInsertId(), 'Document généré depuis attestation');
        setFlash('success', 'Document enregistré dans le dossier étudiant.');
    }

    redirect('modules/documents/upload.php');
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-file-earmark-text me-2 text-primary"></i>Génération de Documents</h2>
    </div>

    <div class="row g-3">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header bg-white"><h5 class="mb-0">Sélection</h5></div>
                <div class="card-body">
                    <form method="GET" action="">
                        <div class="mb-3">
                            <label class="form-label">Type de document</label>
                            <select name="type" class="form-select" onchange="this.form.submit()">
                                <option value="Attestation inscription" <?php echo $type_doc == 'Attestation inscription' ? 'selected' : ''; ?>>Attestation d'inscription</option>
                                <option value="Attestation réussite" <?php echo $type_doc == 'Attestation réussite' ? 'selected' : ''; ?>>Attestation de réussite</option>
                                <option value="Relevé provisoire" <?php echo $type_doc == 'Relevé provisoire' ? 'selected' : ''; ?>>Relevé provisoire</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Étudiant</label>
                            <select name="etudiant_id" class="form-select" onchange="this.form.submit()">
                                <option value="">Sélectionner...</option>
                                <?php foreach ($etudiants as $et): ?>
                                <option value="<?php echo $et['id']; ?>" <?php echo $etudiant_id == $et['id'] ? 'selected' : ''; ?>>
                                    <?php echo $et['matricule'] . ' - ' . $et['prenom'] . ' ' . $et['nom']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>

                    <?php if ($document): ?>
                    <hr>
                    <form method="POST" action="?type=<?php echo urlencode($type_doc); ?>&etudiant_id=<?php echo urlencode($etudiant_id); ?>" class="no-print">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                        <h6 class="fw-bold mb-3">Texte imprimé</h6>
                        <div class="mb-3">
                            <label class="form-label">Introduction</label>
                            <textarea name="intro_text" class="form-control" rows="3"><?php echo e($intro_text); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Conclusion</label>
                            <textarea name="closing_text" class="form-control" rows="3"><?php echo e($closing_text); ?></textarea>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label">Lieu</label>
                                <input type="text" name="lieu_signature" class="form-control" value="<?php echo e($lieu_signature); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Date</label>
                                <input type="date" name="document_date" class="form-control" value="<?php echo e($document_date); ?>">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Signataire</label>
                                <input type="text" name="signataire" class="form-control" value="<?php echo e($signataire); ?>">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Mention signature</label>
                                <input type="text" name="mention_signature" class="form-control" value="<?php echo e($mention_signature); ?>">
                            </div>
                        </div>
                        <button class="btn btn-outline-primary w-100 mt-3" type="submit" name="form_action" value="preview">
                            <i class="bi bi-arrow-clockwise me-1"></i>Actualiser l'aperçu
                        </button>
                        <button class="btn btn-success w-100 mt-2" type="submit" name="form_action" value="save_document">
                            <i class="bi bi-folder-plus me-1"></i>Enregistrer au dossier
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <?php if ($document): ?>
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between no-print">
                    <h5 class="mb-0">Aperçu du document</h5>
                    <button onclick="window.print()" class="btn btn-dark btn-sm"><i class="bi bi-printer me-1"></i>Imprimer</button>
                </div>
                <div class="card-body">
                    <div class="attestation-doc print-sheet" id="docPrint">
                        <header class="print-header">
                            <img src="<?php echo BASE_URL; ?>assets/img/isecof-logo.jpg" alt="Logo ISECOF">
                            <div>
                                <span>République Démocratique du Congo</span>
                                <h1>ISECOF Bukavu</h1>
                                <p>Institut Supérieur d'Études Commerciales, Organisation et Financières</p>
                            </div>
                            <div class="print-ref">
                                <small>Document N°</small>
                                <strong><?php echo e($numero_document); ?></strong>
                            </div>
                        </header>

                        <div class="document-title">
                            <span>Document académique</span>
                            <h2><?php echo e($type_doc); ?></h2>
                        </div>

                        <p class="fs-5"><?php echo e($intro_text); ?></p>

                        <div class="document-identity">
                            <h3><?php echo e(strtoupper(nomCompletEtudiant($document))); ?></h3>
                            <p>Né(e) le <?php echo $document['date_naissance'] ? formatDate($document['date_naissance']) : '___'; ?> à <?php echo e($document['lieu_naissance'] ?? '___'); ?></p>
                            <p>Matricule: <strong><?php echo e($document['matricule']); ?></strong></p>
                        </div>

                        <p class="fs-5">
                            Est régulièrement inscrit(e) en <strong><?php echo e($document['promo_nom'] ?? '________'); ?></strong>
                            au département de <strong><?php echo e($document['dept_nom'] ?? '________'); ?></strong>
                            pour l'année académique <strong><?php echo e($document['annee'] ?? '________'); ?></strong>.
                        </p>

                        <p class="fs-5"><?php echo e($closing_text); ?></p>

                        <footer class="print-footer">
                            <div>
                                <p>Fait à <?php echo e($lieu_signature); ?>, le <?php echo formatDate($document_date); ?></p>
                                <strong><?php echo e($signataire); ?></strong>
                                <span><?php echo e($mention_signature); ?></span>
                            </div>
                            <div class="qr-box">
                                <img src="<?php echo qrCodeUrl(verificationPayload($type_doc, $document['matricule'], $numero_document), 150); ?>" alt="QR code de vérification">
                                <small>Scanner pour vérifier</small>
                            </div>
                        </footer>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="alert alert-info">Sélectionnez un étudiant pour générer le document.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
