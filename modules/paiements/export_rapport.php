<?php
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Comptable', 'Doyen']);

$annee = intval($_GET['annee'] ?? date('Y'));
if ($annee < 2000 || $annee > 2100) {
    $annee = intval(date('Y'));
}

$stmt = $pdo->prepare("SELECT p.date_paiement, p.reference, p.type_frais, p.mode_paiement, p.statut,
                              p.montant, e.matricule, e.nom, e.postnom, e.prenom
                       FROM paiement p
                       JOIN etudiant e ON e.id = p.etudiant_id
                       WHERE YEAR(p.date_paiement) = ?
                       ORDER BY p.date_paiement DESC, p.id DESC");
$stmt->execute([$annee]);

$filename = 'rapport_paiements_' . $annee . '_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
fputcsv($out, [
    'Date',
    'Reference',
    'Matricule',
    'Etudiant',
    'Type frais',
    'Mode paiement',
    'Statut',
    'Montant USD',
], ';');

while ($row = $stmt->fetch()) {
    fputcsv($out, [
        $row['date_paiement'],
        $row['reference'],
        $row['matricule'],
        trim(($row['prenom'] ?? '') . ' ' . $row['nom'] . ' ' . ($row['postnom'] ?? '')),
        $row['type_frais'],
        $row['mode_paiement'],
        $row['statut'],
        number_format((float) $row['montant'], 2, '.', ''),
    ], ';');
}

fclose($out);
exit;
