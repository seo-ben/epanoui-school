<?php
session_start();
require_once('./session.php');
require_once('./function_call.php');

// Security: Only SuperAdmin can access
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'SuperAdmin') {
    header("Location: dashboard.php");
    exit;
}

$ecole_id = $_SESSION['ecole_id'] ?? 1;

// 1. Récupérer toutes les années scolaires
$stmt = $con->prepare("SELECT id, annee, statut FROM annees_scolaires ORDER BY annee DESC");
$stmt->execute();
$all_years = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Année active par défaut pour la destination
$active_year = null;
foreach ($all_years as $y) {
    if ($y['statut'] == 1) {
        $active_year = $y;
        break;
    }
}

// 2. Variables de filtrage
$default_source_year_id = null;
foreach ($all_years as $y) {
    if ($active_year && $y['annee'] < $active_year['annee']) {
        $default_source_year_id = $y['id'];
        break;
    }
}
if (!$default_source_year_id && $active_year) {
    $default_source_year_id = $active_year['id'];
}
$source_year_id = isset($_GET['source_year']) ? intval($_GET['source_year']) : $default_source_year_id;
$source_classe_id = isset($_GET['source_classe']) ? intval($_GET['source_classe']) : null;
$dest_year_id = isset($_GET['dest_year']) ? intval($_GET['dest_year']) : ($active_year ? $active_year['id'] : null);
$dest_classe_id = isset($_GET['dest_classe']) ? intval($_GET['dest_classe']) : null;

