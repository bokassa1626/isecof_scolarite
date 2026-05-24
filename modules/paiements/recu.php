<?php
$page_title = 'Reçu de Paiement';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Comptable', 'Secrétaire Académique', 'Doyen']);

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    setFlash('danger', 'Paiement introuvable.');
    redirect('modules/paiements/');
}

$stmt = $pdo->prepare("SELECT p.*, e.matricule, e.nom, e.postnom, e.prenom, e.date_naissance, e.lieu_naissance,
                              u.nom as valide_par_nom, u.prenom as valide_par_prenom
                       FROM paiement p
                       JOIN etudiant e ON p.etudiant_id = e.id
                       LEFT JOIN utilisateurs u ON p.valide_par = u.id
                       WHERE p.id = ?");
$stmt->execute([$id]);
$paiement = $stmt->fetch();

if (!$paiement) {
    setFlash('danger', 'Paiement introuvable.');
    redirect('modules/paiements/');
}

$numero_recu = numeroDocument('RECU', $paiement['id']);
$qr_payload = verificationPayload('RECU', $paiement['matricule'], $numero_recu);

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <h2><i class="bi bi-receipt me-2 text-primary"></i>Reçu de Paiement</h2>
        <div>
            <button onclick="window.print()" class="btn btn-dark"><i class="bi bi-printer me-1"></i>Imprimer</button>
            <a href="./" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Retour</a>
        </div>
    </div>

    <div class="print-stage">
        <article class="print-sheet receipt-doc">
            <header class="print-header">
                <img src="<?php echo BASE_URL; ?>assets/img/isecof-logo.jpg" alt="Logo ISECOF">
                <div>
                    <span>République Démocratique du Congo</span>
                    <h1>ISECOF Bukavu</h1>
                    <p>Institut Supérieur d'Études Commerciales, Organisation et Financières</p>
                </div>
                <div class="print-ref">
                    <small>Reçu N°</small>
                    <strong><?php echo e($numero_recu); ?></strong>
                </div>
            </header>

            <div class="document-title">
                <span>Document financier</span>
                <h2>Reçu de paiement</h2>
            </div>

            <section class="receipt-grid">
                <div>
                    <small>Matricule</small>
                    <strong><?php echo e($paiement['matricule']); ?></strong>
                </div>
                <div>
                    <small>Étudiant</small>
                    <strong><?php echo e(nomCompletEtudiant($paiement)); ?></strong>
                </div>
                <div>
                    <small>Date de naissance</small>
                    <strong><?php echo $paiement['date_naissance'] ? formatDate($paiement['date_naissance']) : '-'; ?></strong>
                </div>
                <div>
                    <small>Lieu de naissance</small>
                    <strong><?php echo e($paiement['lieu_naissance'] ?? '-'); ?></strong>
                </div>
            </section>

            <section class="receipt-amount">
                <div>
                    <span>Montant payé</span>
                    <strong><?php echo formatMontant($paiement['montant']); ?></strong>
                </div>
                <span class="badge bg-<?php echo statutBadgeClass($paiement['statut']); ?>"><?php echo e($paiement['statut']); ?></span>
            </section>

            <section class="receipt-grid">
                <div>
                    <small>Type de frais</small>
                    <strong><?php echo e($paiement['type_frais']); ?></strong>
                </div>
                <div>
                    <small>Mode de paiement</small>
                    <strong><?php echo e($paiement['mode_paiement']); ?></strong>
                </div>
                <div>
                    <small>Référence transaction</small>
                    <strong><?php echo e($paiement['reference'] ?: '-'); ?></strong>
                </div>
                <div>
                    <small>Date paiement</small>
                    <strong><?php echo formatDate($paiement['date_paiement']); ?></strong>
                </div>
            </section>

            <footer class="print-footer">
                <div>
                    <p>Validé par</p>
                    <strong><?php echo e(trim(($paiement['valide_par_prenom'] ?? '') . ' ' . ($paiement['valide_par_nom'] ?? '')) ?: 'En attente'); ?></strong>
                    <span>Signature et cachet</span>
                </div>
                <div class="qr-box">
                    <img src="<?php echo qrCodeUrl($qr_payload, 150); ?>" alt="QR code de vérification">
                    <small>Scanner pour vérifier</small>
                </div>
            </footer>
        </article>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
