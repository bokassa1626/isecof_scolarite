<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if (isset($_SESSION['user_id'])) {
    logAudit($pdo, 'DECONNEXION', 'utilisateurs', $_SESSION['user_id'], 'Déconnexion utilisateur');
}

$_SESSION = [];
session_destroy();
session_start();
setFlash('info', 'Vous avez été déconnecté.');
redirect('index.php');
