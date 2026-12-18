<?php
session_start();
require_once('./session.php');

$ecole_id = $_SESSION['ecole_id'] ?? 1;
// Requêtes SQL simplifiées avec filtre ecole_id
// Récupérer l'année scolaire active
$sql_annee = "SELECT id FROM annees_scolaires WHERE statut = 1";
$stmt_annee = $con->prepare($sql_annee);
$stmt_annee->execute();
$active_annee = $stmt_annee->fetch(PDO::FETCH_ASSOC);
$active_annee_id = $active_annee['id'] ?? null;

// Requêtes SQL simplifiées avec filtre ecole_id et annee_id
$sql_classe = "SELECT c.id, c.nom, c.niveau_id, n.type_niveau 
               FROM classes c 
               JOIN nivaux n ON c.niveau_id = n.id 
               WHERE c.ecole_id = :ecole_id AND c.annee_id = :annee_id
               ORDER BY c.niveau_classe_id ASC";
$stmt_classe = $con->prepare($sql_classe);
$stmt_classe->execute(['ecole_id' => $ecole_id, 'annee_id' => $active_annee_id]);
$classes = $stmt_classe->fetchAll(PDO::FETCH_ASSOC);
$classe_id = isset($_GET['classe_id']) ? $_GET['classe_id'] : "";
$periode_id = isset($_GET['periode_id']) ? $_GET['periode_id'] : "";

$selected_niveau_id = null;
if (!empty($classe_id)) {
    foreach ($classes as $c) {
        if ((string)$c['id'] === (string)$classe_id) {
            $selected_niveau_id = $c['niveau_id'];
            break;
        }
    }
}

