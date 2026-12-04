<?php
session_start();
require_once('./session.php');
require_once('./function_call.php');

// Récupérer l'année scolaire active
$sql = "SELECT id, annee FROM annees_scolaires WHERE statut = 1 LIMIT 1";
$stmt = $con->prepare($sql);
$stmt->execute();
$annee = $stmt->fetch(PDO::FETCH_ASSOC);
$annee_id = $annee['id'] ?? null;
$annee_nom = $annee['annee'] ?? '';

if (!$annee_id) {
    die("Aucune année scolaire active trouvée.");
}

// Récupérer toutes les périodes de l'année active pour les modals
$stmt = $con->prepare("SELECT id, nom FROM periodes WHERE annee_scolaire_id = ? ORDER BY nom");
$stmt->execute([$annee_id]);
$all_periodes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Séparer Trimestres et Semestres
$trimestres = array_filter($all_periodes, function($p) { return strpos($p['nom'], 'Trimestre') !== false; });
$semestres = array_filter($all_periodes, function($p) { return strpos($p['nom'], 'Semestre') !== false; });
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Epanoui - Statistiques</title>
    <?php require_once('./link.php'); ?>
    
    <style>
        .content-body { padding: 40px 0; background: #f8f9ff; min-height: 80vh; }
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            height: 100%;
            border: 1px solid #eee;
        }
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(102, 115, 252, 0.1);
            border-color: #4e5af2;
        }
        .stats-icon {
            width: 80px;
            height: 80px;
            background: #f0f2ff;
            color: #4e5af2;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin: 0 auto 20px;
        }
        .btn-stats {
            width: 100%;
            padding: 12px;
            font-weight: 600;
            border-radius: 10px;
            margin-top: 15px;
        }
        .modal-content { border-radius: 20px; border: none; }
        .periode-item {
            padding: 15px;
            border: 2px solid #f0f2ff;
            border-radius: 12px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .periode-item:hover {
            background: #f0f2ff;
            border-color: #4e5af2;
            color: #4e5af2;
        }
        .badge-type { font-size: 10px; text-transform: uppercase; letter-spacing: 1px; }
    </style>
</head>
<body>
    <?php require_once('./navbar-sidebar.php'); ?>

    <div class="content-body">
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-md-8 text-center mb-5">
                    <h2 class="font-weight-bold">Centre de Statistiques</h2>
                    <p class="text-muted">Analyse des performances pour l'année <?= htmlspecialchars($annee_nom) ?></p>
                </div>
            </div>

            <div class="row justify-content-center">
                <!-- Statistiques Globales -->
                <div class="col-md-4 mb-4">
                    <div class="stats-card">
                        <div class="stats-icon">
                            <i class="la la-chart-bar"></i>
                        </div>
                        <h3>Globales</h3>
                        <p class="text-muted">Tableau récapitulatif G/F/T de toutes les classes.</p>
                        <button type="button" class="btn btn-outline-primary btn-stats" data-toggle="modal" data-target="#globalModal">
                            Consulter les classements
                        </button>
                    </div>
                </div>

                <!-- Statistiques par Période -->
                <div class="col-md-4 mb-4">
                    <div class="stats-card">
                        <div class="stats-icon">
                            <i class="la la-calendar-check"></i>
                        </div>
                        <h3>Par Période</h3>
                        <p class="text-muted">Résultats détaillés par matière pour chaque classe.</p>
                        <button type="button" class="btn btn-primary btn-stats" data-toggle="modal" data-target="#periodeModal">
                            Choisir une période
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Sélection Période (Détaillées) -->
    <div class="modal fade" id="periodeModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title font-weight-bold">Statistiques Détaillées</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small mb-4">Choisissez la période (Trimestre/Semestre) pour les rapports détaillés par matière.</p>
                    <?php renderPeriodeList($trimestres, $semestres, 'detail'); ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Sélection Période (Globales) -->
    <div class="modal fade" id="globalModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title font-weight-bold">Statistiques Globales</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small mb-4">Choisissez la période pour afficher le tableau récapitulatif global (Admis/Recalés).</p>
                    <?php renderPeriodeList($trimestres, $semestres, 'global'); ?>
                </div>
            </div>
        </div>
    </div>

    <?php 
    function renderPeriodeList($trimestres, $semestres, $mode) {
        if(!empty($trimestres)): ?>
            <label class="text-uppercase font-weight-bold small text-muted">Collège (Trimestres)</label>
            <?php foreach($trimestres as $p): ?>
                <div class="periode-item" onclick="viewStats(<?= $p['id'] ?>, '<?= $mode ?>')">
                    <span><?= htmlspecialchars($p['nom']) ?></span>
                    <i class="la la-arrow-right"></i>
                </div>
            <?php endforeach; ?>
        <?php endif;

        if(!empty($semestres)): ?>
            <div class="mt-4">
                <label class="text-uppercase font-weight-bold small text-muted">Lycée (Semestres)</label>
                <?php foreach($semestres as $p): ?>
                    <div class="periode-item" onclick="viewStats(<?= $p['id'] ?>, '<?= $mode ?>')">
                        <span><?= htmlspecialchars($p['nom']) ?></span>
                        <i class="la la-arrow-right"></i>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif;
    }
    ?>

    <?php require_once('./footer.php'); ?>
    <?php require_once('./scriptjs.php'); ?>

    <script>
        function viewStats(id, mode) {
            let anneeId = "<?= $annee_id ?>";
            let url = "";
            
            if(mode === 'detail') {
                // Determine if it's a semester or trimester based on name (or just pass both for safety)
                url = "./src/statistique.php?annee_id=" + anneeId + "&periode_id=" + id;
            } else {
                url = "./src/statistiqueclasse.php?annee_id=" + anneeId + "&periode_id=" + id;
            }
            
            window.location.href = url;
        }
    </script>
</body>
</html>