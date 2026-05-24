<?php
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur']);

$id = $_GET['id'] ?? null;
$csrf = $_GET['csrf'] ?? '';

if (!$id || !verifyCsrfToken($csrf)) {
    setFlash('danger', 'Requête invalide.');
    redirect('modules/utilisateurs/');
}

if ($id == $_SESSION['user_id']) {
    setFlash('danger', 'Vous ne pouvez pas supprimer votre propre compte.');
    redirect('modules/utilisateurs/');
}

try {
    $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = ?");
    $stmt->execute([$id]);
    logAudit($pdo, 'SUPPRESSION', 'utilisateurs', $id, 'Suppression utilisateur');
    setFlash('success', 'Utilisateur supprimé avec succès.');
} catch (PDOException $e) {
    setFlash('danger', 'Impossible de supprimer cet utilisateur (contraintes de données).');
}

redirect('modules/utilisateurs/');
