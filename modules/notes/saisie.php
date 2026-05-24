<?php
$page_title = 'Saisie des Notes';
require_once '../../includes/auth_check.php';
requirePermission(['Enseignant', 'Administrateur', 'Doyen']);

$role = $_SESSION['role_nom'];
$enseignant_id = null;

// Si enseignant, limiter à ses cours
if ($role == 'Enseignant') {
    $stmt = $pdo->prepare("SELECT id FROM enseignant WHERE email = ?");
    $stmt->execute([$_SESSION['email']]);
    $ens = $stmt->fetch();
    if ($ens) $enseignant_id = $ens['id'];
}

// Liste des évaluations accessibles
$sql = "SELECT ev.*, c.intitule as cours, c.code, p.nom as promo, aa.libelle as annee, d.nom as dept
        FROM evaluation ev
        JOIN cours c ON ev.cours_id = c.id
        JOIN programme_cours pc ON ev.programme_id = pc.id
        JOIN promotion p ON pc.promotion_id = p.id
        JOIN annee_academique aa ON pc.annee_academique_id = aa.id
        JOIN departement d ON c.departement_id = d.id
        WHERE aa.est_active = 1";

if ($enseignant_id) {
    $sql .= " AND c.enseignant_id = $enseignant_id";
}
$sql .= " ORDER BY ev.date_evaluation DESC";

$evaluations = $pdo->query($sql)->fetchAll();

// Si une évaluation est sélectionnée
$eval_id = $_GET['eval_id'] ?? null;
$etudiants_notes = [];
$current_eval = null;