// 3. Récupérer les classes pour les années sélectionnées (filtrées par école)
$source_classes = [];
if ($source_year_id) {
    $stmt = $con->prepare("SELECT id, nom FROM classes WHERE annee_id = ? AND ecole_id = ? ORDER BY nom ASC");
    $stmt->execute([$source_year_id, $ecole_id]);
    $source_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$dest_classes = [];
if ($dest_year_id) {
    $stmt = $con->prepare("SELECT id, nom FROM classes WHERE annee_id = ? AND ecole_id = ? ORDER BY nom ASC");
    $stmt->execute([$dest_year_id, $ecole_id]);
    $dest_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// 4. Récupérer les élèves de la classe source
$students = [];
if ($source_classe_id) {
    $stmt = $con->prepare("SELECT id, matricule, nom, prenom, genre FROM eleves WHERE classe_id = ? AND ecole_id = ? ORDER BY nom ASC, prenom ASC");
    $stmt->execute([$source_classe_id, $ecole_id]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// 5. Traitement de la promotion
$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['promote_students'])) {
    $selected_students = $_POST['student_ids'] ?? [];
    $target_classe = intval($_POST['target_classe_id']);
    $target_year = intval($_POST['target_year_id']);

    if (empty($selected_students)) {
        $message = "<div class='alert alert-warning'>Veuillez sélectionner au moins un élève.</div>";
    } elseif (!$target_classe || !$target_year) {
        $message = "<div class='alert alert-danger'>Veuillez sélectionner une classe de destination.</div>";
    } else {
        $success_count = 0;
        $error_count = 0;

        foreach ($selected_students as $student_id) {
            // Récupérer les infos complètes de l'élève source
            $stmt = $con->prepare("SELECT * FROM eleves WHERE id = ? AND ecole_id = ?");
            $stmt->execute([$student_id, $ecole_id]);
            $s = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($s) {
                // Vérifier si l'élève est déjà inscrit pour cette année destination (par son matricule)
                $check = $con->prepare("SELECT id FROM eleves WHERE matricule = ? AND annee_id = ? AND ecole_id = ?");
                $check->execute([$s['matricule'], $target_year, $ecole_id]);
                
                if ($check->rowCount() == 0) {
                    // Cloner l'élève
                    $insert = $con->prepare("INSERT INTO eleves (matricule, nom, prenom, genre, date_naissance, address, nom_tuteur, numero_tuteur, classe_id, annee_id, ecole_id, created_at) 
                                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                    $res = $insert->execute([
                        $s['matricule'],
                        $s['nom'],
                        $s['prenom'],
                        $s['genre'],
                        $s['date_naissance'],
                        $s['address'],
                        $s['nom_tuteur'],
                        $s['numero_tuteur'],
                        $target_classe,
                        $target_year,
                        $ecole_id
                    ]);
                    if ($res) $success_count++;
                    else $error_count++;
                } else {
                    $error_count++; // Déjà promu
                }
            }
        }
        $message = "<div class='alert alert-success'>$success_count élève(s) promu(s) avec succès ! ($error_count déjà promu ou erreur)</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Epanoui - Promotion des Élèves</title>
    <?php require_once('./link.php') ?>
    <style>
        .step-card { border-left: 5px solid #4e5af2; transition: all 0.3s; }
        @media (min-width: 1200px) {
            .step-card { position: sticky; top: 90px; }
            .students-scroll-box { max-height: calc(100vh - 330px); overflow-y: auto; }
            .students-scroll-box thead th { position: sticky; top: 0; background: #fff; z-index: 2; box-shadow: inset 0 -1px 0 #e2e8f0; }
        }
        .step-number { background: #4e5af2; color: white; width: 30px; height: 30px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: bold; margin-right: 10px; }
        .student-row:hover { background-color: #f8f9fa; }
        .badge-cycle { font-size: 0.7rem; padding: 2px 8px; border-radius: 10px; }
    </style>
</head>
<body>
    <?php require_once('./navbar-sidebar.php') ?>

    <div class="content-body">
        <div class="container-fluid">
            <div class="row page-titles mx-0">
                <div class="col-sm-6 p-md-0">
                    <div class="welcome-text">
                        <h4>Promotion & Passage de Cycle</h4>
                        <p class="mb-0">Transférer les élèves vers l'année scolaire suivante</p>
                    </div>
                </div>
            </div>

            <?= $message ?>

            <div class="row align-items-start">
                <!-- PANNEAU DE CONFIGURATION -->
                <div class="col-xl-4">
                    <div class="card step-card shadow-sm">
                        <div class="card-header">
                            <h4 class="card-title"><span class="step-number">1</span> Source (D'où viennent-ils ?)</h4>
                        </div>
                        <div class="card-body">
                            <form method="GET" id="filterForm">
                                <div class="form-group">
                                    <label>Année Scolaire Précédente</label>
                                    <select name="source_year" class="form-control" onchange="document.querySelector('select[name=source_classe]').value=''; this.form.submit()">
                                        <?php foreach ($all_years as $y): ?>
                                            <option value="<?= $y['id'] ?>" <?= $source_year_id == $y['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($y['annee']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Classe de Départ</label>
                                    <select name="source_classe" class="form-control" onchange="this.form.submit()">
                                        <option value="">-- Choisir la classe --</option>
                                        <?php foreach ($source_classes as $c): ?>
                                            <option value="<?= $c['id'] ?>" <?= $source_classe_id == $c['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($c['nom']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <hr>
                                <h4 class="card-title mb-3"><span class="step-number">2</span> Destination (Où vont-ils ?)</h4>
                                <div class="form-group">
                                    <label>Nouvelle Année Scolaire</label>
                                    <select name="dest_year" class="form-control" onchange="this.form.submit()">
                                        <?php foreach ($all_years as $y): ?>
                                            <option value="<?= $y['id'] ?>" <?= $dest_year_id == $y['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($y['annee']) ?> <?= $y['statut'] == 1 ? '(Active)' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Nouvelle Classe</label>
                                    <select name="dest_classe" id="target_classe_selector" class="form-control">
                                        <option value="">-- Choisir la destination --</option>
                                        <?php foreach ($dest_classes as $c): ?>
                                            <option value="<?= $c['id'] ?>" <?= $dest_classe_id == $c['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($c['nom']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- LISTE DES ÉLÈVES -->
                <div class="col-xl-8">
                    <div class="card shadow-sm">
                        <div class="card-header d-flex justify-content-between">
                            <h4 class="card-title"><span class="step-number">3</span> Sélection des élèves</h4>
                            <div>
                                <button type="button" class="btn btn-outline-primary btn-sm" onclick="toggleSelectAll()">Tout cocher / décocher</button>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (empty($students)): ?>
                                <div class="text-center py-5 text-muted">
                                    <i class="la la-users fs-50 mb-3 d-block"></i>
                                    <p>Sélectionnez une classe source pour afficher les élèves.</p>
                                </div>
                            <?php else: ?>
                                <form method="POST" id="promotionForm">
                                    <input type="hidden" name="promote_students" value="1">
                                    <input type="hidden" name="target_year_id" value="<?= $dest_year_id ?>">
                                    <input type="hidden" name="target_classe_id" id="hidden_target_classe">
                                    
                                    <div class="table-responsive students-scroll-box">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th style="width:50px;">#</th>
                                                    <th>Matricule</th>
                                                    <th>Nom & Prénoms</th>
                                                    <th>Genre</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($students as $s): ?>
                                                    <tr class="student-row">
                                                        <td>
                                                            <div class="custom-control custom-checkbox ml-2">
                                                                <input type="checkbox" name="student_ids[]" value="<?= $s['id'] ?>" class="custom-control-input student-checkbox" id="check_<?= $s['id'] ?>" checked>
                                                                <label class="custom-control-label" for="check_<?= $s['id'] ?>"></label>
                                                            </div>
                                                        </td>
                                                        <td><code><?= htmlspecialchars($s['matricule']) ?></code></td>
                                                        <td><strong><?= htmlspecialchars($s['nom']) ?></strong> <?= htmlspecialchars($s['prenom']) ?></td>
                                                        <td><?= $s['genre'] == 'M' ? '<span class="badge badge-primary">M</span>' : '<span class="badge badge-pink" style="background:#ff69b4;color:white">F</span>' ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="text-right mt-4">
                                        <button type="button" class="btn btn-primary btn-lg px-5 shadow" onclick="openPromotionModal()">
                                            <i class="la la-paper-plane mr-2"></i> Valider la Promotion
                                        </button>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de confirmation / validation -->
    <div class="modal fade" id="confirmPromotionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="promoModalTitle">Confirmation de promotion</h5>
                    <button type="button" class="close" data-bs-dismiss="modal" aria-label="Fermer" style="border:none; background:none; font-size:1.4rem; cursor:pointer;">&times;</button>
                </div>
                <div class="modal-body" id="promoModalBody"></div>
                <div class="modal-footer" id="promoModalFooter">
                    <button type="button" class="btn-ep btn-ep-outline" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" id="confirmPromoteBtn" class="btn-ep btn-ep-primary">
                        <i class="fa fa-check"></i> Confirmer la promotion
                    </button>
                </div>
            </div>
        </div>
    </div>

    <?php require_once('./footer.php') ?>
    <?php require_once('./scriptjs.php') ?>

    <script>
        function toggleSelectAll() {
            const checkboxes = document.querySelectorAll('.student-checkbox');
            const allChecked = Array.from(checkboxes).every(c => c.checked);
            checkboxes.forEach(c => c.checked = !allChecked);
        }

        function openPromotionModal() {
            const targetSelect = document.getElementById('target_classe_selector');
            const targetClasse = targetSelect.value;
            const targetClasseNom = targetSelect.options[targetSelect.selectedIndex]?.text || '';
            const selectedStudents = document.querySelectorAll('.student-checkbox:checked').length;

            const titleEl = document.getElementById('promoModalTitle');
            const bodyEl = document.getElementById('promoModalBody');
            const confirmBtn = document.getElementById('confirmPromoteBtn');

            if (!targetClasse) {
                titleEl.textContent = 'Classe de destination requise';
                bodyEl.innerHTML = '<div class="alert-ep alert-ep-warning mb-0"><i class="fa fa-exclamation-triangle"></i> Veuillez choisir la <strong>Nouvelle Classe</strong> dans l\'étape 2 avant de valider.</div>';
                confirmBtn.style.display = 'none';
            } else if (selectedStudents === 0) {
                titleEl.textContent = 'Aucun élève sélectionné';
                bodyEl.innerHTML = '<div class="alert-ep alert-ep-warning mb-0"><i class="fa fa-exclamation-triangle"></i> Veuillez cocher au moins un élève dans la liste.</div>';
                confirmBtn.style.display = 'none';
            } else {
                document.getElementById('hidden_target_classe').value = targetClasse;
                titleEl.textContent = 'Confirmer la promotion';
                bodyEl.innerHTML = '<p class="mb-2">Voulez-vous vraiment promouvoir <strong>' + selectedStudents + ' élève(s)</strong> vers la classe <strong>' + targetClasseNom + '</strong> ?</p><small class="text-muted">Les élèves déjà inscrits dans l\'année de destination seront ignorés automatiquement.</small>';
                confirmBtn.style.display = 'inline-flex';
            }

            new bootstrap.Modal(document.getElementById('confirmPromotionModal')).show();
        }

        document.getElementById('confirmPromoteBtn').addEventListener('click', function() {
            document.getElementById('promotionForm').submit();
        });
    </script>
</body>
</html>
