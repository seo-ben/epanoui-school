<?php
session_start();
require_once('./session.php');
require_once('./function_call.php');

// Récupérer l'année scolaire active
$sql = "SELECT id, annee FROM annees_scolaires WHERE statut = 1";
$stmt = $con->prepare($sql);
$stmt->execute();
$annee = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer la liste des élèves avec leurs classes et niveaux
$sql_eleves = "SELECT e.id, e.nom, e.prenom, c.id as classe_id, c.nom as classe_nom, n.id as niveau_id, n.type_niveau 
               FROM eleves e 
               JOIN classes c ON e.classe_id = c.id 
               JOIN nivaux n ON c.niveau_id = n.id
               WHERE e.annee_id = ?";
$stmt_eleves = $con->prepare($sql_eleves);
$stmt_eleves->execute([$annee['id']]);
$eleves = $stmt_eleves->fetchAll(PDO::FETCH_ASSOC);

// Variables pour stocker les sélections
$eleve_id = isset($_POST['eleve_id']) ? $_POST['eleve_id'] : (isset($_GET['eleve_id']) ? $_GET['eleve_id'] : null);
$periode_id = isset($_POST['periode_id']) ? $_POST['periode_id'] : (isset($_GET['periode_id']) ? $_GET['periode_id'] : null);

// Récupérer la liste des périodes (filtrée si un élève est déjà sélectionné)
if ($eleve_id) {
    // Récupérer le niveau de l'élève
    $sql_level = "SELECT c.niveau_id FROM eleves e JOIN classes c ON e.classe_id = c.id WHERE e.id = ?";
    $stmt_level = $con->prepare($sql_level);
    $stmt_level->execute([$eleve_id]);
    $student_level = $stmt_level->fetchColumn();

    $sql_periodes = "SELECT id, nom FROM periodes WHERE niveau = ?";
    $stmt_periodes = $con->prepare($sql_periodes);
    $stmt_periodes->execute([$student_level]);
} else {
    $sql_periodes = "SELECT id, nom FROM periodes";
    $stmt_periodes = $con->prepare($sql_periodes);
    $stmt_periodes->execute();
}
$periodes = $stmt_periodes->fetchAll(PDO::FETCH_ASSOC);

// Si un élève est sélectionné, récupérer ses informations et sa classe
if ($eleve_id) {
    $sql_eleve_info = "SELECT e.*, c.id as classe_id, c.nom as classe_nom, n.id as niveau_id, n.type_niveau 
                       FROM eleves e 
                       JOIN classes c ON e.classe_id = c.id 
                       JOIN nivaux n ON c.niveau_id = n.id
                       WHERE e.id = ?";
    $stmt_eleve_info = $con->prepare($sql_eleve_info);
    $stmt_eleve_info->execute([$eleve_id]);
    $eleve_info = $stmt_eleve_info->fetch(PDO::FETCH_ASSOC);

    // Vérifier la compatibilité entre le niveau et la période
    if ($periode_id) {
        $sql_periode = "SELECT nom FROM periodes WHERE id = ?";
        $stmt_periode = $con->prepare($sql_periode);
        $stmt_periode->execute([$periode_id]);
        $periode_info = $stmt_periode->fetch(PDO::FETCH_ASSOC);

        // Vérifier si le lycée utilise des semestres et le collège des trimestres
        if ($eleve_info['type_niveau'] == "Lycée" && 
            !str_contains(strtolower($periode_info['nom']), 'semestre')) {
            $error_message = "Attention : Les élèves du lycée sont évalués par semestre, pas par trimestre";
        } 
        elseif ($eleve_info['type_niveau'] == "Collège" && 
                str_contains(strtolower($periode_info['nom']), 'semestre')) {
            $error_message = "Attention : Les élèves du collège sont évalués par trimestre, pas par semestre";
        }
        else {
            // Récupérer les matières de la classe
            $sql_matieres = "SELECT m.* 
                FROM matieres m 
                WHERE m.niveau_classe_id = (
                    SELECT niveau_classe_id 
                    FROM classes 
                    WHERE id = ?
                )";
            $stmt_matieres = $con->prepare($sql_matieres);
            $stmt_matieres->execute([$eleve_info['classe_id']]);
            $matieres = $stmt_matieres->fetchAll(PDO::FETCH_ASSOC);
        }
    }
}

