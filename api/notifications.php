<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Non authentifié']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($action === 'list') {
        // Obtenir les 5 dernières notifications
        $stmt = $pdo->prepare("SELECT * FROM notification WHERE destinataire_id = ? ORDER BY date_envoi DESC LIMIT 5");
        $stmt->execute([$user_id]);
        $notifications = $stmt->fetchAll();

        // Obtenir le nombre de non lues
        $stmt_unread = $pdo->prepare("SELECT COUNT(*) as total FROM notification WHERE destinataire_id = ? AND est_lue = 0");
        $stmt_unread->execute([$user_id]);
        $unread_count = $stmt_unread->fetch()['total'];

        // Formater les dates pour un affichage plus convivial
        foreach ($notifications as &$n) {
            $n['date_friendly'] = formatDate($n['date_envoi'], 'd/m H:i');
        }

        echo json_encode([
            'success' => true,
            'notifications' => $notifications,
            'unread_count' => $unread_count
        ]);
        exit;
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';

    if ($action === 'mark_all_read') {
        $stmt = $pdo->prepare("UPDATE notification SET est_lue = 1 WHERE destinataire_id = ?");
        $stmt->execute([$user_id]);
        echo json_encode(['success' => true]);
        exit;
    } elseif ($action === 'mark_read') {
        $id = intval($input['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE notification SET est_lue = 1 WHERE id = ? AND destinataire_id = ?");
        $stmt->execute([$id, $user_id]);
        echo json_encode(['success' => true]);
        exit;
    }
}

http_response_code(400);
echo json_encode(['error' => 'Action invalide']);
