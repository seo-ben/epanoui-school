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
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Epanoui - Saisie des Examens</title>
    <?php require_once('./link.php') ?>
    <style>
        :root {
            --primary-grad: linear-gradient(135deg, #6673fc 0%, #4e5af2 100%);
        }
        .card { border: none; box-shadow: 0 5px 20px rgba(0,0,0,0.05); border-radius: 12px; }
        .card-header { border-bottom: 1px solid #f0f0f0 !important; padding: 1.25rem !important; }
        .card-header.bg-primary { background: var(--primary-grad) !important; color: white; border: none !important; }
        .card-title { font-weight: 700; font-size: 1.1rem; margin: 0; }
        .bg-primary .card-title { color: white; }
        .form-group label { font-weight: 600; font-size: 0.8rem; text-transform: uppercase; color: #666; margin-bottom: 8px; display: block; }
        .form-control { border-radius: 8px; height: 45px !important; border: 1px solid #ddd; }
        .note-input { width: 85px !important; font-weight: 800; font-size: 1.1rem; text-align: center; color: #4e5af2; background: #f8f9ff; border: 2px solid #eef0ff; border-radius: 8px !important; }
        .note-input:focus { background: white; border-color: #6673fc; }
        .table thead th { background: #fafbff; border: none; font-size: 0.75rem; text-transform: uppercase; color: #888; font-weight: 600; padding: 15px; }
        .table tbody td { vertical-align: middle; padding: 15px; border-top: 1px solid #f6f8fa; }
        .btn-primary { background: var(--primary-grad); border: none; font-weight: 600; border-radius: 8px; padding: 10px 25px; box-shadow: 0 4px 10px rgba(102, 115, 252, 0.2); }
    </style>
</head>

<body>
    <?php require_once('./navbar-sidebar.php') ?>

    <div class="content-body">
        <div class="container-fluid">
            <div class="row page-titles mx-0">
                <div class="col-sm-6 p-md-0">
                    <div class="welcome-text">
                        <h4>Saisie des Examens</h4>
                        <p class="mb-0">Gestion moderne des notes de tests par classe et matière</p>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-xl-12">
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show shadow-sm">
                            <i class="la la-check-circle mr-2"></i> <?= $_SESSION['success']; unset($_SESSION['success']); ?>
                            <button type="button" class="close h-100" data-dismiss="alert"><span><i class="mdi mdi-close"></i></span></button>
                        </div>
                    <?php endif; ?>

                    <!-- Filtres -->
                    <div class=" mb-4">
                        <div class="card-header bg-primary">
                            <h4 class="card-title"><i class="la la-filter mr-2"></i>Paramètres de l'examen</h4>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group mb-0">
                                        <label>Classe</label>
                                        <select id="classe_id_select" class="form-control">
                                            <option value="">Choisir une classe...</option>
                                            <?php foreach ($classes as $c): ?>
                                                <option value="<?= $c['id'] ?>" <?= $classe_id == $c['id'] ? 'selected' : '' ?>><?= $c['nom'] ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group mb-0">
                                        <label>Matière</label>
                                        <select id="matiere_id_select" class="form-control" <?= !$classe_id ? 'disabled' : '' ?>>
                                            <option value="">Choisir une matière...</option>
                                            <?php foreach ($matieres as $m): ?>
                                                <option value="<?= $m['id'] ?>" <?= $matiere_id == $m['id'] ? 'selected' : '' ?>><?= $m['nom'] ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group mb-0">
                                        <label>Numéro du Test</label>
                                        <select id="numero_test_select" class="form-control" <?= !$classe_id ? 'disabled' : '' ?>>
                                            <?php if ($classe_id && $matiere_id): ?>
                                                <?php foreach ($testData['list'] as $test): ?>
                                                    <?php 
                                                        $num = $test['numero_test'];
                                                        $status = $test['exists'] ? " (Saisi - Modifier)" : " (Vide - Nouveau)";
                                                    ?>
                                                    <option value="<?= $num ?>" <?= $numero_test == $num ? 'selected' : '' ?>>
                                                        Test N° <?= $num ?> <?= $status ?>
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

                    <!-- Liste -->
                    <div id="notes_form_wrapper" style="<?= ($classe_id && $matiere_id) ? '' : 'display:none;' ?>">
                        <form method="POST">
                            <input type="hidden" name="classe_id" id="hidden_classe_id" value="<?= $classe_id ?>">
                            <input type="hidden" name="matiere_id" id="hidden_matiere_id" value="<?= $matiere_id ?>">
                            <input type="hidden" name="numero_test" id="hidden_numero_test" value="<?= $numero_test ?>">
                            <?php 
                                $curr_class = array_filter($classes, function($c) use ($classe_id) { return $c['id'] == $classe_id; });
                                $curr_class = reset($curr_class);
                                $curr_class_nom = $curr_class['nom'] ?? '';
                                $niveau_id = $curr_class['niveau_id'] ?? 0;
                            ?>
                            <input type="hidden" name="niveau_id" value="<?= $niveau_id ?>">

                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h4 class="card-title">Élèves - <?= htmlspecialchars($curr_class_nom) ?></h4>
                                    <button type="submit" name="save_notes" class="btn btn-primary">
                                        <i class="la la-save mr-1"></i> Enregistrer
                                    </button>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th style="width: 150px;">Matricule</th>
                                                    <th>Élève</th>
                                                    <th class="text-center" style="width: 150px;">Note / 20</th>
                                                    <th class="text-center" style="width: 120px;">Moyenne</th>
                                                    <th class="text-center" style="width: 80px;">Rang</th>
                                                </tr>
                                            </thead>
                                            <tbody id="notes_list_body">
                                                <?php if($students): ?>
                                                    <?php foreach($students as $s): ?>
                                                        <tr>
                                                            <td><?= $s['matricule'] ?></td>
                                                            <td><strong><?= htmlspecialchars($s['nom'].' '.$s['prenom']) ?></strong></td>
                                                            <td class="text-center">
                                                                <input type="number" name="notes[<?= $s['id'] ?>]" class="form-control note-input mx-auto" value="<?= $s['note'] ?? '' ?>" min="0" max="20" step="0.25">
                                                            </td>
                                                            <td class="text-center"><span class="badge light badge-info"><?= number_format($s['moyenne_generale'], 2) ?></span></td>
                                                            <td class="text-center"><span class="badge light badge-primary"><?= $s['rang'] ?: '-' ?></span></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="card-footer text-right border-0 bg-white">
                                    <button type="submit" name="save_notes" class="btn btn-primary px-5 py-3">
                                        <i class="la la-save mr-2"></i> Valider et Enregistrer
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <?php require_once('./footer.php') ?>
    <?php require_once('./scriptjs.php') ?>

    <script>
        $(document).ready(function() {
            // Select2 désactivé pour cette page (conflit plugin)

            function fetchAjaxNotes() {
                var cid = $('#classe_id_select').val();
                var mid = $('#matiere_id_select').val();
                var num = $('#numero_test_select').val();

                console.log("Fetch Params:", {cid, mid, num});

                // Sync hidden fields
                $('#hidden_classe_id').val(cid);
                $('#hidden_matiere_id').val(mid);
                $('#hidden_numero_test').val(num);

                if(cid && mid && num) {
                    $('#notes_form_wrapper').fadeIn();
                    $('#notes_list_body').html('<tr><td colspan="5" class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><p class="mt-2 text-muted">Chargement de la liste...</p></td></tr>');
                    
                    $.ajax({
                        url: 'ajax_handlers.php',
                        type: 'GET',
                        data: {
                            action: 'get_test_notes',
                            classe_id: cid,
                            matiere_id: mid,
                            numero_test: num
                        },
                        success: function(data) {
                            if($.trim(data) == "") {
                                $('#notes_list_body').html('<tr><td colspan="5" class="text-center py-5 text-muted"><i class="la la-info-circle fs-24 d-block mb-2"></i>Aucun élève trouvé dans cette classe pour cette année.</td></tr>');
                            } else {
                                $('#notes_list_body').html(data);
                            }
                        },
                        error: function() {
                            $('#notes_list_body').html('<tr><td colspan="5" class="text-center py-5 text-danger">Erreur lors de la récupération des données.</td></tr>');
                        }
                    });
                } else {
                    $('#notes_form_wrapper').hide();
                }
            }

            // Rafraîchir les tests disponibles quand la matière change
            function updateTestsList() {
                var cid = $('#classe_id_select').val();
                var mid = $('#matiere_id_select').val();
                
                if(cid && mid) {
                    $.get('ajax_handlers.php', {
                        action: 'get_available_tests',
                        classe_id: cid,
                        matiere_id: mid
                    }, function(data) {
                        $('#numero_test_select').html(data);
                        fetchAjaxNotes(); // Charger les notes pour le test sélectionné par défaut
                    });
                }
            }

            // Événements de changement
            $('#classe_id_select').on('change', function() {
                var cid = $(this).val();
                if(cid) {
                    window.location.href = 'note_test.php?classe_id=' + cid;
                }
            });

            $('#matiere_id_select').on('change', function() {
                updateTestsList();
            });

            $('#numero_test_select').on('change', function() {
                fetchAjaxNotes();
            });
            
            // Trigger initial au cas où les paramètres sont dans l'URL
            if($('#classe_id_select').val() && $('#matiere_id_select').val()) {
                fetchAjaxNotes();
            }

            // Validation automatique des notes
            $(document).on('change', '.note-input', function() {
                var v = parseFloat($(this).val());
                if(isNaN(v)) return;
                if(v > 20) $(this).val(20);
                if(v < 0) $(this).val(0);
            });
        });
    </script>
</body>
</html>