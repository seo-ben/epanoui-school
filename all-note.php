<?php
session_start();

if (!$_SESSION['user_id'] AND !$_SESSION['user_type']) {
    header('location: ./');
}
require_once('./function_call.php');

// Activation du rapport d'erreurs
error_reporting(E_ALL);
ini_set('display_errors', 1);

    try {
        // Get current academic year
        $sql = "SELECT id, annee FROM annees_scolaires WHERE statut = 1";
        $stmt = $con->prepare($sql);
        $stmt->execute();
        $annees = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$annees) {
            throw new Exception("Aucune année scolaire active trouvée");
        }

        // Get initial data for classes (active school year only) and periods
        $ecole_id = $_SESSION['ecole_id'] ?? 1;
        $sql_classe = "SELECT id, nom, niveau_id, niveau_classe_id FROM classes WHERE ecole_id = ? AND annee_id = ? ORDER BY niveau_classe_id, nom";

        // Get selected values from GET parameters with proper validation
        $classe_id = filter_input(INPUT_GET, 'classe_id', FILTER_VALIDATE_INT);
        $matiere_id = filter_input(INPUT_GET, 'matiere_id', FILTER_VALIDATE_INT);
        $periode_id = filter_input(INPUT_GET, 'periode_id', FILTER_VALIDATE_INT);

        // Prepare and execute queries for dropdowns
        $stmt_classe = $con->prepare($sql_classe);
        $stmt_classe->execute([$ecole_id, $annees['id']]);
        $classes = $stmt_classe->fetchAll(PDO::FETCH_ASSOC);

        $periodes = [];
        if ($classe_id) {
            $selected_niveau_id = null;
            foreach ($classes as $c) {
                if ((int)$c['id'] === (int)$classe_id) {
                    $selected_niveau_id = $c['niveau_id'];
                    break;
                }
            }
            if ($selected_niveau_id) {
                $stmt_periodes = $con->prepare("
                    SELECT id, REPLACE(nom, 'Semestre', 'Trimestre') AS nom
                    FROM periodes
                    WHERE niveau = ? AND annee_scolaire_id = ?
                    ORDER BY id
                ");
                $stmt_periodes->execute([$selected_niveau_id, $annees['id']]);
                $periodes = $stmt_periodes->fetchAll(PDO::FETCH_ASSOC);
            }
        }

        // Get student grades if all parameters are set and valid
        if (isset($_GET['afficher']) && $classe_id && $matiere_id && $periode_id) {
            $sql_notes = "SELECT 
                e.id AS eleve_id,
                e.nom,
                e.prenom,
                COALESCE(n.interro1, 0) as interro1,
                COALESCE(n.interro2, 0) as interro2,
                COALESCE(n.intero3, 0) as intero3,
                COALESCE(n.devoir, 0) as devoir,
                COALESCE(n.composition, 0) as composition,
                COALESCE(n.moy_interro, 0) as moy_interro,
                COALESCE(n.moy_classe, 0) as moy_classe,
                COALESCE(n.note_general, 0) as note_general
            FROM eleves e
            LEFT JOIN notes n ON e.id = n.eleve_id 
                AND n.matiere_id = ?
                AND n.periode = ? 
                AND n.annee = ?
            WHERE e.classe_id = ?
            AND e.annee_id = ?
            ORDER BY e.nom, e.prenom";

            $stmt_notes = $con->prepare($sql_notes);
            $stmt_notes->execute([
                $matiere_id,
                $periode_id,
                $annees['id'],
                $classe_id,
                $annees['id']
            ]);
            $notes = $stmt_notes->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        $error = "Erreur de base de données: " . $e->getMessage();
} catch (Exception $e) {
    $error = "Erreur: " . $e->getMessage();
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
    <title>EPANOUI</title>
</head>
<body>
    <?php require_once('./navbar-sidebar.php') ?>
    <div class="content-body">
        <div class="container-fluid">
            <div class="row page-titles mx-0">
                <div class="col-sm-6 p-md-0">
                    <div class="welcome-text">
                        <h4>Consultation des Notes</h4>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <?php if (isset($error)): ?>
                                <div class="alert alert-danger">
                                    <?= htmlspecialchars($error) ?>
                                </div>
                            <?php endif; ?>

                            <form method="GET" action="" id="gradeForm">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="classe">Classe</label>
                                            <select name="classe_id" id="classe" class="form-control " required>
                                                <option value="">Sélectionner une classe</option>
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
                                            <label for="matiere">Matière</label>
                                            <select name="matiere_id" id="matiere" class="form-control" required>
                                                <option value="">Sélectionner une classe d'abord</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="periode">Période</label>
                                            <select name="periode_id" id="periode" class="form-control" required>
                                                <option value=""><?= $classe_id ? 'Sélectionner une période' : 'Sélectionner une classe d\'abord' ?></option>
                                                <?php foreach ($periodes as $periode): ?>
                                                    <option value="<?= $periode['id'] ?>"
                                                            <?= $periode_id == $periode['id'] ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($periode['nom']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mt-3">
                                    <div class="col-12 text-center">
                                        <button type="submit" name="afficher" class="btn btn-primary px-5">
                                            Afficher les notes
                                        </button>
                                    </div>
                                </div>
                            </form>

                            <?php if (isset($notes)): ?>
                                <div class="table-responsive mt-4">
                                    <table id="example3" class="display" style="min-width: 845px">
                                        <thead class="text-center">
                                            <tr>
                                                <th rowspan="2" class="align-middle">Nom et Prénom</th>
                                                <th colspan="3">Interrogations</th>
                                                <th rowspan="2" class="align-middle">Moyenne Interro</th>
                                                <th rowspan="2" class="align-middle">Devoir</th>
                                                <th rowspan="2" class="align-middle">Composition</th>
                                                <th rowspan="2" class="align-middle">Moyenne Classe</th>
                                                <th rowspan="2" class="align-middle">Note Générale</th>
                                            </tr>
                                            <tr>
                                                <th>Interro 1</th>
                                                <th>Interro 2</th>
                                                <th>Interro 3</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($notes as $note): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($note['nom'] . ' ' . $note['prenom']) ?></td>
                                                    <td class="text-center"><?= $note['interro1'] > 0 ? number_format($note['interro1'], 2) : '-' ?></td>
                                                    <td class="text-center"><?= $note['interro2'] > 0 ? number_format($note['interro2'], 2) : '-' ?></td>
                                                    <td class="text-center"><?= $note['intero3'] > 0 ? number_format($note['intero3'], 2) : '-' ?></td>
                                                    <td class="text-center"><?= $note['moy_interro'] > 0 ? number_format($note['moy_interro'], 2) : '-' ?></td>
                                                    <td class="text-center"><?= $note['devoir'] > 0 ? number_format($note['devoir'], 2) : '-' ?></td>
                                                    <td class="text-center"><?= $note['composition'] > 0 ? number_format($note['composition'], 2) : '-' ?></td>
                                                    <td class="text-center"><?= $note['moy_classe'] > 0 ? number_format($note['moy_classe'], 2) : '-' ?></td>
                                                    <td class="text-center font-weight-bold">
                                                        <?= $note['note_general'] > 0 ? number_format($note['note_general'], 2) : '-' ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <?php if (empty($notes)): ?>
                                    <div class="alert alert-info mt-3">
                                        Aucune note trouvée pour les critères sélectionnés.
                                    </div>
                                <?php endif; ?>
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
        const classeSelect = document.getElementById('classe');
        const matiereSelect = document.getElementById('matiere');
        const periodeSelect = document.getElementById('periode');
        const gradeForm = document.getElementById('gradeForm');
        
        // Initialize DataTable if it exists
        const gradesTable = document.getElementById('gradesTable');
        if (gradesTable) {
            $(gradesTable).DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/French.json'
                },
                order: [[0, 'asc']],
                responsive: true,
                dom: 'Bfrtip',
                buttons: [
                    'copy', 'csv', 'excel', 'pdf', 'print'
                ]
            });
        }

        // Function to update subjects dropdown
        async function updateMatieres(classeId) {
            if (!classeId) {
                matiereSelect.innerHTML = '<option value="">Sélectionner une classe d\'abord</option>';
                matiereSelect.disabled = true;
                return;
            }

            try {
                matiereSelect.disabled = true;
                
                const response = await fetch(`get_matieres.php?classe_id=${classeId}`);
                const data = await response.json();
                
                if (!response.ok) throw new Error(data.error || 'Erreur serveur');
                
                matiereSelect.innerHTML = '<option value="">Sélectionner une matière</option>';
                
                if (data.success && data.matieres) {
                    data.matieres.forEach(matiere => {
                        const option = new Option(matiere.nom, matiere.id);
                        matiereSelect.add(option);
                    });
                    
                    // Restore previous selection if exists
                    const previousMatiere = <?= json_encode($matiere_id) ?>;
                    if (previousMatiere) {
                        matiereSelect.value = previousMatiere;
                    }
                }
            } catch (error) {
                console.error('Erreur:', error);
                matiereSelect.innerHTML = '<option value="">Erreur de chargement</option>';
            } finally {
                matiereSelect.disabled = false;
            }
        }

        // Function to update periods dropdown
        async function updatePeriodes(classeId) {
            if (!classeId) {
                periodeSelect.innerHTML = '<option value="">Sélectionner une classe d\'abord</option>';
                periodeSelect.disabled = true;
                return;
            }

            try {
                periodeSelect.disabled = true;
                const response = await fetch(`get_periodes.php?classe_id=${encodeURIComponent(classeId)}`);
                const data = await response.json();
                if (!response.ok) throw new Error(data.error || 'Erreur serveur');

                periodeSelect.innerHTML = '<option value="">Sélectionner une période</option>';
                if (data.success && Array.isArray(data.periodes)) {
                    data.periodes.forEach(p => {
                        const option = new Option(p.nom, p.id);
                        periodeSelect.add(option);
                    });
                    const previousPeriode = <?= json_encode($periode_id) ?>;
                    if (previousPeriode) {
                        periodeSelect.value = previousPeriode;
                    }
                }
            } catch (error) {
                console.error('Erreur:', error);
                periodeSelect.innerHTML = '<option value="">Erreur de chargement</option>';
            } finally {
                periodeSelect.disabled = false;
            }
        }

        // Event listeners
        classeSelect.addEventListener('change', function() {
            updateMatieres(this.value);
            updatePeriodes(this.value);
        });

        // Initialize subjects and periods if class is selected
        if (classeSelect.value) {
            updateMatieres(classeSelect.value);
            if (periodeSelect.options.length <= 1) {
                updatePeriodes(classeSelect.value);
            }
        } else {
            matiereSelect.disabled = true;
            periodeSelect.disabled = true;
        }
    });
    </script>
</body>
</html>