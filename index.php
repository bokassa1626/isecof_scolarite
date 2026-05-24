<?php
require_once 'includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    $flash = getFlash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bienvenue | ISECOF Scolarité</title>
    <link rel="icon" type="image/jpeg" href="<?php echo BASE_URL; ?>assets/img/isecof-logo.jpg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/custom.css">
</head>
<body class="welcome-page">
    <header class="welcome-nav">
        <a class="welcome-brand" href="<?php echo BASE_URL; ?>index.php" aria-label="Accueil ISECOF Scolarité">
            <img src="<?php echo BASE_URL; ?>assets/img/isecof-logo.jpg" alt="Logo ISECOF">
            <span>
                <strong>ISECOF Scolarité</strong>
                <small>Bukavu</small>
            </span>
        </a>
        <nav class="welcome-actions" aria-label="Accès rapides">
            <a href="<?php echo BASE_URL; ?>login.php" class="btn btn-outline-light btn-sm">
                <i class="bi bi-box-arrow-in-right me-1"></i>Connexion
            </a>
            <a href="<?php echo BASE_URL; ?>login.php" class="btn btn-warning btn-sm">
                <i class="bi bi-journal-plus me-1"></i>Inscription
            </a>
        </nav>
    </header>

    <?php if ($flash): ?>
    <div class="welcome-flash alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show">
        <?php echo $flash['message']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <main>
        <section class="welcome-hero">
            <div class="welcome-media">
                <video autoplay muted loop playsinline preload="metadata" poster="<?php echo BASE_URL; ?>assets/img/isecof-logo.jpg">
                    <source src="<?php echo BASE_URL; ?>assets/media/isecof-accueil.mp4" type="video/mp4">
                </video>
                <div class="welcome-media-overlay"></div>
            </div>

            <div class="welcome-hero-content">
                <span class="eyebrow">Institut Supérieur à Bukavu</span>
                <h1>ISECOF Scolarité</h1>
                <p>Un portail académique moderne pour centraliser les inscriptions, les paiements, les documents, les notes et le suivi administratif des étudiants.</p>
                <div class="hero-actions d-flex flex-wrap gap-2">
                    <a href="<?php echo BASE_URL; ?>login.php" class="btn btn-warning btn-lg">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Se connecter
                    </a>
                    <a href="<?php echo BASE_URL; ?>login.php" class="btn btn-outline-light btn-lg">
                        <i class="bi bi-person-plus me-1"></i>Commencer une inscription
                    </a>
                </div>
            </div>

            <aside class="welcome-status-panel" aria-label="Services disponibles">
                <div>
                    <i class="bi bi-mortarboard"></i>
                    <span>Gestion académique</span>
                </div>
                <div>
                    <i class="bi bi-cash-coin"></i>
                    <span>Suivi financier</span>
                </div>
                <div>
                    <i class="bi bi-folder-check"></i>
                    <span>Dossiers numériques</span>
                </div>
            </aside>
        </section>

        <section class="welcome-strip">
            <div class="welcome-strip-item">
                <i class="bi bi-people"></i>
                <div>
                    <strong>Étudiants</strong>
                    <span>Parcours, dossiers et cartes</span>
                </div>
            </div>
            <div class="welcome-strip-item">
                <i class="bi bi-journal-check"></i>
                <div>
                    <strong>Évaluations</strong>
                    <span>Saisie, validation et bulletins</span>
                </div>
            </div>
            <div class="welcome-strip-item">
                <i class="bi bi-file-earmark-text"></i>
                <div>
                    <strong>Documents</strong>
                    <span>Attestations et pièces archivées</span>
                </div>
            </div>
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
    exit;
}

$page_title = 'Tableau de Bord';
require_once 'includes/auth_check.php';

$role = $_SESSION['role_nom'];

// Statistiques selon le rôle
$stats = [];

// Total étudiants
$stmt = $pdo->query("SELECT COUNT(*) as total FROM etudiant WHERE statut = 'Actif'");
$stats['etudiants'] = $stmt->fetch()['total'];

// Total enseignants
$stmt = $pdo->query("SELECT COUNT(*) as total FROM enseignant WHERE est_actif = 1");
$stats['enseignants'] = $stmt->fetch()['total'];

