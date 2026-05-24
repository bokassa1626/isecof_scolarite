<?php
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Secrétaire Académique', 'Doyen', 'Chef de Département']);

$search = trim($_GET['search'] ?? '');
$promotion_id = intval($_GET['promotion_id'] ?? 0);

$params = [];
$sql = "SELECT e.matricule, e.nom, e.postnom, e.prenom, e.sexe, e.date_naissance,
               e.telephone, e.email, e.statut, p.code AS promotion_code,
               p.nom AS promotion_nom, d.nom AS departement_nom, aa.libelle AS annee_academique
        FROM etudiant e
        LEFT JOIN inscription i ON e.id = i.etudiant_id AND i.est_complete = 1
        LEFT JOIN promotion p ON i.promotion_id = p.id
        LEFT JOIN departement d ON p.departement_id = d.id
        LEFT JOIN annee_academique aa ON i.annee_academique_id = aa.id
        WHERE 1=1";

if ($search !== '') {
    $sql .= " AND (e.nom LIKE ? OR e.postnom LIKE ? OR e.prenom LIKE ? OR e.matricule LIKE ? OR e.email LIKE ?)";
    $params = array_fill(0, 5, "%$search%");
}

if ($promotion_id > 0) {
    $sql .= " AND i.promotion_id = ?";
    $params[] = $promotion_id;
}

$sql .= " ORDER BY e.nom, e.postnom, e.prenom";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$filename = 'etudiants_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
fputcsv($out, [
    'Matricule',
    'Nom',
    'Post-nom',
    'Prenom',
    'Sexe',
    'Date de naissance',
    'Telephone',
    'Email',
    'Promotion',
    'Departement',
    'Annee academique',
    'Statut',
], ';');

while ($row = $stmt->fetch()) {
    fputcsv($out, [
        $row['matricule'],
        $row['nom'],
        $row['postnom'],
        $row['prenom'],
        $row['sexe'],
        $row['date_naissance'],
        $row['telephone'],
        $row['email'],
        trim(($row['promotion_code'] ?? '') . ' ' . ($row['promotion_nom'] ?? '')),
        $row['departement_nom'],
        $row['annee_academique'],
        $row['statut'],
    ], ';');
}

fclose($out);
exit;
