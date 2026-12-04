<?php 
session_start();
require_once('./function_call.php');

if (!$_SESSION['user_id'] && !$_SESSION['user_type']) {
    header('location: ./');
}

$response = ['success' => false, 'message' => 'Verifier les champs'];

// Get categories
$stmt = $con->prepare("SELECT * FROM categories_matieres");
$stmt->execute();
$all_categorie = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get classes with their corresponding levels
$stmt = $con->prepare("
    SELECT c.id, c.nom, n.id as niveau_id, n.type_niveau 
    FROM niveau_classes c 
    JOIN nivaux n ON c.niveau_id = n.id
");
$stmt->execute();
$all_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $classe_id = isset($_POST['classe_id']) ? $_POST['classe_id'] : '';
        $nom_matiere = capitalizeFirstLetter(input_securite($_POST['nom_matiere']));
        $coef = input_securite($_POST['coef']);
        $categorie_id = isset($_POST['categorie']) ? $_POST['categorie'] : '';

        if (empty($classe_id) || empty($nom_matiere)) {
            $response['message'] = "Erreur: remplissez tous les champs";
        } else {
            // Get niveau_id from classes table
            $stmt = $con->prepare("SELECT niveau_id FROM niveau_classes WHERE id = ?");
            $stmt->execute([$classe_id]);
            $niveau = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Check if subject already exists for this class
            $stmt = $con->prepare("SELECT id FROM matieres WHERE nom = ? AND niveau_classe_id = ?");
            $stmt->execute([$nom_matiere, $classe_id]);
            
            if ($stmt->rowCount() == 0) {
                $stmt = $con->prepare("INSERT INTO matieres (nom, coefficient, niveau, niveau_classe_id, categorie_id) VALUES (?, ?, ?, ?, ?)");
                if ($stmt->execute([$nom_matiere, $coef, $niveau['niveau_id'], $classe_id, $categorie_id])) {
                    $response = ['success' => true, 'message' => "Matière insérée avec succès."];
                }
            } else {
                $response['message'] = "Cette matière existe déjà pour cette classe.";
            }
        }
        
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    } catch (Exception $e) {
        $response['message'] = 'Erreur -- : ' . $e->getMessage();
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="shortcut icon" href="favicon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png">
    <link rel="icon" type="image/png" href="/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
    <title>EPANOUI</title>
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
                            <h5 class="card-title">Ajouter une matière</h5>
                        </div>
                        <div class="card-body">
                            <form id="matiereForm" method="post">
                                <div class="row">
                                    <div class="col-lg-6 col-md-6 col-sm-12">
                                        <div class="form-group">
                                            <label class="form-label">Classe</label>
                                            <select class="form-control" name="classe_id" required>
                                                <option value="" selected disabled>Sélectionnez une classe</option>
                                                <?php foreach ($all_classes as $classe): ?>
                                                <option value="<?= htmlspecialchars($classe['id']) ?>"
                                                    data-niveau="<?= htmlspecialchars($classe['type_niveau']) ?>">
                                                    <?= htmlspecialchars($classe['nom']) ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-lg-6 col-md-6 col-sm-12">
                                        <div class="form-group">
                                            <label class="form-label">Catégorie</label>
                                            <select name="categorie" class="form-control" required>
                                                <option value="" selected disabled>
                                                    Scientifiques/Litteraires/Facultatives</option>
                                                <?php foreach($all_categorie as $categorie): ?>
                                                <option value="<?= htmlspecialchars($categorie['id']) ?>">
                                                    <?= htmlspecialchars($categorie['nom']) ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mt-3">
                                    <div class="col-lg-9 col-md-8">
                                        <div class="form-group ">
                                            <label class="form-label">Matière</label>
                                            <select class="form-control multi-select" style="height: 50px;" name="nom_matiere" required>
                                                <option selected disabled> Select</option>
                                                <option value="Mathematiques">Mathématique</option>
                                                <option value="Physique-Chimie">Physique-Chimie</option>
                                                <option value="PCT">PCT</option>
                                                <option value="SVT">SVT</option>
                                                <option value="Francais">Français</option>
                                                <option value="L.V 1 : Anglais">L.V 1 : Anglais</option>
                                                <option value="L.V 2 : Allemand">L.V 2 : Allemand</option>
                                                <option value="Philosophie">Philosophie</option>
                                                <option value="Histoire-Géographie">Histoire-Géographie</option>
                                                <option value="ECM">ECM</option>
                                                <option value="Espagnol">Espagnol</option>
                                                <option value="Allemand">Allemand</option>
                                                <option value="Anglais">Anglais</option>
                                                <option value="EPS">EPS</option>
                                                <option value="DES">DES</option>
                                                <option value="MUS">MUS</option>
                                                <option value="EWE">EWE</option>
                                                <option value="ARABE">ARABE</option>
                                                <option value="AGRICULTURE">AGRICULTURE</option>
                                                <option value="Informatique">Informatique</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-lg-3 col-md-4">
                                        <div class="form-group">
                                            <label class="form-label">Coefficient</label>
                                            <input type="number" class="form-control" name="coef" min="1" max="10"
                                                required>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-center mt-4">
                                    <button type="submit" class="btn btn-primary px-5">Enregistrer</button>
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

    <script>
    $(document).ready(function() {
        $('#matiereForm').on('submit', function(e) {
            e.preventDefault();
            
            // Store the current selections before submission
            const selectedClass = $('select[name="classe_id"]').val();
            const selectedCategory = $('select[name="categorie"]').val();
            const selectedSubject = $('select[name="nom_matiere"]').val();
            const selectedCoef = $('input[name="coef"]').val();
            
            $.ajax({
                type: 'POST',
                url: '',
                data: $(this).serialize(),
                dataType: 'json',
                success: function(response) {
                    alert(response.message);
                    if (response.success) {
                        // Instead of resetting the whole form, just clear the subject and coefficient
                        $('select[name="nom_matiere"]').val('');
                        $('input[name="coef"]').val('');
                        
                        // Restore the class and category selections
                        $('select[name="classe_id"]').val(selectedClass);
                        $('select[name="categorie"]').val(selectedCategory);
                    }
                },
                error: function(xhr, status, error) {
                    alert('Erreur: ' + error);
                }
            });
        });
    });
    </script>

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