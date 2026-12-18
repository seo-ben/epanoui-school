<?php
session_start();
require_once('./session.php');
require_once('./function_call.php');

$user_type = $_SESSION['user_type'] ?? '';
if (!in_array($user_type, ['Directeur', 'Adjoin', 'SuperAdmin'], true)) {
    header('Location: ./dashboard.php');
    exit;
}

$ecole_id = $_SESSION['ecole_id'] ?? 1;

// Année active et toutes les années
$all_years = $con->query("SELECT id, annee, statut FROM annees_scolaires ORDER BY debut ASC")->fetchAll(PDO::FETCH_ASSOC);
$active_year = null;
foreach ($all_years as $y) {
    if ((int)$y['statut'] === 1) {
        $active_year = $y;
        break;
    }
}
$active_year_id = $active_year['id'] ?? 0;

// Classes de l'année courante (source)
$stmt = $con->prepare("
    SELECT id, nom
    FROM classes
    WHERE annee_id = ? AND ecole_id = ?
    ORDER BY niveau_classe_id ASC, nom ASC
");
$stmt->execute([$active_year_id, $ecole_id]);
$source_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$source_classe_id = filter_input(INPUT_GET, 'source_classe_id', FILTER_VALIDATE_INT) ?: 0;
$dest_year_id = filter_input(INPUT_GET, 'dest_year_id', FILTER_VALIDATE_INT) ?: 0;

// Traitement de la réinscription en masse
$flash_success = '';
$flash_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reinscrire_eleves'])) {
    $source_classe_id = intval($_POST['source_classe_id'] ?? 0);
    $dest_year_id = intval($_POST['dest_year_id'] ?? 0);
    $selected_ids = $_POST['selected_ids'] ?? [];
    $target_classes = $_POST['target_classe'] ?? [];

    if (empty($selected_ids)) {
        $flash_error = "Veuillez sélectionner au moins un élève.";
    } elseif ($dest_year_id <= 0) {
        $flash_error = "Année de destination invalide.";
    } else {
        $inserted = 0;
        $skipped = 0;
        $missing_class = 0;

        $stmtGet = $con->prepare("SELECT * FROM eleves WHERE id = ? AND ecole_id = ? LIMIT 1");
        $stmtCheck = $con->prepare("SELECT id FROM eleves WHERE matricule = ? AND annee_id = ? AND ecole_id = ? LIMIT 1");
        $stmtInsert = $con->prepare("
            INSERT INTO eleves (matricule, nom, prenom, genre, date_naissance, lieu_naissance, address, nom_tuteur, numero_tuteur, classe_id, annee_id, ecole_id, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");

        foreach ($selected_ids as $sid) {
            $sid = intval($sid);
            $new_classe_id = intval($target_classes[$sid] ?? 0);
            if ($new_classe_id <= 0) {
                $missing_class++;
                continue;
            }

            $stmtGet->execute([$sid, $ecole_id]);
            $el = $stmtGet->fetch(PDO::FETCH_ASSOC);
            if (!$el) {
                continue;
            }

            $stmtCheck->execute([$el['matricule'], $dest_year_id, $ecole_id]);
            if ($stmtCheck->fetch()) {
                $skipped++;
                continue;
            }

            $ok = $stmtInsert->execute([
                $el['matricule'],
                $el['nom'],
                $el['prenom'],
                $el['genre'] ?? '',
                !empty($el['date_naissance']) ? $el['date_naissance'] : '2000-01-01',
                $el['lieu_naissance'] ?? '',
                $el['address'] ?? '',
                $el['nom_tuteur'] ?? '',
                $el['numero_tuteur'] ?? '',
                $new_classe_id,
                $dest_year_id,
                $ecole_id
            ]);
            if ($ok) {
                $inserted++;
            }
        }

        if ($inserted > 0) {
            $flash_success = "$inserted élève(s) réinscrit(s) avec succès.";
            if ($skipped > 0) $flash_success .= " ($skipped déjà inscrit(s) ignoré(s)).";
            if ($missing_class > 0) $flash_success .= " ($missing_class sans nouvelle classe sélectionnée).";
        } elseif ($missing_class > 0) {
            $flash_error = "Veuillez choisir la nouvelle classe pour les élèves sélectionnés.";
        } elseif ($skipped > 0) {
            $flash_error = "Tous les élèves sélectionnés ($skipped) sont déjà inscrits dans l'année de destination.";
        }
    }
}

// Données de l'étape 2 si classe source et année destination choisies
$source_classe_nom = '';
foreach ($source_classes as $c) {
    if ((int)$c['id'] === $source_classe_id) {
        $source_classe_nom = $c['nom'];
        break;
    }
}

$dest_year_nom = '';
foreach ($all_years as $y) {
    if ((int)$y['id'] === $dest_year_id) {
        $dest_year_nom = $y['annee'];
        break;
    }
}

$students = [];
$dest_classes = [];
$already_enrolled_matricules = [];

if ($source_classe_id > 0 && $dest_year_id > 0) {
    $stmt = $con->prepare("
        SELECT id, matricule, nom, prenom, genre, date_naissance, nom_tuteur, numero_tuteur
        FROM eleves
        WHERE classe_id = ? AND annee_id = ? AND ecole_id = ?
        ORDER BY nom ASC, prenom ASC
    ");
    $stmt->execute([$source_classe_id, $active_year_id, $ecole_id]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $con->prepare("
        SELECT id, nom
        FROM classes
        WHERE annee_id = ? AND ecole_id = ?
        ORDER BY niveau_classe_id ASC, nom ASC
    ");
    $stmt->execute([$dest_year_id, $ecole_id]);
    $dest_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $con->prepare("SELECT matricule FROM eleves WHERE annee_id = ? AND ecole_id = ?");
    $stmt->execute([$dest_year_id, $ecole_id]);
    $already_enrolled_matricules = array_flip($stmt->fetchAll(PDO::FETCH_COLUMN));
}

$page_title = 'Réinscription des élèves';
ob_start();
?>

<?php if ($flash_success): ?>
    <div class="alert-ep alert-ep-success mb-4">
        <i class="fa fa-check-circle"></i> <?= htmlspecialchars($flash_success) ?>
    </div>
<?php endif; ?>

<?php if ($flash_error): ?>
    <div class="alert-ep alert-ep-error mb-4">
        <i class="fa fa-exclamation-triangle"></i> <?= htmlspecialchars($flash_error) ?>
    </div>
<?php endif; ?>

<?php if ($source_classe_id <= 0 || $dest_year_id <= 0): ?>
    <!-- ÉTAPE 1 : Sélection classe source et année destination -->
    <div class="row justify-content-center mt-4">
        <div class="col-lg-6 col-md-8">
            <div class="card-ep">
                <div class="card-ep-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <h3 class="fw-bold mb-1">Réinscription des élèves</h3>
                        <p class="text-muted mb-0">Sélectionnez une classe source et l'année de destination</p>
                    </div>

                    <form method="GET" action="">
                        <div class="form-ep-group">
                            <label class="form-ep-label">Classe source (année courante : <?= htmlspecialchars($active_year['annee'] ?? '') ?>) <span class="text-danger">*</span></label>
                            <select name="source_classe_id" class="form-ep-control" required>
                                <option value="">Choisir une classe...</option>
                                <?php foreach ($source_classes as $c): ?>
                                    <option value="<?= (int)$c['id'] ?>" <?= $source_classe_id === (int)$c['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['nom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-ep-group">
                            <label class="form-ep-label">Année de destination <span class="text-danger">*</span></label>
                            <select name="dest_year_id" class="form-ep-control" required>
                                <option value="">Choisir une année...</option>
                                <?php foreach ($all_years as $y): ?>
                                    <option value="<?= (int)$y['id'] ?>" <?= $dest_year_id === (int)$y['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($y['annee']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="text-center mt-4">
                            <button type="submit" class="btn-ep btn-ep-primary px-5">
                                <i class="fa fa-search"></i> Voir les élèves
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- ÉTAPE 2 : Liste des élèves à réinscrire -->
    <form method="POST" action="?source_classe_id=<?= (int)$source_classe_id ?>&dest_year_id=<?= (int)$dest_year_id ?>">
        <input type="hidden" name="source_classe_id" value="<?= (int)$source_classe_id ?>">
        <input type="hidden" name="dest_year_id" value="<?= (int)$dest_year_id ?>">

        <div class="card-ep">
            <div class="card-ep-header d-flex align-center justify-between flex-wrap gap-2">
                <div class="d-flex align-center gap-2 flex-wrap">
                    <h5 class="card-ep-title mb-0">
                        Réinscription — Classe :
                        <span class="text-ep-primary"><?= htmlspecialchars($source_classe_nom) ?></span>
                        &rarr;
                        <span style="color: var(--ep-success);"><?= htmlspecialchars($dest_year_nom) ?></span>
                    </h5>
                    <span class="badge-ep badge-ep-info"><?= count($students) ?> élève(s)</span>
                </div>
                <div class="d-flex align-center gap-2 flex-wrap">
                    <select id="applyAllClasse" class="form-ep-control" style="width: auto; min-height: 38px; padding: 0.35rem 0.75rem; font-size: 0.85rem;">
                        <option value="">Appliquer une classe à tous...</option>
                        <?php foreach ($dest_classes as $dc): ?>
                            <option value="<?= (int)$dc['id'] ?>"><?= htmlspecialchars($dc['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" id="btnSelectAll" class="btn btn-sm btn-outline-secondary">
                        <i class="fa fa-check-square"></i> Tout sélectionner
                    </button>
                    <button type="button" id="btnDeselectAll" class="btn btn-sm btn-outline-secondary">
                        <i class="fa fa-square"></i> Tout désélectionner
                    </button>
                </div>
            </div>

            <?php if (empty($dest_classes)): ?>
                <div class="p-4">
                    <div class="alert-ep alert-ep-warning mb-0">
                        <i class="fa fa-exclamation-circle"></i>
                        Aucune classe trouvée pour l'année <strong><?= htmlspecialchars($dest_year_nom) ?></strong>.
                        Veuillez d'abord importer les classes depuis <a href="./année_scolaire.php" class="fw-bold">Gestion des années</a>.
                    </div>
                </div>
            <?php endif; ?>

            <div class="card-ep-body p-0">
                <div class="table-responsive">
                    <table class="table-ep mb-0">
                        <thead>
                            <tr>
                                <th style="width: 44px; text-align: center;">
                                    <input type="checkbox" id="checkAllHeader" checked>
                                </th>
                                <th>Élève</th>
                                <th>Genre</th>
                                <th>Date de naissance</th>
                                <th>Tuteur</th>
                                <th>Téléphone</th>
                                <th style="min-width: 210px;">Nouvelle classe <span class="text-danger">*</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($students)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Aucun élève trouvé dans cette classe.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($students as $s):
                                    $isAlready = isset($already_enrolled_matricules[$s['matricule']]);
                                ?>
                                    <tr style="<?= $isAlready ? 'opacity: 0.6;' : '' ?>">
                                        <td style="text-align: center;">
                                            <input type="checkbox"
                                                   class="student-checkbox"
                                                   name="selected_ids[]"
                                                   value="<?= (int)$s['id'] ?>"
                                                   <?= $isAlready ? 'disabled' : 'checked' ?>>
                                        </td>
                                        <td>
                                            <div class="fw-bold"><?= htmlspecialchars(strtoupper($s['nom']) . ' ' . $s['prenom']) ?></div>
                                            <small class="text-muted">Matricule : <?= htmlspecialchars($s['matricule'] ?? '-') ?></small>
                                            <?php if ($isAlready): ?>
                                                <span class="badge-ep badge-ep-success ml-1" style="font-size: 0.7rem;">Déjà inscrit</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($s['genre'] ?? '-') ?></td>
                                        <td><?= !empty($s['date_naissance']) ? date('d/m/Y', strtotime($s['date_naissance'])) : '-' ?></td>
                                        <td><?= htmlspecialchars($s['nom_tuteur'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($s['numero_tuteur'] ?? '-') ?></td>
                                        <td>
                                            <select name="target_classe[<?= (int)$s['id'] ?>]" class="form-ep-control target-classe-select" style="min-height: 38px; padding: 0.35rem 0.75rem; font-size: 0.88rem;" <?= $isAlready ? 'disabled' : '' ?>>
                                                <option value="">Sélectionner une classe</option>
                                                <?php foreach ($dest_classes as $dc): ?>
                                                    <option value="<?= (int)$dc['id'] ?>"><?= htmlspecialchars($dc['nom']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="p-3 border-top d-flex align-center justify-between flex-wrap gap-2">
                <div>
                    <div class="fw-semibold" id="selectedCounter">0 élève(s) sélectionné(s)</div>
                    <small class="text-muted">Destination : <?= htmlspecialchars($dest_year_nom) ?></small>
                </div>
                <div class="d-flex gap-2">
                    <a href="./reinscription.php" class="btn-ep btn-ep-outline">
                        <i class="fa fa-arrow-left"></i> Retour
                    </a>
                    <button type="submit" name="reinscrire_eleves" class="btn-ep btn-ep-primary" <?= empty($dest_classes) ? 'disabled' : '' ?>>
                        <i class="fa fa-sync-alt"></i> Réinscrire les élèves
                    </button>
                </div>
            </div>
        </div>
    </form>
<?php endif; ?>

<?php
$page_content = ob_get_clean();
$page_scripts = '<script>
document.addEventListener("DOMContentLoaded", function() {
    var checkboxes = Array.from(document.querySelectorAll(".student-checkbox:not(:disabled)"));
    var headerCheck = document.getElementById("checkAllHeader");
    var counter = document.getElementById("selectedCounter");
    var applyAll = document.getElementById("applyAllClasse");

    function updateCounter() {
        if (!counter) return;
        var count = checkboxes.filter(function(cb) { return cb.checked; }).length;
        counter.textContent = count + " élève(s) sélectionné(s)";
        if (headerCheck) {
            headerCheck.checked = checkboxes.length > 0 && count === checkboxes.length;
        }
    }

    if (headerCheck) {
        headerCheck.addEventListener("change", function() {
            checkboxes.forEach(function(cb) { cb.checked = headerCheck.checked; });
            updateCounter();
        });
    }

    checkboxes.forEach(function(cb) {
        cb.addEventListener("change", updateCounter);
    });

    var btnAll = document.getElementById("btnSelectAll");
    if (btnAll) {
        btnAll.addEventListener("click", function() {
            checkboxes.forEach(function(cb) { cb.checked = true; });
            updateCounter();
        });
    }

    var btnNone = document.getElementById("btnDeselectAll");
    if (btnNone) {
        btnNone.addEventListener("click", function() {
            checkboxes.forEach(function(cb) { cb.checked = false; });
            updateCounter();
        });
    }

    if (applyAll) {
        applyAll.addEventListener("change", function() {
            var val = this.value;
            if (!val) return;
            document.querySelectorAll(".target-classe-select:not(:disabled)").forEach(function(sel) {
                sel.value = val;
            });
        });
    }

    updateCounter();
});
</script>';
require_once('./include/layout.php');
?>
