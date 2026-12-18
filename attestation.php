<?php
session_start();
require_once('./session.php');
require_once('./function_call.php');

$ecole_id = $_SESSION['ecole_id'] ?? 1;

// Année scolaire active
$stmt = $con->prepare("SELECT id, annee FROM annees_scolaires WHERE statut = 1 LIMIT 1");
$stmt->execute();
$active_annee = $stmt->fetch(PDO::FETCH_ASSOC);
$annee_id = $active_annee['id'] ?? 0;
$annee_nom = $active_annee['annee'] ?? '';

// Niveaux
$niveaux = $con->query("SELECT id, type_niveau FROM nivaux ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

// Classes de l'école et année active
$stmt = $con->prepare("
    SELECT c.id, c.nom, c.niveau_id, n.type_niveau
    FROM classes c
    JOIN nivaux n ON c.niveau_id = n.id
    WHERE c.ecole_id = ? AND c.annee_id = ?
    ORDER BY c.niveau_classe_id ASC, c.nom ASC
");
$stmt->execute([$ecole_id, $annee_id]);
$all_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$selected_niveau_id = filter_input(INPUT_GET, 'niveau_id', FILTER_VALIDATE_INT) ?: 0;
$selected_classe_id = filter_input(INPUT_GET, 'classe_id', FILTER_VALIDATE_INT) ?: 0;

if ($selected_classe_id && !$selected_niveau_id) {
    foreach ($all_classes as $c) {
        if ((int)$c['id'] === $selected_classe_id) {
            $selected_niveau_id = (int)$c['niveau_id'];
            break;
        }
    }
}

$selected_classe_nom = '';
foreach ($all_classes as $c) {
    if ((int)$c['id'] === $selected_classe_id) {
        $selected_classe_nom = $c['nom'];
        break;
    }
}

$eleves = [];
if ($selected_classe_id > 0) {
    $stmt = $con->prepare("
        SELECT id, matricule, nom, prenom, genre, date_naissance, lieu_naissance
        FROM eleves
        WHERE classe_id = ? AND annee_id = ? AND ecole_id = ?
        ORDER BY nom ASC, prenom ASC
    ");
    $stmt->execute([$selected_classe_id, $annee_id, $ecole_id]);
    $eleves = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$page_title = 'Attestations de Scolarité';
ob_start();
?>

<div class="d-flex align-center justify-between mb-4 flex-wrap gap-2">
    <div>
        <h2 class="fw-bold mb-1" style="font-size: 1.5rem;">
            <i class="fa fa-file-alt text-ep-primary mr-2"></i>Attestations de Scolarité
        </h2>
        <p class="text-muted mb-0" style="font-size: 0.9rem;">Édition et génération des attestations officielles d'inscription et de scolarité.</p>
    </div>
    <span class="badge-ep badge-ep-info" style="font-size: 0.85rem; padding: 0.45rem 0.9rem;">
        <i class="fa fa-calendar mr-1"></i> Année Active : <?= htmlspecialchars($annee_nom) ?>
    </span>
</div>

<!-- Filtres -->
<div class="card-ep mb-4">
    <div class="card-ep-body">
        <form method="GET" action="" class="row align-items-end">
            <div class="col-md-4 mb-3 mb-md-0">
                <label class="form-ep-label" for="niveau_id">Niveau d'études</label>
                <select name="niveau_id" id="niveau_id" class="form-ep-control">
                    <option value="">Tous les niveaux</option>
                    <?php foreach ($niveaux as $niv): ?>
                        <option value="<?= (int)$niv['id'] ?>" <?= $selected_niveau_id === (int)$niv['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($niv['type_niveau']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5 mb-3 mb-md-0">
                <label class="form-ep-label" for="classe_id">Classe</label>
                <select name="classe_id" id="classe_id" class="form-ep-control" required>
                    <option value="">Sélectionner une classe...</option>
                    <?php foreach ($all_classes as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"
                                data-niveau="<?= (int)$c['niveau_id'] ?>"
                                <?= $selected_classe_id === (int)$c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nom']) ?> (<?= htmlspecialchars($c['type_niveau']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn-ep btn-ep-primary w-100">
                    <i class="fa fa-sync-alt"></i> Actualiser
                </button>
            </div>
        </form>
    </div>
</div>

<?php if ($selected_classe_id > 0): ?>
<div class="card-ep">
    <div class="card-ep-header d-flex align-center justify-between flex-wrap gap-2">
        <div>
            <div class="d-flex align-center gap-2">
                <h5 class="card-ep-title mb-0">
                    <i class="fa fa-users text-ep-primary mr-2"></i>Classe : <?= htmlspecialchars($selected_classe_nom) ?>
                </h5>
                <span class="badge-ep badge-ep-dark"><?= count($eleves) ?> Élève(s)</span>
            </div>
            <small class="text-muted">Année Scolaire : <strong><?= htmlspecialchars($annee_nom) ?></strong></small>
        </div>
        <?php if (!empty($eleves)): ?>
            <a href="./src/attestation.php?classe_id=<?= (int)$selected_classe_id ?>" target="_blank" class="btn-ep btn-ep-success" style="padding: 0.55rem 1.15rem; font-size: 0.88rem;">
                <i class="fa fa-file-pdf"></i> Générer pour toute la classe (PDF groupé)
            </a>
        <?php endif; ?>
    </div>
    <div class="card-ep-body">
        <?php if (empty($eleves)): ?>
            <div class="text-center text-muted py-4">
                <i class="fa fa-user-slash mb-2" style="font-size: 2rem; opacity: 0.4;"></i>
                <p class="mb-0">Aucun élève inscrit dans cette classe pour l'année active.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table id="attestationTable" class="table-ep display w-100">
                    <thead>
                        <tr>
                            <th style="width: 120px;">Matricule</th>
                            <th>Nom &amp; Prénom de l'élève</th>
                            <th style="width: 130px;">Genre</th>
                            <th style="width: 150px; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($eleves as $el):
                            $initials = strtoupper(mb_substr(trim($el['nom']), 0, 1) . mb_substr(trim($el['prenom']), 0, 1));
                            $isFemale = stripos($el['genre'] ?? '', 'f') === 0;
                        ?>
                            <tr>
                                <td><span class="text-muted fw-semibold"><?= htmlspecialchars($el['matricule'] ?? '-') ?></span></td>
                                <td>
                                    <div class="d-flex align-center gap-2">
                                        <span class="rounded-circle d-inline-flex align-center justify-content-center fw-bold"
                                              style="width:34px; height:34px; font-size:0.78rem; background:<?= $isFemale ? '#fce7f3' : '#e0e7ff' ?>; color:<?= $isFemale ? '#be185d' : '#4338ca' ?>;">
                                            <?= htmlspecialchars($initials) ?>
                                        </span>
                                        <span class="fw-semibold"><?= htmlspecialchars(strtoupper($el['nom']) . ' ' . $el['prenom']) ?></span>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($isFemale): ?>
                                        <span class="badge-ep" style="background:#fce7f3; color:#be185d;">
                                            <i class="fa fa-venus mr-1"></i> <?= htmlspecialchars($el['genre']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge-ep badge-ep-info">
                                            <i class="fa fa-mars mr-1"></i> <?= htmlspecialchars($el['genre'] ?: 'Masculin') ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: right;">
                                    <a href="./src/attestation.php?eleve_id=<?= (int)$el['id'] ?>&classe_id=<?= (int)$selected_classe_id ?>"
                                       target="_blank"
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="fa fa-file-pdf"></i> Attestation
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php else: ?>
<div class="card-ep">
    <div class="card-ep-body text-center py-5 text-muted">
        <i class="fa fa-file-alt mb-3" style="font-size: 2.5rem; opacity: 0.35;"></i>
        <p class="mb-0">Sélectionnez une classe ci-dessus pour afficher les élèves et générer leurs attestations.</p>
    </div>
</div>
<?php endif; ?>

<?php
$page_content = ob_get_clean();
$page_scripts = '<script>
document.addEventListener("DOMContentLoaded", function() {
    var niveauSel = document.getElementById("niveau_id");
    var classeSel = document.getElementById("classe_id");
    var allOptions = Array.from(classeSel.querySelectorAll("option[data-niveau]"));

    function filterClasses() {
        var niv = niveauSel.value;
        allOptions.forEach(function(opt) {
            var show = !niv || opt.dataset.niveau === niv;
            opt.hidden = !show;
            opt.disabled = !show;
        });
        var selected = classeSel.options[classeSel.selectedIndex];
        if (selected && selected.hidden) {
            classeSel.value = "";
        }
    }

    niveauSel.addEventListener("change", filterClasses);
    filterClasses();

    if (window.jQuery && $.fn.DataTable && document.getElementById("attestationTable")) {
        $("#attestationTable").DataTable({
            pageLength: 25,
            language: {
                search: "Rechercher un élève :",
                lengthMenu: "Afficher _MENU_ élèves",
                info: "Affichage de _START_ à _END_ sur _TOTAL_ élèves",
                zeroRecords: "Aucun élève trouvé",
                paginate: { previous: "Précédent", next: "Suivant" }
            }
        });
    }
});
</script>';
require_once('./include/layout.php');
?>
