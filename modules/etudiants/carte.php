<?php
$page_title = 'Carte Étudiant';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Secrétaire Académique', 'Doyen']);

$id = $_GET['id'] ?? null;
if (!$id) redirect('modules/etudiants/');

$stmt = $pdo->prepare("SELECT e.*, p.nom as promo_nom, d.nom as dept_nom, aa.libelle as annee 
                        FROM etudiant e 
                        LEFT JOIN inscription i ON e.id = i.etudiant_id AND i.est_complete = 1
                        LEFT JOIN promotion p ON i.promotion_id = p.id
                        LEFT JOIN departement d ON p.departement_id = d.id
                        LEFT JOIN annee_academique aa ON i.annee_academique_id = aa.id
                        WHERE e.id = ?");
$stmt->execute([$id]);
$et = $stmt->fetch();

if (!$et) {
    setFlash('danger', 'Étudiant introuvable.');
    redirect('modules/etudiants/');
}

$numero_carte = numeroDocument('CARTE', $et['id']);
$qr_data = verificationPayload('CARTE_ETUDIANT', $et['matricule'], $numero_carte);

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-card-text me-2 text-primary"></i>Carte d'Étudiant</h2>
        <div>
            <button onclick="window.print()" class="btn btn-dark"><i class="bi bi-printer me-1"></i>Imprimer</button>
            <a href="view.php?id=<?php echo $id; ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Retour</a>
        </div>
    </div>

    <div class="print-stage">
        <article class="student-id-card" id="cartePrint">
            <header>
                <img src="<?php echo BASE_URL; ?>assets/img/isecof-logo.jpg" alt="Logo ISECOF">
                <div>
                    <span>Institut Supérieur d'Études Commerciales, Organisation et Financières</span>
                    <h3>Carte d'étudiant</h3>
                </div>
                <strong><?php echo e($et['annee'] ?? date('Y') . '-' . (date('Y') + 1)); ?></strong>
            </header>

            <section class="student-id-body">
                <div class="student-id-photo">
                    <?php if (!empty($et['photo_url'])): ?>
                    <img src="<?php echo BASE_URL . e($et['photo_url']); ?>" alt="Photo étudiant">
                    <?php else: ?>
                    <i class="bi bi-person-fill"></i>
                    <?php endif; ?>
                </div>

                <div class="student-id-info">
                    <small>Matricule</small>
                    <strong class="student-id-matricule"><?php echo e($et['matricule']); ?></strong>
                    <h2><?php echo e(strtoupper($et['nom'] . ' ' . $et['postnom'])); ?></h2>
                    <p><?php echo e($et['prenom']); ?></p>
                    <dl>
                        <div><dt>Date de naissance</dt><dd><?php echo $et['date_naissance'] ? formatDate($et['date_naissance']) : '-'; ?></dd></div>
                        <div><dt>Département</dt><dd><?php echo e($et['dept_nom'] ?? 'Non inscrit'); ?></dd></div>
                        <div><dt>Promotion</dt><dd><?php echo e($et['promo_nom'] ?? '-'); ?></dd></div>
                    </dl>
                </div>

                <div class="student-id-qr">
                    <img src="<?php echo qrCodeUrl($qr_data, 140); ?>" alt="QR code de vérification">
                    <span><?php echo e($numero_carte); ?></span>
                </div>
            </section>

            <footer>
                <span>Cette carte est strictement personnelle.</span>
                <strong>ISECOF - BUKAVU</strong>
            </footer>
        </article>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
