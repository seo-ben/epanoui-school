<?php
session_start();
require_once('./session.php');

// Get the list of levels, filières, semesters, and matières
$sql_levels = "SELECT id, niveau FROM niveaux";
$sql_filiere = "SELECT id, nom FROM filieres";
$sql_semesters = "SELECT id, semestre FROM semestres";

$niveau_id = isset($_GET['niveau_id']) ? $_GET['niveau_id'] : "";
$filiere_id = isset($_GET['filiere_id']) ? $_GET['filiere_id'] : "";
$semestre_id = isset($_GET['semestre_id']) ? $_GET['semestre_id'] : "";
$matiere_id = isset($_GET['matiere_id']) ? $_GET['matiere_id'] : "";
$type = isset($_GET['type']) ? $_GET['type'] : "";

try {
    $stmt_levels = $con->prepare($sql_levels);
    $stmt_levels->execute();
    $all_niveau = $stmt_levels->fetchAll(PDO::FETCH_ASSOC);

    $stmt_filiere = $con->prepare($sql_filiere);
    $stmt_filiere->execute();
    $filieres = $stmt_filiere->fetchAll(PDO::FETCH_ASSOC);

    $stmt_semesters = $con->prepare($sql_semesters);
    $stmt_semesters->execute();
    $semesters = $stmt_semesters->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}

// Fetch the matières based on selected niveau, filiere, and semestre
$matieres = [];
if (isset($_GET['afficher-matiere'])) {
    $sql_matiere = "SELECT matieres.id as id, matieres.nom_matiere 
                    FROM matieres
                    JOIN niveaux ON niveaux.id = matieres.niveau_id
                    JOIN semestres ON semestres.id = matieres.semestre_id
                    JOIN matiere_filiere ON matieres.id = matiere_filiere.matiere_id
                    JOIN filieres ON filieres.id = matiere_filiere.filiere_id
                    WHERE matieres.niveau_id = ? AND 
                          matiere_filiere.filiere_id = ? AND 
                          matieres.semestre_id = ?";
    $stmt_matiere = $con->prepare($sql_matiere);
    $stmt_matiere->execute([$niveau_id, $filiere_id, $semestre_id]);
    $matieres = $stmt_matiere->fetchAll(PDO::FETCH_ASSOC);
}

