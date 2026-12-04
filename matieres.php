<?php
session_start();
require_once('./session.php');
require_once('./function_call.php');

// Fonction pour nettoyer les entrées
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Initialisation des variables
$all_niveau = [];
$all_periode = [];
$all_classe = [];
$niveau = isset($_GET['niveau']) ? cleanInput($_GET['niveau']) : '';
$message = '';

try {
    // Récupération des niveaux
    $sql = "SELECT * FROM nivaux";
    $stmt = $con->prepare($sql);
    $stmt->execute();
    $all_niveau = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupération des périodes
    $sql = "SELECT * FROM periodes";
    $stmt = $con->prepare($sql);
    $stmt->execute();
    $all_periode = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Traitement de la suppression d'une matière
    if (isset($_POST['delete_matiere']) && isset($_POST['matiere_id'])) {
        $matiere_id = cleanInput($_POST['matiere_id']);
        
        // Vérification de l'existence de la matière
        $check_sql = "SELECT id FROM matieres WHERE id = ?";
        $check_stmt = $con->prepare($check_sql);
        $check_stmt->execute([$matiere_id]);
        
        if ($check_stmt->rowCount() > 0) {
            $sql_delete = "DELETE FROM matieres WHERE id = ?";
            $stmt_delete = $con->prepare($sql_delete);
            
            if ($stmt_delete->execute([$matiere_id])) {
                // Utilisation de $_SESSION pour les messages flash
                $_SESSION['success_message'] = "La matière a été supprimée avec succès.";
            } else {
                $_SESSION['error_message'] = "Erreur lors de la suppression de la matière.";
            }
        }
        
        // Redirection avec conservation des paramètres
        $redirect_url = 'matieres.php?';
        if (!empty($niveau)) {
            $redirect_url .= 'niveau=' . urlencode($niveau) . '&';
        }
        $redirect_url .= 'matiere_call=1';
        
        header("Location: " . $redirect_url);
        exit();
    }

    // Récupération des classes si un niveau est sélectionné
    if (isset($_GET['matiere_call']) && !empty($niveau)) {
        $sql = "SELECT nc.id as classe_id, nc.nom as nom 
                FROM niveau_classes nc
                JOIN nivaux n ON nc.niveau_id = n.id
                WHERE nc.niveau_id = ?";
        $stmt = $con->prepare($sql);
        $stmt->execute([$niveau]);
        $all_classe = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($all_classe)) {
            $message = 'Aucune classe trouvée pour ce niveau.';
        }
    }
} catch (PDOException $e) {
    $message = "Une erreur est survenue : " . $e->getMessage();
    // Log l'erreur dans un fichier de log
    error_log($e->getMessage());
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
    <?php require_once('./link.php') ?>
</head>
<body>
    <?php require_once('./navbar-sidebar.php') ?>

    <!-- Content body start -->
    <div class="content-body">
        <div class="container-fluid">
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?php 
                        echo $_SESSION['success_message']; 
                        unset($_SESSION['success_message']);
                    ?>
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?php 
                        echo $_SESSION['error_message']; 
                        unset($_SESSION['error_message']);
                    ?>
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            <?php endif; ?>

            <div class="col-xl-12 col-xxl-12 col-sm-12">
                <div class="card h-25">
                    <div class="card-header">
                        <h5 class="card-title">Voir les matières</h5>
                    </div>
                    <div class="card-body">
                        <form id="classeForm" method="GET">
                            <div class="row">
                                <div class="col-lg-4 col-md-4 col-sm-12">
                                    <div class="form-group">
                                        <label class="form-label">Niveau</label>
                                        <select class="form-control" name="niveau">
                                            <option selected disabled>Collège/Lycée</option>
                                            <?php foreach ($all_niveau as $nivaux): ?>
                                                <option value="<?= htmlspecialchars($nivaux['id']) ?>" 
                                                        <?= $niveau == $nivaux['id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($nivaux['type_niveau']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-center align-items-lg-center w-100 col-lg-4 col-md-4 col-sm-12 mt-2">
                                    <button type="submit" name="matiere_call" class="btn btn-primary btn-rounded px-5 btn-lg">
                                        Voir les matières
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <?php if (!empty($all_classe)): ?>
                <div class="row">
                    <?php foreach ($all_classe as $classe): ?>
                        <div class="col-xl-6 col-xxl-6 col-sm-12">
                            <div class="card">
                                <div class="card-header border-bottom d-flex justify-content-center align-items-center">
                                    <h3><?= htmlspecialchars($classe['nom']) ?></h3>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <ul>
                                            <?php 
                                            $classe_id = $classe['classe_id'];
                                            $sql = "SELECT 
                                                m.id as matiere_id, 
                                                m.nom as nom_matiere,
                                                m.coefficient as coef
                                                FROM matieres m
                                                INNER JOIN nivaux n ON m.niveau = n.id
                                                WHERE m.niveau_classe_id = ? 
                                                AND m.niveau = ?
                                                ORDER BY m.nom ASC";
                                            $stmt = $con->prepare($sql);
                                            $stmt->execute([$classe_id, $niveau]);
                                            $matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                            foreach ($matieres as $matiere): 
                                            ?>
                                                <li class="mb-2">
                                                    <i class="fa fa-file-powerpoint-o"></i>  
                                                    <?= htmlspecialchars($matiere['nom_matiere']) ?>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" 
                                                               name="matiere_id" 
                                                               value="<?= htmlspecialchars($matiere['matiere_id']) ?>">
                                                        <button type="submit" 
                                                                name="delete_matiere" 
                                                                class="btn text-danger btn-sm"
                                                                onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette matière ?')"
                                                                style="padding: 2px 8px; margin-left: 10px;">
                                                            <i class="fa fa-times "></i>
                                                        </button>
                                                    </form>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($message)): ?>
                <div class="alert alert-info">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php require_once('./footer.php') ?>
    <?php require_once('./scriptjs.php') ?>
</body>
</html>