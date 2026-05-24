<?php
$page_title = 'Fiche Étudiant';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Secrétaire Académique', 'Doyen', 'Chef de Département']);

$id = $_GET['id'] ?? null;
if (!$id) redirect('modules/etudiants/');

$stmt = $pdo->prepare("SELECT e.* FROM etudiant e WHERE e.id = ?");
$stmt->execute([$id]);
$etudiant = $stmt->fetch();

if (!$etudiant) {
    setFlash('danger', 'Étudiant introuvable.');
    redirect('modules/etudiants/');
}

// Inscriptions historique
$stmt = $pdo->prepare("SELECT i.*, p.nom as promo_nom, p.niveau, d.nom as dept_nom, aa.libelle as annee 
                        FROM inscription i 
                        JOIN promotion p ON i.promotion_id = p.id 
                        JOIN departement d ON p.departement_id = d.id 
                        JOIN annee_academique aa ON i.annee_academique_id = aa.id 
                        WHERE i.etudiant_id = ? ORDER BY i.date_inscription DESC");
$stmt->execute([$id]);
$inscriptions = $stmt->fetchAll();

// Paiements
$stmt = $pdo->prepare("SELECT * FROM paiement WHERE etudiant_id = ? ORDER BY date_paiement DESC");
$stmt->execute([$id]);
$paiements = $stmt->fetchAll();

$total_paye = array_sum(array_column($paiements, 'montant'));

// Notes (si disponibles)
$stmt = $pdo->prepare("SELECT n.*, c.intitule as cours, ev.type, ev.session 
                        FROM note n 
                        JOIN evaluation ev ON n.evaluation_id = ev.id 
                        JOIN cours c ON ev.cours_id = c.id 
                        WHERE n.etudiant_id = ? AND n.est_validee = 1 ORDER BY n.date_saisie DESC");
$stmt->execute([$id]);
$notes = $stmt->fetchAll();

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-person-vcard me-2 text-primary"></i>Fiche Étudiant</h2>
        <div>
            <a href="carte.php?id=<?php echo $id; ?>" class="btn btn-success"><i class="bi bi-card-text me-1"></i>Carte</a>
            <a href="form.php?id=<?php echo $id; ?>" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Modifier</a>
            <a href="./" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Retour</a>
        </div>
    </div>

    <div class="row g-3">
        <!-- Informations personnelles -->
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-person-circle me-2"></i>Informations</h5>
                </div>
                <div class="card-body text-center">
                    <?php if (!empty($etudiant['photo_url'])): ?>
                    <img src="<?php echo BASE_URL . $etudiant['photo_url']; ?>" alt="Photo étudiant" class="student-photo-lg mb-3">
                    <?php else: ?>
                    <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width:120px;height:120px;">
                        <i class="bi bi-person-fill fs-1 text-secondary"></i>
                    </div>
                    <?php endif; ?>
                    <h4><?php echo $etudiant['prenom'] . ' ' . $etudiant['nom'] . ' ' . $etudiant['postnom']; ?></h4>
                    <span class="badge bg-dark fs-6"><?php echo $etudiant['matricule']; ?></span>
                    <hr>
                    <div class="text-start">
                        <p><i class="bi bi-gender-ambiguous me-2 text-primary"></i><strong>Sexe:</strong> <?php echo $etudiant['sexe'] == 'M' ? 'Masculin' : 'Féminin'; ?></p>
                        <p><i class="bi bi-calendar me-2 text-primary"></i><strong>Né(e) le:</strong> <?php echo $etudiant['date_naissance'] ? formatDate($etudiant['date_naissance']) : '-'; ?></p>
                        <p><i class="bi bi-geo-alt me-2 text-primary"></i><strong>À:</strong> <?php echo $etudiant['lieu_naissance'] ?? '-'; ?></p>
                        <p><i class="bi bi-telephone me-2 text-primary"></i><strong>Tél:</strong> <?php echo $etudiant['telephone'] ?? '-'; ?></p>
                        <p><i class="bi bi-envelope me-2 text-primary"></i><strong>Email:</strong> <?php echo $etudiant['email'] ?? '-'; ?></p>
                        <p><i class="bi bi-house me-2 text-primary"></i><strong>Adresse:</strong> <?php echo $etudiant['adresse'] ?? '-'; ?></p>
                        <p><i class="bi bi-heart-pulse me-2 text-danger"></i><strong>Urgence:</strong> <?php echo ($etudiant['contact_urgence_nom'] ?? '-') . ' (' . ($etudiant['contact_urgence_tel'] ?? '-') . ')'; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Parcours académique -->
        <div class="col-md-8">
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-mortarboard me-2 text-primary"></i>Parcours Académique</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead class="table-light">
                                <tr><th>Année</th><th>Promotion</th><th>Département</th><th>Type</th><th>Date</th><th>Statut</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($inscriptions as $ins): ?>
                                <tr>
                                    <td><?php echo $ins['annee']; ?></td>
                                    <td><?php echo $ins['promo_nom']; ?></td>
                                    <td><?php echo $ins['dept_nom']; ?></td>
                                    <td><span class="badge bg-<?php echo $ins['type_inscription'] == 'Nouvelle' ? 'primary' : 'info'; ?>"><?php echo $ins['type_inscription']; ?></span></td>
                                    <td><?php echo formatDate($ins['date_inscription']); ?></td>
                                    <td><span class="badge bg-<?php echo $ins['est_complete'] ? 'success' : 'warning'; ?>"><?php echo $ins['est_complete'] ? 'Complète' : 'En cours'; ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Paiements -->
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white d-flex justify-content-between">
                    <h5 class="mb-0"><i class="bi bi-cash-coin me-2 text-success"></i>Paiements</h5>
                    <span class="badge bg-success">Total: <?php echo formatMontant($total_paye); ?></span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead class="table-light">
                                <tr><th>Date</th><th>Type</th><th>Montant</th><th>Mode</th><th>Référence</th><th>Statut</th><th class="no-print">Reçu</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($paiements as $pay): ?>
                                <tr>
                                    <td><?php echo formatDate($pay['date_paiement']); ?></td>
                                    <td><?php echo $pay['type_frais']; ?></td>
                                    <td><?php echo formatMontant($pay['montant']); ?></td>
                                    <td><?php echo $pay['mode_paiement']; ?></td>
                                    <td><?php echo $pay['reference'] ?? '-'; ?></td>
                                    <td><span class="badge bg-<?php echo statutBadgeClass($pay['statut']); ?>"><?php echo $pay['statut']; ?></span></td>
                                    <td class="no-print"><a href="<?php echo BASE_URL; ?>modules/paiements/recu.php?id=<?php echo $pay['id']; ?>" class="btn btn-sm btn-outline-dark" title="Imprimer le reçu"><i class="bi bi-receipt"></i></a></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Notes récentes -->
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-journal-check me-2 text-info"></i>Notes Récentes</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead class="table-light">
                                <tr><th>Cours</th><th>Type</th><th>Session</th><th>Note</th><th>Mention</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($notes as $note): ?>
                                <tr>
                                    <td><?php echo $note['cours']; ?></td>
                                    <td><?php echo $note['type']; ?></td>
                                    <td><?php echo $note['session']; ?></td>
                                    <td><span class="badge bg-<?php echo $note['valeur'] >= 10 ? 'success' : 'danger'; ?> fs-6"><?php echo $note['valeur']; ?>/20</span></td>
                                    <td><?php echo getMention($note['valeur']); ?></td>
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
