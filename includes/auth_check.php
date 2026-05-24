<?php
/**
 * Vérification authentification et rôles
 */
require_once __DIR__ . '/functions.php';

if (!isset($_SESSION['user_id'])) {
    setFlash('warning', 'Veuillez vous connecter pour accéder à cette page.');
    redirect('index.php');
}

if (!empty($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > 7200) {
    $_SESSION = [];
    session_destroy();
    session_start();
    setFlash('warning', 'Session expirée. Veuillez vous reconnecter.');
    redirect('index.php');
}
$_SESSION['last_activity'] = time();

// Vérifier si compte actif
$stmt = $pdo->prepare("SELECT u.*, r.nom as role_nom, r.niveau_permission FROM utilisateurs u JOIN roles r ON u.role_id = r.id WHERE u.id = ? AND u.est_actif = 1");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    setFlash('danger', 'Votre compte a été désactivé.');
    redirect('index.php');
}

// Variables globales utilisateur
$current_user = $user;
$current_role = $user['role_nom'];
$_SESSION['role_nom'] = $current_role;
$_SESSION['niveau_permission'] = $user['niveau_permission'];