if (isset($_POST['modifier_note'])) {
    $type = isset($_POST['type']) ? $_POST['type'] : '';
    $notes = isset($_POST['notes']) ? $_POST['notes'] : '';

    if (!empty($type) AND !empty($matiere_id)) {
        foreach ($notes as $etudiant_id => $note) {
            $note = str_replace(',', '.', $note);


            // Requête de mise à jour des notes
            $sql = "UPDATE notes SET note = ? 
                    WHERE etudiant_id = ? AND matiere_id = ? AND filiere_id = ? AND niveau_id = ? AND type_note = ?";
            $stmt = $con->prepare($sql);
            $stmt->execute([$note, $etudiant_id, $matiere_id, $filiere_id, $niveau_id, $type]);
 
        }
        $success = "Les notes ont été modifiées avec succès.";
    } else {
        $success = "Veuillez vérifier le type de note ou les notes saisies.";
    }

}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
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
    <div class="content-body">
        <div class="container-fluid">
            <div class="row page-titles mx-0">
                <div class="col-sm-6 p-md-0">
                    <div class="welcome-text">
                        <h4>Gestion des Note</h4>
                    </div>
                </div>
                <div class="col-sm-6 p-md-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="./index.php">Home</a></li>
                        <li class="breadcrumb-item active"><a href="./modifier-note.php">Modification des note</a></li>
                    </ol>
                </div>
            </div>
            
            
            <div class="row">
                <div class="col-md-12">
                    <form method="GET" action="">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="niveau">Niveau</label>
                                    <select name="niveau_id" id="niveau" class="form-control">
                                        <option selected disabled>Sélectionner le niveau</option>
                                        <?php foreach ($all_niveau as $niveau) { ?>
                                            <option value="<?= $niveau['id']; ?>" <?= $niveau_id == $niveau['id'] ? 'selected' : '' ?>><?= $niveau['niveau']; ?></option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="filiere">Filière</label>
                                    <select name="filiere_id" id="filiere" class="form-control">
                                        <option selected disabled>Choisir la filière</option>
                                        <?php foreach ($filieres as $filiere): ?>
                                            <option value="<?= $filiere['id'] ?>" <?= $filiere_id == $filiere['id'] ? 'selected' : '' ?>><?= htmlspecialchars($filiere['nom']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="semestre">Semestre</label>
                                    <select name="semestre_id" id="semestre" class="form-control">
                                        <option selected disabled>Choisir le semestre</option>
                                        <?php foreach ($semesters as $semester): ?>
                                            <option value="<?= $semester['id'] ?>" <?= $semestre_id == $semester['id'] ? 'selected' : '' ?>><?= htmlspecialchars($semester['semestre']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3 d-flex justify-content-center align-items-center pt-2">
                                <button type="submit" class="btn btn-primary" name="afficher-matiere">Afficher les matières</button>
                            </div>
                        </div>
                    </form>

                    <form action="" method="GET">
                        <input type="hidden" name="niveau_id" value="<?= htmlspecialchars($niveau_id) ?>">
                        <input type="hidden" name="filiere_id" value="<?= htmlspecialchars($filiere_id) ?>">
                        <input type="hidden" name="semestre_id" value="<?= htmlspecialchars($semestre_id) ?>">
                        
                        <div class="row mt-4">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="matiere">Matière</label>
                                    <select name="matiere_id" id="matiere" class="form-control">
                                        <option selected disabled>Choisir la matière</option>
                                        <?php foreach ($matieres as $matiere): ?>
                                            <option value="<?= $matiere['id'] ?>" <?= isset($matiere['id']) && $matiere_id == $matiere['id'] ? 'selected' : '' ?>><?= htmlspecialchars($matiere['nom_matiere']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="type_note">Type</label>
                                    <select name="type" id="type_note" class="form-control">
                                        <option selected disabled>Choisir le type</option>
                                        <option value="projet" <?= $type == 'projet' ? 'selected' : '' ?>>Projet</option>
                                        <option value="devoir" <?= $type == 'devoir' ? 'selected' : '' ?>>Devoir</option>
                                        <option value="examen" <?= $type == 'examen' ? 'selected' : '' ?>>Examen</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3 d-flex justify-content-center align-items-center pt-1">
                                <button type="submit" class="btn btn-primary mt-1" name="afficher-devoir-examen">Afficher le sujet</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <?php if (isset($success)) : ?>
                <div class="alert alert-success text-dark mt-4">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif ?>
            <!-- Display students and their existing grades for modification -->
            <?php if (isset($_GET['afficher-devoir-examen'])): ?>
                <?php
                // Fetch existing notes
                $sql_sujet = "SELECT assignations.files_type
                                 FROM assignations
                                 JOIN matieres ON matieres.id = assignations.matiere_id
                                 JOIN niveaux ON niveaux.id = assignations.niveau_id
                                 JOIN filieres ON filieres.id = assignations.filiere_id
                                 WHERE assignations.filiere_id = ? AND assignations.niveau_id = ? AND assignations.matiere_id = ? AND assignations.type = ?";
                $stmt_sujet = $con->prepare($sql_sujet);
                $stmt_sujet->execute([$filiere_id,$niveau_id,$matiere_id,$type]);
                $sujet = $stmt_sujet->fetch(PDO::FETCH_ASSOC);
                ?>
                <?php if (!empty($sujet)): ?>
                    <div class="row mt-4">
                        <div class="col-md-12 h-100">
                            
                            <div class=" d-flex justify-content-center align-content-center ">
                                <h4 class="form-label p-2 d-flex justify-content-center align-items-center pt-3"><?= pathinfo($sujet['files_type'],PATHINFO_FILENAME) ?> </h4>
                            </div>
                            <div class=" d-flex justify-content-center align-content-center ">
                                <a href="../uploads/sujet/<?= $sujet['files_type'] ?>" download="<?= $sujet['files_type'] ?>" class="btn btn-warning p-2 d-flex justify-content-center align-items-center" style="width: 250px;" ><h3 class=""><i class=" h-100 la la-download text-white rounded mx-2 d-flex justify-content-center align-items-center" > </i></h3>DONWLOAD</a>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="d-flex justify-content-center align-items-center h-25 pt-2">
                        <h3>Pas de sujet</h3>
                    </div>
                <?php endif; ?>
            <?php endif ?>
        </div>
    </div>
    <?php require_once('./footer.php') ?>
    <?php require_once('../scriptjs.php') ?>

</body>
</html>
