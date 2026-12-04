<?php
session_start();
require_once('./session.php');
require_once('./function_call.php');

// Récupérer l'année scolaire active
$sql = "SELECT id, annee FROM annees_scolaires WHERE statut = 1";
$stmt = $con->prepare($sql);
$stmt->execute();
$annees = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer les niveaux (Collège/Lycée)
$sql_levels = "SELECT id, type_niveau FROM nivaux";
$ecole_id = $_SESSION['ecole_id'] ?? 1;
$sql_classe = "SELECT c.id, c.nom, c.niveau_id, c.niveau_classe_id, nc.nom as niveau_classe_nom 
               FROM classes c 
               LEFT JOIN niveau_classes nc ON c.niveau_classe_id = nc.id 
               WHERE c.annee_id = :annee_id AND c.ecole_id = :ecole_id
               ";
$sql_semesters = "SELECT id, nom FROM periodes";

// Récupérer les paramètres de l'URL
$niveau_id = !empty($_GET['niveau_id']) ? intval($_GET['niveau_id']) : null;
$classe_id = !empty($_GET['classe_id']) ? intval($_GET['classe_id']) : null;
$periode_id = !empty($_GET['periode_id']) ? intval($_GET['periode_id']) : null;
$matiere_id = isset($_GET['matiere_id']) ? $_GET['matiere_id'] : "";

