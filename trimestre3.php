<?php
session_start();
require_once('./session.php');


?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification des bulletins - Trimestre 3</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <?php require_once('./link.php') ?>
    <style>
    .card {
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        transition: 0.3s;
        border-radius: 10px;
    }

    .card:hover {
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
    }

    .header-container {
        background-color: #f8f9fa;
        padding: 20px 0;
        margin-bottom: 30px;
        border-bottom: 1px solid #e9ecef;
    }

    .result-container {
        min-height: 300px;
        margin-bottom: 30px;
    }

    .badge-success {
        background-color: #28a745;
    }

    .badge-warning {
        background-color: #ffc107;
        color: #212529;
    }

    .action-btn {
        width: 100%;
    }

    .footer {
        margin-top: 30px;
        padding: 20px 0;
        background-color: #f8f9fa;
        border-top: 1px solid #e9ecef;
    }

    .log-entry {
        padding: 8px;
        border-left: 4px solid #007bff;
        margin-bottom: 5px;
        background-color: #f8f9fa;
    }

    .log-entry.success {
        border-left: 4px solid #28a745;
    }

    .log-entry.warning {
        border-left: 4px solid #ffc107;
    }

    .log-entry.error {
        border-left: 4px solid #dc3545;
    }
    </style>
</head>

