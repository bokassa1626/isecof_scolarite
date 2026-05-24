<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if (isset($_SESSION['user_id'])) {
    redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Veuillez remplir tous les champs.';
    } else {
        $stmt = $pdo->prepare("SELECT u.*, r.nom as role_nom FROM utilisateurs u JOIN roles r ON u.role_id = r.id WHERE u.email = ? AND u.est_actif = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role_nom'] = $user['role_nom'];
            $_SESSION['nom'] = $user['nom'];
            $_SESSION['prenom'] = $user['prenom'];
            $_SESSION['last_activity'] = time();

            // Mise à jour dernière connexion
            $pdo->prepare("UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id = ?")->execute([$user['id']]);

            // Log audit
            logAudit($pdo, 'CONNEXION', 'utilisateurs', $user['id'], 'Connexion réussie');

            redirect('index.php');
        } else {
            $error = 'Email ou mot de passe incorrect.';
            logAudit($pdo, 'ECHEC_CONNEXION', 'utilisateurs', 0, "Tentative échouée: $email");
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion | ISECOF Scolarité</title>
    <link rel="icon" type="image/jpeg" href="<?php echo BASE_URL; ?>assets/img/isecof-logo.jpg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/custom.css">
    <style>
        body { min-height: 100vh; }
    </style>
</head>
<body class="login-page">
    <main class="auth-shell">
        <section class="auth-visual" aria-label="ISECOF Scolarité">
            <video autoplay muted loop playsinline preload="metadata" poster="<?php echo BASE_URL; ?>assets/img/isecof-logo.jpg">
                <source src="<?php echo BASE_URL; ?>assets/media/isecof-accueil.mp4" type="video/mp4">
            </video>
            <div class="auth-visual-overlay"></div>
            <a href="<?php echo BASE_URL; ?>index.php" class="auth-brand">
                <img src="<?php echo BASE_URL; ?>assets/img/isecof-logo.jpg" alt="Logo ISECOF">
                <span>
                    <strong>ISECOF Scolarité</strong>
                    <small>Bukavu</small>
                </span>
            </a>
            <div class="auth-visual-copy">
                <span class="eyebrow">Portail sécurisé</span>
                <h1>Accédez à votre espace académique</h1>
                <p>Connectez-vous pour gérer les inscriptions, les paiements, les notes, les dossiers et les documents institutionnels.</p>
            </div>
        </section>

        <section class="auth-panel">
            <a href="<?php echo BASE_URL; ?>index.php" class="auth-back">
                <i class="bi bi-arrow-left"></i>Accueil
            </a>
            <div class="auth-card">
                <div class="auth-card-header">
                    <img src="<?php echo BASE_URL; ?>assets/img/isecof-logo.jpg" alt="Logo ISECOF" class="login-logo">
                    <div>
                        <h2>Connexion</h2>
                        <p>Entrez vos identifiants pour continuer.</p>
                    </div>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST" action="" class="auth-form">
                    <div>
                        <label class="form-label"><i class="bi bi-envelope me-1"></i>Email</label>
                        <input type="email" name="email" class="form-control form-control-lg" required autofocus>
                    </div>
                    <div>
                        <label class="form-label"><i class="bi bi-lock me-1"></i>Mot de passe</label>
                        <input type="password" name="password" class="form-control form-control-lg" required>
                    </div>
                    <button type="submit" class="btn btn-login text-white w-100 btn-lg">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Se connecter
                    </button>
                </form>

                <div class="auth-register-note">
                    <i class="bi bi-info-circle"></i>
                    <span>Les nouvelles inscriptions sont créées par le service académique après connexion.</span>
                </div>

                <div class="mt-3">
                    <small class="text-muted">Compte démo: admin@isecof.edu / Admin@2026</small>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
