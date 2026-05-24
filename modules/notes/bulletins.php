<?php
$page_title = 'Bulletins et Relevés';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Secrétaire Académique', 'Chef de Département', 'Doyen', 'Étudiant']);

$etudiant_id = $_GET['etudiant_id'] ?? null;
if ($_SESSION['role_nom'] == 'Étudiant') {
    $stmt = $pdo->prepare("SELECT id FROM etudiant WHERE email = ?");
    $stmt->execute([$_SESSION['email']]);
    $etudiant_id = $stmt->fetch()['id'] ?? null;
}

$etudiants = [];
if ($_SESSION['role_nom'] != 'Étudiant') {
    $etudiants = $pdo->query("SELECT id, matricule, nom, postnom, prenom FROM etudiant ORDER BY nom")->fetchAll();
}

$etudiant = null;
$notes = [];
if ($etudiant_id) {
    $stmt = $pdo->prepare("SELECT e.*, p.nom as promo_nom, d.nom as dept_nom, aa.libelle as annee
                           FROM etudiant e
                           LEFT JOIN inscription i ON e.id = i.etudiant_id AND i.est_complete = 1
                           LEFT JOIN promotion p ON i.promotion_id = p.id
                           LEFT JOIN departement d ON p.departement_id = d.id
                           LEFT JOIN annee_academique aa ON i.annee_academique_id = aa.id
                           WHERE e.id = ?");
    $stmt->execute([$etudiant_id]);
    $etudiant = $stmt->fetch();

    $stmt = $pdo->prepare("SELECT n.*, c.code, c.intitule, ev.type, ev.session, ev.max_points
                           FROM note n
                           JOIN evaluation ev ON n.evaluation_id = ev.id
                           JOIN cours c ON ev.cours_id = c.id
                           WHERE n.etudiant_id = ? AND n.est_validee = 1
                           ORDER BY c.intitule, ev.session, ev.type");
    $stmt->execute([$etudiant_id]);
    $notes = $stmt->fetchAll();
}

$numero_releve = $etudiant ? numeroDocument('RELEVE', $etudiant['id']) : '';
$moyenne = null;
if ($notes) {
    $total_notes = 0;
    foreach ($notes as $note_calc) {
        $total_notes += $note_calc['max_points'] > 0 ? ($note_calc['valeur'] / $note_calc['max_points']) * 20 : 0;
    }
    $moyenne = $total_notes / count($notes);
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-file-earmark-spreadsheet me-2 text-primary"></i>Bulletins & Relevés</h2>
        <?php if ($etudiant): ?><button onclick="window.print()" class="btn btn-dark"><i class="bi bi-printer me-1"></i>Imprimer</button><?php endif; ?>
    </div>

    <?php if ($_SESSION['role_nom'] != 'Étudiant'): ?>
    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-5">
            <select name="etudiant_id" class="form-select" onchange="this.form.submit()">
                <option value="">Sélectionner un étudiant...</option>
                <?php foreach ($etudiants as $et): ?>
                <option value="<?php echo $et['id']; ?>" <?php echo $etudiant_id == $et['id'] ? 'selected' : ''; ?>>
                    <?php echo $et['matricule'] . ' - ' . $et['prenom'] . ' ' . $et['nom'] . ' ' . $et['postnom']; ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
    <?php endif; ?>

    <?php if ($etudiant): ?>
    <div class="print-stage">
        <article class="print-sheet transcript-doc">
            <header class="print-header">
                <img src="<?php echo BASE_URL; ?>assets/img/isecof-logo.jpg" alt="Logo ISECOF">
                <div>
                    <span>République Démocratique du Congo</span>
                    <h1>ISECOF Bukavu</h1>
                    <p>Institut Supérieur d'Études Commerciales, Organisation et Financières</p>
                </div>
                <div class="print-ref">
                    <small>Relevé N°</small>
                    <strong><?php echo e($numero_releve); ?></strong>
                </div>
            </header>

            <div class="document-title">
                <span>Document académique</span>
                <h2>Relevé des notes validées</h2>
            </div>

            <section class="receipt-grid">
                <div><small>Matricule</small><strong><?php echo e($etudiant['matricule']); ?></strong></div>
                <div><small>Étudiant</small><strong><?php echo e(nomCompletEtudiant($etudiant)); ?></strong></div>
                <div><small>Date de naissance</small><strong><?php echo $etudiant['date_naissance'] ? formatDate($etudiant['date_naissance']) : '-'; ?></strong></div>
                <div><small>Département</small><strong><?php echo e($etudiant['dept_nom'] ?? '-'); ?></strong></div>
                <div><small>Promotion</small><strong><?php echo e($etudiant['promo_nom'] ?? '-'); ?></strong></div>
                <div><small>Année académique</small><strong><?php echo e($etudiant['annee'] ?? '-'); ?></strong></div>
            </section>

            <table class="table table-hover transcript-table">
                <thead class="table-light"><tr><th>Cours</th><th>Évaluation</th><th>Session</th><th>Note</th><th>Mention</th></tr></thead>
                <tbody>
                    <?php foreach ($notes as $note): ?>
                    <?php $note_sur_20 = $note['max_points'] > 0 ? ($note['valeur'] / $note['max_points']) * 20 : 0; ?>
                    <tr>
                        <td><?php echo e($note['code'] . ' - ' . $note['intitule']); ?></td>
                        <td><?php echo e($note['type']); ?></td>
                        <td><?php echo e($note['session']); ?></td>
                        <td><strong><?php echo number_format($note_sur_20, 2, ',', ' '); ?>/20</strong></td>
                        <td><?php echo e(getMention($note_sur_20)); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$notes): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Aucune note validée disponible.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <section class="transcript-summary">
                <div>
                    <small>Moyenne générale</small>
                    <strong><?php echo $moyenne !== null ? number_format($moyenne, 2, ',', ' ') . '/20' : '-'; ?></strong>
                </div>
                <div>
                    <small>Mention</small>
                    <strong><?php echo $moyenne !== null ? e(getMention($moyenne)) : '-'; ?></strong>
                </div>
                <div>
                    <small>Décision</small>
                    <strong><?php echo $moyenne !== null && $moyenne >= 10 ? 'Admis' : 'À délibérer'; ?></strong>
                </div>
            </section>

            <footer class="print-footer">
                <div>
                    <p>Fait à Bukavu, le <?php echo date('d/m/Y'); ?></p>
                    <strong>Le Secrétaire Académique</strong>
                    <span>Signature et cachet</span>
                </div>
                <div class="qr-box">
                    <img src="<?php echo qrCodeUrl(verificationPayload('RELEVE', $etudiant['matricule'], $numero_releve), 150); ?>" alt="QR code de vérification">
                    <small>Scanner pour vérifier</small>
                </div>
            </footer>
        </article>
    </div>
    <?php else: ?>
    <div class="alert alert-info">Sélectionnez un étudiant pour afficher ses notes validées.</div>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>
