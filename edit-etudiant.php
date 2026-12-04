<?php
session_start();
require_once('./session.php');
require_once('./function_call.php');

// Récupérer l'ID de l'élève depuis l'URL
$eleve_id = isset($_GET['id']) ? $_GET['id'] : null;

if (!$eleve_id) {
    header('Location: liste_eleves.php');
    exit();
}

// Récupérer tous les classes
$sql = "SELECT * FROM classes";
$stmt = $con->prepare($sql);
$stmt->execute();
$all_classe = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer l'année scolaire active
$sql = "SELECT id FROM annees_scolaires WHERE statut = 1";
$stmt = $con->prepare($sql);
$stmt->execute();
$annee = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer les informations de l'élève
$sql = "SELECT * FROM eleves WHERE id = ?";
$stmt = $con->prepare($sql);
$stmt->execute([$eleve_id]);
$eleve = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$eleve) {
    header('Location: liste_eleves.php');
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $nom = input_securite(capitalizeFirstLetter($_POST['nom'])) ?? "";
    $prenom = input_securite(capitalizeFirstLetter($_POST['prenom'])) ?? "";
    $date_naissance = input_securite($_POST['date_naissance']) ?? "";
    $genre = $_POST['sexe'] ?? "";
    $classe_id = $_POST['classe_id'] ?? "";
    $annee_id = $annee['id'];

    if (empty($nom) OR empty($prenom) OR empty($classe_id)) {
        $erreur = 'Veuillez remplir tous les champs';
    } else {
        // Vérifier si un autre élève a déjà le même nom et prénom dans la même classe (excluant l'élève actuel)
        $verificate_prenom = "SELECT nom, prenom, classe_id FROM eleves WHERE classe_id = ? AND nom = ? AND prenom = ? AND id != ?";
        $verify = $con->prepare($verificate_prenom);
        $verify->execute([$classe_id, $nom, $prenom, $eleve_id]);    
        $all_prenom = $verify->fetchAll(PDO::FETCH_ASSOC);

        if (count($all_prenom) == 0) {
            $update = $con->prepare("UPDATE eleves SET 
                nom = ?,
                prenom = ?,
                genre = ?,
                date_naissance = ?,
                classe_id = ?,
                annee_id = ?
                WHERE id = ?");
                
            $update->execute([
                $nom,
                $prenom,
                $genre,
                $date_naissance,
                $classe_id,
                $annee_id,
                $eleve_id
            ]);
            
            $response = "Informations de l'élève modifiées avec succès";
            header('Location: ./all-students.php');
        } else {
            $erreur = 'L\'étudiant '.$nom.' '.$prenom.' est déjà inscrit dans cette classe';
        }
    }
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
    
    <div class="content-body">
        <div class="container-fluid">            
            <div class="row">
                <div class="col-xl-12 col-xxl-12 col-sm-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title">Modifier les informations de l'élève</h5>
                        </div>
                        
                        <?php if(isset($erreur)){ ?>
                            <div class="d-flex justify-content-center align-content-center">
                                <div class="alert alert-warning alert-dismissible alert-alt fade show font-weight-bold text-black">
                                    <button type="button" class="close h-100 border-0" data-dismiss="alert" aria-label="Close">
                                        <span><i class="mdi mdi-close"></i></span>
                                    </button>
                                    <strong>Erreur!</strong> <?= $erreur ?> .
                                </div>
                            </div>
                        <?php } elseif(isset($response)) { ?>
                            <div class="d-flex justify-content-center align-content-center">
                                <div class="alert alert-success alert-dismissible alert-alt fade show font-weight-bold text-black">
                                    <button type="button" class="close h-100 border-0" data-dismiss="alert" aria-label="Close">
                                        <span><i class="mdi mdi-close"></i></span>
                                    </button>
                                    <?= $response ?> .
                                </div>
                            </div>
                        <?php } ?>
                            
                        <div class="card-body">
                            <form action="" method="post">
                                <div class="row">
                                    <div class="col-lg-6 col-md-6 col-sm-12">
                                        <div class="form-group">
                                            <label class="form-label">Nom de l'étudiant</label>
                                            <input type="text" class="form-control" name="nom" value="<?= $eleve['nom'] ?>">
                                        </div>
                                    </div>
                                    <div class="col-lg-6 col-md-6 col-sm-12">
                                        <div class="form-group">
                                            <label class="form-label">Prénom de l'étudiant</label>
                                            <input type="text" class="form-control" name="prenom" value="<?= $eleve['prenom'] ?>">
                                        </div>
                                    </div>
                                    <div class="col-lg-6 col-md-6 col-sm-12">
                                        <div class="form-group">
                                            <label class="form-label">Date de naissance</label>
                                            <input name="date_naissance" type="date" class="date form-control" value="<?= $eleve['date_naissance'] ?>">
                                        </div>
                                    </div>
                                    
                                    <div class="col-lg-6 col-md-6 col-sm-12">
                                        <div class="form-group">
                                            <label class="form-label">Genre</label>
                                            <select class="form-control border" name="sexe">
                                                <option disabled>Genre</option>
                                                <option value="Masculin" <?= $eleve['genre'] == 'Masculin' ? 'selected' : '' ?>>Masculin</option>
                                                <option value="Féminin" <?= $eleve['genre'] == 'Féminin' ? 'selected' : '' ?>>Féminin</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <div class="col-lg-6 col-md-6 col-sm-12">
                                        <div class="form-group">
                                            <label class="form-label">Classe</label>
                                            <select class="form-control border" name="classe_id" id="classeSelect">
                                                <option disabled>Sélectionner la classe</option>
                                                <?php foreach ($all_classe as $classe) { ?>
                                                    <option value="<?= $classe['id'] ?>" <?= $eleve['classe_id'] == $classe['id'] ? 'selected' : '' ?>>
                                                        <?= $classe['nom'] ?>
                                                    </option>
                                                <?php } ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-lg-12 col-md-12 col-sm-12 d-flex justify-content-center align-items-center">
                                        <button type="submit" class="btn btn-primary w-50 font-weight-bolder" style="height: 40px;">Modifier</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php require_once('./footer.php') ?>
    <?php require_once('./scriptjs.php') ?>

    <style>
        .form-control {
            border: 1px solid black;
            height: 35px;
        }
        .form-label {
            color: black;
        }
    </style>
</body>
</html>