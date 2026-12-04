<?php
session_start();
require_once('./function_call.php');
require_once('./session.php');

// Initialisation des variables
$error = null;
$success = null;
$matieres = [];
$professeurs = [];
$professeur_id = $_GET['professeur_id'] ?? null;

try {
    // Récupérer l'année scolaire active
    $sql = "SELECT id FROM annees_scolaires WHERE statut = 1";
    $stmt = $con->prepare($sql);
    $stmt->execute();
    $annee = $stmt->fetch(PDO::FETCH_ASSOC);
    $an_id = $annee['id'] ?? null;

    if (!$an_id) {
        throw new Exception("Aucune année scolaire active n'a été trouvée.");
    }

    // Récupérer la liste des professeurs de l'année active
    $sql_professeurs = "SELECT DISTINCT
                        e.id as enseignant_id, 
                        CONCAT(e.nom, ' ', e.prenom) as nom_complet 
                       FROM enseignants e
                       JOIN enseignant_matiere em ON e.id = em.enseignant_id
                       WHERE em.annee_id = :annee_id
                       ORDER BY e.nom, e.prenom";
    $stmt_professeurs = $con->prepare($sql_professeurs);
    $stmt_professeurs->execute(['annee_id' => $an_id]);
    $professeurs = $stmt_professeurs->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les matières du professeur si un professeur est sélectionné
    if ($professeur_id) {
        $sql_matieres = "SELECT 
                m.id as matiere_id,
                m.nom as nom_matiere,
                c.id as classe_id,
                c.nom as nom_classe,
                em.id as enseignant_matiere_id
            FROM enseignant_matiere em
            JOIN matieres m ON em.matiere_id = m.id
            JOIN classes c ON em.classe = c.id
            WHERE em.enseignant_id = :professeur_id 
            AND em.annee_id = :annee_id
            ORDER BY m.nom, c.nom";
        
        $stmt_matieres = $con->prepare($sql_matieres);
        $stmt_matieres->execute([
            'professeur_id' => $professeur_id,
            'annee_id' => $an_id
        ]);
        $matieres = $stmt_matieres->fetchAll(PDO::FETCH_ASSOC);
    }

    // Traitement de la suppression des matières
    if ($_SERVER["REQUEST_METHOD"] == "POST" && $professeur_id) {
        $matiere_ids = $_POST['matiere_ids'] ?? [];
        
        if (empty($matiere_ids)) {
            throw new Exception("Veuillez sélectionner au moins une matière à retirer.");
        }

        $con->beginTransaction();

        $sql_delete = "DELETE FROM enseignant_matiere 
                      WHERE id = :em_id 
                      AND enseignant_id = :professeur_id 
                      AND annee_id = :annee_id";
        
        $stmt_delete = $con->prepare($sql_delete);
        
        foreach ($matiere_ids as $em_id) {
            $result = $stmt_delete->execute([
                'em_id' => $em_id,
                'professeur_id' => $professeur_id,
                'annee_id' => $an_id
            ]);
            
            if (!$result) {
                throw new Exception("Erreur lors de la suppression d'une matière.");
            }
        }

        $con->commit();
        $success = "Les matières sélectionnées ont été retirées avec succès.";
        
        // Rafraîchir la liste des matières
        $stmt_matieres->execute([
            'professeur_id' => $professeur_id,
            'annee_id' => $an_id
        ]);
        $matieres = $stmt_matieres->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (Exception $e) {
    if ($con->inTransaction()) {
        $con->rollBack();
    }
    $error = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Retirer des matières - Gestion des enseignants</title>
    <?php require_once('./link.php'); ?>
</head>
<body>
    <?php require_once('./navbar-sidebar.php'); ?>

    <div class="content-body">
        <div class="container-fluid">
            <!-- Titre et fil d'Ariane -->
            <div class="row page-titles mx-0">
                <div class="col-sm-6 p-md-0">
                    <div class="welcome-text">
                        <h4>Retirer des matières à un enseignant</h4>
                    </div>
                </div>
                <div class="col-sm-6 p-md-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                        <li class="breadcrumb-item active">Retirer des matières</li>
                    </ol>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <!-- Messages d'erreur ou de succès -->
                            <?php if ($error): ?>
                                <div class="alert alert-danger">
                                    <strong>Erreur !</strong> <?= htmlspecialchars($error) ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($success): ?>
                                <div class="alert alert-success">
                                    <strong>Succès !</strong> <?= htmlspecialchars($success) ?>
                                </div>
                            <?php endif; ?>

                            <!-- Sélection du professeur -->
                            <form method="GET" action="" class="mb-4">
                                <div class="form-group">
                                    <label class="h4 mb-3">Sélectionner un enseignant</label>
                                    <select name="professeur_id" class="form-control" onchange="this.form.submit()">
                                        <option value="">Choisissez un enseignant</option>
                                        <?php foreach ($professeurs as $prof): ?>
                                            <option value="<?= htmlspecialchars($prof['enseignant_id']) ?>"
                                                    <?= $professeur_id == $prof['enseignant_id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($prof['nom_complet']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </form>

                            <!-- Liste des matières -->
                            <?php if ($professeur_id && !empty($matieres)): ?>
                                <form method="POST" action="">
                                    <div class="table-responsive">
                                        <table class="table table-striped table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>Matière</th>
                                                    <th>Classe</th>
                                                    <th>
                                                        <div class="custom-control custom-checkbox">
                                                            <input type="checkbox" class="custom-control-input" id="checkAll">
                                                            <label class="custom-control-label" for="checkAll">Tout sélectionner</label>
                                                        </div>
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($matieres as $matiere): ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars($matiere['nom_matiere']) ?></td>
                                                        <td><?= htmlspecialchars($matiere['nom_classe']) ?></td>
                                                        <td>
                                                            <div class="custom-control custom-checkbox">
                                                                <input type="checkbox" 
                                                                       class="custom-control-input matiere-checkbox" 
                                                                       id="matiere_<?= $matiere['enseignant_matiere_id'] ?>"
                                                                       name="matiere_ids[]" 
                                                                       value="<?= $matiere['enseignant_matiere_id'] ?>">
                                                                <label class="custom-control-label" 
                                                                       for="matiere_<?= $matiere['enseignant_matiere_id'] ?>">
                                                                    Retirer
                                                                </label>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="text-center mt-3">
                                        <button type="submit" class="btn btn-danger">
                                            <i class="fa fa-trash mr-2"></i>Retirer les matières sélectionnées
                                        </button>
                                    </div>
                                </form>
                            <?php elseif ($professeur_id): ?>
                                <div class="alert alert-info">
                                    Aucune matière n'est assignée à cet enseignant pour l'année scolaire en cours.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php require_once('./footer.php'); ?>
    <?php require_once('./scriptjs.php'); ?>

    <script>
        // Script pour la sélection/désélection de toutes les matières
        document.getElementById('checkAll').addEventListener('change', function() {
            const checkboxes = document.getElementsByClassName('matiere-checkbox');
            for (let checkbox of checkboxes) {
                checkbox.checked = this.checked;
            }
        });

        // Désélectionner "Tout sélectionner" si une case individuelle est décochée
        document.querySelectorAll('.matiere-checkbox').forEach(function(checkbox) {
            checkbox.addEventListener('change', function() {
                const checkAll = document.getElementById('checkAll');
                const allCheckboxes = document.getElementsByClassName('matiere-checkbox');
                let allChecked = true;
                
                for (let cb of allCheckboxes) {
                    if (!cb.checked) {
                        allChecked = false;
                        break;
                    }
                }
                
                checkAll.checked = allChecked;
            });
        });
    </script>
</body>
</html>