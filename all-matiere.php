<?php 
session_start();
require_once('./session.php');
require_once('./function_call.php');    

// Récupérer tous les niveaux    
$sql = "SELECT * FROM niveaux";    
$stmt = $con->prepare($sql);    
$stmt->execute();    
$all_niveau = $stmt->fetchAll(PDO::FETCH_ASSOC);

$sql = "SELECT * FROM semestres";    
$stmt = $con->prepare($sql);    
$stmt->execute();    
$all_semestre = $stmt->fetchAll(PDO::FETCH_ASSOC);

$niveau_id = '';    

if (isset($_GET['matiere_call'])) {    
    $niveau = isset($_GET['niveau']) ? $_GET['niveau'] : '';

    if (!empty($niveau)) {
        // Récupérer les filières selon le niveau sélectionné
        $sql = "SELECT filieres.id as filiere_id, filieres.nom as nom 
                FROM filieres
                JOIN filiere_niveau ON filiere_niveau.filiere_id = filieres.id
                WHERE filiere_niveau.niveau_id = ?";
        $stmt = $con->prepare($sql);
        $stmt->execute([$niveau]);
        $all_filiere = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $response = 'Veuillez sélectionner un niveau.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="shortcut icon" href="favicon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png">
    <link rel="icon" type="image/png" href="/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
    <?php require_once('../link.php') ?>
</head>
<body>
<?php require_once('./navbar-sidebar.php') ?>

    <!-- Content body start -->
    <div class="content-body">
        <div class="container-fluid">
            <div class="col-xl-12 col-xxl-12 col-sm-12">
                <div class="car">
                    <div class="card-header">
                        <h5 class="card-title">Voir les matières</h5>
                    </div>
                    <div class="card-body">
                        <form id="filiereForm" action="#" method="GET">
                            <div class="row">
                                <div class="col-lg-4 col-md-4 col-sm-12">
                                    <div class="form-group">
                                        <label class="form-label">Niveau</label>
                                        <select class="form-control" name="niveau">
                                            <option selected disabled>L'année</option>
                                            <?php foreach ($all_niveau as $niveaux) : ?>
                                                <option value="<?= $niveaux['id'] ?>" <?= isset($niveau) && $niveau == $niveaux['id'] ? 'selected' : '' ?>><?= $niveaux['niveau'] ?></option>
                                            <?php endforeach ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-center align-items-lg-center w-100 col-lg-4 col-md-4 col-sm-12 mt-2">
                                    <button type="submit" name="matiere_call" class="btn btn-primary btn-rounded px-5 btn-lg">Voir les matières</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <?php if (!empty($all_filiere)) : ?>
            <div class="row">
                <?php foreach ($all_filiere as $filiere) { ?>
                    <div class="col-xl-6 col-xxl-6 col-sm-12">
                        <div class="card">
                            <div class="card-header border-bottom d-flex justify-content-center align-items-center">
                                <h3 class=""><?= $filiere['nom'] ?></h3>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <?php 
                                    $filiere_id = $filiere['filiere_id'];
                                    foreach ($all_semestre as $semestre) {
                                        $semestre_id = $semestre['id'];
                                    ?>
                                        <div class="col-lg-6 col-md-6 col-sm-12 border-right">
                                            <div class="">
                                                <div class="card-header border-bottom">
                                                    <h4><?= $semestre['semestre'] ?></h4>
                                                </div>
                                                <div class="card-body">
                                                    <?php
                                                    // Afficher les matières pour la filière et le niveau sélectionnés
                                                    $sql = "SELECT 
                                                                matieres.id as matiere_id, 
                                                                matieres.nom_matiere as nom_matiere,
                                                                matieres.coefficient as coef
                                                            FROM matieres
                                                            INNER JOIN niveaux ON matieres.niveau_id = niveaux.id
                                                            INNER JOIN matiere_filiere ON matiere_filiere.matiere_id = matieres.id
                                                            INNER JOIN filieres ON matiere_filiere.filiere_id = filieres.id
                                                            WHERE matiere_filiere.filiere_id = ? AND matieres.semestre_id = ? AND niveaux.id = ?";
                                                    $stmt = $con->prepare($sql);
                                                    $stmt->execute([$filiere_id, $semestre_id, $niveau]);
                                                    $matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                                    
                                                    if (count($matieres) > 0) {
                                                        foreach ($matieres as $matiere) {
                                                    ?>
                                                            <div class=""><?= $matiere['nom_matiere'] ?></div>
                                                    <?php 
                                                        } 
                                                    } else {
                                                        echo "<div class='text-danger'>Aucune matière trouvée pour ce semestre.</div>";
                                                    }
                                                    ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <!-- Content body end -->
    <?php require_once('./footer.php') ?>
    <?php require_once('../scriptjs.php') ?>
</body>
</html>


                            