// Inscriptions année active
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM inscription i JOIN annee_academique aa ON i.annee_academique_id = aa.id WHERE aa.est_active = 1");
$stmt->execute();
$stats['inscriptions'] = $stmt->fetch()['total'];

// Paiements du mois
$stmt = $pdo->prepare("SELECT COALESCE(SUM(montant), 0) as total FROM paiement WHERE MONTH(date_paiement) = MONTH(CURRENT_DATE()) AND YEAR(date_paiement) = YEAR(CURRENT_DATE()) AND statut = 'Validé'");
$stmt->execute();
$stats['paiements_mois'] = $stmt->fetch()['total'];

// Notifications non lues
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM notification WHERE destinataire_id = ? AND est_lue = 0");
$stmt->execute([$_SESSION['user_id']]);
$stats['notifications'] = $stmt->fetch()['total'];

// Dernières activités (audit)
$stmt = $pdo->query("SELECT a.*, u.nom, u.prenom FROM audit_log a LEFT JOIN utilisateurs u ON a.utilisateur_id = u.id ORDER BY a.date_action DESC LIMIT 10");
$activites = $stmt->fetchAll();

// Notifications récentes
$stmt = $pdo->prepare("SELECT * FROM notification WHERE destinataire_id = ? ORDER BY date_envoi DESC LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$notifications = $stmt->fetchAll();

// Indicateurs institutionnels
$stmt = $pdo->query("SELECT libelle FROM annee_academique WHERE est_active = 1 ORDER BY id DESC LIMIT 1");
$stats['annee_active'] = $stmt->fetch()['libelle'] ?? 'Non définie';

$stmt = $pdo->query("SELECT COUNT(*) as total FROM paiement WHERE statut = 'En attente'");
$stats['paiements_attente'] = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM note WHERE est_validee = 0");
$stats['notes_attente'] = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM document");
$stats['documents'] = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM inscription");
$total_inscriptions = (int) $stmt->fetch()['total'];
$stmt = $pdo->query("SELECT COUNT(*) as total FROM inscription WHERE est_complete = 1");
$inscriptions_completes = (int) $stmt->fetch()['total'];
$stats['taux_dossiers'] = $total_inscriptions > 0 ? round(($inscriptions_completes / $total_inscriptions) * 100) : 0;

// Données pour le graphique des inscriptions par promotion
$promo_chart_stmt = $pdo->query("
    SELECT p.code as promo_code, COUNT(i.id) as total_inscriptions 
    FROM promotion p 
    LEFT JOIN inscription i ON p.id = i.promotion_id 
    LEFT JOIN annee_academique aa ON i.annee_academique_id = aa.id AND aa.est_active = 1 
    GROUP BY p.id 
    ORDER BY total_inscriptions DESC
");
$promo_chart_data = $promo_chart_stmt->fetchAll();

// Données pour le graphique des recettes mensuelles
$revenue_chart_stmt = $pdo->query("
    SELECT MONTH(date_paiement) as mois, SUM(montant) as total_montant 
    FROM paiement 
    WHERE statut = 'Validé' AND YEAR(date_paiement) = YEAR(CURRENT_DATE()) 
    GROUP BY MONTH(date_paiement) 
    ORDER BY mois
");
$revenue_chart_raw = $revenue_chart_stmt->fetchAll();

// Formater les mois en français
$mois_noms = [
    1 => 'Jan', 2 => 'Fév', 3 => 'Mar', 4 => 'Avr', 
    5 => 'Mai', 6 => 'Juin', 7 => 'Juil', 8 => 'Août', 
    9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Déc'
];

$revenue_chart_data = [];
foreach ($mois_noms as $m_num => $m_nom) {
    $revenue_chart_data[$m_nom] = 0;
}
foreach ($revenue_chart_raw as $row) {
    $m_nom = $mois_noms[$row['mois']] ?? '';
    if ($m_nom) {
        $revenue_chart_data[$m_nom] = floatval($row['total_montant']);
    }
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div class="main-content home-dashboard p-4" style="margin-left: 260px;">
    <div class="dashboard-video-bg">
        <video autoplay muted loop playsinline preload="metadata" poster="<?php echo BASE_URL; ?>assets/img/isecof-logo.jpg">
            <source src="<?php echo BASE_URL; ?>assets/media/isecof-accueil.mp4" type="video/mp4">
        </video>
        <div class="dashboard-video-overlay"></div>
    </div>

    <div class="page-topbar d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0"><i class="bi bi-speedometer2 me-2 text-primary"></i>Tableau de Bord</h2>
            <p class="text-muted mb-0">Bienvenue, <strong><?php echo $_SESSION['prenom'] . ' ' . $_SESSION['nom']; ?></strong> | Rôle: <span class="badge bg-info"><?php echo $role; ?></span></p>
        </div>
        <div class="text-end">
            <span class="badge bg-warning"><?php echo date('d/m/Y'); ?></span>
        </div>
    </div>

    <?php $flash = getFlash(); if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show">
        <?php echo $flash['message']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <section class="home-hero mb-4">
        <div class="home-hero-copy">
            <span class="eyebrow">ISECOF Bukavu</span>
            <h1 class="mb-3">Un pilotage académique clair, rapide et fiable</h1>
            <p class="hero-text mb-4">Suivez les inscriptions, les paiements, les dossiers étudiants et les validations depuis un espace unique conçu pour le secrétariat, la comptabilité et les autorités académiques.</p>
            <div class="hero-actions d-flex flex-wrap gap-2">
                <a href="<?php echo BASE_URL; ?>modules/etudiants/form.php" class="btn btn-warning"><i class="bi bi-person-plus me-1"></i>Nouvelle inscription</a>
                <a href="<?php echo BASE_URL; ?>modules/paiements/form.php" class="btn btn-outline-light"><i class="bi bi-cash-coin me-1"></i>Enregistrer un paiement</a>
                <a href="<?php echo BASE_URL; ?>modules/documents/upload.php" class="btn btn-outline-light"><i class="bi bi-cloud-upload me-1"></i>Déposer un document</a>
            </div>
        </div>
        <div class="hero-insight-panel">
            <div class="insight-item">
                <span>Année active</span>
                <strong><?php echo $stats['annee_active']; ?></strong>
            </div>
            <div class="insight-item">
                <span>Dossiers complets</span>
                <strong><?php echo $stats['taux_dossiers']; ?>%</strong>
            </div>
            <div class="insight-item">
                <span>Documents archivés</span>
                <strong><?php echo $stats['documents']; ?></strong>
            </div>
        </div>
    </section>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card action-card">
                <div class="card-body">
                    <i class="bi bi-hourglass-split"></i>
                    <div>
                        <h6>Paiements à traiter</h6>
                        <p><?php echo $stats['paiements_attente']; ?> opération(s) en attente de validation comptable.</p>
                    </div>
                    <a href="<?php echo BASE_URL; ?>modules/paiements/" class="stretched-link" aria-label="Voir paiements"></a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card action-card">
                <div class="card-body">
                    <i class="bi bi-journal-check"></i>
                    <div>
                        <h6>Notes à valider</h6>
                        <p><?php echo $stats['notes_attente']; ?> note(s) attendent une décision académique.</p>
                    </div>
                    <a href="<?php echo BASE_URL; ?>modules/notes/validation.php" class="stretched-link" aria-label="Voir notes"></a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card action-card">
                <div class="card-body">
                    <i class="bi bi-folder-check"></i>
                    <div>
                        <h6>Dossiers étudiants</h6>
                        <p><?php echo $stats['taux_dossiers']; ?>% des inscriptions enregistrées sont complètes.</p>
                    </div>
                    <a href="<?php echo BASE_URL; ?>modules/etudiants/" class="stretched-link" aria-label="Voir étudiants"></a>
                </div>
            </div>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card stat-card stat-blue">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="mb-0">Étudiants Actifs</h6>
                            <h3 class="mb-0"><?php echo $stats['etudiants']; ?></h3>
                        </div>
                        <i class="bi bi-people-fill fs-1 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card stat-green">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="mb-0">Enseignants</h6>
                            <h3 class="mb-0"><?php echo $stats['enseignants']; ?></h3>
                        </div>
                        <i class="bi bi-person-badge fs-1 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card stat-gold">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="mb-0">Inscriptions Année</h6>
                            <h3 class="mb-0"><?php echo $stats['inscriptions']; ?></h3>
                        </div>
                        <i class="bi bi-journal-plus fs-1 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card stat-cyan">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="mb-0">Recettes Mois</h6>
                            <h3 class="mb-0"><?php echo formatMontant($stats['paiements_mois']); ?></h3>
                        </div>
                        <i class="bi bi-cash-stack fs-1 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Graphiques analytiques -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-bar-chart-line me-2 text-primary"></i>Inscriptions par Promotion</h5>
                </div>
                <div class="card-body">
                    <canvas id="promoChart" style="max-height: 280px;"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-graph-up-arrow me-2 text-primary"></i>Recettes Mensuelles (<?php echo date('Y'); ?>)</h5>
                </div>
                <div class="card-body">
                    <canvas id="revenueChart" style="max-height: 280px;"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <!-- Activités récentes -->
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Activités Récentes</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Utilisateur</th>
                                    <th>Action</th>
                                    <th>Entité</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($activites as $act): ?>
                                <tr>
                                    <td><small><?php echo formatDate($act['date_action'], 'd/m/Y H:i'); ?></small></td>
                                    <td><?php echo ($act['prenom'] ?? 'Système') . ' ' . ($act['nom'] ?? ''); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo $act['action']; ?></span></td>
                                    <td><?php echo $act['entite']; ?> #<?php echo $act['entite_id']; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Notifications -->
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between">
                    <h5 class="mb-0"><i class="bi bi-bell me-2"></i>Notifications</h5>
                    <?php if ($stats['notifications'] > 0): ?>
                    <span class="badge bg-danger"><?php echo $stats['notifications']; ?></span>
                    <?php endif; ?>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php foreach ($notifications as $notif): ?>
                        <div class="list-group-item <?php echo $notif['est_lue'] ? '' : 'bg-light'; ?>">
                            <div class="d-flex w-100 justify-content-between">
                                <small class="fw-bold"><?php echo $notif['titre']; ?></small>
                                <small class="text-muted"><?php echo formatDate($notif['date_envoi'], 'd/m'); ?></small>
                            </div>
                            <small class="text-muted"><?php echo substr($notif['message'], 0, 60); ?>...</small>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Config Chart.js pour supporter le mode sombre/clair (couleurs des axes et labels)
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    const textColor = isDark ? '#9ca3af' : '#687487';
    const gridColor = isDark ? '#2e3748' : '#e5edf6';

    // 1. Chart Inscriptions par Promotion
    const promoCtx = document.getElementById('promoChart').getContext('2d');
    const promoLabels = <?php echo json_encode(array_column($promo_chart_data, 'promo_code')); ?>;
    const promoValues = <?php echo json_encode(array_column($promo_chart_data, 'total_inscriptions')); ?>;
    
    new Chart(promoCtx, {
        type: 'bar',
        data: {
            labels: promoLabels,
            datasets: [{
                label: 'Étudiants Inscrits',
                data: promoValues,
                backgroundColor: 'rgba(40, 103, 166, 0.75)',
                borderColor: 'rgba(40, 103, 166, 1)',
                borderWidth: 1,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: textColor }
                },
                y: {
                    grid: { color: gridColor },
                    ticks: { color: textColor, stepSize: 1 }
                }
            }
        }
    });

    // 2. Chart Recettes Mensuelles
    const revenueCtx = document.getElementById('revenueChart').getContext('2d');
    const revenueLabels = <?php echo json_encode(array_keys($revenue_chart_data)); ?>;
    const revenueValues = <?php echo json_encode(array_values($revenue_chart_data)); ?>;

    new Chart(revenueCtx, {
        type: 'line',
        data: {
            labels: revenueLabels,
            datasets: [{
                label: 'Recettes (USD)',
                data: revenueValues,
                fill: true,
                backgroundColor: 'rgba(42, 118, 96, 0.15)',
                borderColor: 'rgba(42, 118, 96, 1)',
                borderWidth: 2,
                tension: 0.3,
                pointBackgroundColor: 'rgba(42, 118, 96, 1)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: textColor }
                },
                y: {
                    grid: { color: gridColor },
                    ticks: { color: textColor }
                }
            }
        }
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
