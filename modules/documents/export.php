<?php
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Secrétaire Académique']);

$search = trim($_GET['search'] ?? '');
$type_filter = $_GET['type'] ?? '';
$signed_filter = $_GET['signed'] ?? '';
$document_types = [
    'Attestation inscription',
    'Carte étudiant',
    'Relevé provisoire',
    'Relevé définitif',
    'Bulletin',
    'Attestation réussite',
    'Diplôme',
];

$params = [];
$sql = "SELECT d.numero_document, d.type, d.chemin_fichier, d.est_signe, d.date_generation,
               e.matricule, e.nom, e.postnom, e.prenom
        FROM document d
        JOIN etudiant e ON d.etudiant_id = e.id
        WHERE 1=1";

if ($search !== '') {
    $sql .= " AND (e.matricule LIKE ? OR e.nom LIKE ? OR e.postnom LIKE ? OR e.prenom LIKE ? OR d.numero_document LIKE ?)";
    $params = array_fill(0, 5, "%$search%");
}

if ($type_filter !== '' && in_array($type_filter, $document_types, true)) {
    $sql .= " AND d.type = ?";
    $params[] = $type_filter;
}

if ($signed_filter === '1' || $signed_filter === '0') {
    $sql .= " AND d.est_signe = ?";
    $params[] = intval($signed_filter);
}

$sql .= " ORDER BY d.date_generation DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$filename = 'registre_documents_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
fputcsv($out, [
    'Numero',
    'Type',
    'Matricule',
    'Etudiant',
    'Signe',
    'Support',
    'Date generation',
], ';');

while ($row = $stmt->fetch()) {
    fputcsv($out, [
        $row['numero_document'] ?: '-',
        $row['type'],
        $row['matricule'],
        trim(($row['prenom'] ?? '') . ' ' . $row['nom'] . ' ' . ($row['postnom'] ?? '')),
        $row['est_signe'] ? 'Oui' : 'Non',
        $row['chemin_fichier'] ? 'Fichier' : 'Genere',
        $row['date_generation'],
    ], ';');
}

fclose($out);
exit;