$periode = [];
if ($selected_niveau_id !== null) {
    $stmt_p = $con->prepare("
        SELECT id, REPLACE(nom, 'Semestre', 'Trimestre') as periode, niveau
        FROM periodes
        WHERE niveau = ? AND annee_scolaire_id = ?
        ORDER BY id ASC
    ");
    $stmt_p->execute([$selected_niveau_id, $active_annee_id]);
    $periode = $stmt_p->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="fr">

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
    <?php require_once('./navbar-sidebar.php'); ?>
    <div class="content-body">
        <div class="container-fluid">
            <div class="row page-titles mx-0">
                <div class="col-sm-6 p-md-0">
                    <div class="welcome-text">
                        <h4>Gestion des Notes</h4>
                    </div>
                </div>
                <div class="col-sm-6 p-md-0 justify-content-sm-end mt-2 mt-sm-0 d-flex">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="./index.php">Home</a></li>
                        <li class="breadcrumb-item active"><a href="./note.php">Enregistrer note</a></li>
                    </ol>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <form method="GET" action="" id="noteForm">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="classe">Classes</label>
                                    <select name="classe_id" id="classeSelect" class="form-control" required>
                                        <option selected disabled>Choisir la classe</option>
                                        <?php foreach ($classes as $classe): ?>
                                            <option value="<?= $classe['id'] ?>" data-niveau="<?= $classe['niveau_id'] ?>"
                                                <?= $classe_id == $classe['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($classe['nom']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="hidden" name="niveau_id" id="niveau_id" value="">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="periode">Trimestre</label>
                                    <select name="periode_id" id="periode" class="form-control" required>
                                        <option value="" disabled <?= empty($periode_id) ? 'selected' : '' ?>>
                                            <?= empty($classe_id) ? 'Choisir d\'abord une classe' : 'Trimestre' ?>
                                        </option>
                                        <?php foreach ($periode as $p): ?>
                                            <option value="<?= $p['id'] ?>" data-niveau="<?= $p['niveau'] ?>" <?= $periode_id == $p['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($p['periode']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4 d-flex justify-content-center align-items-center pt-2">
                                <button type="submit" class="btn btn-primary" name="afficher-eleve">
                                    Afficher les bulletins
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Messages d'erreur et de succès -->
            <?php if (isset($message)): ?>
                <div class="alert alert-warning text-dark mt-4">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif ?>
            <?php if (isset($success)): ?>
                <div class="alert alert-success text-dark mt-4">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif ?>

            <!-- Affichage des étudiants -->
            <?php
            if (isset($_GET['afficher-eleve'])) {
                if (!empty($classe_id) && !empty($periode_id)) {
                    // Récupérer le niveau_id à partir de la classe
                    $sql_get_niveau = "SELECT classes.niveau_id ,nivaux.type_niveau  FROM classes
                                         join nivaux ON classes.niveau_id = nivaux.id
                                         WHERE classes.id = ?";
                    $stmt_niveau = $con->prepare($sql_get_niveau);
                    $stmt_niveau->execute([$classe_id]);
                    $niveau_result = $stmt_niveau->fetch(PDO::FETCH_ASSOC);
                    $niveau_id = $niveau_result['niveau_id'];

                    // Vérification de la période
                    $check_periode_sql = "SELECT p.id 
                                        FROM periodes p 
                                        WHERE p.id = ? 
                                        AND p.niveau = ?";

                    $stmt_check = $con->prepare($check_periode_sql);
                    $stmt_check->execute([$periode_id, $niveau_id]);

                    if ($stmt_check->rowCount() > 0) {
                        $sql_students = "SELECT DISTINCT 
                                           e.id AS eleve_id,
                                           e.nom,
                                           e.prenom,
                                           c.niveau_id,
                                           b.moyenne_generale,
                                           b.rang,
                                           n.type_niveau
                                       FROM eleves e
                                       JOIN classes c ON e.classe_id = c.id
                                       JOIN nivaux n ON c.niveau_id = n.id
                                       LEFT JOIN bulletins b ON e.id = b.eleve_id 
                                           AND b.periode_id = ? 
                                           AND b.annee_id = ?
                                       WHERE e.classe_id = ? 
                                       AND e.annee_id = ?
                                       ORDER BY e.nom, e.prenom, b.rang";

                        $stmt_students = $con->prepare($sql_students);
                        $stmt_students->execute([
                            $periode_id,
                            $active_annee_id,
                            $classe_id,
                            $active_annee_id
                        ]);

                        $students = $stmt_students->fetchAll(PDO::FETCH_ASSOC);

                        if (count($students) === 0) {
                            $message = "Aucun élève trouvé pour ces critères.";
                        }
                    } else {
                        $message = "La période sélectionnée ne correspond pas au niveau d'études.";
                    }
                } else {
                    $message = "Veuillez sélectionner une classe et une période.";
                }
                ?>
                <div class="d-flex">
                    <a href="./src/rang.php?periode_id=<?= $periode_id ?>&&classe_id=<?= $classe_id ?>"
                        class="btn btn-primary mx-3 ">Rang de la classe</a>
                    <?php if ($niveau_result['type_niveau'] == "Collège") { ?>
                        <a href="./src/college.php?periode_id=<?= $periode_id ?>&&classe_id=<?= $classe_id ?>&&niveau_id=<?= $niveau_id ?>"
                            class="btn btn-primary ">Tout les bulletins</a>
                    <?php } elseif ($niveau_result['type_niveau'] == "Lycée") { ?>
                        <a href="./src/lycee.php?periode_id=<?= $periode_id ?>&&classe_id=<?= $classe_id ?>&&niveau_id=<?= $niveau_id ?>"
                            class="btn btn-primary ">Tout les bulletins</a>
                    <?php }
                    ?>
                </div>
                <?php if (!empty($students)) { ?>
                    <div class="row mt-4">
                        <div class="col-md-12">
                            <div class="table-responsive">
                                <table id="example3" class="display" style="min-width: 845px">
                                    <thead>
                                        <tr>
                                            <th>Étudiant</th>
                                            <th>Moyenne</th>
                                            <th>Rang</th>
                                            <th>Telechargé</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($students as $student): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($student['nom'] . ' ' . $student['prenom']) ?></td>
                                                <td><?= $student['moyenne_generale'] ? number_format($student['moyenne_generale'], 2) : '-' ?>
                                                </td>
                                                <td><?= $student['rang'] == 1 ? $student['rang'] . 'ère' : $student['rang'] . 'ème' ?>
                                                </td>
                                                <td>
                                                    <?php if ($student['type_niveau'] == "Collège"): ?>
                                                        <a href="./src/pdf.php?classe_id=<?= $classe_id ?>&niveau_id=<?= $niveau_id ?>&eleve_id=<?= $student['eleve_id'] ?>&periode_id=<?= $periode_id ?>"
                                                            class="btn btn-primary">
                                                            Télécharger le relevé de note
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="./src/?classe_id=<?= $classe_id ?>&niveau_id=<?= $niveau_id ?>&eleve_id=<?= $student['eleve_id'] ?>&periode_id=<?= $periode_id ?>"
                                                            class="btn btn-primary">
                                                            Télécharger le relevé de note
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php } else { ?>
                    <div class="d-flex justify-content-center align-items-center">
                        <h3>Aucun bulletins trouvé</h3>
                    </div>
                <?php }
            } ?>
        </div>
    </div>
    <?php require_once('./footer.php') ?>
    <?php require_once('./scriptjs.php') ?>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const classeSelect = document.getElementById('classeSelect');
            const periodeSelect = document.getElementById('periode');
            const niveauInput = document.getElementById('niveau_id');

            function loadPeriodes(classeId, selectedPeriodeId = null) {
                if (!classeId) {
                    periodeSelect.innerHTML = '<option value="" selected disabled>Choisir d\'abord une classe</option>';
                    return;
                }

                periodeSelect.disabled = true;

                fetch(`./get_periodes.php?classe_id=${encodeURIComponent(classeId)}`)
                    .then(response => response.json())
                    .then(data => {
                        periodeSelect.innerHTML = '<option value="" disabled>Trimestre</option>';
                        if (data.success && Array.isArray(data.periodes)) {
                            data.periodes.forEach(p => {
                                const option = new Option(p.nom, p.id, false, String(p.id) === String(selectedPeriodeId));
                                periodeSelect.appendChild(option);
                            });
                            if (!selectedPeriodeId) {
                                periodeSelect.selectedIndex = 0;
                            }
                        }
                        periodeSelect.disabled = false;
                    })
                    .catch(error => {
                        console.error('Erreur lors du chargement des périodes:', error);
                        periodeSelect.disabled = false;
                    });
            }

            classeSelect.addEventListener('change', function () {
                const selectedOption = this.options[this.selectedIndex];
                const niveauId = selectedOption ? selectedOption.dataset.niveau : '';
                niveauInput.value = niveauId || '';
                loadPeriodes(this.value);
            });

            const initialClasseId = "<?= htmlspecialchars($classe_id) ?>";
            const initialPeriodeId = "<?= htmlspecialchars($periode_id) ?>";
            if (initialClasseId) {
                const selectedOption = classeSelect.options[classeSelect.selectedIndex];
                if (selectedOption && selectedOption.dataset.niveau) {
                    niveauInput.value = selectedOption.dataset.niveau;
                }
                if (periodeSelect.options.length <= 1) {
                    loadPeriodes(initialClasseId, initialPeriodeId);
                }
            }
        });
    </script>
</body>

</html>