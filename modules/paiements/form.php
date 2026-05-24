<?php
$page_title = 'Nouveau Paiement';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Comptable', 'Secrétaire Académique']);

$etudiants = $pdo->query("SELECT id, matricule, nom, postnom, prenom FROM etudiant WHERE statut = 'Actif' ORDER BY nom")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token invalide.');
        redirect('modules/paiements/');
    }

    $inscription_id = intval($_POST['inscription_id'] ?? 0) ?: null;

    $data = [
        'etudiant_id' => intval($_POST['etudiant_id']),
        'inscription_id' => $inscription_id,
        'type_frais' => $_POST['type_frais'],
        'montant' => floatval($_POST['montant']),
        'date_paiement' => $_POST['date_paiement'],
        'reference' => clean($_POST['reference']),
        'mode_paiement' => $_POST['mode_paiement'],
        'statut' => hasAnyPermission(['Comptable', 'Administrateur']) ? 'Validé' : 'En attente',
        'valide_par' => hasAnyPermission(['Comptable', 'Administrateur']) ? $_SESSION['user_id'] : null
    ];

    $fields = implode(', ', array_keys($data));
    $placeholders = implode(', ', array_fill(0, count($data), '?'));
    $stmt = $pdo->prepare("INSERT INTO paiement ($fields) VALUES ($placeholders)");
    $stmt->execute(array_values($data));

    $new_id = $pdo->lastInsertId();
    logAudit($pdo, 'CREATION', 'paiement', $new_id, 'Paiement ' . $data['type_frais'] . ' de ' . $data['montant']);
    setFlash('success', 'Paiement enregistré avec succès.');
    redirect('modules/paiements/');
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="bi bi-cash-coin me-2 text-primary"></i>Nouveau Paiement</h2>
            <p class="text-muted mb-0">Enregistrer un paiement pour un étudiant inscrit.</p>
        </div>
        <a href="./" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Retour</a>
    </div>

    <?php $flash = getFlash(); if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show"><?php echo $flash['message']; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <form method="POST" action="" id="paymentForm">
        <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
        <input type="hidden" name="inscription_id" id="inscription_id" value="">

        <div class="row g-4">
            <!-- Colonne gauche : Formulaire -->
            <div class="col-lg-7">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-pencil-square me-2"></i>Détails du paiement</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Étudiant <span class="text-danger">*</span></label>
                                <select name="etudiant_id" id="etudiant_select" class="form-select" required>
                                    <option value="">-- Sélectionner un étudiant --</option>
                                    <?php foreach ($etudiants as $et): ?>
                                    <option value="<?php echo $et['id']; ?>"><?php echo e($et['matricule'] . ' — ' . $et['prenom'] . ' ' . $et['nom'] . ' ' . $et['postnom']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Type de frais <span class="text-danger">*</span></label>
                                <select name="type_frais" id="type_frais_select" class="form-select" required>
                                    <option value="Inscription">Frais d'inscription</option>
                                    <option value="Minerval">Minerval</option>
                                    <option value="Examen">Frais d'examen</option>
                                    <option value="Autre">Autre</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Montant (USD) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-currency-dollar"></i></span>
                                    <input type="number" name="montant" id="montant_input" class="form-control" step="0.01" min="0.01" required placeholder="0.00">
                                </div>
                                <small class="text-muted" id="montant_hint"></small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Date de paiement <span class="text-danger">*</span></label>
                                <input type="date" name="date_paiement" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Mode de paiement</label>
                                <select name="mode_paiement" class="form-select">
                                    <option value="Cash">💵 Cash</option>
                                    <option value="Mobile Money">📱 Mobile Money</option>
                                    <option value="Virement">🏦 Virement bancaire</option>
                                    <option value="Banque">🏧 Banque</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Référence / Numéro de transaction</label>
                                <input type="text" name="reference" class="form-control" placeholder="Ex: TX-2026-0001">
                            </div>
                        </div>

                        <div class="mt-4 d-flex gap-2 align-items-center">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-check-lg me-1"></i>Enregistrer le paiement
                            </button>
                            <?php if (hasAnyPermission(['Comptable', 'Administrateur'])): ?>
                            <span class="badge bg-success py-2 px-3"><i class="bi bi-shield-check me-1"></i>Validation automatique</span>
                            <?php else: ?>
                            <span class="badge bg-warning text-dark py-2 px-3"><i class="bi bi-hourglass-split me-1"></i>En attente de validation comptable</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Colonne droite : Fiche financière dynamique -->
            <div class="col-lg-5">
                <div class="card shadow-sm h-100" id="ficheFinanciere">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-wallet2 me-2"></i>Fiche financière</h5>
                    </div>
                    <div class="card-body" id="ficheContent">
                        <div class="text-center text-muted py-5" id="ficheEmptyState">
                            <i class="bi bi-person-badge d-block fs-1 mb-2 opacity-50"></i>
                            <p>Sélectionnez un étudiant pour afficher sa fiche financière.</p>
                        </div>
                        <div class="d-none" id="ficheLoaded">
                            <div class="mb-3 pb-3 border-bottom">
                                <small class="text-muted text-uppercase fw-bold">Étudiant</small>
                                <h6 class="mb-0 mt-1" id="f_nom"></h6>
                                <small class="text-muted" id="f_matricule"></small>
                            </div>
                            <div class="mb-3 pb-3 border-bottom">
                                <div class="row g-2 text-center">
                                    <div class="col-6">
                                        <small class="text-muted d-block">Promotion</small>
                                        <strong class="small" id="f_promo"></strong>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted d-block">Année</small>
                                        <strong class="small" id="f_annee"></strong>
                                    </div>
                                </div>
                            </div>

                            <!-- Détails des frais -->
                            <table class="table table-sm table-borderless mb-3">
                                <thead>
                                    <tr class="text-muted small">
                                        <th>Type</th>
                                        <th class="text-end">Requis</th>
                                        <th class="text-end">Payé</th>
                                        <th class="text-end">Solde</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>Inscription</td>
                                        <td class="text-end" id="f_insc_req"></td>
                                        <td class="text-end text-success" id="f_insc_pay"></td>
                                        <td class="text-end fw-bold" id="f_insc_sol"></td>
                                    </tr>
                                    <tr>
                                        <td>Minerval</td>
                                        <td class="text-end" id="f_min_req"></td>
                                        <td class="text-end text-success" id="f_min_pay"></td>
                                        <td class="text-end fw-bold" id="f_min_sol"></td>
                                    </tr>
                                    <tr class="text-muted">
                                        <td>Examen</td>
                                        <td class="text-end">—</td>
                                        <td class="text-end text-success" id="f_exam_pay"></td>
                                        <td class="text-end">—</td>
                                    </tr>
                                    <tr class="text-muted">
                                        <td>Autre</td>
                                        <td class="text-end">—</td>
                                        <td class="text-end text-success" id="f_autre_pay"></td>
                                        <td class="text-end">—</td>
                                    </tr>
                                </tbody>
                            </table>

                            <!-- Barre de progression -->
                            <div class="mb-2 d-flex justify-content-between small">
                                <span class="text-muted">Progression des paiements</span>
                                <strong id="f_pct"></strong>
                            </div>
                            <div class="progress mb-3" style="height: 10px; border-radius: 6px;">
                                <div class="progress-bar bg-success" id="f_bar" role="progressbar" style="width: 0%;"></div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center p-3 rounded-3" style="background: var(--page);">
                                <div>
                                    <small class="text-muted d-block">Solde global</small>
                                    <strong class="fs-5" id="f_solde_global"></strong>
                                </div>
                                <div class="text-end">
                                    <small class="text-muted d-block">Total payé</small>
                                    <strong class="text-success" id="f_total_paye"></strong>
                                </div>
                            </div>
                        </div>
                        <div class="d-none text-center py-4" id="ficheError">
                            <i class="bi bi-exclamation-triangle text-warning d-block fs-2 mb-2"></i>
                            <p class="text-muted" id="ficheErrorMsg">Aucune inscription active trouvée.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const etudiantSelect = document.getElementById('etudiant_select');
    const typeFraisSelect = document.getElementById('type_frais_select');
    const montantInput = document.getElementById('montant_input');
    const montantHint = document.getElementById('montant_hint');
    const inscriptionIdInput = document.getElementById('inscription_id');
    let currentFees = null;

    etudiantSelect.addEventListener('change', function() {
        const id = this.value;
        if (!id) {
            showEmpty();
            return;
        }
        loadFees(id);
    });

    typeFraisSelect.addEventListener('change', function() {
        autoFillMontant();
    });

    function loadFees(etudiantId) {
        document.getElementById('ficheEmptyState').classList.add('d-none');
        document.getElementById('ficheLoaded').classList.add('d-none');
        document.getElementById('ficheError').classList.add('d-none');

        fetch(BASE_URL + 'api/student_fees.php?etudiant_id=' + etudiantId)
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                document.getElementById('ficheError').classList.remove('d-none');
                document.getElementById('ficheErrorMsg').textContent = data.error || 'Erreur inconnue.';
                currentFees = null;
                inscriptionIdInput.value = '';
                return;
            }
            currentFees = data;
            inscriptionIdInput.value = data.inscription_id;

            document.getElementById('f_nom').textContent = data.etudiant.nom_complet;
            document.getElementById('f_matricule').textContent = data.etudiant.matricule;
            document.getElementById('f_promo').textContent = data.promotion;
            document.getElementById('f_annee').textContent = data.annee;

            const fmt = v => parseFloat(v).toLocaleString('fr-FR', {minimumFractionDigits: 2}) + ' $';

            document.getElementById('f_insc_req').textContent = fmt(data.frais.inscription.requis);
            document.getElementById('f_insc_pay').textContent = fmt(data.frais.inscription.paye);
            document.getElementById('f_insc_sol').textContent = fmt(data.frais.inscription.solde);
            document.getElementById('f_insc_sol').className = 'text-end fw-bold ' + (data.frais.inscription.solde > 0 ? 'text-danger' : 'text-success');

            document.getElementById('f_min_req').textContent = fmt(data.frais.minerval.requis);
            document.getElementById('f_min_pay').textContent = fmt(data.frais.minerval.paye);
            document.getElementById('f_min_sol').textContent = fmt(data.frais.minerval.solde);
            document.getElementById('f_min_sol').className = 'text-end fw-bold ' + (data.frais.minerval.solde > 0 ? 'text-danger' : 'text-success');

            document.getElementById('f_exam_pay').textContent = fmt(data.frais.examen.paye);
            document.getElementById('f_autre_pay').textContent = fmt(data.frais.autre.paye);

            document.getElementById('f_pct').textContent = data.pourcentage_paye + '%';
            document.getElementById('f_bar').style.width = data.pourcentage_paye + '%';
            document.getElementById('f_bar').className = 'progress-bar ' + (data.pourcentage_paye >= 100 ? 'bg-success' : data.pourcentage_paye >= 50 ? 'bg-primary' : 'bg-warning');

            document.getElementById('f_solde_global').textContent = fmt(data.solde_global);
            document.getElementById('f_total_paye').textContent = fmt(data.total_paye);

            document.getElementById('ficheLoaded').classList.remove('d-none');
            autoFillMontant();
        })
        .catch(() => {
            document.getElementById('ficheError').classList.remove('d-none');
            document.getElementById('ficheErrorMsg').textContent = 'Erreur réseau.';
        });
    }

    function autoFillMontant() {
        if (!currentFees) return;
        const type = typeFraisSelect.value;
        let solde = 0;
        if (type === 'Inscription') {
            solde = currentFees.frais.inscription.solde;
        } else if (type === 'Minerval') {
            solde = currentFees.frais.minerval.solde;
        }

        if (solde > 0) {
            montantInput.value = solde.toFixed(2);
            montantHint.textContent = 'Solde restant pour ' + type.toLowerCase() + ' : ' + solde.toLocaleString('fr-FR', {minimumFractionDigits: 2}) + ' USD';
            montantHint.className = 'text-primary small';
        } else if (type === 'Inscription' || type === 'Minerval') {
            montantInput.value = '';
            montantHint.textContent = '✅ ' + type + ' entièrement payé(e).';
            montantHint.className = 'text-success small';
        } else {
            montantInput.value = '';
            montantHint.textContent = '';
        }
    }

    function showEmpty() {
        document.getElementById('ficheEmptyState').classList.remove('d-none');
        document.getElementById('ficheLoaded').classList.add('d-none');
        document.getElementById('ficheError').classList.add('d-none');
        currentFees = null;
        inscriptionIdInput.value = '';
        montantInput.value = '';
        montantHint.textContent = '';
    }
});
</script>

<?php require_once '../../includes/footer.php'; ?>
