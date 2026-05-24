<?php
$page_title = 'Gestion des Présences';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Enseignant', 'Doyen']);

$role = $_SESSION['role_nom'];
$enseignant_id = null;

if ($role == 'Enseignant') {
    $stmt = $pdo->prepare("SELECT id FROM enseignant WHERE email = ?");
    $stmt->execute([$_SESSION['email']]);
    $ens = $stmt->fetch();
    if ($ens) $enseignant_id = $ens['id'];
}

// Liste des cours pour sélection
$sql = "SELECT c.id, c.intitule, c.code, p.nom as promo, d.nom as dept
        FROM cours c
        JOIN departement d ON c.departement_id = d.id
        JOIN programme_cours pc ON c.id = pc.cours_id
        JOIN promotion p ON pc.promotion_id = p.id
        JOIN annee_academique aa ON pc.annee_academique_id = aa.id
        WHERE aa.est_active = 1";
if ($enseignant_id) $sql .= " AND c.enseignant_id = $enseignant_id";
$sql .= " GROUP BY c.id ORDER BY c.intitule";
$cours_list = $pdo->query($sql)->fetchAll();

$cours_id = $_GET['cours_id'] ?? null;
$date_presence = $_GET['date'] ?? date('Y-m-d');
$etudiants_presence = [];
$current_cours = null;

if ($cours_id) {
    $stmt = $pdo->prepare("SELECT * FROM cours WHERE id = ?");
    $stmt->execute([$cours_id]);
    $current_cours = $stmt->fetch();

    // Étudiants inscrits
    $stmt = $pdo->prepare("SELECT e.id, e.matricule, e.nom, e.postnom, e.prenom,
                          (SELECT p.statut FROM presence p WHERE p.etudiant_id = e.id AND p.cours_id = ? AND p.date_presence = ?) as statut_presence,
                          (SELECT p.justification FROM presence p WHERE p.etudiant_id = e.id AND p.cours_id = ? AND p.date_presence = ?) as justification
                          FROM etudiant e
                          JOIN inscription i ON e.id = i.etudiant_id
                          JOIN programme_cours pc ON i.promotion_id = pc.promotion_id AND i.annee_academique_id = pc.annee_academique_id
                          WHERE pc.cours_id = ? AND i.est_complete = 1 AND e.statut = 'Actif'
                          ORDER BY e.nom, e.postnom");
    $stmt->execute([$cours_id, $date_presence, $cours_id, $date_presence, $cours_id]);
    $etudiants_presence = $stmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $cours_id) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token invalide.');
        redirect("modules/presences/?cours_id=$cours_id&date=$date_presence");
    }

    $pdo->beginTransaction();
    try {
        foreach ($_POST['presences'] as $etudiant_id => $statut) {
            $justif = clean($_POST['justifications'][$etudiant_id] ?? '');

            // Supprimer ancienne présence si existe
            $stmt = $pdo->prepare("DELETE FROM presence WHERE etudiant_id = ? AND cours_id = ? AND date_presence = ?");
            $stmt->execute([$etudiant_id, $cours_id, $date_presence]);

            $stmt = $pdo->prepare("INSERT INTO presence (etudiant_id, cours_id, date_presence, statut, justification, enregistre_par) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$etudiant_id, $cours_id, $date_presence, $statut, $justif, $_SESSION['user_id']]);
        }

        $pdo->commit();
        logAudit($pdo, 'SAISIE_PRESENCE', 'presence', $cours_id, 'Présences enregistrées pour ' . $date_presence);
        setFlash('success', 'Présences enregistrées avec succès.');
        redirect("modules/presences/?cours_id=$cours_id&date=$date_presence");
    } catch (Exception $e) {
        $pdo->rollBack();
        setFlash('danger', 'Erreur: ' . $e->getMessage());
    }
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-clipboard-check me-2 text-primary"></i>Gestion des Présences</h2>
    </div>

    <?php $flash = getFlash(); if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show"><?php echo $flash['message']; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2">
                <div class="col-md-5">
                    <select name="cours_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Sélectionner un cours...</option>
                        <?php foreach ($cours_list as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo $cours_id == $c['id'] ? 'selected' : ''; ?>>
                            <?php echo $c['code'] . ' - ' . $c['intitule'] . ' (' . $c['promo'] . ')'; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="date" name="date" class="form-control" value="<?php echo $date_presence; ?>" onchange="this.form.submit()">
                </div>
            </form>
        </div>
    </div>

    <?php if ($cours_id && $current_cours): ?>
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h5 class="mb-0"><?php echo $current_cours['intitule']; ?> - <?php echo formatDate($date_presence); ?></h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                <input type="hidden" name="cours_id" value="<?php echo $cours_id; ?>">
                <input type="hidden" name="date_presence" value="<?php echo $date_presence; ?>">

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Matricule</th>
                                <th>Nom complet</th>
                                <th>Présent</th>
                                <th>Absent</th>
                                <th>Justifié</th>
                                <th>Justification</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($etudiants_presence as $et): ?>
                            <tr>
                                <td><?php echo $et['matricule']; ?></td>
                                <td><?php echo $et['prenom'] . ' ' . $et['nom'] . ' ' . $et['postnom']; ?></td>
                                <td>
                                    <input type="radio" name="presences[<?php echo $et['id']; ?>]" value="Présent" 
                                           <?php echo ($et['statut_presence'] ?? 'Présent') == 'Présent' ? 'checked' : ''; ?> 
                                           class="form-check-input">
                                </td>
                                <td>
                                    <input type="radio" name="presences[<?php echo $et['id']; ?>]" value="Absent" 
                                           <?php echo ($et['statut_presence'] ?? '') == 'Absent' ? 'checked' : ''; ?> 
                                           class="form-check-input">
                                </td>
                                <td>
                                    <input type="radio" name="presences[<?php echo $et['id']; ?>]" value="Justifié" 
                                           <?php echo ($et['statut_presence'] ?? '') == 'Justifié' ? 'checked' : ''; ?> 
                                           class="form-check-input">
                                </td>
                                <td>
                                    <input type="text" name="justifications[<?php echo $et['id']; ?>]" 
                                           class="form-control form-control-sm" 
                                           value="<?php echo $et['justification'] ?? ''; ?>" 
                                           placeholder="Certificat médical, autorisation...">
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-save me-1"></i>Enregistrer les présences</button>
                </div>
            </form>
        </div>
    </div>
    <?php else: ?>
    <div class="alert alert-info">Sélectionnez un cours et une date pour gérer les présences.</div>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>
