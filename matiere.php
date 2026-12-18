<?php 
session_start();
require_once('./function_call.php');
require_once('./session.php');

$response = ['success' => false, 'message' => 'Verifier les champs'];

// Get categories
$stmt = $con->prepare("SELECT * FROM categories_matieres");
$stmt->execute();
$all_categorie = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get classes for active year
$stmt = $con->prepare("
    SELECT c.id, c.nom, n.id as niveau_id, n.type_niveau 
    FROM niveau_classes c 
    JOIN nivaux n ON c.niveau_id = n.id
    WHERE c.annee_id = (SELECT id FROM annees_scolaires WHERE statut = 1 LIMIT 1)
    ORDER BY c.id ASC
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
$page_title = 'Ajouter une matière';
ob_start();
?>

<div class="d-flex align-center justify-between mb-4 flex-wrap gap-2">
    <div>
        <h2 class="fw-bold mb-1" style="font-size: 1.5rem;">Ajouter une matière</h2>
        <p class="text-muted mb-0" style="font-size: 0.9rem;">Associez une matière et son coefficient à un niveau de classe.</p>
    </div>
    <a href="./matieres.php" class="btn-ep btn-ep-outline">
        <i class="fa fa-list"></i> Voir les matières
    </a>
</div>

<div id="matiereAlert" class="d-none mb-3"></div>

<div class="card-ep">
    <div class="card-ep-header">
        <h5 class="card-ep-title">Nouvelle matière</h5>
    </div>
    <div class="card-ep-body">
        <form id="matiereForm" method="post">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-ep-group">
                        <label class="form-ep-label">Classe (Niveau)</label>
                        <select class="form-ep-control" name="classe_id" required>
                            <option value="" selected disabled>Sélectionnez une classe</option>
                            <?php foreach ($all_classes as $classe): ?>
                            <option value="<?= (int)$classe['id'] ?>" data-niveau="<?= htmlspecialchars($classe['type_niveau']) ?>">
                                <?= htmlspecialchars($classe['nom']) ?> (<?= htmlspecialchars($classe['type_niveau']) ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-ep-group">
                        <label class="form-ep-label">Catégorie</label>
                        <select name="categorie" class="form-ep-control" required>
                            <option value="" selected disabled>Scientifiques / Littéraires / Facultatives</option>
                            <?php foreach ($all_categorie as $categorie): ?>
                            <option value="<?= (int)$categorie['id'] ?>">
                                <?= htmlspecialchars($categorie['nom']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-8">
                    <div class="form-ep-group">
                        <label class="form-ep-label">Matière</label>
                        <select class="form-ep-control" name="nom_matiere" required>
                            <option value="" selected disabled>Sélectionnez une matière</option>
                            <option value="Mathematiques">Mathématiques</option>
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
                <div class="col-md-4">
                    <div class="form-ep-group">
                        <label class="form-ep-label">Coefficient</label>
                        <input type="number" class="form-ep-control" name="coef" min="1" max="10" placeholder="Ex: 3" required>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end mt-2">
                <button type="submit" class="btn-ep btn-ep-primary">
                    <i class="fa fa-save"></i> Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>

<?php
$page_content = ob_get_clean();
$page_scripts = '<script>
$(document).ready(function() {
    $("#matiereForm").on("submit", function(e) {
        e.preventDefault();
        var selectedClass = $("select[name=classe_id]").val();
        var selectedCategory = $("select[name=categorie]").val();

        $.ajax({
            type: "POST",
            url: "",
            data: $(this).serialize(),
            dataType: "json",
            success: function(response) {
                var alertBox = $("#matiereAlert");
                alertBox.removeClass("d-none alert-ep alert-ep-success alert-ep-error");
                alertBox.addClass("alert-ep " + (response.success ? "alert-ep-success" : "alert-ep-error"));
                alertBox.html("<i class=\"fa " + (response.success ? "fa-check-circle" : "fa-exclamation-circle") + "\"></i> " + response.message);
                if (response.success) {
                    $("select[name=nom_matiere]").val("");
                    $("input[name=coef]").val("");
                    $("select[name=classe_id]").val(selectedClass);
                    $("select[name=categorie]").val(selectedCategory);
                }
            },
            error: function(xhr, status, error) {
                var alertBox = $("#matiereAlert");
                alertBox.removeClass("d-none").addClass("alert-ep alert-ep-error").text("Erreur: " + error);
            }
        });
    });
});
</script>';
require_once('./include/layout.php');
?>