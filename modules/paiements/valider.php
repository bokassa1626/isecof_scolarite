<?php
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Comptable']);
requirePost();

$id = intval($_POST['id'] ?? 0);
if (!$id || !verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    setFlash('danger', 'Demande invalide.');
    redirect('modules/paiements/');
}

$stmt = $pdo->prepare("UPDATE paiement SET statut = 'Validé', valide_par = ? WHERE id = ? AND statut = 'En attente'");
$stmt->execute([$_SESSION['user_id'], $id]);

if ($stmt->rowCount() > 0) {
    logAudit($pdo, 'VALIDATION_PAIEMENT', 'paiement', $id, 'Paiement validé');
    setFlash('success', 'Paiement validé avec succès.');
} else {
    setFlash('warning', 'Ce paiement ne peut plus être validé.');
}
redirect('modules/paiements/');
