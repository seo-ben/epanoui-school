<?php
session_start();
require_once('./session.php');
require_once('./config/all_fonction.php');



    // Récupération de l'année active
    $stmt = $con->prepare("SELECT * FROM annees_scolaires WHERE statut = 1 LIMIT 1");
    $stmt->execute();
    $annee = $stmt->fetch();

    if ($annee) {
        // Informations de l'école
        $stmt = $con->prepare("SELECT * FROM ecole WHERE annee = :annee_id LIMIT 1");
        $stmt->execute(['annee_id' => $annee['id']]);
        $ecole = $stmt->fetch();

        // Préparation des requêtes pour les comptages
        $ecole_id = $_SESSION['ecole_id'] ?? 1;
        $stmt_eleves = $con->prepare("SELECT COUNT(*) as total FROM eleves WHERE annee_id = :annee_id AND ecole_id = :ecole_id");
        $stmt_enseignants = $con->prepare("SELECT COUNT(*) as total FROM enseignants WHERE ecole_id = :ecole_id");
        $stmt_classes = $con->prepare("SELECT COUNT(*) as total FROM classes WHERE annee_id = :annee_id AND ecole_id = :ecole_id");

        // Exécution des requêtes de comptage
        $stmt_eleves->execute(['annee_id' => $annee['id'], 'ecole_id' => $ecole_id]);
        $total_eleves = $stmt_eleves->fetch()['total'];

        $stmt_enseignants->execute(['ecole_id' => $ecole_id]);
        $total_enseignants = $stmt_enseignants->fetch()['total'];

        $stmt_classes->execute(['annee_id' => $annee['id'], 'ecole_id' => $ecole_id]);
        $total_classes = $stmt_classes->fetch()['total'];

        // Récupération des périodes
        $stmt_periodes = $con->prepare("SELECT * FROM periodes WHERE annee_scolaire_id = :annee_id");
        $stmt_periodes->execute(['annee_id' => $annee['id']]);
        $periodes = $stmt_periodes->fetchAll();

        // Données pour le graphique (Genre)
        $stmt_genre = $con->prepare("SELECT genre, COUNT(*) as total FROM eleves WHERE annee_id = :annee_id AND ecole_id = :ecole_id GROUP BY genre");
        $stmt_genre->execute(['annee_id' => $annee['id'], 'ecole_id' => $ecole_id]);
        $stats_genre = $stmt_genre->fetchAll();
    }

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
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
    <?php require_once('./navbar-sidebar.php') ?>
    
    <style>
        .widget-stat.card {
            border: none;
            border-radius: 20px;
            transition: all 0.3s ease;
            overflow: hidden;
        }
        .widget-stat.card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1) !important;
        }
        .card.bg-primary { background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%) !important; }
        .card.bg-warning { background: linear-gradient(135deg, #ff9f1c 0%, #f77f00 100%) !important; }
        .card.bg-secondary { background: linear-gradient(135deg, #7209b7 0%, #560bad 100%) !important; }
        .card.bg-info { background: linear-gradient(135deg, #4cc9f0 0%, #4895ef 100%) !important; }
        
        .media-body p {
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.75rem;
            opacity: 0.9;
        }
        .media-body h3 {
            font-weight: 800;
            font-size: 1.8rem;
            margin-top: 5px;
        }
        .widget-stat .media span {
            background: rgba(255, 255, 255, 0.2);
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            font-size: 1.5rem;
        }
    </style>

    <div class="content-body">
        <div class="container-fluid">
            <!-- Statistiques générales -->
            <div class="row mb-4">
                <div class="col-xl-3 col-xxl-3 col-sm-6">
                    <div class="widget-stat card bg-primary shadow-sm">
                        <div class="card-body">
                            <div class="media align-items-center">
                                <span class="mr-3 text-white">
                                    <i class="la la-users"></i>
                                </span>
                                <div class="media-body text-white">
                                    <p class="mb-0">Total Élèves</p>
                                    <h3 class="text-white mb-0"><?php echo $total_eleves ?? 0; ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-xxl-3 col-sm-6">
                    <div class="widget-stat card bg-warning shadow-sm">
                        <div class="card-body">
                            <div class="media align-items-center">
                                <span class="mr-3 text-white">
                                    <i class="la la-user-tie"></i>
                                </span>
                                <div class="media-body text-white">
                                    <p class="mb-0">Enseignants</p>
                                    <h3 class="text-white mb-0"><?php echo $total_enseignants ?? 0; ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-xxl-3 col-sm-6">
                    <div class="widget-stat card bg-secondary shadow-sm">
                        <div class="card-body">
                            <div class="media align-items-center">
                                <span class="mr-3 text-white">
                                    <i class="la la-graduation-cap"></i>
                                </span>
                                <div class="media-body text-white">
                                    <p class="mb-0">Total Classes</p>
                                    <h3 class="text-white mb-0"><?php echo $total_classes ?? 0; ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-xxl-3 col-sm-6">
                    <div class="widget-stat card bg-info shadow-sm">
                        <div class="card-body">
                            <div class="media align-items-center">
                                <span class="mr-3 text-white">
                                    <i class="la la-calendar-check"></i>
                                </span>
                                <div class="media-body text-white">
                                    <p class="mb-0">Année Scolaire</p>
                                    <h3 class="text-white mb-0"><?php echo htmlspecialchars($annee['annee'] ?? ''); ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mb-4">
                <!-- Graphique Répartition -->
                <div class="col-xl-6 col-xxl-6 col-md-12">
                    <div class="card shadow-sm border-0" style="border-radius: 20px;">
                        <div class="card-header border-0 pb-0">
                            <h4 class="card-title" style="font-weight: 700;">Répartition des Élèves (Genre)</h4>
                        </div>
                        <div class="card-body">
                            <canvas id="genreChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Info École -->
                <div class="col-xl-6 col-xxl-6 col-md-12">
                    <div class="card shadow-sm border-0" style="border-radius: 20px;">
                        <div class="card-header border-0 pb-0">
                            <h4 class="card-title" style="font-weight: 700;">Informations de l'École</h4>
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
                                        <p class="mb-0"><i class="la la-info-circle mr-2"></i> Bienvenue dans votre espace de gestion administrative.</p>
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
                                                        <span class="badge badge-success">Active</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-light">Inactive</span>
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
        </div>
    </div>

    <?php require_once('./include/scriptjs.php') ?>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var ctx = document.getElementById('genreChart').getContext('2d');
            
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