<body>
    <?php require_once('./navbar-sidebar.php'); ?>

    <?php
    // Initialiser les variables
    $logs = [];
    $bulletins_crees = 0;
    $total_eleves = 0;
    $execution_time = 0;
    $executed = false;

    // Fonction pour ajouter un message au log
    function addLog($message, $type = 'info')
    {
        global $logs;
        $logs[] = ['message' => $message, 'type' => $type];
    }

    // Traitement si le formulaire est soumis
    if (isset($_POST['verify_bulletins'])) {
        $executed = true;
        $start_time = microtime(true);

        try {

            // Récupérer l'année scolaire actuelle
            $stmt = $con->query("SELECT id FROM annees_scolaires WHERE statut = 1");
            $annee = $stmt->fetch();
            $annee_id = $annee['id'];

            // Récupérer l'ID du Trimestre 3
            $stmt = $con->prepare("SELECT id FROM periodes WHERE nom = 'Trimestre 3' AND annee_scolaire_id = ?");
            $stmt->execute([$annee_id]);
            $periode = $stmt->fetch();

            if (!$periode) {
                throw new Exception("Le Trimestre 3 n'a pas été trouvé pour l'année scolaire en cours.");
            }

            $Trimestre3_id = $periode['id'];

            // Récupérer tous les élèves du lycée
            $stmt = $con->prepare("
            SELECT e.id, e.nom, e.prenom, c.nom AS classe_nom
            FROM eleves e
            JOIN classes c ON e.classe_id = c.id
            JOIN nivaux n ON c.niveau_id = n.id
            WHERE n.type_niveau = 'Collège'
            AND e.annee_id = ?
        ");
            $stmt->execute([$annee_id]);
            $eleves = $stmt->fetchAll();

            $total_eleves = count($eleves);
            addLog("Nombre d'élèves du lycée trouvés: " . $total_eleves, "info");

            // Pour chaque élève, vérifier s'il a un bulletin pour le Trimestre 3
            $bulletins_crees = 0;

            foreach ($eleves as $eleve) {
                $stmt = $con->prepare("
                SELECT COUNT(*) AS count
                FROM bulletins
                WHERE eleve_id = ?
                AND periode_id = ?
                AND annee_id = ?
            ");
                $stmt->execute([$eleve['id'], $Trimestre3_id, $annee_id]);
                $result = $stmt->fetch();

                // Si l'élève n'a pas de bulletin pour le Trimestre 3, en créer un
                if ($result['count'] == 0) {
                    $stmt = $con->prepare("
                    INSERT INTO bulletins (
                        eleve_id,
                        periode_id,
                        annee_id,
                        moyenne_generale,
                        rang,
                        mention,
                        moy_min,
                        moy_max
                    ) VALUES (?, ?, ?, 0, NULL, 'Insuffisant', NULL, NULL)
                ");
                    $stmt->execute([$eleve['id'], $Trimestre3_id, $annee_id]);

                    addLog("Bulletin créé pour: " . $eleve['nom'] . " " . $eleve['prenom'] . " (Classe: " . $eleve['classe_nom'] . ")", "success");
                    $bulletins_crees++;
                }
            }

            addLog("Opération terminée. $bulletins_crees bulletins ont été créés pour le Trimestre 3.", "success");

        } catch (PDOException $e) {
            addLog("Erreur de base de données: " . $e->getMessage(), "error");
        } catch (Exception $e) {
            addLog("Erreur: " . $e->getMessage(), "error");
        }

        $execution_time = round(microtime(true) - $start_time, 2);
    }
    ?>
    <div class="content-body">
        <div class="container-fluid">

            <div class="header-container">
                <div class="container">
                    <div class="row">
                        <div class="col-md-12 text-center">
                            <h1><i class="fas fa-graduation-cap me-2"></i> Vérification des bulletins - Trimestre 3</h1>
                            <p class="lead">Cet outil vérifie et crée les bulletins manquants du Trimestre 3 pour les
                                élèves du
                                lycée</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="container">
                <div class="row">
                    <div class="col-md-4">
                        <div class="card mb-4">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fas fa-cogs me-2"></i> Actions</h5>
                            </div>
                            <div class="card-body">
                                <form method="post">
                                    <div class="mb-3">
                                        <label class="form-label">Lancer la vérification des bulletins</label>
                                        <p class="small text-muted">Cliquez sur le bouton ci-dessous pour vérifier les
                                            bulletins
                                            du Trimestre 3 pour tous les élèves du lycée.</p>
                                        <button type="submit" name="verify_bulletins"
                                            class="btn btn-primary action-btn">
                                            <i class="fas fa-check-circle me-2"></i> Vérifier et créer les bulletins
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <?php if ($executed): ?>
                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i> Résumé</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-flex justify-content-between mb-3">
                                    <span>Temps d'exécution:</span>
                                    <span class="badge bg-secondary"><?= $execution_time ?> secondes</span>
                                </div>
                                <div class="d-flex justify-content-between mb-3">
                                    <span>Total des élèves du lycée:</span>
                                    <span class="badge bg-primary"><?= $total_eleves ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-3">
                                    <span>Bulletins créés:</span>
                                    <span class="badge bg-success"><?= $bulletins_crees ?></span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>Élèves avec bulletin existant:</span>
                                    <span class="badge bg-info"><?= $total_eleves - $bulletins_crees ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-8">
                        <div class="card result-container">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><i class="fas fa-terminal me-2"></i> Journal d'exécution</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!$executed): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-clipboard-list fa-4x text-muted mb-3"></i>
                                    <p>Les résultats de l'exécution s'afficheront ici.</p>
                                    <p class="text-muted small">Cliquez sur le bouton "Vérifier et créer les bulletins"
                                        pour
                                        commencer.</p>
                                </div>
                                <?php else: ?>
                                <?php if (empty($logs)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-info-circle fa-4x text-muted mb-3"></i>
                                    <p>Aucune information n'a été enregistrée pendant l'exécution.</p>
                                </div>
                                <?php else: ?>
                                <div class="logs-container">
                                    <?php foreach ($logs as $log): ?>
                                    <div class="log-entry <?= $log['type'] ?>">
                                        <?php
                                                    $icon = 'info-circle';
                                                    switch ($log['type']) {
                                                        case 'success':
                                                            $icon = 'check-circle';
                                                            break;
                                                        case 'warning':
                                                            $icon = 'exclamation-triangle';
                                                            break;
                                                        case 'error':
                                                            $icon = 'times-circle';
                                                            break;
                                                    }
                                                    ?>
                                        <i class="fas fa-<?= $icon ?> me-2"></i>
                                        <?= $log['message'] ?>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php require_once('./scriptjs.php') ?>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>