// Traitement de la modification des notes
if (isset($_POST['modifier_notes']) && !isset($error_message)) {
    foreach ($_POST['notes'] as $matiere_id => $types_notes) {
        foreach ($types_notes as $type_note => $valeur) {
            $valeur = ($valeur === '--------' || $valeur === '') ? null : floatval(str_replace(',', '.', $valeur));
            
            // Vérifier si une note existe déjà
            $sql_check = "SELECT id FROM notes 
                         WHERE eleve_id = ? 
                         AND matiere_id = ? 
                         AND periode = ? 
                         AND annee = ?";
            $stmt_check = $con->prepare($sql_check);
            $stmt_check->execute([$eleve_id, $matiere_id, $periode_id, $annee['id']]);
            $existing_note = $stmt_check->fetch(PDO::FETCH_ASSOC);

            if ($existing_note) {
                // Mise à jour
                $sql_update = "UPDATE notes SET $type_note = ? WHERE id = ?";
                $stmt_update = $con->prepare($sql_update);
                $stmt_update->execute([$valeur, $existing_note['id']]);
            } else {
                // Insertion
                $sql_insert = "INSERT INTO notes (eleve_id, matiere_id, classe_id, periode, annee, $type_note) 
                              VALUES (?, ?, ?, ?, ?, ?)";
                $stmt_insert = $con->prepare($sql_insert);
                $stmt_insert->execute([$eleve_id, $matiere_id, $eleve_info['classe_id'], $periode_id, $annee['id'], $valeur]);
            }

            // Mise à jour des moyennes
            $sql_update_averages = "UPDATE notes SET 
                moy_interro = (
                    IFNULL(interro1, 0) + IFNULL(interro2, 0) + IFNULL(intero3, 0)
                ) / NULLIF(
                    (CASE WHEN interro1 IS NOT NULL THEN 1 ELSE 0 END +
                     CASE WHEN interro2 IS NOT NULL THEN 1 ELSE 0 END +
                     CASE WHEN intero3 IS NOT NULL THEN 1 ELSE 0 END),
                    0
                ),
                moy_classe = (
                    IFNULL(moy_interro, 0) + IFNULL(devoir, 0)
                ) / 2,
                note_general = (
                    IFNULL(moy_classe, 0) + IFNULL(composition, 0)
                ) / 2
                WHERE eleve_id = ? AND matiere_id = ? AND periode = ? AND annee = ?";
            $stmt_update_averages = $con->prepare($sql_update_averages);
            $stmt_update_averages->execute([$eleve_id, $matiere_id, $periode_id, $annee['id']]);
        }
    }
    $success = "Les notes ont été modifiées avec succès.";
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
    <style>
        .note-input {
            width: 70px;
        }
    </style>
</head>
<body>
    <?php require_once('./navbar-sidebar.php') ?>
    <div class="content-body">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">Modification des notes</h4>
                        </div>
                        <div class="card-body">
                            <form method="GET" action="">
                                <div class="row mb-4">
                                    <div class="col-md-6">
                                        <div class="form-group position-relative">
                                            <label>Sélectionner l'élève</label>
                                            <?php
                                                $selected_eleve_label = '';
                                                foreach ($eleves as $el) {
                                                    if ((int)$eleve_id === (int)$el['id']) {
                                                        $selected_eleve_label = $el['nom'] . ' ' . $el['prenom'] . ' (' . $el['classe_nom'] . ' - ' . $el['type_niveau'] . ')';
                                                        break;
                                                    }
                                                }
                                            ?>
                                            <input type="hidden" name="eleve_id" id="eleve_id_hidden" value="<?= htmlspecialchars($eleve_id ?? '') ?>" required>
                                            <div class="position-relative">
                                                <input type="text" id="eleveSearchInput" class="form-control"
                                                       placeholder="Tapez un nom, prénom ou classe..."
                                                       value="<?= htmlspecialchars($selected_eleve_label) ?>"
                                                       autocomplete="off">
                                                <div id="eleveSearchList" class="ep-dropdown-menu w-100" style="max-height: 260px; overflow-y: auto; left: 0; right: 0;">
                                                    <?php foreach ($eleves as $eleve):
                                                        $label = $eleve['nom'] . ' ' . $eleve['prenom'] . ' (' . $eleve['classe_nom'] . ' - ' . $eleve['type_niveau'] . ')';
                                                    ?>
                                                        <button type="button"
                                                                class="ep-dropdown-item eleve-option <?= (int)$eleve_id === (int)$eleve['id'] ? 'fw-bold text-primary' : '' ?>"
                                                                data-id="<?= (int)$eleve['id'] ?>"
                                                                data-label="<?= htmlspecialchars($label) ?>">
                                                            <?= htmlspecialchars($label) ?>
                                                        </button>
                                                    <?php endforeach; ?>
                                                    <div id="eleveNoResult" class="px-3 py-2 text-muted small d-none">Aucun élève trouvé.</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                         <div class="form-group">
                                             <label id="periode_label"><?= (isset($eleve_info) && $eleve_info['type_niveau'] == 'Lycée') ? 'Semestre' : 'Trimestre' ?></label>
                                             <select name="periode_id" class="form-control" required>
                                                <option value="">Choisir une période</option>
                                                <?php foreach ($periodes as $periode): ?>
                                                    <option value="<?= $periode['id'] ?>" <?= $periode_id == $periode['id'] ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($periode['nom']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-center">
                                    <button type="submit" class="btn btn-primary">Afficher les notes</button>
                                </div>
                            </form>

                            <?php if (isset($error_message)): ?>
                                <div class="alert alert-danger mt-3 text-dark"><?= $error_message ?></div>
                            <?php endif; ?>

                            <?php if (isset($success)): ?>
                                <div class="alert alert-success mt-3 text-dark"><?= $success ?></div>
                            <?php endif; ?>

                            <?php if ($eleve_id && $periode_id && !isset($error_message)): ?>
                                <form method="POST" action="">
                                    <input type="hidden" name="eleve_id" value="<?= $eleve_id ?>">
                                    <input type="hidden" name="periode_id" value="<?= $periode_id ?>">
                                    
                                    <div class="table-responsive mt-4">
                                        <table id="example3" class="display" style="min-width: 100%">
                                            <thead>
                                                <tr>
                                                    <th>Matière</th>
                                                    <th>Interro 1</th>
                                                    <th>Interro 2</th>
                                                    <th>Interro 3</th>
                                                    <th>Devoir</th>
                                                    <th>Composition</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($matieres as $matiere): 
                                                    // Récupérer les notes existantes
                                                    $sql_notes = "SELECT * FROM notes 
                                                                WHERE eleve_id = ? 
                                                                AND matiere_id = ? 
                                                                AND periode = ? 
                                                                AND annee = ?";
                                                    $stmt_notes = $con->prepare($sql_notes);
                                                    $stmt_notes->execute([$eleve_id, $matiere['id'], $periode_id, $annee['id']]);
                                                    $notes = $stmt_notes->fetch(PDO::FETCH_ASSOC);
                                                ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars($matiere['nom']) ?></td>
                                                        <td>
                                                            <input type="number" class="form-control note-input w-100" min="0.00" max="20" name="notes[<?= $matiere['id'] ?>][interro1]" 
                                                                value="<?= isset($notes['interro1']) ? $notes['interro1'] : '--------' ?>" >
                                                        </td>
                                                        <td>
                                                            <input type="number" class="form-control note-input w-100" min="0.00" max="20" name="notes[<?= $matiere['id'] ?>][interro2]" 
                                                                value="<?= isset($notes['interro2']) ? $notes['interro2'] : '--------' ?>" >
                                                        </td>
                                                        <td>
                                                            <input type="number" class="form-control note-input w-100" min="0.00" max="20" name="notes[<?= $matiere['id'] ?>][intero3]" 
                                                                value="<?= isset($notes['intero3']) ? $notes['intero3'] : '--------' ?>" >
                                                        </td>
                                                        <td>
                                                            <input type="number" class="form-control note-input w-100" min="0.00" max="20" name="notes[<?= $matiere['id'] ?>][devoir]" 
                                                                value="<?= isset($notes['devoir']) ? $notes['devoir'] : '--------' ?>" >
                                                        </td>
                                                        <td>
                                                            <input type="number" class="form-control note-input w-100" min="0.00" max="20" name="notes[<?= $matiere['id'] ?>][composition]" 
                                                                value="<?= isset($notes['composition']) ? $notes['composition'] : '------' ?>">
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="text-center mt-3">
                                        <button type="submit" name="modifier_notes" class="btn btn-success">Enregistrer les modifications</button>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php require_once('./footer.php') ?>
    <?php require_once('./scriptjs.php') ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('eleveSearchInput');
        const listBox = document.getElementById('eleveSearchList');
        const hiddenInput = document.getElementById('eleve_id_hidden');
        const options = Array.from(document.querySelectorAll('#eleveSearchList .eleve-option'));
        const noResult = document.getElementById('eleveNoResult');

        function normalize(str) {
            return (str || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        }

        function filterOptions(query) {
            const q = normalize(query.trim());
            let visibleCount = 0;
            options.forEach(function(opt) {
                const match = !q || normalize(opt.dataset.label).includes(q);
                opt.style.display = match ? 'flex' : 'none';
                if (match) visibleCount++;
            });
            noResult.classList.toggle('d-none', visibleCount > 0);
        }

        searchInput.addEventListener('focus', function() {
            filterOptions('');
            listBox.classList.add('show');
            this.select();
        });

        searchInput.addEventListener('input', function() {
            filterOptions(this.value);
            listBox.classList.add('show');
        });

        options.forEach(function(opt) {
            opt.addEventListener('click', function() {
                const id = this.dataset.id;
                hiddenInput.value = id;
                searchInput.value = this.dataset.label;
                listBox.classList.remove('show');
                const url = new URL(window.location.href);
                url.searchParams.set('eleve_id', id);
                url.searchParams.delete('periode_id');
                window.location.href = url.toString();
            });
        });

        document.addEventListener('click', function(e) {
            if (!searchInput.contains(e.target) && !listBox.contains(e.target)) {
                listBox.classList.remove('show');
            }
        });
    });
    </script>
</body>
</html>