// Vérifier les informations du niveau et de la période si nécessaire
if($niveau_id || $classe_id || $periode_id) {
    // Vérifier la période
    $verifie_periode = $con->prepare("SELECT nom FROM periodes WHERE id = :periode_id");
    $verifie_periode->bindParam(':periode_id', $periode_id, PDO::PARAM_INT);
    $verifie_periode->execute();
    $periode_nom = $verifie_periode->fetch(PDO::FETCH_ASSOC);

    // Vérifier le niveau
    $sql_level = $con->prepare("SELECT id, type_niveau FROM nivaux WHERE id = :niveau_id");
    $sql_level->bindParam(':niveau_id', $niveau_id, PDO::PARAM_INT);
    $sql_level->execute();
    $niveaux = $sql_level->fetch(PDO::FETCH_ASSOC);

    // Récupérer les informations de la classe sélectionnée
    if($classe_id) {
        $sql_classe_info = $con->prepare("SELECT c.*, nc.nom as niveau_classe_nom 
            FROM classes c
            LEFT JOIN niveau_classes nc ON c.niveau_classe_id = nc.id
            WHERE c.id = :classe_id
        ");
        $sql_classe_info->bindParam(':classe_id', $classe_id, PDO::PARAM_INT);
        $sql_classe_info->execute();
        $classe_info = $sql_classe_info->fetch(PDO::FETCH_ASSOC);
    }
}

try {
    // Récupérer tous les niveaux
    $stmt_levels = $con->prepare($sql_levels);
    $stmt_levels->execute();
    $all_niveau = $stmt_levels->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer toutes les classes avec leurs niveaux associés
    $stmt_classe = $con->prepare($sql_classe);
    $stmt_classe->execute(['annee_id' => $annees['id'], 'ecole_id' => $ecole_id]);
    $classes = $stmt_classe->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer tous les semestres
    $stmt_semesters = $con->prepare($sql_semesters);
    $stmt_semesters->execute();
    $semesters = $stmt_semesters->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}

// Récupérer les matières en fonction du niveau et de la classe
$matieres = [];
if (isset($_GET['afficher-matiere'])) {
    if (empty($niveau_id)) {
        $message = "Veuillez préciser si c'est collège ou lycée.";
    } elseif (empty($classe_id)) {
        $message = "Veuillez préciser la classe.";
    } elseif (empty($periode_id)) {
        $message = "Veuillez préciser le trimestre ou le semestre.";
    } else {
        // Vérifier si c'est le lycée et une période incorrecte
        if ($niveaux['type_niveau'] === "Lycée" &&
            ($periode_nom['nom'] !== 'Semestre 1' && $periode_nom['nom'] !== 'Semestre 2')) {
            $message = "La période sélectionnée est invalide pour le lycée";
        } else {
            // Récupérer les matières en fonction du niveau_classe_id
            $sql_matiere = "SELECT DISTINCT matieres.id, matieres.nom
                FROM matieres 
                WHERE matieres.niveau_classe_id = (
                    SELECT niveau_classe_id 
                    FROM classes 
                    WHERE id = ?
                    AND niveau_id = ? 
                    AND annee_id = ?
                )
            ";
            
            $stmt_matiere = $con->prepare($sql_matiere);
            $stmt_matiere->execute([
                $classe_id,
                $niveau_id,
                $annees['id']
            ]);
            $matieres = $stmt_matiere->fetchAll(PDO::FETCH_ASSOC);

            if (empty($matieres)) {
                $message = "Aucune matière trouvée pour ce niveau et cette classe.";
            }
        }
    }
}

// Gestion de l'enregistrement des notes
if (isset($_POST['enregiestrer_note'])) {
    $errors = [];
    $niveau_id = isset($_POST['niveau_id']) ? intval($_POST['niveau_id']) : null;
    $classe_id = isset($_POST['classe_id']) ? intval($_POST['classe_id']) : null;
    $periode_id = isset($_POST['periode_id']) ? intval($_POST['periode_id']) : null;
    $matiere_id = isset($_POST['matiere_id']) ? intval($_POST['matiere_id']) : null;
    $type_note = isset($_POST['type_note']) ? $_POST['type_note'] : null;
    $notes = isset($_POST['notes']) ? $_POST['notes'] : [];

    // Validation des données
    if (!$niveau_id) $errors[] = "Le niveau est requis";
    if (!$classe_id) $errors[] = "La classe est requise";
    if (!$periode_id) $errors[] = "La période est requise";
    if (!$matiere_id) $errors[] = "La matière est requise";
    if (!$type_note) $errors[] = "Le type de note est requis";
    if (empty($notes)) $errors[] = "Aucune note n'a été soumise";

    // Vérification du type de note valide
    $valid_note_types = ['interro1', 'interro2', 'intero3', 'devoir', 'composition'];
    if (!in_array($type_note, $valid_note_types)) {
        $errors[] = "Type de note invalide";
    }

    if (empty($errors)) {
        // try {
            $con->beginTransaction();

            foreach ($notes as $eleve_id => $note) {
                // Nettoyage et validation de la note
                $note = str_replace(',', '.', trim($note));
                $note = $note === '' ? 0 : floatval($note);
                
                if ($note < 0 || $note > 20) {
                    throw new Exception("La note doit être comprise entre 0 et 20");
                }

                // Vérifier si l'élève appartient bien à la classe
                $stmt_verify = $con->prepare("SELECT id FROM eleves 
                    WHERE id = ? AND classe_id = ? AND annee_id = ?
                ");
                $stmt_verify->execute([$eleve_id, $classe_id, $annees['id']]);
                if (!$stmt_verify->fetch()) {
                    throw new Exception("Élève invalide détecté");
                }

                // Vérifier si une note existe déjà pour ce type
                $stmt_check = $con->prepare(" SELECT id, $type_note 
                    FROM notes 
                    WHERE eleve_id = ? 
                    AND matiere_id = ? 
                    AND classe_id = ? 
                    AND periode = ? 
                    AND annee = ?
                ");
                $stmt_check->execute([
                    $eleve_id,
                    $matiere_id,
                    $classe_id,
                    $periode_id,
                    $annees['id']
                ]);
                $existing_note = $stmt_check->fetch(PDO::FETCH_ASSOC);

                // if ($existing_note && $existing_note[$type_note] > 0) {
                //     throw new Exception("Une note de type $type_note existe déjà pour certains élèves");
                // }

                if ($existing_note) {
                    // Mise à jour de la note existante
                    $stmt_update = $con->prepare("UPDATE notes 
                        SET $type_note = ?,
                            updated_at = CURRENT_TIMESTAMP
                        WHERE id = ?
                    ");
                    $stmt_update->execute([$note, $existing_note['id']]);
                } else {
                    // Création d'une nouvelle note
                    $stmt_insert = $con->prepare("INSERT INTO notes (
                            eleve_id, matiere_id, classe_id, periode, 
                            annee, $type_note, created_at, updated_at
                        ) VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                    ");
                    $stmt_insert->execute([
                       $eleve_id,
                        $matiere_id,
                        $classe_id,
                        $periode_id,
                        $annees['id'],
                        $note
                    ]);
                }

                // Mise à jour des moyennes
                $update_averages_sql = "UPDATE notes SET 
                    moy_interro = (
                        COALESCE(interro1, 0) + COALESCE(interro2, 0) + COALESCE(intero3, 0)
                    ) / (
                        CASE 
                            WHEN interro1 IS NOT NULL THEN 1 ELSE 0 END +
                            CASE WHEN interro2 IS NOT NULL THEN 1 ELSE 0 END +
                            CASE WHEN intero3 IS NOT NULL THEN 1 ELSE 0 END
                        ),
                    moy_classe = (
                        COALESCE(moy_interro, 0) + COALESCE(devoir, 0)
                    ) / (
                        CASE WHEN moy_interro IS NOT NULL THEN 1 ELSE 0 END +
                        CASE WHEN devoir IS NOT NULL THEN 1 ELSE 0 END
                    ),
                    note_general = (
                        COALESCE(moy_classe, 0) + COALESCE(composition, 0)
                    ) / (
                        CASE WHEN moy_classe IS NOT NULL THEN 1 ELSE 0 END +
                        CASE WHEN composition IS NOT NULL THEN 1 ELSE 0 END
                    )
                    WHERE eleve_id = ? 
                    AND matiere_id = ? 
                    AND classe_id = ? 
                    AND periode = ? 
                    AND annee = ?
                ";

                $stmt_update_averages = $con->prepare($update_averages_sql);
                $stmt_update_averages->execute([
                    $eleve_id,
                    $matiere_id,
                    $classe_id,
                    $periode_id,
                    $annees['id']
                ]);
            }

            $con->commit();
            $success = "Les notes ont été enregistrées avec succès.";

        // } catch (Exception $e) {
        //     $con->rollBack();
        //     $message = "Erreur lors de l'enregistrement des notes : " . $e->getMessage();
        // }
    } else {
        $message = implode("<br>", $errors);
    }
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
    <?php require_once('./navbar-sidebar.php') ?>
    <div class="content-body">
        <div class="container-fluid">
                <div class="col-md-12">
                <form method="GET" action="">
                    <div class="row">
                        <!-- On cache le sélecteur de niveau mais on garde l'input hidden -->
                        <input type="hidden" name="niveau_id" id="niveau_id" value="<?= $niveau_id ?>">
                        
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="classe">Classes</label>
                                <select name="classe_id" id="classeSelect" class="form-control">
                                    <option selected disabled>Choisir la classe</option>
                                    <?php foreach ($classes as $classe): ?>
                                        <option value="<?= $classe['id'] ?>" 
                                                data-niveau="<?= $classe['niveau_id'] ?>" 
                                                <?= $classe_id == $classe['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($classe['nom']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="periode">Trimestre</label>
                                <select name="periode_id" id="periode" class="form-control">
                                    <option selected disabled>Choisir</option>
                                    <?php foreach ($semesters as $semester): ?>
                                        <option value="<?= $semester['id'] ?>" <?= $periode_id == $semester['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars(str_replace('Semestre', 'Trimestre', $semester['nom'])) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-md-4 d-flex justify-content-center align-items-center pt-2">
                            <button type="submit" class="btn btn-primary" name="afficher-matiere">Afficher les matières</button>
                        </div>
                    </div>
                </form>

                    <form action="" method="GET">
                        <input type="hidden" name="niveau_id" value="<?= htmlspecialchars($niveau_id) ?>">
                        <input type="hidden" name="classe_id" value="<?= htmlspecialchars($classe_id) ?>">
                        <input type="hidden" name="periode_id" value="<?= htmlspecialchars($periode_id) ?>">
                        
                        <div class="row mt-4">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="matiere">Matière</label>
                                    <select name="matiere_id" id="matiere" class="form-control">
                                        <option selected disabled>Choisir la matière</option>
                                        <?php foreach ($matieres as $matiere): ?>
                                            <option value="<?= $matiere['id'] ?>" <?= isset($matiere['id']) && $matiere_id == $matiere['id'] ? 'selected' : '' ?>><?= htmlspecialchars($matiere['nom']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3 d-flex justify-content-center align-items-center pt-1">
                                <button type="submit" class="btn btn-primary mt-1" name="afficher-etudiant">Afficher les Elèves</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <?php if (isset($message)) : ?>
                <div class="d-flex justify-content-center align-content-center">
                    <div class="alert alert-warning text-dark text-center font-weight-bold  w-50">
                        <?= htmlspecialchars($message) ?>
                    </div>
                </div>
                
            <?php endif ?>
            <?php if (isset($success)) : ?>
                <div class="d-flex justify-content-center align-content-center">
                    <div class="alert alert-success text-dark mt-4">
                        <?= htmlspecialchars($success) ?>
                    </div>
                </div>
            <?php endif ?>
            <!-- Display students and grade input form after selection -->
            <?php if (isset($_GET['afficher-etudiant'])) {
                    if(empty($niveau_id) || empty($classe_id) || empty($periode_id)){
                        $message = "preciser bien les choses";
                    }else {
                            $sql_students = "SELECT eleves.id AS eleve_id, eleves.nom, eleves.prenom
                                    FROM eleves
                                    WHERE eleves.classe_id = ? AND eleves.annee_id = ?";
                        $stmt_students = $con->prepare($sql_students);
                        $stmt_students->execute([$classe_id,$annees['id']]);
                        $students = $stmt_students->fetchAll(PDO::FETCH_ASSOC);
                    }
                   
                
                ?>
                <?php if (count($students) > 0): ?>
                    <div class="row pt-0 p-5">
                        <div class="col-md-12">
                            <form method="POST" action="">
                                <input type="hidden" name="niveau_id" value="<?= htmlspecialchars($niveau_id) ?>">
                                <input type="hidden" name="classe_id" value="<?= htmlspecialchars($classe_id) ?>">
                                <input type="hidden" name="periode_id" value="<?= htmlspecialchars($periode_id) ?>">
                                <input type="hidden" name="matiere_id" value="<?= htmlspecialchars($matiere_id) ?>">
                                <input type="hidden" name="annee_id" value="<?= htmlspecialchars($annees['id']) ?>">
                                
                                <div class="form-group">
                                    <label for="type_note">Type de note</label>
                                    <select name="type_note" id="type_note" class="form-control">
                                        <option selected disabled >Type de note</option> 
                                        <option value="interro1" <?= isset($_POST['porjet']) && $_POST['type_note'] == "interro1" ? 'selected' : '' ?>>Interrogation 1</option> 
                                        <option value="interro2" <?= isset($_POST['porjet']) && $_POST['type_note'] == "interro2" ? 'selected' : '' ?>>Interrogation 2</option> 
                                        <option value="intero3" <?= isset($_POST['porjet']) && $_POST['type_note'] == "interro2" ? 'selected' : '' ?>>Interrogation 3</option> 
                                        <option value="devoir" <?= isset($_POST['porjet']) && $_POST['type_note'] == "devoir" ? 'selected' : '' ?>>Devoir</option>
                                        <option value="composition" <?= isset($_POST['porjet']) && $_POST['type_note'] == "composition" ? 'selected' : '' ?>>Composition</option>
                                    </select>
                                </div>

                                <div class="table-responsive">
                                    <table id="example3" class="display" style="min-width: 845px">
                                        <thead>
                                            <tr>
                                                <th>Elèves</th>
                                                <th>Note</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($students as $student): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($student['nom'] . ' ' . $student['prenom']) ?></td>
                                                    <td>
                                                        <input type="number" name="notes[<?= $student['eleve_id'] ?>]" class="form-control" step="0.01" placeholder="0.00" min="0.00" max="20">
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="d-flex justify-content-center align-content-center">
                                    <button type="submit" class="btn btn-success w-50" name="enregiestrer_note">Enregistrer les Notes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="d-flex justify-content-center align-items-center ">
                        <h3>Aucun Elèves trouvé pour cette filière à ce niveau.</h3>
                    </div>
                <?php endif; ?>
            <?php } ?>
        </div>
    </div>
    <?php require_once('./footer.php') ?>
    </div>
    <?php require_once('./scriptjs.php') ?>
</body>
</html>

<script>
        document.addEventListener('DOMContentLoaded', function () {
            const classeSelect = $('#classeSelect');
            const periodeSelect = $('#periode');
            const matiereSelect = $('#matiere');
            const niveauInput = $('#niveau_id');

            // Initialisation Select2
            classeSelect.select2({ placeholder: "Choisir la classe", allowClear: true, width: '100%' });
            if(periodeSelect.length) periodeSelect.select2({ placeholder: "Choisir", allowClear: true, width: '100%' });
            if(matiereSelect.length) matiereSelect.select2({ placeholder: "Choisir la matière", allowClear: true, width: '100%' });

            function loadPeriodes(niveau_id, selected_id = null) {
                if (!periodeSelect.length) return;
                if (!niveau_id) {
                    periodeSelect.empty().append('<option selected disabled>Choisir</option>').trigger('change');
                    return;
                }
                periodeSelect.prop('disabled', true);
                fetch(`./src/api_periods.php?niveau_id=${niveau_id}`)
                    .then(response => response.json())
                    .then(data => {
                        periodeSelect.empty().append('<option selected disabled>Choisir</option>');
                        data.forEach(p => {
                            const option = new Option(p.periode, p.id, false, p.id == selected_id);
                            periodeSelect.append(option);
                        });
                        periodeSelect.prop('disabled', false).trigger('change');
                    });
            }

            function loadMatieres(classe_id, selected_id = null) {
                if (!matiereSelect.length) return;
                if (!classe_id) {
                    matiereSelect.empty().append('<option selected disabled>Choisir la matière</option>').trigger('change');
                    return;
                }
                matiereSelect.prop('disabled', true);
                fetch(`./src/api_matieres.php?classe_id=${classe_id}`)
                    .then(response => response.json())
                    .then(data => {
                        matiereSelect.empty().append('<option selected disabled>Choisir la matière</option>');
                        data.forEach(m => {
                            const option = new Option(m.nom, m.id, false, m.id == selected_id);
                            matiereSelect.append(option);
                        });
                        matiereSelect.prop('disabled', false).trigger('change');
                    });
            }

            classeSelect.on('change', function () {
                const selectedOption = this.options[this.selectedIndex];
                const niveauId = selectedOption ? selectedOption.dataset.niveau : null;
                const classeId = $(this).val();
                
                niveauInput.val(niveauId);
                loadPeriodes(niveauId);
                loadMatieres(classeId);
            });

            // Chargement initial
            const initialClasseId = "<?= $classe_id ?>";
            const initialPeriodeId = "<?= $periode_id ?>";
            const initialMatiereId = "<?= $matiere_id ?>";
            
            if (initialClasseId) {
                const selectedOption = classeSelect[0].options[classeSelect[0].selectedIndex];
                if (selectedOption) {
                    const niveauId = selectedOption.dataset.niveau;
                    loadPeriodes(niveauId, initialPeriodeId);
                    loadMatieres(initialClasseId, initialMatiereId);
                }
            }
        });
    </script>