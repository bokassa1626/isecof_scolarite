<?php
$role = $_SESSION['role_nom'] ?? 'Invité';
$niveau = $_SESSION['niveau_permission'] ?? 0;
$current_path = trim(str_replace(BASE_URL, '', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), '/');

$sidebar_photo = null;
if (isset($_SESSION['user_id'])) {
    $sb_stmt = $pdo->prepare("SELECT photo_url FROM utilisateurs WHERE id = ?");
    $sb_stmt->execute([$_SESSION['user_id']]);
    $sidebar_photo = $sb_stmt->fetch()['photo_url'] ?? null;
}
?>
<nav id="sidebar" class="text-white vh-100 position-fixed">
    <div class="p-3 sidebar-inner">
        <div class="brand-lockup d-flex align-items-center mb-4">
            <img src="<?php echo BASE_URL; ?>assets/img/isecof-logo.jpg" alt="Logo ISECOF" class="brand-logo me-2">
            <div>
                <h5 class="mb-0">ISECOF</h5>
                <small>Bukavu</small>
            </div>
        </div>

        <div class="sidebar-user mb-3">
            <?php if ($sidebar_photo && file_exists(__DIR__ . '/../' . $sidebar_photo)): ?>
                <img src="<?php echo BASE_URL . $sidebar_photo; ?>" alt="Avatar" class="rounded-circle border" style="width: 38px; height: 38px; object-fit: cover; flex: 0 0 auto;">
            <?php else: ?>
                <span class="sidebar-user-avatar"><i class="bi bi-person-fill"></i></span>
            <?php endif; ?>
            <div>
                <strong><?php echo trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? '')) ?: 'Utilisateur'; ?></strong>
                <small><?php echo $role; ?></small>
            </div>
        </div>

        <ul class="nav flex-column">
            <li class="nav-item mb-1">
                <a class="nav-link text-white <?php echo $current_path === 'index.php' || $current_path === '' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>index.php">
                    <i class="bi bi-speedometer2 me-2"></i>Tableau de Bord
                </a>
            </li>

            <?php if (in_array($role, ['Administrateur', 'Secrétaire Académique', 'Doyen'])): ?>
            <li class="nav-item mb-1">
                <a class="nav-link text-white" data-bs-toggle="collapse" href="#menuEtudiants">
                    <i class="bi bi-people me-2"></i>Étudiants
                </a>
                <div class="collapse <?php echo strpos($_SERVER['PHP_SELF'], 'etudiants') !== false ? 'show' : ''; ?>" id="menuEtudiants">
                    <ul class="nav flex-column ps-3">
                        <li><a class="nav-link text-white-50" href="<?php echo BASE_URL; ?>modules/etudiants/">Liste des étudiants</a></li>
                        <li><a class="nav-link text-white-50" href="<?php echo BASE_URL; ?>modules/etudiants/form.php">Nouvelle inscription</a></li>
                        <li><a class="nav-link text-white-50" href="<?php echo BASE_URL; ?>modules/etudiants/reinscriptions.php">Réinscriptions</a></li>
                    </ul>
                </div>
            </li>
            <?php endif; ?>

            <?php if (in_array($role, ['Administrateur', 'Doyen', 'Chef de Département'])): ?>
            <li class="nav-item mb-1">
                <a class="nav-link text-white" data-bs-toggle="collapse" href="#menuAcademique">
                    <i class="bi bi-book me-2"></i>Gestion Académique
                </a>
                <div class="collapse <?php echo strpos($_SERVER['PHP_SELF'], 'departements') !== false || strpos($_SERVER['PHP_SELF'], 'promotions') !== false || strpos($_SERVER['PHP_SELF'], 'cours') !== false || strpos($_SERVER['PHP_SELF'], 'annees') !== false ? 'show' : ''; ?>" id="menuAcademique">
                    <ul class="nav flex-column ps-3">
                        <li><a class="nav-link text-white-50" href="<?php echo BASE_URL; ?>modules/annees/">Années Académiques</a></li>
                        <li><a class="nav-link text-white-50" href="<?php echo BASE_URL; ?>modules/departements/">Départements</a></li>
                        <li><a class="nav-link text-white-50" href="<?php echo BASE_URL; ?>modules/promotions/">Promotions</a></li>
                        <li><a class="nav-link text-white-50" href="<?php echo BASE_URL; ?>modules/cours/">Cours & Programmes</a></li>
                    </ul>
                </div>
            </li>
            <?php endif; ?>

            <?php if (in_array($role, ['Administrateur', 'Doyen', 'Chef de Département', 'Enseignant'])): ?>
            <li class="nav-item mb-1">
                <a class="nav-link text-white" data-bs-toggle="collapse" href="#menuNotes">
                    <i class="bi bi-journal-check me-2"></i>Notes & Évaluations
                </a>
                <div class="collapse <?php echo strpos($_SERVER['PHP_SELF'], 'notes') !== false ? 'show' : ''; ?>" id="menuNotes">
                    <ul class="nav flex-column ps-3">
                        <?php if ($role == 'Enseignant'): ?>
                        <li><a class="nav-link text-white-50" href="<?php echo BASE_URL; ?>modules/notes/saisie.php">Saisie des notes</a></li>
                        <?php endif; ?>
                        <?php if (in_array($role, ['Chef de Département', 'Doyen', 'Administrateur'])): ?>
                        <li><a class="nav-link text-white-50" href="<?php echo BASE_URL; ?>modules/notes/validation.php">Validation notes</a></li>
                        <?php endif; ?>
                        <li><a class="nav-link text-white-50" href="<?php echo BASE_URL; ?>modules/notes/bulletins.php">Bulletins & Relevés</a></li>
                    </ul>
                </div>
            </li>
            <?php endif; ?>

            <?php if (in_array($role, ['Administrateur', 'Comptable', 'Secrétaire Académique', 'Doyen'])): ?>
            <li class="nav-item mb-1">
                <a class="nav-link text-white" data-bs-toggle="collapse" href="#menuFinances">
                    <i class="bi bi-cash-coin me-2"></i>Gestion Financière
                </a>
                <div class="collapse <?php echo strpos($_SERVER['PHP_SELF'], 'paiements') !== false ? 'show' : ''; ?>" id="menuFinances">
                    <ul class="nav flex-column ps-3">
                        <li><a class="nav-link text-white-50" href="<?php echo BASE_URL; ?>modules/paiements/">Paiements</a></li>
                        <li><a class="nav-link text-white-50" href="<?php echo BASE_URL; ?>modules/paiements/rapports.php">Rapports financiers</a></li>
                    </ul>
                </div>
            </li>
            <?php endif; ?>

            <?php if (in_array($role, ['Administrateur', 'Secrétaire Académique'])): ?>
            <li class="nav-item mb-1">
                <a class="nav-link text-white" data-bs-toggle="collapse" href="#menuDocuments">
                    <i class="bi bi-file-earmark-text me-2"></i>Documents
                </a>
                <div class="collapse <?php echo strpos($_SERVER['PHP_SELF'], 'documents') !== false ? 'show' : ''; ?>" id="menuDocuments">
                    <ul class="nav flex-column ps-3">
                        <li><a class="nav-link text-white-50" href="<?php echo BASE_URL; ?>modules/documents/attestations.php">Attestations</a></li>
                        <li><a class="nav-link text-white-50" href="<?php echo BASE_URL; ?>modules/documents/cartes.php">Cartes Étudiant</a></li>
                        <li><a class="nav-link text-white-50" href="<?php echo BASE_URL; ?>modules/documents/upload.php">Upload fichiers</a></li>
                    </ul>
                </div>
            </li>
            <?php endif; ?>

            <?php if (in_array($role, ['Administrateur', 'Responsable RH'])): ?>
            <li class="nav-item mb-1">
                <a class="nav-link text-white <?php echo strpos($current_path, 'modules/enseignants') !== false ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>modules/enseignants/">
                    <i class="bi bi-person-badge me-2"></i>Enseignants
                </a>
            </li>
            <?php endif; ?>

            <?php if ($role == 'Administrateur'): ?>
            <li class="nav-item mb-1">
                <a class="nav-link text-white <?php echo strpos($current_path, 'modules/utilisateurs') !== false ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>modules/utilisateurs/">
                    <i class="bi bi-shield-lock me-2"></i>Utilisateurs
                </a>
            </li>
            <li class="nav-item mb-1">
                <a class="nav-link text-white <?php echo strpos($current_path, 'modules/audit') !== false ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>modules/audit/">
                    <i class="bi bi-clock-history me-2"></i>Journal d'Audit
                </a>
            </li>
            <?php endif; ?>

            <li class="nav-item mt-3">
                <a class="nav-link text-danger" href="<?php echo BASE_URL; ?>logout.php">
                    <i class="bi bi-box-arrow-right me-2"></i>Déconnexion
                </a>
            </li>
        </ul>
    </div>
</nav>
