<?php
$page_title = 'Utilisateur';
require_once '../../includes/auth_check.php';
requirePermission(['Administrateur']);

$id = $_GET['id'] ?? null;
$user = null;
$roles = $pdo->query("SELECT * FROM roles ORDER BY niveau_permission")->fetchAll();

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    if (!$user) {
        setFlash('danger', 'Utilisateur introuvable.');
        redirect('modules/utilisateurs/');
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token de sécurité invalide.');
        redirect('modules/utilisateurs/');
    }

    $data = [
        'email' => clean($_POST['email']),
        'role_id' => intval($_POST['role_id']),
        'nom' => clean($_POST['nom']),
        'prenom' => clean($_POST['prenom']),
        'telephone' => clean($_POST['telephone']),
        'est_actif' => isset($_POST['est_actif']) ? 1 : 0
    ];

    if (!empty($_FILES['photo']['name'])) {
        $photo = uploadFile($_FILES['photo'], 'photos/utilisateurs/', ['image/jpeg', 'image/png', 'image/gif']);
        if (!$photo) {
            setFlash('danger', 'Photo invalide. Formats acceptés: JPG, PNG ou GIF, taille maximum 5 Mo.');
            redirect('modules/utilisateurs/form.php' . ($id ? "?id=$id" : ''));
        }
        $data['photo_url'] = $photo;
    }

    if ($id) {
        // Mise à jour
        if (!empty($_POST['password'])) {
            $data['password_hash'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
        }

        $fields = [];
        $values = [];
        foreach ($data as $k => $v) {
            $fields[] = "$k = ?";
            $values[] = $v;
        }
        $values[] = $id;

        $stmt = $pdo->prepare("UPDATE utilisateurs SET " . implode(', ', $fields) . " WHERE id = ?");
        $stmt->execute($values);

        logAudit($pdo, 'MODIFICATION', 'utilisateurs', $id, 'Mise à jour profil');
        setFlash('success', 'Utilisateur mis à jour avec succès.');
    } else {
        // Création
        if (empty($_POST['password'])) {
            setFlash('danger', 'Le mot de passe est obligatoire pour un nouvel utilisateur.');
            redirect('modules/utilisateurs/form.php');
        }
        $data['password_hash'] = password_hash($_POST['password'], PASSWORD_DEFAULT);

        $fields = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $stmt = $pdo->prepare("INSERT INTO utilisateurs ($fields) VALUES ($placeholders)");
        $stmt->execute(array_values($data));

        $new_id = $pdo->lastInsertId();
        logAudit($pdo, 'CREATION', 'utilisateurs', $new_id, 'Nouvel utilisateur créé');
        setFlash('success', 'Utilisateur créé avec succès.');
    }

    redirect('modules/utilisateurs/');
}

require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
?>

<div class="main-content p-4" style="margin-left: 260px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-person-gear me-2 text-primary"></i><?php echo $id ? 'Modifier' : 'Nouvel'; ?> Utilisateur</h2>
        <a href="./" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Retour</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">

                <div class="row g-3">
                    <div class="col-md-12">
                        <div class="upload-preview d-flex align-items-center gap-3">
                            <?php if (!empty($user['photo_url'])): ?>
                            <img src="<?php echo BASE_URL . $user['photo_url']; ?>" alt="Photo utilisateur" class="profile-preview">
                            <?php else: ?>
                            <div class="profile-preview placeholder"><i class="bi bi-person-fill"></i></div>
                            <?php endif; ?>
                            <div class="flex-grow-1">
                                <label class="form-label">Photo de profil</label>
                                <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/gif">
                                <small class="text-muted">JPG, PNG ou GIF, maximum 5 Mo.</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Nom</label>
                        <input type="text" name="nom" class="form-control" value="<?php echo $user['nom'] ?? ''; ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Prénom</label>
                        <input type="text" name="prenom" class="form-control" value="<?php echo $user['prenom'] ?? ''; ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?php echo $user['email'] ?? ''; ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Téléphone</label>
                        <input type="tel" name="telephone" class="form-control" value="<?php echo $user['telephone'] ?? ''; ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Rôle</label>
                        <select name="role_id" class="form-select" required>
                            <?php foreach ($roles as $r): ?>
                            <option value="<?php echo $r['id']; ?>" <?php echo ($user['role_id'] ?? '') == $r['id'] ? 'selected' : ''; ?>>
                                <?php echo $r['nom']; ?> (Niveau <?php echo $r['niveau_permission']; ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Mot de passe <?php echo $id ? '(laisser vide pour ne pas changer)' : ''; ?></label>
                        <input type="password" name="password" class="form-control" <?php echo $id ? '' : 'required'; ?>>
                    </div>
                    <div class="col-md-12">
                        <div class="form-check">
                            <input type="checkbox" name="est_actif" class="form-check-input" id="est_actif" <?php echo ($user['est_actif'] ?? 1) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="est_actif">Compte actif</label>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i><?php echo $id ? 'Mettre à jour' : 'Créer'; ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
