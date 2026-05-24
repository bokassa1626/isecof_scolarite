<?php
$page_title = 'Mon Profil';
require_once 'includes/auth_check.php';

$user_id = $_SESSION['user_id'];

// Récupérer les données à jour de l'utilisateur
$stmt = $pdo->prepare("SELECT u.*, r.nom as role_nom FROM utilisateurs u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérification CSRF
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        $error = 'Jeton de sécurité invalide.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'update_info') {
            $nom = clean($_POST['nom'] ?? '');
            $prenom = clean($_POST['prenom'] ?? '');
            $telephone = clean($_POST['telephone'] ?? '');

            if (empty($nom) || empty($prenom)) {
                $error = 'Le nom et le prénom sont obligatoires.';
            } else {
                $stmt = $pdo->prepare("UPDATE utilisateurs SET nom = ?, prenom = ?, telephone = ? WHERE id = ?");
                $stmt->execute([$nom, $prenom, $telephone, $user_id]);

                // Mettre à jour la session
                $_SESSION['nom'] = $nom;
                $_SESSION['prenom'] = $prenom;

                logAudit($pdo, 'MODIFICATION_PROFIL', 'utilisateurs', $user_id, 'Mise à jour des informations de profil');
                $success = 'Informations de profil mises à jour avec succès.';
                
                // Recharger les données
                $user['nom'] = $nom;
                $user['prenom'] = $prenom;
                $user['telephone'] = $telephone;
            }
        } elseif ($action === 'update_password') {
            $current_pass = $_POST['current_password'] ?? '';
            $new_pass = $_POST['new_password'] ?? '';
            $confirm_pass = $_POST['confirm_password'] ?? '';

            if (empty($current_pass) || empty($new_pass) || empty($confirm_pass)) {
                $error = 'Tous les champs de mot de passe sont obligatoires.';
            } elseif ($new_pass !== $confirm_pass) {
                $error = 'Le nouveau mot de passe et sa confirmation ne correspondent pas.';
            } elseif (strlen($new_pass) < 6) {
                $error = 'Le nouveau mot de passe doit comporter au moins 6 caractères.';
            } elseif (!password_verify($current_pass, $user['password_hash'])) {
                $error = 'Le mot de passe actuel est incorrect.';
            } else {
                $new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE utilisateurs SET password_hash = ? WHERE id = ?");
                $stmt->execute([$new_hash, $user_id]);

                logAudit($pdo, 'MODIFICATION_MOT_DE_PASSE', 'utilisateurs', $user_id, 'Mise à jour du mot de passe');
                $success = 'Votre mot de passe a été modifié avec succès.';
            }
        } elseif ($action === 'update_avatar') {
            if (!empty($_FILES['photo']['name'])) {
                // Utiliser la fonction d'upload existante
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                $path = uploadFile($_FILES['photo'], 'avatars/', $allowed_types);

                if ($path) {
                    // Supprimer l'ancienne photo si elle existe
                    if (!empty($user['photo_url']) && file_exists(__DIR__ . '/' . $user['photo_url'])) {
                        // Empêcher de supprimer un fichier système par mégarde
                        if (strpos($user['photo_url'], 'uploads/avatars/') === 0) {
                            unlink(__DIR__ . '/' . $user['photo_url']);
                        }
                    }

                    $stmt = $pdo->prepare("UPDATE utilisateurs SET photo_url = ? WHERE id = ?");
                    $stmt->execute([$path, $user_id]);

                    $user['photo_url'] = $path;
                    logAudit($pdo, 'MODIFICATION_AVATAR', 'utilisateurs', $user_id, "Nouvel avatar téléversé : $path");
                    $success = 'Photo de profil mise à jour avec succès.';
                } else {
                    $error = "Échec du téléversement de l'image. Assurez-vous qu'elle fait moins de 5Mo et qu'elle est au format JPG, PNG ou GIF.";
                }
            } else {
                $error = 'Veuillez sélectionner un fichier image.';
            }
        }
    }
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="page-topbar d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0"><i class="bi bi-person-circle me-2 text-primary"></i>Mon Profil</h2>
            <p class="text-muted mb-0">Gérez vos informations personnelles et la sécurité de votre compte.</p>
        </div>
    </div>

    <?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle-fill me-2"></i><?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Colonne Gauche : Aperçu du profil et Avatar -->
        <div class="col-lg-4 col-md-5">
            <div class="card shadow-sm text-center mb-4">
                <div class="card-body py-5">
                    <div class="mb-4 d-inline-block position-relative">
                        <?php if (!empty($user['photo_url']) && file_exists(__DIR__ . '/' . $user['photo_url'])): ?>
                            <img src="<?php echo BASE_URL . $user['photo_url']; ?>" alt="Avatar" class="rounded-circle img-thumbnail shadow-sm" style="width: 150px; height: 150px; object-fit: cover;">
                        <?php else: ?>
                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center shadow-sm" style="width: 150px; height: 150px; font-size: 4rem;">
                                <?php echo strtoupper(substr($user['prenom'] ?? 'U', 0, 1) . substr($user['nom'] ?? 'U', 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <h4 class="mb-1"><?php echo e($user['prenom'] . ' ' . $user['nom']); ?></h4>
                    <p class="badge bg-primary fs-6 mb-3"><?php echo e($user['role_nom']); ?></p>
                    
                    <div class="border-top pt-3 text-start">
                        <p class="text-muted small mb-2"><i class="bi bi-envelope me-2"></i><?php echo e($user['email']); ?></p>
                        <p class="text-muted small mb-2"><i class="bi bi-telephone me-2"></i><?php echo e($user['telephone'] ?: 'Non renseigné'); ?></p>
                        <p class="text-muted small mb-0"><i class="bi bi-calendar-event me-2"></i>Membre depuis : <?php echo formatDate($user['created_at']); ?></p>
                    </div>
                </div>
            </div>

            <!-- Formulaire d'upload d'avatar -->
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-camera me-2"></i>Changer de photo</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="" enctype="multipart/form-data">
                        <?php echo csrfInput(); ?>
                        <input type="hidden" name="action" value="update_avatar">
                        <div class="mb-3">
                            <label class="form-label">Sélectionner une image</label>
                            <input type="file" class="form-control" name="photo" accept="image/*" required>
                            <small class="text-muted">Formats acceptés : JPG, PNG, GIF. Max 5 Mo.</small>
                        </div>
                        <button type="submit" class="btn btn-warning w-100"><i class="bi bi-upload me-1"></i>Téléverser</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Colonne Droite : Formulaires de mise à jour -->
        <div class="col-lg-8 col-md-7">
            <!-- Informations personnelles -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-person-gear me-2"></i>Informations Personnelles</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <?php echo csrfInput(); ?>
                        <input type="hidden" name="action" value="update_info">
                        
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Prénom</label>
                                <input type="text" name="prenom" class="form-control" value="<?php echo e($user['prenom']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Nom</label>
                                <input type="text" name="nom" class="form-control" value="<?php echo e($user['nom']); ?>" required>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Adresse email (Non modifiable)</label>
                                <input type="email" class="form-control bg-light" value="<?php echo e($user['email']); ?>" readonly disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Téléphone</label>
                                <input type="text" name="telephone" class="form-control" value="<?php echo e($user['telephone']); ?>">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Enregistrer les modifications</button>
                    </form>
                </div>
            </div>

            <!-- Sécurité / Mot de passe -->
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-shield-lock me-2"></i>Sécurité du compte</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <?php echo csrfInput(); ?>
                        <input type="hidden" name="action" value="update_password">

                        <div class="mb-3">
                            <label class="form-label">Mot de passe actuel</label>
                            <input type="password" name="current_password" class="form-control" placeholder="Entrez votre mot de passe actuel" required>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Nouveau mot de passe</label>
                                <input type="password" name="new_password" class="form-control" placeholder="Min. 6 caractères" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Confirmer le nouveau mot de passe</label>
                                <input type="password" name="confirm_password" class="form-control" placeholder="Répéter le mot de passe" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-warning"><i class="bi bi-key me-1"></i>Mettre à jour le mot de passe</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
