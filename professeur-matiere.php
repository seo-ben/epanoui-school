<?php 
session_start();
require_once('./session.php');
// $response = ['success' => false, 'message' => 'Une erreur est survenue ...'];
require_once('./function_call.php');

    // Récupérer tous les classes
    $ecole_id = $_SESSION['ecole_id'] ?? 1;
    $sql = "SELECT * FROM classes WHERE ecole_id = ?";
    $stmt = $con->prepare($sql);
    $stmt->execute([$ecole_id]);
    $all_classe = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // // Récupérer toutes les filières
    $sql = "SELECT id FROM annees_scolaires WHERE statut = 1";
    $stmt = $con->prepare($sql);
    $stmt->execute();
    $annee = $stmt->fetch(PDO::FETCH_ASSOC);

    $sql = "SELECT enseignants.id enseignant_id, 
            enseignants.nom as professeur_nom, 
            enseignants.prenom as professeur_prenom 
            FROM enseignants 
            WHERE enseignants.annee = ? AND enseignants.ecole_id = ?";
    $stmt = $con->prepare($sql);
    $stmt->execute([$annee['id'], $ecole_id]);
    $all_professeur = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $filiere_id = '';
    $classe_id = '';
    $semestre_id = '';
    $professeur_id = '';

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // Traitement du formulaire d'assignation des matières aux professeurs
        if (isset($_POST['assignation'])) {
            $classe_id = isset($_GET['classe_id']) ? trim($_GET['classe_id']) : '';
            $professeur_id = isset($_POST['professeur_id']) ? trim($_POST['professeur_id']) : '';
            $matiere_ids = isset($_POST['matiere_id']) ? $_POST['matiere_id'] : [];
            
            if (empty($matiere_ids) || empty($professeur_id)) {
                $error = "Veuillez sélectionner au moins une matière et un professeur";
            } else {
                $success = true;
                $con->beginTransaction();
                
                try {
                    $existing_assignments = [];
                    
                    foreach ($matiere_ids as $matiere_id) {
                        // Vérifier si la matière est déjà assignée à un autre professeur
                        $sql = "SELECT 
                                    em.enseignant_id, 
                                    e.nom AS professeur_nom, 
                                    e.prenom AS professeur_prenom,
                                    m.nom AS matiere_nom
                                FROM enseignant_matiere em
                                JOIN enseignants e ON em.enseignant_id = e.id
                                JOIN matieres m ON em.matiere_id = m.id
                                WHERE em.matiere_id = ? 
                                AND em.classe = ? 
                                AND em.annee_id = ?
                                AND em.enseignant_id != ?";
                        $stmt = $con->prepare($sql);
                        $stmt->execute([$matiere_id, $classe_id, $annee['id'], $professeur_id]);
                        $existing_assignment = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($existing_assignment) {
                            // Stocker les détails des assignations existantes
                            $existing_assignments[] = [
                                'matiere_nom' => $existing_assignment['matiere_nom'],
                                'professeur_nom' => $existing_assignment['professeur_nom'] . ' ' . $existing_assignment['professeur_prenom']
                            ];
                        }
                        
                        // Vérifier si l'assignation existe déjà
                        $sql = "SELECT COUNT(*) FROM enseignant_matiere 
                                WHERE enseignant_id = ? AND matiere_id = ? 
                                AND classe = ? AND annee_id = ?";
                        $stmt = $con->prepare($sql);
                        $stmt->execute([$professeur_id, $matiere_id, $classe_id, $annee['id']]);
                        
                        if ($stmt->fetchColumn() == 0) {
                            // Insérer la nouvelle assignation
                            $sql = "INSERT INTO enseignant_matiere 
                                    (enseignant_id, matiere_id, classe, annee_id) 
                                    VALUES (?, ?, ?, ?)";
                            $stmt = $con->prepare($sql);
                            $stmt->execute([$professeur_id, $matiere_id, $classe_id, $annee['id']]);
                        }
                    }
                    
                    $con->commit();
                    
                    // Préparer un message spécial si des matières sont déjà assignées
                    if (!empty($existing_assignments)) {
                        $warning_message = "Attention : <br>";
                        foreach ($existing_assignments as $assignment) {
                            $warning_message .= "- " . htmlspecialchars($assignment['matiere_nom']) . " de la classe est déjà enseignée par " . htmlspecialchars($assignment['professeur_nom']) . "<br>";
                        }
                        $response = $warning_message;
                    } else {
                        $response = "Les matières ont été assignées avec succès";
                    }
                    
                } catch (Exception $e) {
                    $con->rollBack();
                    $error = "Erreur lors de l'assignation des matières: " . $e->getMessage();
                }
            }
        }
    }
    // Afficher les matières pour la filière et le classe sélectionnés
    if(isset($_GET['recherche_des_matiere'])) {
        $classe_id = isset($_GET['classe_id']) ? trim($_GET['classe_id']) : '';
    
        if (!empty($classe_id)) {
            try {
                // D'abord récupérer le niveau_classe_id de la classe sélectionnée
                $sql = "SELECT niveau_classe_id FROM classes WHERE id = ?";
                $stmt = $con->prepare($sql);
                $stmt->execute([$classe_id]);
                $classe = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($classe) {
                    // Ensuite récupérer les matières correspondantes
                    $sql = "SELECT 
                        m.id as matiere_id,
                        m.nom as nom_matiere,
                        m.coefficient,
                        cm.nom as categorie
                    FROM matieres m
                    LEFT JOIN categories_matieres cm ON m.categorie_id = cm.id
                    WHERE m.niveau_classe_id = ? 
                    OR (m.niveau_classe_id IS NULL AND m.niveau = (
                        SELECT niveau_id FROM classes WHERE id = ?
                    ))";
                    
                    $stmt = $con->prepare($sql);
                    $stmt->execute([$classe['niveau_classe_id'], $classe_id]);
                    $matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } else {
                    $error = "Classe non trouvée";
                }
            } catch (Exception $e) {
                $error = "Erreur lors de la récupération des matières: " . $e->getMessage();
            }
        } else {
            $error = "Veuillez sélectionner une classe";
        }
    }

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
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
            <div class="row">
                <div class="col-xl-12 col-xxl-12 col-sm-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title">Lier les matières aux professeurs</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-center align-items-center w-100 text-dark" style="height:auto">
                                <?php if(isset($error)){ ?>
                                    <div class="alert alert-warning text-danger text-dark"><?= $error ?></div>
                                <?php }elseif(isset($response)){ ?>
                                    <div class="alert <?= strpos($response, 'Attention') !== false ? 'alert-warning' : 'alert-success' ?> text-dark">
                                        <?= $response ?>
                                    </div>
                                <?php }else{ echo ' ' ;} ?>
                            </div>
                            <form id="assignationForm" action="" method="get">
                                <div class="row">
                                    <div class="col-lg-3 col-md-3 col-sm-12">
                                        <div class="form-group">
                                            <label class="form-label">classe</label>
                                            <select class="form-control border" name="classe_id" id="classe_id">
                                                <option selected disabled>Sélectionner le classe</option>
                                                <?php foreach ($all_classe as $classe) { ?>
                                                    <option value="<?php echo $classe['id']; ?> "<?= isset($classe['id']) && $classe_id == $classe['id'] ? 'selected ' : '' ?>><?php echo $classe['nom']; ?></option>
                                                <?php } ?>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-3 col-ld-3 col-sm-12 d-flex justify-content-center align-items-center">
                                        <button class="btn btn-primary rounded shadow-none mt-2 btn-rounded" name="recherche_des_matiere">Afficher les matières</button>
                                    </div>
                                </div>
                            </form>
                            <form action="" method="post">
                                <div class="row mt-5">
                                    <div class="col-lg-6 col-md-6 col-sm-12">
                                        <div class="form-group">
                                            <label class="form-label border-bottom w-100 mb-3">Matières</label>
                                            <div class="form-check">
                                                <div class="row">
                                                    <?php if (isset($matieres) && !empty($matieres)) { ?>
                                                            <div class="row">
                                                                <?php foreach ($matieres as $matiere) { ?>
                                                                    <div class="col-lg-6 col-sm-6 mb-2">
                                                                        <div class="custom-control custom-checkbox">
                                                                            <input type="checkbox" class="custom-control-input" 
                                                                                name="matiere_id[]" 
                                                                                id="matiere_<?= htmlspecialchars($matiere['matiere_id']) ?>" 
                                                                                value="<?= htmlspecialchars($matiere['matiere_id']) ?>">
                                                                            <label class="custom-control-label" 
                                                                                for="matiere_<?= htmlspecialchars($matiere['matiere_id']) ?>">
                                                                                <?= htmlspecialchars($matiere['nom_matiere']) ?> 
                                                                                
                                                                                <small class="text-muted">
                                                                                    <?= htmlspecialchars($matiere['categorie']) ?>
                                                                                </small>
                                                                            </label>
                                                                        </div>
                                                                    </div>
                                                                <?php } ?>
                                                            </div>
                                                        <?php } elseif (isset($matieres)) { ?>
                                                            <div class="alert alert-warning">
                                                                Aucune matière n'est disponible pour cette classe.
                                                                <a href="./matiere.php" class="btn btn-sm btn-primary ml-2">
                                                                    Ajouter des matières
                                                                </a>
                                                            </div>
                                                        <?php } ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6 col-md-6 col-sm-12">
                                        <div class="form-group">
                                            <label class="form-label border-bottom w-100  mb-3">Professeur</label>
                                            <select class="form-control border multi-select" name="professeur_id">
                                                <option selected disabled>Sélectionner le professeur</option>
                                                <?php foreach ($all_professeur as $professeur) { ?>
                                                    <option value="<?php echo $professeur['enseignant_id']; ?>" <?= isset($professeur['enseignant_id']) && $professeur_id == $professeur['enseignant_id'] ? 'selected' : ''; ?>><?php echo $professeur['professeur_nom'] . ' ' . $professeur['professeur_prenom']; ?></option>
                                                <?php } ?>
                                            </select>
                                        </div>
                                    </div>
                                    <input type="hidden" name="filiere_id" value="<?= $filiere_id; ?>">
                                    <div class="w-100 d-flex justify-content-center align-items-lg-center">
                                        <button type="submit" class="btn btn-primary btn-rounded" name="assignation">Assigner les matières</button>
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
    <!-- <script>
        $(document).ready(function() {
            // Déclenche la requête AJAX lorsqu'un classe ou une filière est sélectionné
            $('#classe_id, #filiere_id').change(function() {
                var classe_id = $('#classe_id').val();
                var filiere_id = $('#filiere_id').val();

                if (classe_id && filiere_id) {
                    $.ajax({
                        url: 'fetch_matieres.php',
                        type: 'GET',
                        data: {
                            classe_id: classe_id,
                            filiere_id: filiere_id
                        },
                        success: function(response) {
                            $('#matieresContainer').html(response);
                        },
                        error: function() {
                            $('#matieresContainer').html('<div class="alert alert-danger">Une erreur est survenue lors du chargement des matières.</div>');
                        }
                    });
                }
            });
        });
    </script> -->
</body>
</html>
