<?php
session_start();
require_once('./session.php');
require_once('./config/all_fonction.php');

// Récupération de l'année active
$stmt = $con->prepare("SELECT * FROM annees_scolaires WHERE statut = 1 LIMIT 1");
$stmt->execute();
$annee = $stmt->fetch();

if ($annee) {
    $ecole_id = $_SESSION['ecole_id'] ?? 1;
    $stmt = $con->prepare("SELECT * FROM ecole WHERE id = :ecole_id LIMIT 1");
    $stmt->execute(['ecole_id' => $ecole_id]);
    $ecole = $stmt->fetch();

    $stmt_eleves = $con->prepare("SELECT COUNT(*) as total FROM eleves WHERE annee_id = :annee_id AND ecole_id = :ecole_id");
    $stmt_enseignants = $con->prepare("SELECT COUNT(*) as total FROM enseignants WHERE annee = :annee_id AND ecole_id = :ecole_id");
    $stmt_classes = $con->prepare("SELECT COUNT(*) as total FROM classes WHERE annee_id = :annee_id AND ecole_id = :ecole_id");

    $stmt_eleves->execute(['annee_id' => $annee['id'], 'ecole_id' => $ecole_id]);
    $total_eleves = $stmt_eleves->fetch()['total'];

    $stmt_enseignants->execute(['annee_id' => $annee['id'], 'ecole_id' => $ecole_id]);
    $total_enseignants = $stmt_enseignants->fetch()['total'];

    $stmt_classes->execute(['annee_id' => $annee['id'], 'ecole_id' => $ecole_id]);
    $total_classes = $stmt_classes->fetch()['total'];

    $stmt_periodes = $con->prepare("SELECT * FROM periodes WHERE annee_scolaire_id = :annee_id");
    $stmt_periodes->execute(['annee_id' => $annee['id']]);
    $periodes = $stmt_periodes->fetchAll();

    $stmt_genre = $con->prepare("SELECT genre, COUNT(*) as total FROM eleves WHERE annee_id = :annee_id AND ecole_id = :ecole_id GROUP BY genre");
    $stmt_genre->execute(['annee_id' => $annee['id'], 'ecole_id' => $ecole_id]);
    $stats_genre = $stmt_genre->fetchAll();
}

