<?php
$page_title = 'Cartes Étudiant';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Secrétaire Académique']);

$selected_ids = array_values(array_filter(array_map('intval', $_GET['ids'] ?? [])));
$select_all = isset($_GET['all']);

$etudiants = $pdo->query("SELECT e.id, e.matricule, e.nom, e.postnom, e.prenom, e.date_naissance, e.photo_url,
                                 p.nom as promo_nom, d.nom as dept_nom, aa.libelle as annee
                          FROM etudiant e
                          LEFT JOIN inscription i ON e.id = i.etudiant_id AND i.est_complete = 1
                          LEFT JOIN promotion p ON i.promotion_id = p.id
                          LEFT JOIN departement d ON p.departement_id = d.id
                          LEFT JOIN annee_academique aa ON i.annee_academique_id = aa.id
                          WHERE e.statut = 'Actif'
                          ORDER BY e.nom, e.postnom, e.prenom")->fetchAll();

if ($select_all) {
    $selected_ids = array_column($etudiants, 'id');
}

$selected_lookup = array_flip($selected_ids);
$cartes = array_values(array_filter($etudiants, fn($etudiant) => isset($selected_lookup[$etudiant['id']])));

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-card-text me-2 text-primary"></i>Cartes Étudiant</h2>
        <?php if ($cartes): ?>
        <button onclick="window.print()" class="btn btn-dark"><i class="bi bi-printer me-1"></i>Imprimer les cartes</button>
        <?php endif; ?>
    </div>

    <?php if ($cartes): ?>
    <div class="alert alert-info no-print">
        <?php echo count($cartes); ?> carte(s) sélectionnée(s). À l'impression, chaque carte garde le format étudiant 86 x 54 mm.
    </div>
    <section class="student-card-sheet mb-4">
        <?php foreach ($cartes as $et): ?>
        <?php
            $numero_carte = numeroDocument('CARTE', $et['id']);
            $qr_data = verificationPayload('CARTE_ETUDIANT', $et['matricule'], $numero_carte);
        ?>
        <article class="student-id-card student-id-card--print">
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
                      <h2><?php echo e(strtoupper(trim($et['nom'] . ' ' . $et['postnom']))); ?></h2>
                      <p><?php echo e($et['prenom']); ?></p>
                      <dl>
                        <div>
                          <dt>Date naissance</dt>
                          <dd><?php echo $et['date_naissance'] ? formatDate($et['date_naissance']) : '-'; ?></dd>
                        </div>
                        <div>
                          <dt>Département</dt>
                          <dd><?php echo e($et['dept_nom'] ?? 'Non inscrit'); ?></dd>
                        </div>
                        <div>
                          <dt>Promotion</dt>
                          <dd><?php echo e($et['promo_nom'] ?? '-'); ?></dd>
                        </div>
                        <div>
                          <dt>Téléphone</dt>
                          <dd><?php echo e($et['telephone'] ?? '-'); ?></dd>
                        </div>
                        <div>
                          <dt>Email</dt>
                          <dd><?php echo e($et['email'] ?? '-'); ?></dd>
                        </div>
                        <div>
                          <dt>Adresse</dt>
                          <dd><?php echo e($et['adresse'] ?? '-'); ?></dd>
                        </div>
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
        <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
                <button type="submit" class="btn btn-primary"><i class="bi bi-printer me-1"></i>Préparer sélection</button>
                <a href="?all=1" class="btn btn-outline-success"><i class="bi bi-grid-3x3-gap me-1"></i>Toutes les cartes</a>
                <a href="cartes.php" class="btn btn-outline-secondary"><i class="bi bi-x-lg me-1"></i>Réinitialiser</a>
                <span class="text-muted small ms-auto">Jusqu'à 8 cartes tiennent confortablement sur une page A4.</span>
            </form>
        </div>
        <div class="card-body p-0">
            <form method="GET" id="cardsSelectionForm">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="no-print" style="width: 54px;"><input type="checkbox" class="form-check-input" id="selectAllCards"></th>
                        <th>Matricule</th>
                        <th>Étudiant</th>
                        <th class="no-print">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($etudiants as $etudiant): ?>
                    <tr>
                        <td class="no-print"><input type="checkbox" class="form-check-input card-select" name="ids[]" value="<?php echo $etudiant['id']; ?>" <?php echo isset($selected_lookup[$etudiant['id']]) ? 'checked' : ''; ?>></td>
                        <td><?php echo e($etudiant['matricule']); ?></td>
                        <td><?php echo e(trim($etudiant['prenom'] . ' ' . $etudiant['nom'] . ' ' . $etudiant['postnom'])); ?></td>
                        <td><a class="btn btn-sm btn-success" href="../etudiants/carte.php?id=<?php echo $etudiant['id']; ?>"><i class="bi bi-card-text me-1"></i>Générer</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('cardsSelectionForm');
    const toolbarForm = document.querySelector('.card-header form');
    const selectAll = document.getElementById('selectAllCards');
    const checkboxes = document.querySelectorAll('.card-select');

    if (toolbarForm && form) {
        toolbarForm.addEventListener('submit', function(e) {
            e.preventDefault();
            form.submit();
        });
    }

    if (selectAll) {
        selectAll.addEventListener('change', function() {
            checkboxes.forEach(checkbox => checkbox.checked = selectAll.checked);
        });
    }
});
</script>

<?php require_once '../../includes/footer.php'; ?>
