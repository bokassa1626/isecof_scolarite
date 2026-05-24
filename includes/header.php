<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
    <title><?php echo isset($page_title) ? $page_title . ' | ' : ''; ?>ISECOF Scolarité</title>
    <link rel="icon" type="image/jpeg" href="<?php echo BASE_URL; ?>assets/img/isecof-logo.jpg">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/custom.css">
    
    <!-- Script d'initialisation du thème pour éviter le flash de couleur -->
    <script>
        const BASE_URL = '<?php echo BASE_URL; ?>';
        (function() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            if (savedTheme === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
            } else {
                document.documentElement.setAttribute('data-theme', 'light');
            }
        })();
    </script>
</head>
<body>
    <div class="wrapper">
        <header class="app-header no-print">
            <div class="app-header-brand">
                <button type="button" id="sidebarToggle" class="sidebar-toggle" aria-label="Ouvrir le menu">
                    <i class="bi bi-list"></i>
                </button>
                <img src="<?php echo BASE_URL; ?>assets/img/isecof-logo.jpg" alt="Logo ISECOF" class="app-header-logo">
                <div>
                    <strong>ISECOF Scolarité</strong>
                    <small>Bukavu</small>
                </div>
            </div>
            
            <div class="app-header-meta">
                <!-- Theme Toggle Button -->
                <button id="themeToggle" class="btn btn-sm btn-link text-secondary me-2 border-0" title="Changer de thème">
                    <i class="bi bi-moon-fill fs-5" id="themeIcon"></i>
                </button>

                <?php 
                if (isset($_SESSION['user_id'])) {
                    // Récupérer les 5 dernières notifications
                    $notif_stmt = $pdo->prepare("SELECT * FROM notification WHERE destinataire_id = ? ORDER BY date_envoi DESC LIMIT 5");
                    $notif_stmt->execute([$_SESSION['user_id']]);
                    $header_notifs = $notif_stmt->fetchAll();

                    // Compter les non lues
                    $unread_stmt = $pdo->prepare("SELECT COUNT(*) as total FROM notification WHERE destinataire_id = ? AND est_lue = 0");
                    $unread_stmt->execute([$_SESSION['user_id']]);
                    $unread_count = $unread_stmt->fetch()['total'];
                } else {
                    $header_notifs = [];
                    $unread_count = 0;
                }
                ?>

                <!-- Notifications Dropdown -->
                <?php if (isset($_SESSION['user_id'])): ?>
                <div class="dropdown me-3" id="notificationDropdown">
                    <button class="btn btn-link text-secondary position-relative p-1 border-0" type="button" data-bs-toggle="dropdown" aria-expanded="false" id="notifBell" title="Notifications">
                        <i class="bi bi-bell fs-5"></i>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger <?php echo $unread_count > 0 ? '' : 'd-none'; ?>" id="notifBadge">
                            <?php echo $unread_count; ?>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end p-0 shadow border-0 rounded-3 mt-2" style="width: 320px;" aria-labelledby="notifBell">
                        <li class="p-3 border-bottom d-flex justify-content-between align-items-center bg-light rounded-top-3 notif-header-bg">
                            <h6 class="mb-0 fw-bold">Notifications</h6>
                            <button class="btn btn-sm btn-link text-primary p-0 text-decoration-none fw-bold" id="markAllReadBtn" <?php echo $unread_count > 0 ? '' : 'disabled'; ?>>Tout lire</button>
                        </li>
                        <div class="notif-list" id="notifListContainer" style="max-height: 280px; overflow-y: auto;">
                            <?php if (empty($header_notifs)): ?>
                                <li class="p-3 text-center text-muted notif-empty-state">
                                    <i class="bi bi-bell-slash d-block fs-4 mb-1"></i>
                                    Aucune notification
                                </li>
                            <?php else: ?>
                                <?php foreach ($header_notifs as $hn): ?>
                                    <li class="p-3 border-bottom notif-item <?php echo $hn['est_lue'] ? '' : 'notif-unread'; ?>" data-id="<?php echo $hn['id']; ?>">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <strong class="small"><?php echo e($hn['titre']); ?></strong>
                                            <span class="text-muted" style="font-size: 0.7rem;"><?php echo formatDate($hn['date_envoi'], 'd/m H:i'); ?></span>
                                        </div>
                                        <p class="text-muted mb-0 small text-truncate-2"><?php echo e($hn['message']); ?></p>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </ul>
                </div>
                <?php endif; ?>

                <span><?php echo date('d/m/Y'); ?></span>
                
                <?php if (!empty($_SESSION['role_nom'])): ?>
                <span class="badge bg-primary px-2.5 py-1.5"><?php echo $_SESSION['role_nom']; ?></span>
                <?php endif; ?>
                
                <?php if (!empty($_SESSION['prenom']) || !empty($_SESSION['nom'])): ?>
                <!-- User Chip Dropdown -->
                <div class="dropdown">
                    <button class="btn user-chip dropdown-toggle border" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle text-primary"></i>
                        <?php echo e(trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? ''))); ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 mt-2">
                        <li><a class="dropdown-item py-2" href="<?php echo BASE_URL; ?>profile.php"><i class="bi bi-person me-2"></i>Mon Profil</a></li>
                        <?php if (isset($_SESSION['role_nom']) && $_SESSION['role_nom'] === 'Administrateur'): ?>
                        <li><a class="dropdown-item py-2" href="<?php echo BASE_URL; ?>modules/utilisateurs/"><i class="bi bi-gear me-2"></i>Utilisateurs</a></li>
                        <li><a class="dropdown-item py-2" href="<?php echo BASE_URL; ?>modules/audit/"><i class="bi bi-clock-history me-2"></i>Journal d'Audit</a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item py-2 text-danger" href="<?php echo BASE_URL; ?>logout.php"><i class="bi bi-box-arrow-right me-2"></i>Déconnexion</a></li>
                    </ul>
                </div>
                <?php endif; ?>
            </div>
        </header>
