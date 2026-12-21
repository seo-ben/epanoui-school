<?php
session_start();
require_once('./session.php');
require_once('./function_call.php');

$ecole_id = $_SESSION['ecole_id'] ?? 1;

// Année active et autres années
$all_years = $con->query("SELECT id, annee, statut FROM annees_scolaires ORDER BY debut DESC")->fetchAll(PDO::FETCH_ASSOC);
$active_year = null;
$other_years = [];
foreach ($all_years as $y) {
    if ((int)$y['statut'] === 1) {
        $active_year = $y;
    } else {
        $other_years[] = $y;
    }
}
$active_year_id = $active_year['id'] ?? 0;

// Traitement de l'importation des professeurs depuis une année précédente
$import_success = '';
$import_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['import_professors'])) {
    $selected_prof_ids = $_POST['prof_ids'] ?? [];
    if (empty($selected_prof_ids)) {
        $import_error = "Veuillez sélectionner au moins un professeur à importer.";
    } elseif ($active_year_id <= 0) {
        $import_error = "Aucune année scolaire active trouvée.";
    } else {
        $imported = 0;
        $skipped = 0;

        $stmtGet = $con->prepare("SELECT * FROM enseignants WHERE id = ? AND ecole_id = ? LIMIT 1");
        $stmtCheck = $con->prepare("
            SELECT id FROM enseignants
            WHERE annee = ? AND ecole_id = ?
              AND ((email IS NOT NULL AND email != '' AND email = ?) OR (nom = ? AND prenom = ?))
            LIMIT 1
        ");
        $stmtInsert = $con->prepare("
            INSERT INTO enseignants (user_id, nom, prenom, genre, telephone, email, annee, ecole_id, password_show)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        foreach ($selected_prof_ids as $pid) {
            $pid = intval($pid);
            $stmtGet->execute([$pid, $ecole_id]);
            $p = $stmtGet->fetch(PDO::FETCH_ASSOC);
            if (!$p) continue;

            $stmtCheck->execute([
                $active_year_id,
                $ecole_id,
                $p['email'] ?? '',
                $p['nom'],
                $p['prenom']
            ]);
            if ($stmtCheck->fetch()) {
                $skipped++;
                continue;
            }

            $ok = $stmtInsert->execute([
                $p['user_id'] ?? null,
                $p['nom'],
                $p['prenom'],
                $p['genre'] ?? '',
                $p['telephone'] ?? null,
                $p['email'] ?? null,
                $active_year_id,
                $ecole_id,
                $p['password_show'] ?? null
            ]);
            if ($ok) {
                $imported++;
            }
        }

        if ($imported > 0) {
            $import_success = "$imported professeur(s) importé(s) avec succès pour l'année " . ($active_year['annee'] ?? '') . ".";
            if ($skipped > 0) {
                $import_success .= " ($skipped déjà présent(s) ignoré(s)).";
            }
        } elseif ($skipped > 0) {
            $import_error = "Tous les professeurs sélectionnés ($skipped) sont déjà enregistrés dans l'année active.";
        }
    }
}

$professeur = enseignants($con);

// Professeurs des autres années pour le modal d'importation
$existing_emails = [];
$existing_names = [];
foreach ($professeur as $cur) {
    if (!empty($cur['email'])) {
        $existing_emails[strtolower(trim($cur['email']))] = true;
    }
    $existing_names[strtolower(trim($cur['nom'] . '|' . $cur['prenom']))] = true;
}

$previous_profs = [];
if (!empty($other_years)) {
    $stmtPrev = $con->prepare("
        SELECT e.id, e.nom, e.prenom, e.genre, e.email, e.annee, a.annee AS annee_nom
        FROM enseignants e
        JOIN annees_scolaires a ON e.annee = a.id
        WHERE e.ecole_id = ? AND e.annee != ?
        ORDER BY a.debut DESC, e.nom ASC, e.prenom ASC
    ");
    $stmtPrev->execute([$ecole_id, $active_year_id]);
    $previous_profs = $stmtPrev->fetchAll(PDO::FETCH_ASSOC);
}

$default_source_year_id = $other_years[0]['id'] ?? 0;

// Contenu de la page (output buffering)
ob_start();
?>

    <div class="d-flex align-center justify-between mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold mb-1" style="font-size: 1.5rem;">Tous les professeurs</h2>
            <p class="text-muted mb-0" style="font-size: 0.9rem;">Année active : <strong><?= htmlspecialchars($active_year['annee'] ?? '') ?></strong></p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <button type="button" class="btn-ep btn-ep-outline" data-bs-toggle="modal" data-bs-target="#importProfsModal">
                <i class="fa fa-download"></i> Importer de l'année passée
            </button>
            <a href="./add-professor.php" class="btn-ep btn-ep-primary">
                <i class="fa fa-plus"></i> Ajouter un professeur
            </a>
        </div>
    </div>

    <?php if ($import_success): ?>
        <div class="alert-ep alert-ep-success mb-4">
            <i class="fa fa-check-circle"></i> <?= htmlspecialchars($import_success) ?>
        </div>
    <?php endif; ?>

    <?php if ($import_error): ?>
        <div class="alert-ep alert-ep-error mb-4">
            <i class="fa fa-exclamation-triangle"></i> <?= htmlspecialchars($import_error) ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-12">
            <div class="card-ep">
                <div class="card-ep-header d-flex align-center justify-between">
                    <h5 class="card-ep-title">Liste des professeurs</h5>
                    <span class="badge-ep badge-ep-info"><?= count($professeur) ?> professeur(s)</span>
                </div>
                <div class="card-ep-body">
                    <div class="table-responsive">
                        <table class="table-ep" id="example3" style="min-width: 100%">
                            <thead>
                                <tr>
                                    <th></th>
                                    <th>N°</th>
                                    <th>Nom</th>
                                    <th>Prénom</th>
                                    <th>Genre</th>
                                    <th>Email</th>
                                    <th>Code Login</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $professeurcount = 1; foreach ($professeur as $professeurs) : ?>
                                <tr>
                                    <td><img class="rounded-ep" width="35" src="./images/profile/profile.jpeg" alt=""></td>
                                    <td><strong><?= $professeurcount++ ?></strong></td>
                                    <td><?= htmlspecialchars($professeurs['nom']) ?></td>
                                    <td><?= htmlspecialchars($professeurs['prenom']) ?></td>
                                    <td><strong><?= htmlspecialchars($professeurs['genre']) ?></strong></td>
                                    <td><strong><?= htmlspecialchars($professeurs['email']) ?></strong></td>
                                    <td><span class="badge-ep badge-ep-dark" style="font-size: 0.85rem;"><?= htmlspecialchars($professeurs['password_show'] ?? '') ?></span></td>
                                    <td class="d-flex justify-content-center align-items-center gap-2">
                                        <a href="./edite-le-professeur.php?id=<?= $professeurs['user_id'] ?>" class="btn-ep btn-ep-outline" style="padding:0.4rem 0.8rem; font-size:0.85rem;">
                                            <i class="fa fa-pencil"></i>
                                        </a>
                                        <a href="./supprimer-le-professeur.php?id=<?= $professeurs['user_id'] ?>" class="btn-ep btn-ep-danger" style="padding:0.4rem 0.8rem; font-size:0.85rem;" onclick="return confirm('Supprimer ce professeur ?')">
                                            <i class="fa fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Importer des professeurs -->
    <div class="modal fade" id="importProfsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="fa fa-download text-ep-primary mr-2"></i>Importer les professeurs vers <?= htmlspecialchars($active_year['annee'] ?? '') ?>
                    </h5>
                    <button type="button" class="close" data-bs-dismiss="modal" aria-label="Fermer" style="border:none; background:none; font-size:1.4rem; cursor:pointer;">&times;</button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <div class="row mb-3">
                            <div class="col-md-5 mb-2 mb-md-0">
                                <label class="form-ep-label">Année source</label>
                                <select id="importSourceYear" class="form-ep-control">
                                    <?php foreach ($other_years as $oy): ?>
                                        <option value="<?= (int)$oy['id'] ?>" <?= (int)$oy['id'] === (int)$default_source_year_id ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($oy['annee']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-7">
                                <label class="form-ep-label">Rechercher un professeur</label>
                                <input type="text" id="importProfSearch" class="form-ep-control" placeholder="Filtrer par nom, prénom ou email...">
                            </div>
                        </div>

                        <div class="d-flex justify-between align-center mb-2">
                            <small class="text-muted" id="importSelectedCount">0 sélectionné(s)</small>
                            <div class="d-flex gap-2">
                                <button type="button" id="btnSelectAllProfs" class="btn btn-sm btn-outline-secondary">Tout cocher</button>
                                <button type="button" id="btnDeselectAllProfs" class="btn btn-sm btn-outline-secondary">Tout décocher</button>
                            </div>
                        </div>

                        <div style="max-height: 320px; overflow-y: auto; border: 1px solid var(--ep-border); border-radius: var(--ep-radius);">
                            <table class="table-ep mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 44px; text-align: center;">#</th>
                                        <th>Nom &amp; Prénom</th>
                                        <th>Email</th>
                                        <th>Statut</th>
                                    </tr>
                                </thead>
                                <tbody id="importProfListBody">
                                    <?php if (empty($previous_profs)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-4">Aucun professeur trouvé dans les années précédentes.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($previous_profs as $pp):
                                            $emailKey = strtolower(trim($pp['email'] ?? ''));
                                            $nameKey = strtolower(trim($pp['nom'] . '|' . $pp['prenom']));
                                            $already = ($emailKey && isset($existing_emails[$emailKey])) || isset($existing_names[$nameKey]);
                                        ?>
                                            <tr class="import-prof-row"
                                                data-year="<?= (int)$pp['annee'] ?>"
                                                data-search="<?= htmlspecialchars(strtolower($pp['nom'] . ' ' . $pp['prenom'] . ' ' . ($pp['email'] ?? ''))) ?>"
                                                style="<?= $already ? 'opacity: 0.6;' : '' ?>">
                                                <td style="text-align: center;">
                                                    <input type="checkbox"
                                                           class="import-prof-checkbox"
                                                           name="prof_ids[]"
                                                           value="<?= (int)$pp['id'] ?>"
                                                           <?= $already ? 'disabled' : '' ?>>
                                                </td>
                                                <td class="fw-semibold"><?= htmlspecialchars($pp['nom'] . ' ' . $pp['prenom']) ?></td>
                                                <td class="text-muted small"><?= htmlspecialchars($pp['email'] ?? '-') ?></td>
                                                <td>
                                                    <?php if ($already): ?>
                                                        <span class="badge-ep badge-ep-success">Déjà présent</span>
                                                    <?php else: ?>
                                                        <span class="badge-ep badge-ep-info">À importer</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-ep btn-ep-outline" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="import_professors" class="btn-ep btn-ep-primary">
                            <i class="fa fa-check"></i> Importer la sélection
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php
$page_content = ob_get_clean();
$page_title = 'Tous les professeurs';
$page_scripts = '<script>
document.addEventListener("DOMContentLoaded", function() {
    var yearSel = document.getElementById("importSourceYear");
    var searchInput = document.getElementById("importProfSearch");
    var rows = Array.from(document.querySelectorAll(".import-prof-row"));
    var countEl = document.getElementById("importSelectedCount");

    function filterImportRows() {
        var y = yearSel ? yearSel.value : "";
        var q = (searchInput ? searchInput.value : "").trim().toLowerCase();
        rows.forEach(function(r) {
            var matchYear = !y || r.dataset.year === y;
            var matchSearch = !q || r.dataset.search.indexOf(q) !== -1;
            r.style.display = (matchYear && matchSearch) ? "" : "none";
        });
        updateCount();
    }

    function updateCount() {
        if (!countEl) return;
        var checked = document.querySelectorAll(".import-prof-checkbox:checked").length;
        countEl.textContent = checked + " sélectionné(s)";
    }

    if (yearSel) yearSel.addEventListener("change", filterImportRows);
    if (searchInput) searchInput.addEventListener("input", filterImportRows);

    document.querySelectorAll(".import-prof-checkbox").forEach(function(cb) {
        cb.addEventListener("change", updateCount);
    });

    var btnAll = document.getElementById("btnSelectAllProfs");
    if (btnAll) {
        btnAll.addEventListener("click", function() {
            rows.forEach(function(r) {
                if (r.style.display !== "none") {
                    var cb = r.querySelector(".import-prof-checkbox:not(:disabled)");
                    if (cb) cb.checked = true;
                }
            });
            updateCount();
        });
    }

    var btnNone = document.getElementById("btnDeselectAllProfs");
    if (btnNone) {
        btnNone.addEventListener("click", function() {
            rows.forEach(function(r) {
                var cb = r.querySelector(".import-prof-checkbox");
                if (cb) cb.checked = false;
            });
            updateCount();
        });
    }

    filterImportRows();
});
</script>';
require_once('./include/layout.php');
?>
