<?php
session_start();
require_once('./session.php');
require_once('./function_call.php');

// Fonction pour récupérer toutes les classes
function fetchClasses($con) {
    $query = "SELECT c.*, n.type_niveau as niveau_nom 
              FROM classes c 
              LEFT JOIN nivaux n ON c.niveau_id = n.id 
              ORDER BY CASE 
                  WHEN c.nom LIKE '6è%' THEN 1
                  WHEN c.nom LIKE '5è%' THEN 2
                  WHEN c.nom LIKE '4è%' THEN 3
                  WHEN c.nom LIKE '3è%' THEN 4
                  WHEN c.nom LIKE '2nd%' THEN 5
                  WHEN c.nom LIKE '1èr%' THEN 6
                  WHEN c.nom LIKE 'Tle%' THEN 7
              END,
              CASE 
                  WHEN c.nom LIKE '%S%' THEN 1
                  WHEN c.nom LIKE '%L%' THEN 2
                  ELSE 0
              END,
              c.nom";
    $stmt = $con->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fonction pour récupérer les élèves d'une classe
function fetchElevesParClasse($con, $classe_id) {
    $query = "SELECT eleves.id, eleves.matricule, eleves.nom, eleves.prenom, eleves.genre 
              FROM eleves 
              LEFT JOIN classes ON eleves.classe_id = classes.id
            LEFT JOIN annees_scolaires ON eleves.annee_id = annees_scolaires.id
              WHERE classe_id = ? AND annees_scolaires.statut = 1
              ORDER BY nom, prenom";
    $stmt = $con->prepare($query);
    $stmt->execute([$classe_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$classes = fetchClasses($con);
// Préparer un tableau pour stocker les élèves de chaque classe
$eleves_par_classe = [];
foreach ($classes as $classe) {
    $eleves_par_classe[$classe['id']] = fetchElevesParClasse($con, $classe['id']);
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" href="favicon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png">
    <link rel="icon" type="image/png" href="/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
    <?php require_once('./link.php'); ?>
    <title>Classes et Élèves</title>
</head>
<body>
    <?php require_once('./navbar-sidebar.php'); ?>

    <div class="content-body">
        <div class="container-fluid">
            <div class="row page-titles mx-0">
                <div class="col-sm-6 p-md-0">
                    <div class="welcome-text">
                        <h4>Liste des Fiche de notes</h4>
                    </div>
                </div>
                <div class="col-sm-6 p-md-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item">Home</li>
                        <li class="breadcrumb-item active">Classes</li>
                    </ol>
                </div>
            </div>

            <!-- Liste des classes -->
            <div class="row">
                <div class="col-lg-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Classes</h4>
                        </div>
                        <div class="card-body">
                            <div class="row classes-container">
                                <?php foreach ($classes as $classe): ?>
                                    <div class="col-md-4 mb-4">
                                        <div class="card">
                                            <div class="card-body">
                                                <h5 class="card-title"><?= htmlspecialchars($classe['nom']) ?></h5>
                                                <p class="card-text">Niveau: <?= htmlspecialchars($classe['niveau_nom']) ?></p>
                                                
                                                <a href="./src/note.php?classe_id=<?= $classe['id'] ?>" 
                                                   class="btn btn-secondary">
                                                    <i class="fa fa-file-pdf-o"></i> Fiche de note 
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                    
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php require_once('./footer.php'); ?>
    <?php require_once('./scriptjs.php'); ?>
</body>
</html>