if ($eval_id) {
    $stmt = $pdo->prepare("SELECT ev.*, c.intitule, c.code, pc.ponderation_devoir, pc.ponderation_examen, p.nom as promo
                          FROM evaluation ev
                          JOIN cours c ON ev.cours_id = c.id
                          JOIN programme_cours pc ON ev.programme_id = pc.id
                          JOIN promotion p ON pc.promotion_id = p.id
                          WHERE ev.id = ?");
    $stmt->execute([$eval_id]);
    $current_eval = $stmt->fetch();

    // Étudiants inscrits dans la promotion de cette évaluation
    $stmt = $pdo->prepare("SELECT e.id, e.matricule, e.nom, e.postnom, e.prenom,
                          (SELECT n.valeur FROM note n WHERE n.etudiant_id = e.id AND n.evaluation_id = ?) as note_actuelle,
                          (SELECT n.id FROM note n WHERE n.etudiant_id = e.id AND n.evaluation_id = ?) as note_id
                          FROM etudiant e
                          JOIN inscription i ON e.id = i.etudiant_id
                          JOIN programme_cours pc ON i.promotion_id = pc.promotion_id AND i.annee_academique_id = pc.annee_academique_id
                          WHERE pc.id = ? AND i.est_complete = 1 AND e.statut = 'Actif'
                          ORDER BY e.nom, e.postnom");
    $stmt->execute([$eval_id, $eval_id, $current_eval['programme_id']]);
    $etudiants_notes = $stmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $eval_id) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token invalide.');
        redirect("modules/notes/saisie.php?eval_id=$eval_id");
    }

    $pdo->beginTransaction();
    try {
        foreach ($_POST['notes'] as $etudiant_id => $valeur) {
            $valeur = floatval($valeur);
            $max = $current_eval['max_points'];
            if ($valeur > $max) $valeur = $max;
            if ($valeur < 0) $valeur = 0;

            $mention = getMention(($valeur / $max) * 20);
            $note_id = $_POST['note_ids'][$etudiant_id] ?? null;

            if ($note_id) {
                // Modification - historique
                $stmt = $pdo->prepare("UPDATE note SET valeur = ?, mention = ?, justification_modif = ?, saisi_par = ? WHERE id = ?");
                $stmt->execute([$valeur, $mention, clean($_POST['justification'] ?? 'Correction'), $_SESSION['user_id'], $note_id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO note (etudiant_id, evaluation_id, valeur, mention, saisi_par) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$etudiant_id, $eval_id, $valeur, $mention, $_SESSION['user_id']]);
            }
        }

        $pdo->commit();
        logAudit($pdo, 'SAISIE_NOTES', 'evaluation', $eval_id, 'Notes saisies/modifiées');
        setFlash('success', 'Notes enregistrées avec succès.');
        redirect("modules/notes/saisie.php?eval_id=$eval_id");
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
        <h2><i class="bi bi-journal-check me-2 text-primary"></i>Saisie des Notes</h2>
    </div>

    <?php $flash = getFlash(); if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show"><?php echo $flash['message']; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if (!$eval_id): ?>
    <div class="card shadow-sm">
        <div class="card-header bg-white"><h5 class="mb-0">Sélectionner une évaluation</h5></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr><th>Cours</th><th>Code</th><th>Type</th><th>Session</th><th>Date</th><th>Max</th><th>Promotion</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($evaluations as $ev): ?>
                        <tr>
                            <td><?php echo $ev['cours']; ?></td>
                            <td><?php echo $ev['code']; ?></td>
                            <td><span class="badge bg-<?php echo $ev['type'] == 'Examen' ? 'danger' : 'warning'; ?>"><?php echo $ev['type']; ?></span></td>
                            <td><?php echo $ev['session']; ?></td>
                            <td><?php echo $ev['date_evaluation'] ? formatDate($ev['date_evaluation']) : '-'; ?></td>
                            <td><?php echo $ev['max_points']; ?></td>
                            <td><?php echo $ev['promo']; ?></td>
                            <td><a href="?eval_id=<?php echo $ev['id']; ?>" class="btn btn-sm btn-primary">Saisir</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php else: ?>

    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between">
            <div>
                <h5 class="mb-0"><?php echo $current_eval['intitule']; ?> <span class="badge bg-secondary"><?php echo $current_eval['code']; ?></span></h5>
                <small class="text-muted"><?php echo $current_eval['promo']; ?> | Max: <?php echo $current_eval['max_points']; ?> pts | Type: <?php echo $current_eval['type']; ?></small>
            </div>
            <a href="saisie.php" class="btn btn-outline-secondary btn-sm">Changer d'évaluation</a>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">

                <div class="mb-3">
                    <label class="form-label">Justification (si modification de notes existantes)</label>
                    <input type="text" name="justification" class="form-control" placeholder="Raison de la modification...">
                </div>

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Matricule</th>
                                <th>Nom complet</th>
                                <th>Note / <?php echo $current_eval['max_points']; ?></th>
                                <th>Mention</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($etudiants_notes as $et): ?>
                            <tr>
                                <td><?php echo $et['matricule']; ?></td>
                                <td><?php echo $et['prenom'] . ' ' . $et['nom'] . ' ' . $et['postnom']; ?></td>
                                <td>
                                    <input type="hidden" name="note_ids[<?php echo $et['id']; ?>]" value="<?php echo $et['note_id'] ?? ''; ?>">
                                    <input type="number" name="notes[<?php echo $et['id']; ?>]" 
                                           class="form-control note-input" 
                                           value="<?php echo $et['note_actuelle'] ?? ''; ?>" 
                                           step="0.01" min="0" max="<?php echo $current_eval['max_points']; ?>" 
                                           data-max="<?php echo $current_eval['max_points']; ?>"
                                           style="width:100px;" required>
                                </td>
                                <td>
                                    <?php if ($et['note_actuelle']): ?>
                                    <span class="badge bg-<?php echo $et['note_actuelle'] >= 10 ? 'success' : 'danger'; ?>">
                                        <?php echo getMention(($et['note_actuelle'] / $current_eval['max_points']) * 20); ?>
                                    </span>
                                    <?php else: ?>
                                    <span class="badge bg-secondary">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-save me-1"></i>Enregistrer les notes</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>