// Définition du contenu de la page
ob_start();
?>

    <style>
        .widget-stat.card {
            border: none;
            border-radius: 20px;
            transition: all 0.3s ease;
            overflow: hidden;
        }
        .widget-stat.card:hover {
            transform: translateY(-6px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.12) !important;
        }
        .widget-stat .stat-icon {
            width: 52px;
            height: 52px;
            min-width: 52px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.22);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            margin-right: 1rem;
        }
        .media-body p {
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.72rem;
            opacity: 0.9;
        }
        .media-body h3 {
            font-weight: 800;
            font-size: 1.55rem;
            margin-top: 4px;
            white-space: nowrap;
        }
    </style>

    <!-- Statistiques générales -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="widget-stat card bg-primary shadow-sm h-100">
                <div class="card-body d-flex align-items-center">
                    <span class="stat-icon text-white">
                        <i class="fa fa-users"></i>
                    </span>
                    <div class="media-body text-white">
                        <p class="mb-0">Total Élèves</p>
                        <h3 class="text-white mb-0"><?php echo $total_eleves ?? 0; ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="widget-stat card bg-warning shadow-sm h-100">
                <div class="card-body d-flex align-items-center">
                    <span class="stat-icon text-white">
                        <i class="fa fa-chalkboard-teacher"></i>
                    </span>
                    <div class="media-body text-white">
                        <p class="mb-0">Enseignants</p>
                        <h3 class="text-white mb-0"><?php echo $total_enseignants ?? 0; ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="widget-stat card bg-secondary shadow-sm h-100">
                <div class="card-body d-flex align-items-center">
                    <span class="stat-icon text-white">
                        <i class="fa fa-graduation-cap"></i>
                    </span>
                    <div class="media-body text-white">
                        <p class="mb-0">Total Classes</p>
                        <h3 class="text-white mb-0"><?php echo $total_classes ?? 0; ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3">
            <div class="widget-stat card bg-info shadow-sm h-100">
                <div class="card-body d-flex align-items-center">
                    <span class="stat-icon text-white">
                        <i class="fa fa-calendar-check"></i>
                    </span>
                    <div class="media-body text-white">
                        <p class="mb-0">Année Scolaire</p>
                        <h3 class="text-white mb-0"><?php echo htmlspecialchars($annee['annee'] ?? ''); ?></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-xl-6 col-md-12 mb-3">
            <div class="card shadow-sm border-0 h-100" style="border-radius: 16px;">
                <div class="card-header border-0 pb-0 bg-transparent pt-3 px-4">
                    <h4 class="card-title mb-0" style="font-weight: 700;">Répartition des Élèves (Genre)</h4>
                </div>
                <div class="card-body d-flex align-items-center justify-content-center" style="min-height: 240px;">
                    <?php if (!empty($stats_genre)): ?>
                        <canvas id="genreChart" height="220"></canvas>
                    <?php else: ?>
                        <div class="text-center text-muted">
                            <i class="fa fa-chart-pie mb-2" style="font-size: 2rem; opacity: 0.4;"></i>
                            <p class="mb-0">Aucun élève enregistré pour cette école et année scolaire.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-xl-6 col-md-12 mb-3">
            <div class="card shadow-sm border-0 h-100" style="border-radius: 16px;">
                <div class="card-header border-0 pb-0 bg-transparent pt-3 px-4">
                    <h4 class="card-title mb-0" style="font-weight: 700;">Informations de l'École</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-6 mb-3">
                            <p class="text-muted mb-1">Fondateur</p>
                            <h5 class="font-weight-bold"><?php echo htmlspecialchars($ecole['fondateur'] ?? 'Non défini'); ?></h5>
                        </div>
                        <div class="col-6 mb-3">
                            <p class="text-muted mb-1">Directeur</p>
                            <h5 class="font-weight-bold"><?php echo htmlspecialchars($ecole['directeur'] ?? 'Non défini'); ?></h5>
                        </div>
                        <div class="col-12">
                            <div class="p-3 bg-light rounded-3">
                                <p class="mb-0"><i class="fa fa-info-circle mr-2 text-primary"></i> Bienvenue dans votre espace de gestion administrative.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Périodes -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Périodes Actuelles</h4>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Nom</th>
                                    <th>Date Début</th>
                                    <th>Date Fin</th>
                                    <th>Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($periodes as $periode): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars(str_replace('Semestre', 'Trimestre', $periode['nom'])); ?></td>
                                    <td><?php echo htmlspecialchars($periode['date_debut']); ?></td>
                                    <td><?php echo htmlspecialchars($periode['date_fin']); ?></td>
                                    <td>
                                        <?php if ($periode['active']): ?>
                                            <span class="badge-ep badge-ep-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge-ep badge-ep-warning">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php
$page_content = ob_get_clean();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="shortcut icon" href="favicon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png">
    <link rel="icon" type="image/png" href="/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
    <link rel="manifest" href="site.webmanifest">
    <?php require_once('./include/link.php') ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <title>Dashboard - EPANOUÏ</title>
</head>
<body>
    <?php require_once('./navbar-sidebar.php') ?>

    <?php require_once('./include/scriptjs.php') ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var canvas = document.getElementById('genreChart');
            if (!canvas) return;
            var ctx = canvas.getContext('2d');

            var labels = [<?php
                foreach($stats_genre as $stat) {
                    echo "'" . ($stat['genre'] ?: 'Non spécifié') . "',";
                }
            ?>];

            var data = [<?php
                foreach($stats_genre as $stat) {
                    echo $stat['total'] . ",";
                }
            ?>];

            var myChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: data,
                        backgroundColor: [
                            'rgba(99, 102, 241, 0.8)',
                            'rgba(244, 63, 94, 0.8)',
                            'rgba(148, 163, 184, 0.8)'
                        ],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    },
                    cutout: '70%',
                }
            });
        });
    </script>
</body>
</html>
