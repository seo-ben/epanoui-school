<?php 
session_start();
require_once('./session.php');
require_once('./function_call.php');

if (!isset($_GET['id'])) {
    header('location: ./error.php');
    exit;
}

$id = $_GET['id'];

// Récupérer les informations du professeur
$sql = "SELECT * FROM enseignants WHERE id = ?";
$stmt = $con->prepare($sql);
$stmt->execute([$id]);
$prof = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$prof) {
    header('location: ./error.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nom = input_securite(capitalizeFirstLetter($_POST['nom'])); 
    $prenom = input_securite(capitalizeFirstLetter($_POST['prenom']));
    $telephone = input_securite($_POST['telephone']);
    $email = input_securite($_POST['email']);
    $genre = input_securite($_POST['sexe']);

    // Validation des champs
    if (empty($nom)) {
        $erreur = 'Veuillez remplir tous les champs obligatoires';
    } else {
        // Vérifier si un autre enseignant a déjà ce nom et prénom (sauf lui-même)
        $check_sql = "SELECT id FROM enseignants WHERE nom = ? AND prenom = ? AND id != ?";
        $check_stmt = $con->prepare($check_sql);
        $check_stmt->execute([$nom, $prenom, $id]);
        $existing = $check_stmt->fetch();

        if ($existing) {
            $erreur = "Un professeur avec ce nom et prénom existe déjà";
        } else {
            // Mettre à jour l'enseignant
            $update_sql = "UPDATE enseignants SET 
                nom = ?,
                prenom = ?,
                telephone = ?,
                email = ?,
                genre = ?
                WHERE id = ?";
            
            $update_stmt = $con->prepare($update_sql);
            $result = $update_stmt->execute([
                $nom,
                $prenom,
                $telephone,
                $email,
                $genre,
                $id
            ]);

            if ($result) {
                $response = 'Professeur mis à jour avec succès';
                header('location: ./all-professors.php');
                exit;
            } else {
                $erreur = "Erreur lors de la mise à jour du professeur";
            }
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
            <div class="row page-titles mx-0">
                <div class="col-sm-6 p-md-0">
                    <div class="welcome-text">
                        <h4>Modification du Professeur</h4>
                    </div>
                </div>
                <div class="col-sm-6 p-md-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="./index.php">Accueil</a></li>
                        <li class="breadcrumb-item active"><a href="./all-professors.php">Liste des Professeurs</a></li>
                    </ol>
                </div>
            </div>
            
            <div class="row">
                <div class="col-xl-12 col-xxl-12 col-sm-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title">Informations du professeur</h5>
                        </div>
                        <?php if(isset($erreur)){ ?>
                            <div class="d-flex justify-content-center align-content-center">
                                <div class="alert alert-warning alert-dismissible alert-alt fade show font-weight-bold text-black">
                                    <button type="button" class="close h-100 border-0" data-dismiss="alert" aria-label="Close">
                                        <span><i class="mdi mdi-close"></i></span>
                                    </button>
                                    <strong>Error!</strong> <?= $erreur ?>
                                </div>
                            </div>
                        <?php } ?>
                        <?php if(isset($response)){ ?>
                            <div class="d-flex justify-content-center align-content-center">
                                <div class="alert alert-success alert-dismissible alert-alt fade show font-weight-bold text-black">
                                    <button type="button" class="close h-100 border-0" data-dismiss="alert" aria-label="Close">
                                        <span><i class="mdi mdi-close"></i></span>
                                    </button>
                                    <strong>Success!</strong> <?= $response ?>
                                </div>
                            </div>
                        <?php } ?>
                        
                        <div class="card-body">
                            <form action="" method="post">
                                <div class="row">
                                    <div class="col-lg-6 col-md-6 col-sm-12">
                                        <div class="form-group">
                                            <label class="form-label">Nom du professeur</label>
                                            <input type="text" class="form-control" name="nom" 
                                                value="<?= htmlspecialchars($prof['nom']) ?>">
                                        </div>
                                    </div>
                                    <div class="col-lg-6 col-md-6 col-sm-12">
                                        <div class="form-group">
                                            <label class="form-label">Prenom du professeur</label>
                                            <input type="text" class="form-control" name="prenom" 
                                                value="<?= htmlspecialchars($prof['prenom']) ?>">
                                        </div>
                                    </div>
                                    <div class="col-lg-6 col-md-6 col-sm-12">
                                        <div class="form-group">
                                            <label class="form-label">Téléphone du professeur</label>
                                            <input type="text" class="form-control" name="telephone" 
                                                value="<?= htmlspecialchars($prof['telephone']) ?>">
                                        </div>
                                    </div>
                                    <div class="col-lg-6 col-md-6 col-sm-12">
                                        <div class="form-group">
                                            <label class="form-label">Email du professeur</label>
                                            <input type="email" class="form-control" name="email" 
                                                value="<?= htmlspecialchars($prof['email']) ?>">
                                        </div>
                                    </div>
                                    <div class="col-lg-6 col-md-6 col-sm-12">
                                        <div class="form-group">
                                            <label class="form-label">Genre</label>
                                            <select class="form-control border" name="sexe">
                                                <option value="">Sélectionnez le genre</option>
                                                <option value="masculin" <?= $prof['genre'] == 'masculin' ? 'selected' : '' ?>>Masculin</option>
                                                <option value="feminin" <?= $prof['genre'] == 'feminin' ? 'selected' : '' ?>>Féminin</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-lg-12 col-md-12 col-sm-12 d-flex justify-content-center align-items-center">
                                        <button type="submit" class="btn btn-primary w-50 font-weight-bolder" style="height: 40px;">
                                            Modifier
                                        </button>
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
        height: 40px;
    }
    .form-label {
        color: black;
    }
    </style>
</body>
</html>