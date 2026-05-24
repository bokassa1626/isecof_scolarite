<?php
/**
 * Fonctions utilitaires globales
 */
require_once __DIR__ . '/../config/database.php';

// Génération token CSRF
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Vérification CSRF
function verifyCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function csrfInput() {
    return '<input type="hidden" name="csrf_token" value="' . e(generateCsrfToken()) . '">';
}

function requirePost() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        setFlash('danger', 'Action non autorisée.');
        redirect('index.php');
    }
}

// Redirection
function redirect($url) {
    header("Location: " . BASE_URL . $url);
    exit();
}

// Messages flash
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Sanitization
function clean($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

function e($value) {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Format date
function formatDate($date, $format = 'd/m/Y') {
    return date($format, strtotime($date));
}

// Format montant
function formatMontant($montant) {
    return number_format($montant, 2, ',', ' ') . ' USD';
}

function nomCompletEtudiant($etudiant) {
    return trim(($etudiant['prenom'] ?? '') . ' ' . ($etudiant['nom'] ?? '') . ' ' . ($etudiant['postnom'] ?? ''));
}

function statutBadgeClass($statut) {
    return match ($statut) {
        'Actif', 'Validé', 'Complète' => 'success',
        'En attente', 'En cours', 'Suspendu' => 'warning',
        'Rejeté', 'Abandon' => 'danger',
        'Diplômé' => 'primary',
        'Transféré' => 'info',
        default => 'secondary',
    };
}

function numeroDocument($prefix, $id = null) {
    $safePrefix = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $prefix));
    return $safePrefix . '-' . date('Ymd') . '-' . str_pad((string) ($id ?? random_int(1, 99999)), 5, '0', STR_PAD_LEFT);
}

function qrCodeUrl($data, $size = 160) {
    $size = max(80, min(320, (int) $size));
    return 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size . '&margin=8&data=' . rawurlencode($data);
}

function verificationPayload($type, $matricule, $numero = '') {
    return APP_NAME . '|' . $type . '|' . $matricule . '|' . $numero . '|' . date('Y-m-d');
}

// Génération matricule auto
function genererMatricule($pdo, $annee) {
    $prefix = 'ISECOF/' . $annee . '/';
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM etudiant WHERE matricule LIKE ?");
    $stmt->execute([$prefix . '%']);
    $count = $stmt->fetch()['total'] + 1;
    return $prefix . str_pad($count, 4, '0', STR_PAD_LEFT);
}

// Journal d'audit
function logAudit($pdo, $action, $entite, $entite_id, $details = '') {
    $user_id = $_SESSION['user_id'] ?? null;
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $stmt = $pdo->prepare("INSERT INTO audit_log (utilisateur_id, action, entite, entite_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $action, $entite, $entite_id, $details, $ip]);
}

// Vérification permissions RBAC
function hasPermission($role_nom) {
    return isset($_SESSION['role_nom']) && $_SESSION['role_nom'] === $role_nom;
}

function hasAnyPermission($roles) {
    return isset($_SESSION['role_nom']) && in_array($_SESSION['role_nom'], $roles);
}

function requirePermission($roles) {
    if (!hasAnyPermission($roles)) {
        setFlash('danger', "Accès refusé. Vous n'avez pas les permissions nécessaires.");
        redirect('index.php');
    }
}

// Pagination
function paginate($pdo, $query, $params = [], $per_page = 20) {
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $offset = ($page - 1) * $per_page;

    $count_query = preg_replace('/\s+ORDER\s+BY\s+[\s\S]*$/i', '', trim($query));
    $count_stmt = $pdo->prepare("SELECT COUNT(*) as total FROM ($count_query) AS paginated_rows");
    $count_stmt->execute($params);
    $total = $count_stmt->fetch()['total'];

    $stmt = $pdo->prepare($query . " LIMIT $per_page OFFSET $offset");
    $stmt->execute($params);
    $data = $stmt->fetchAll();

    return [
        'data' => $data,
        'page' => $page,
        'per_page' => $per_page,
        'total' => $total,
        'pages' => ceil($total / $per_page)
    ];
}

// Upload fichier sécurisé
function uploadFile($file, $subdir = '', $allowed = null) {
    $allowed = $allowed ?? ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'];
    $dir = UPLOAD_DIR . $subdir;
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) return false;
    if ($file['size'] <= 0 || $file['size'] > MAX_FILE_SIZE) return false;

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowed)) return false;

    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'application/pdf' => 'pdf'
    ];
    $ext = $extensions[$mime] ?? strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = uniqid() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $path = $dir . $filename;

    if (move_uploaded_file($file['tmp_name'], $path)) {
        return 'uploads/' . $subdir . $filename;
    }
    return false;
}

// Mention selon note
function getMention($note) {
    if ($note >= 16) return 'Excellent';
    if ($note >= 14) return 'Très Bien';
    if ($note >= 12) return 'Bien';
    if ($note >= 10) return 'Passable';
    return 'Échec';
}
