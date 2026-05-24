<?php
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur', 'Secrétaire Académique']);
requirePost();

$id = intval($_POST['id'] ?? 0);
$statut = $_POST['statut'] ?? '';
$statuts_autorises = ['Actif', 'Suspendu', 'Diplômé', 'Abandon', 'Transféré'];

if (!$id || !verifyCsrfToken($_POST['csrf_token'] ?? '') || !in_array($statut, $statuts_autorises, true)) {
    setFlash('danger', 'Changement de statut invalide.');
    redirect('modules/etudiants/');
}

$stmt = $pdo->prepare("UPDATE etudiant SET statut = ? WHERE id = ?");
$stmt->execute([$statut, $id]);

logAudit($pdo, 'CHANGEMENT_STATUT_ETUDIANT', 'etudiant', $id, 'Nouveau statut: ' . $statut);
setFlash('success', 'Statut étudiant mis à jour.');
redirect('modules/etudiants/');
