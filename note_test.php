<?php
session_start();
require_once('./session.php');
require_once('./function_call.php');
require_once('./include/TestManager.php');

$testManager = new TestManager($con);

// Paramètres de sélection
$classe_id = $_GET['classe_id'] ?? null;
$matiere_id = $_GET['matiere_id'] ?? null;
$numero_test = $_GET['numero_test'] ?? null;

// Récupérer l'année scolaire active
$stmt = $con->prepare("SELECT id, annee FROM annees_scolaires WHERE statut = 1 LIMIT 1");
$stmt->execute();
$currentYear = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer les classes
$ecole_id = $_SESSION['ecole_id'] ?? 1;
$stmt = $con->prepare("SELECT id, nom, niveau_classe_id FROM classes WHERE annee_id = ? AND ecole_id = ? ORDER BY nom");
$stmt->execute([$currentYear['id'], $ecole_id]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les matières si une classe est sélectionnée
$matieres = [];
$testData = ['existing' => [], 'next' => 1];
if ($classe_id) {
    $stmt = $con->prepare("
        SELECT DISTINCT m.id, m.nom
        FROM matieres m 
        JOIN classes c ON m.niveau_classe_id = c.niveau_classe_id
        WHERE c.id = ? AND c.annee_id = ?
        ORDER BY m.nom
    ");
    $stmt->execute([$classe_id, $currentYear['id']]);
    $matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer les tests disponibles
    $testData = $testManager->getAvailableTests($classe_id, $matiere_id);
    if (!$numero_test) {
        $numero_test = $testData['next'];
    }
}

// Récupérer les élèves pour le rendu initial SI les paramètres sont là
$students = [];
if ($classe_id && $matiere_id && $numero_test) {
    $students = $testManager->getStudentsForTest($classe_id, $matiere_id, $numero_test);
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_notes'])) {
    if ($testManager->saveTestNotes($_POST)) {
        $_SESSION['success'] = "Notes enregistrées avec succès !";
        header("Location: note_test.php?classe_id=".$_POST['classe_id']."&matiere_id=".$_POST['matiere_id']."&numero_test=".$_POST['numero_test']);
        exit();
    }
}
$page_title = 'Saisie des examens';
ob_start();
?>

<style>
    .note-input {
        width: 96px !important;
        font-weight: 700;
        font-size: 1rem;
        text-align: center;
        color: var(--ep-primary);
        background: #f8fafc;
        border: 2px solid var(--ep-border);
        border-radius: 10px !important;
        padding: 0.45rem 0.5rem;
    }
    .note-input:focus {
        background: #fff;
        border-color: var(--ep-primary);
        outline: none;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.12);
    }
</style>

<div class="d-flex align-center justify-between mb-4 flex-wrap gap-2">
    <div>
        <h2 class="fw-bold mb-1" style="font-size: 1.5rem;">Saisie des examens</h2>
        <p class="text-muted mb-0" style="font-size: 0.9rem;">Enregistrez et mettez à jour les notes d'examen par classe et par matière.</p>
    </div>
    <a href="./liste_tests.php" class="btn-ep btn-ep-outline">
        <i class="fa fa-list"></i> Liste des examens
    </a>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert-ep alert-ep-success mb-4">
        <i class="fa fa-check-circle"></i> <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
    </div>
<?php endif; ?>

<!-- Filtres -->
<div class="card-ep mb-4">
    <div class="card-ep-header">
        <h5 class="card-ep-title"><i class="fa fa-filter mr-2 text-ep-primary"></i> Paramètres de l'examen</h5>
    </div>
    <div class="card-ep-body">
        <div class="row">
            <div class="col-md-4 mb-3 mb-md-0">
                <div class="form-ep-group mb-0">
                    <label class="form-ep-label" for="classe_id_select">Classe</label>
                    <select id="classe_id_select" class="form-ep-control">
                        <option value="">Choisir une classe...</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= $classe_id == $c['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="col-md-4 mb-3 mb-md-0">
                <div class="form-ep-group mb-0">
                    <label class="form-ep-label" for="matiere_id_select">Matière</label>
                    <select id="matiere_id_select" class="form-ep-control" <?= !$classe_id ? 'disabled' : '' ?>>
                        <option value="">Choisir une matière...</option>
                        <?php foreach ($matieres as $m): ?>
                            <option value="<?= (int)$m['id'] ?>" <?= $matiere_id == $m['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($m['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-ep-group mb-0">
                    <label class="form-ep-label" for="numero_test_select">Numéro de l'examen</label>
                    <select id="numero_test_select" class="form-ep-control" <?= !$classe_id ? 'disabled' : '' ?>>
                        <?php if ($classe_id && $matiere_id): ?>
                            <?php foreach ($testData['list'] as $test):
                                $num = $test['numero_test'];
                                $status = $test['exists'] ? ' (Saisi - Modifier)' : ' (Nouveau)';
                            ?>
                                <option value="<?= (int)$num ?>" <?= $numero_test == $num ? 'selected' : '' ?>>
                                    Examen N° <?= (int)$num ?><?= $status ?>
                                </option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="">Choisir une matière...</option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Liste des élèves -->
<?php
    $curr_class = array_filter($classes, function($c) use ($classe_id) { return $c['id'] == $classe_id; });
    $curr_class = reset($curr_class);
    $curr_class_nom = $curr_class['nom'] ?? '';
    $niveau_id = $curr_class['niveau_id'] ?? 0;
?>
<div id="notes_form_wrapper" style="<?= ($classe_id && $matiere_id) ? '' : 'display:none;' ?>">
    <form method="POST">
        <input type="hidden" name="classe_id" id="hidden_classe_id" value="<?= htmlspecialchars($classe_id ?? '') ?>">
        <input type="hidden" name="matiere_id" id="hidden_matiere_id" value="<?= htmlspecialchars($matiere_id ?? '') ?>">
        <input type="hidden" name="numero_test" id="hidden_numero_test" value="<?= htmlspecialchars($numero_test ?? '') ?>">
        <input type="hidden" name="niveau_id" value="<?= (int)$niveau_id ?>">

        <div class="card-ep">
            <div class="card-ep-header d-flex justify-between align-center flex-wrap gap-2">
                <h5 class="card-ep-title">Élèves — <?= htmlspecialchars($curr_class_nom) ?></h5>
                <button type="submit" name="save_notes" class="btn-ep btn-ep-primary" style="padding: 0.5rem 1.25rem;">
                    <i class="fa fa-save"></i> Enregistrer
                </button>
            </div>
            <div class="card-ep-body p-0">
                <div class="table-responsive">
                    <table class="table-ep mb-0">
                        <thead>
                            <tr>
                                <th style="width: 140px;">Matricule</th>
                                <th>Élève</th>
                                <th class="text-center" style="width: 150px;">Note / 20</th>
                                <th class="text-center" style="width: 120px;">Moyenne</th>
                                <th class="text-center" style="width: 90px;">Rang</th>
                            </tr>
                        </thead>
                        <tbody id="notes_list_body">
                            <?php if ($students): ?>
                                <?php foreach ($students as $s): ?>
                                    <tr>
                                        <td class="text-muted"><?= htmlspecialchars($s['matricule']) ?></td>
                                        <td class="fw-semibold"><?= htmlspecialchars($s['nom'] . ' ' . $s['prenom']) ?></td>
                                        <td class="text-center">
                                            <input type="number" name="notes[<?= (int)$s['id'] ?>]" class="form-control note-input mx-auto" value="<?= htmlspecialchars($s['note'] ?? '') ?>" min="0" max="20" step="0.25">
                                        </td>
                                        <td class="text-center"><span class="badge-ep badge-ep-info"><?= number_format($s['moyenne_generale'], 2) ?></span></td>
                                        <td class="text-center"><span class="badge-ep badge-ep-dark"><?= $s['rang'] ?: '-' ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="p-3 border-top d-flex justify-content-end">
                <button type="submit" name="save_notes" class="btn-ep btn-ep-primary">
                    <i class="fa fa-save"></i> Valider et enregistrer
                </button>
            </div>
        </div>
    </form>
</div>

<?php
$page_content = ob_get_clean();
$page_scripts = '<script>
$(document).ready(function() {
    function fetchAjaxNotes() {
        var cid = $("#classe_id_select").val();
        var mid = $("#matiere_id_select").val();
        var num = $("#numero_test_select").val();

        $("#hidden_classe_id").val(cid);
        $("#hidden_matiere_id").val(mid);
        $("#hidden_numero_test").val(num);

        if (cid && mid && num) {
            $("#notes_form_wrapper").fadeIn();
            $("#notes_list_body").html("<tr><td colspan=\"5\" class=\"text-center py-5 text-muted\">Chargement de la liste...</td></tr>");
            $.ajax({
                url: "ajax_handlers.php",
                type: "GET",
                data: { action: "get_test_notes", classe_id: cid, matiere_id: mid, numero_test: num },
                success: function(data) {
                    if ($.trim(data) === "") {
                        $("#notes_list_body").html("<tr><td colspan=\"5\" class=\"text-center py-5 text-muted\">Aucun élève trouvé dans cette classe pour cette année.</td></tr>");
                    } else {
                        $("#notes_list_body").html(data);
                    }
                },
                error: function() {
                    $("#notes_list_body").html("<tr><td colspan=\"5\" class=\"text-center py-5 text-danger\">Erreur lors de la récupération des données.</td></tr>");
                }
            });
        } else {
            $("#notes_form_wrapper").hide();
        }
    }

    function updateTestsList() {
        var cid = $("#classe_id_select").val();
        var mid = $("#matiere_id_select").val();
        if (cid && mid) {
            $.get("ajax_handlers.php", { action: "get_available_tests", classe_id: cid, matiere_id: mid }, function(data) {
                $("#numero_test_select").html(data).prop("disabled", false);
                fetchAjaxNotes();
            });
        } else {
            $("#numero_test_select").html("<option value=\"\">Choisir une matière...</option>").prop("disabled", true);
            $("#notes_form_wrapper").hide();
        }
    }

    $("#classe_id_select").on("change", function() {
        var cid = $(this).val();
        if (cid) {
            window.location.href = "note_test.php?classe_id=" + cid;
        }
    });

    $("#matiere_id_select").on("change", updateTestsList);
    $("#numero_test_select").on("change", fetchAjaxNotes);

    if ($("#classe_id_select").val() && $("#matiere_id_select").val()) {
        fetchAjaxNotes();
    }

    $(document).on("change", ".note-input", function() {
        var v = parseFloat($(this).val());
        if (isNaN(v)) return;
        if (v > 20) $(this).val(20);
        if (v < 0) $(this).val(0);
    });
});
</script>';
require_once('./include/layout.php');
?>