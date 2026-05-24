<?php
/**
 * API – Calcul automatique des frais d'un étudiant
 * GET ?etudiant_id=X
 * Retourne le détail des frais requis, payés, et les soldes restants.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Non authentifié']);
    exit;
}

$etudiant_id = intval($_GET['etudiant_id'] ?? 0);
if (!$etudiant_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Identifiant étudiant manquant']);
    exit;
}

// Récupérer l'inscription active pour l'année en cours
$stmt = $pdo->prepare("
    SELECT i.id as inscription_id, i.frais_inscription as frais_inscription_fixe,
           p.frais_inscription as promo_frais_inscription, p.frais_minerval as promo_frais_minerval,
           p.code as promo_code, p.nom as promo_nom, d.nom as dept_nom, aa.libelle as annee,
           e.matricule, e.nom, e.postnom, e.prenom
    FROM inscription i
    JOIN etudiant e ON i.etudiant_id = e.id
    JOIN promotion p ON i.promotion_id = p.id
    JOIN departement d ON p.departement_id = d.id
    JOIN annee_academique aa ON i.annee_academique_id = aa.id
    WHERE i.etudiant_id = ? AND aa.est_active = 1
    ORDER BY i.id DESC
    LIMIT 1
");
$stmt->execute([$etudiant_id]);
$inscription = $stmt->fetch();

if (!$inscription) {
    echo json_encode([
        'success' => false,
        'error' => "Aucune inscription active trouvée pour cet étudiant."
    ]);
    exit;
}

// Calculer les totaux payés par type de frais (seuls les validés comptent)
$stmt_payes = $pdo->prepare("
    SELECT type_frais, COALESCE(SUM(montant), 0) as total_paye
    FROM paiement
    WHERE etudiant_id = ? AND statut = 'Validé'
    GROUP BY type_frais
");
$stmt_payes->execute([$etudiant_id]);
$payes_raw = $stmt_payes->fetchAll();

$payes = [];
foreach ($payes_raw as $row) {
    $payes[$row['type_frais']] = floatval($row['total_paye']);
}

$frais_inscription_requis = floatval($inscription['promo_frais_inscription']);
$frais_minerval_requis = floatval($inscription['promo_frais_minerval']);

$paye_inscription = $payes['Inscription'] ?? 0;
$paye_minerval = $payes['Minerval'] ?? 0;
$paye_examen = $payes['Examen'] ?? 0;
$paye_autre = $payes['Autre'] ?? 0;

$solde_inscription = max(0, $frais_inscription_requis - $paye_inscription);
$solde_minerval = max(0, $frais_minerval_requis - $paye_minerval);
$total_requis = $frais_inscription_requis + $frais_minerval_requis;
$total_paye = $paye_inscription + $paye_minerval + $paye_examen + $paye_autre;

echo json_encode([
    'success' => true,
    'etudiant' => [
        'matricule' => $inscription['matricule'],
        'nom_complet' => trim($inscription['prenom'] . ' ' . $inscription['nom'] . ' ' . $inscription['postnom']),
    ],
    'inscription_id' => $inscription['inscription_id'],
    'promotion' => $inscription['promo_code'] . ' - ' . $inscription['promo_nom'],
    'departement' => $inscription['dept_nom'],
    'annee' => $inscription['annee'],
    'frais' => [
        'inscription' => [
            'requis' => $frais_inscription_requis,
            'paye' => $paye_inscription,
            'solde' => $solde_inscription,
        ],
        'minerval' => [
            'requis' => $frais_minerval_requis,
            'paye' => $paye_minerval,
            'solde' => $solde_minerval,
        ],
        'examen' => ['paye' => $paye_examen],
        'autre'  => ['paye' => $paye_autre],
    ],
    'total_requis' => $total_requis,
    'total_paye' => $total_paye,
    'solde_global' => max(0, $total_requis - $total_paye),
    'pourcentage_paye' => $total_requis > 0 ? round(($total_paye / $total_requis) * 100) : 0,
]);
