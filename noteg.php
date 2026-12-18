<?php
session_start();
require_once('./session.php');
require_once('./function_call.php');

class GradesManager {
    private $con;
    private $currentYear;
    private $errors = [];
    private $success = '';

    public function __construct($con) {
        $this->con = $con;
        $this->setCurrentYear();
    }

    private function setCurrentYear() {
        try {
            $stmt = $this->con->prepare("SELECT id, annee FROM annees_scolaires WHERE statut = 1 LIMIT 1");
            $stmt->execute();
            $this->currentYear = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$this->currentYear) {
                throw new Exception("Aucune année scolaire active trouvée");
            }
        } catch (Exception $e) {
            $this->errors[] = "Erreur lors de la récupération de l'année scolaire: " . $e->getMessage();
        }
    }

    public function getClasses() {
        try {
            $ecole_id = $_SESSION['ecole_id'] ?? 1;
            $stmt = $this->con->prepare("
                SELECT c.id, c.nom, c.niveau_classe_id 
                FROM classes c 
                WHERE c.annee_id = ? AND c.ecole_id = ?
            ");
            $stmt->execute([$this->currentYear['id'], $ecole_id]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->errors[] = "Erreur lors de la récupération des classes: " . $e->getMessage();
            return [];
        }
    }

    public function getPeriodes() {
        try {
            $stmt = $this->con->prepare("SELECT id, nom, niveau FROM periodes");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->errors[] = "Erreur lors de la récupération des périodes: " . $e->getMessage();
            return [];
        }
    }

    public function getMatieres($classe_id) {
        try {
            $stmt = $this->con->prepare("
                SELECT DISTINCT m.id, m.nom
                FROM matieres m 
                JOIN classes c ON m.niveau_classe_id = c.niveau_classe_id
                WHERE c.id = ? AND c.annee_id = ?
            ");
            $stmt->execute([$classe_id, $this->currentYear['id']]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->errors[] = "Erreur lors de la récupération des matières: " . $e->getMessage();
            return [];
        }
    }

    public function getStudents($classe_id, $matiere_id = null, $periode_id = null) {
        try {
            $sql = "SELECT 
                e.id AS eleve_id, e.nom, e.prenom,
                    n.interro1, n.interro2, n.intero3, n.devoir, n.composition
                FROM eleves e
                LEFT JOIN notes n ON e.id = n.eleve_id 
                    AND n.matiere_id = :matiere_id 
                    AND n.periode = :periode_id
                    AND n.annee = :annee_id
                WHERE e.classe_id = :classe_id 
                AND e.annee_id = :annee_ids
                ORDER BY e.nom, e.prenom
            ";
            
            $stmt = $this->con->prepare($sql);
            $stmt->execute([
                'matiere_id' => $matiere_id,
                'periode_id' => $periode_id,
                'annee_id' => $this->currentYear['id'],
                'classe_id' => $classe_id,
                'annee_ids' => $this->currentYear['id'],
            ]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->errors[] = "Erreur lors de la récupération des élèves: " . $e->getMessage();
            return [];
        }
    }

    public function saveNotes($data) {
        if (!$this->validateNoteData($data)) {
            return false;
        }
    
        try {
            $this->con->beginTransaction();
    
            foreach ($data['notes'] as $eleve_id => $note_types) {
                $this->processStudentNotes($eleve_id, $note_types, $data);
            }
    
            $this->con->commit();
            
            // Créer l'URL de redirection avec les paramètres actuels
            $redirect_url = sprintf(
                "?classe_id=%d&periode_id=%d&matiere_id=%d",
                $data['classe_id'],
                $data['periode_id'],
                $data['matiere_id']
            );
            
            // Rediriger vers la même page avec les paramètres
            header('Location: ' . $redirect_url );
            exit();
            
        } catch (Exception $e) {
            $this->con->rollBack();
            $this->errors[] = "Erreur lors de l'enregistrement des notes: " . $e->getMessage();
            return false;
        }
    }

    private function validateNoteData($data) {
        $required = ['classe_id', 'periode_id', 'matiere_id', 'notes'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                $this->errors[] = "Le champ $field est requis";
                return false;
            }
        }
        return true;
    }

    private function processStudentNotes($eleve_id, $note_types, $data) {
        $existing_note = $this->getExistingNote($eleve_id, $data);
        
        if ($existing_note) {
            $this->updateNote($existing_note['id'], $note_types);
        } else {
            $this->insertNote($eleve_id, $note_types, $data);
        }
        
        $this->updateAverages($eleve_id, $data);
    }

    private function getExistingNote($eleve_id, $data) {
        $stmt = $this->con->prepare("
            SELECT id FROM notes 
            WHERE eleve_id = ? 
            AND matiere_id = ? 
            AND classe_id = ? 
            AND periode = ? 
            AND annee = ?
        ");
        $stmt->execute([
            $eleve_id,
            $data['matiere_id'],
            $data['classe_id'],
            $data['periode_id'],
            $this->currentYear['id']
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function updateNote($note_id, $note_types) {
        foreach ($note_types as $type => $value) {
            $value = $this->validateNoteValue($value);
            if ($value !== false) {
                $stmt = $this->con->prepare("
                    UPDATE notes 
                    SET $type = ?,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                ");
                $stmt->execute([$value, $note_id]);
            }
        }
    }

    private function insertNote($eleve_id, $note_types, $data) {
        $values = [];
        $columns = ['eleve_id', 'matiere_id', 'classe_id', 'periode', 'annee'];
        $placeholders = ['?', '?', '?', '?', '?'];
        
        $values[] = $eleve_id;
        $values[] = $data['matiere_id'];
        $values[] = $data['classe_id'];
        $values[] = $data['periode_id'];
        $values[] = $this->currentYear['id'];

        foreach ($note_types as $type => $value) {
            $value = $this->validateNoteValue($value);
            if ($value !== false) {
                $columns[] = $type;
                $placeholders[] = '?';
                $values[] = $value;
            }
        }

        $sql = sprintf(
            "INSERT INTO notes (%s, created_at, updated_at) 
             VALUES (%s, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)",
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        $stmt = $this->con->prepare($sql);
        $stmt->execute($values);
    }

    private function validateNoteValue($value) {
        $value = str_replace(',', '.', trim($value));
        if ($value === '' || $value === '--------') {
            return null;
        }
        $value = floatval($value);
        return ($value >= 0 && $value <= 20) ? $value : false;
    }

    private function updateAverages($eleve_id, $data) {
        $stmt = $this->con->prepare("UPDATE notes SET 
                moy_interro = (
                    COALESCE(interro1, 0) + COALESCE(interro2, 0) + COALESCE(intero3, 0)
                ) / NULLIF(
                    (CASE WHEN interro1 IS NOT NULL THEN 1 ELSE 0 END +
                     CASE WHEN interro2 IS NOT NULL THEN 1 ELSE 0 END +
                     CASE WHEN intero3 IS NOT NULL THEN 1 ELSE 0 END),
                    0
                ),
                moy_classe = (
                    COALESCE(moy_interro, 0) + COALESCE(devoir, 0)
                ) / NULLIF(
                    (CASE WHEN moy_interro IS NOT NULL THEN 1 ELSE 0 END +
                     CASE WHEN devoir IS NOT NULL THEN 1 ELSE 0 END),
                    0
                ),
                note_general = (
                    COALESCE(moy_classe, 0) + COALESCE(composition, 0)
                ) / NULLIF(
                    (CASE WHEN moy_classe IS NOT NULL THEN 1 ELSE 0 END +
                     CASE WHEN composition IS NOT NULL THEN 1 ELSE 0 END),
                    0
                )
            WHERE eleve_id = ? 
            AND matiere_id = ? 
            AND classe_id = ? 
            AND periode = ? 
            AND annee = ?
        ");
        
        $stmt->execute([
            $eleve_id,
            $data['matiere_id'],
            $data['classe_id'],
            $data['periode_id'],
            $this->currentYear['id']
        ]);
    }

    public function getErrors() {
        return $this->errors;
    }

    public function getSuccess() {
        return $this->success;
    }

    public function getCurrentYear() {
        return $this->currentYear;
    }
}

// Initialisation
$gradeManager = new GradesManager($con);
$classes = $gradeManager->getClasses();

// Déterminer la classe sélectionnée pour filtrer les périodes
$classe_id = isset($_GET['classe_id']) ? intval($_GET['classe_id']) : null;
$periode_id = isset($_GET['periode_id']) ? intval($_GET['periode_id']) : null;
$matiere_id = isset($_GET['matiere_id']) ? intval($_GET['matiere_id']) : null;

// Récupérer les périodes filtrées par le niveau de la classe
$semesters = [];
if ($classe_id) {
    $stmt = $con->prepare("SELECT niveau_id FROM classes WHERE id = ?");
    $stmt->execute([$classe_id]);
    $c_info = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($c_info) {
        $stmt_p = $con->prepare("
            SELECT id, REPLACE(nom, 'Semestre', 'Trimestre') as nom, niveau, active
            FROM periodes
            WHERE niveau = ?
              AND annee_scolaire_id = (SELECT id FROM annees_scolaires WHERE statut = 1 LIMIT 1)
            ORDER BY id
        ");
        $stmt_p->execute([$c_info['niveau_id']]);
        $semesters = $stmt_p->fetchAll(PDO::FETCH_ASSOC);
    }
} else {
    $semesters = $gradeManager->getPeriodes();
}

// Chargement des matières si classe sélectionnée
$matieres = $classe_id ? $gradeManager->getMatieres($classe_id) : [];
// Chargement des élèves si tous les critères sont sélectionnés
$students = ($classe_id && $periode_id && $matiere_id) ?  
    $gradeManager->getStudents($classe_id, $matiere_id, $periode_id) : [];

// Traitement du formulaire de notes
if (isset($_POST['enregistrer_note'])) {
    $gradeManager->saveNotes($_POST);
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
                <?php if ($errors = $gradeManager->getErrors()): ?>
                    <div class="alert alert-danger">
                        <?php foreach($errors as $error): ?>
                            <p><?= htmlspecialchars($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($success = $gradeManager->getSuccess()): ?>
                    <div class="alert alert-success">
                        <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>

                <!-- Formulaire de sélection -->
                <form method="GET" action="" id="selectionForm">
                <input type="hidden" name="annee_id" value="<?= htmlspecialchars($gradeManager->getCurrentYear()['id']) ?>">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="classe_id">Classes</label>
                                <select name="classe_id" id="classe_id" class="form-control" required>
                                    <option value="">Choisir la classe</option>
                                    <?php foreach ($classes as $classe): ?>
                                        <option value="<?= $classe['id'] ?>" data-niveau="<?= $classe['niveau_classe_id'] ?>"
                                                <?= $classe_id == $classe['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($classe['nom']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="form-group">
                                 <label for="periode_id" id="periode_label">Trimestre</label>
                                <select name="periode_id" id="periode_id" class="form-control" required>
                                    <option value="">Choisir la période</option>
                                    <?php foreach ($semesters as $semester): ?>
                                        <option value="<?= $semester['id'] ?>" 
                                                data-niveau="<?= htmlspecialchars($semester['niveau'] ?? '') ?>"
                                                data-active="<?= htmlspecialchars($semester['active'] ?? '') ?>"
                                                <?= $periode_id == $semester['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($semester['nom']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="matiere_id">Matière</label>
                                <select name="matiere_id" id="matiere_id" class="form-control" required>
                                    <option value="">Choisir la matière</option>
                                    <?php foreach ($matieres as $matiere): ?>
                                        <option value="<?= $matiere['id'] ?>" 
                                                <?= $matiere_id == $matiere['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($matiere['nom']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-12 text-dark">
                            <?php if ($matiere_id && !empty($matieres)): ?>
                                <?php 
                                $matiere_selectionnee = array_filter($matieres, function($m) use ($matiere_id) {
                                    return $m['id'] == $matiere_id;
                                });
                                $matiere_selectionnee = reset($matiere_selectionnee);
                                ?>
                                <?php if ($matiere_selectionnee): ?>
                                    <div class="alert alert-info text-dark font-bold ">
                                        Matière sélectionnée : <strong><?= htmlspecialchars($matiere_selectionnee['nom']) ?></strong>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>

                <!-- Table des notes -->
                <?php if (!empty($students)): ?>
                <form method="POST" action="" id="notesForm">
                    <input type="hidden" name="classe_id" value="<?= htmlspecialchars($classe_id) ?>">
                    <input type="hidden" name="periode_id" value="<?= htmlspecialchars($periode_id) ?>">
                    <input type="hidden" name="matiere_id" value="<?= htmlspecialchars($matiere_id) ?>">
                    
                    <div class="table-responsive mt-4">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Élèves</th>
                                    <th>Interro 1</th>
                                    <th>Interro 2</th>
                                    <th>Interro 3</th>
                                    <th>Devoir</th>
                                    <th>Composition</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $student): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($student['nom'] . ' ' . $student['prenom']) ?></td>
                                        <td>
                                            <input type="number" class="form-control note-input" 
                                                name="notes[<?= $student['eleve_id'] ?>][interro1]" 
                                                value="<?= isset($student['interro1']) ? htmlspecialchars($student['interro1']) : '' ?>"
                                                min="0" max="20" step="0.01">
                                        </td>
                                        <td>
                                            <input type="number" class="form-control note-input" 
                                                name="notes[<?= $student['eleve_id'] ?>][interro2]" 
                                                value="<?= isset($student['interro2']) ? htmlspecialchars($student['interro2']) : '' ?>"
                                                min="0" max="20" step="0.01">
                                        </td>
                                        <td>
                                            <input type="number" class="form-control note-input" 
                                                name="notes[<?= $student['eleve_id'] ?>][intero3]" 
                                                value="<?= isset($student['intero3']) ? htmlspecialchars($student['intero3']) : '' ?>"
                                                min="0" max="20" step="0.01">
                                        </td>
                                        <td>
                                            <input type="number" class="form-control note-input" 
                                                name="notes[<?= $student['eleve_id'] ?>][devoir]" 
                                                value="<?= isset($student['devoir']) ? htmlspecialchars($student['devoir']) : '' ?>"
                                                min="0" max="20" step="0.01">
                                        </td>
                                        <td>
                                            <input type="number" class="form-control note-input" 
                                                name="notes[<?= $student['eleve_id'] ?>][composition]" 
                                                value="<?= isset($student['composition']) ? htmlspecialchars($student['composition']) : '' ?>"
                                                min="0" max="20" step="0.01">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-center mt-3 mb-4 w-100">
                        <button type="submit" name="enregistrer_note" class="btn btn-success w-50">
                            Enregistrer les notes
                        </button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php require_once('./footer.php') ?>
    <?php require_once('./scriptjs.php') ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
        const selectionForm = document.getElementById('selectionForm');
        const classeSelect = document.getElementById('classe_id');
        const periodeSelect = document.getElementById('periode_id');
        const matiereSelect = document.getElementById('matiere_id');

        // Fonction pour filtrer les périodes (maintenant via AJAX)
        async function loadPeriodes(classeId) {
            try {
                const response = await fetch(`get_periodes.php?classe_id=${classeId}`);
                if (!response.ok) throw new Error('Network response was not ok');
                const data = await response.json();
                
                const label = document.getElementById('periode_label');
                if (data.success) {
                    // Mettre à jour le label
                    label.textContent = (data.niveau_id == "2") ? "Semestre" : "Trimestre";
                    
                    // Vider et remplir le select
                    const currentPeriodeId = periodeSelect.value;
                    periodeSelect.innerHTML = '<option value="">Choisir la période</option>';
                    
                    let activeId = null;
                    data.periodes.forEach(p => {
                        const option = document.createElement('option');
                        option.value = p.id;
                        option.textContent = p.nom;
                        if (p.active == "1") activeId = p.id;
                        if (p.id == currentPeriodeId) option.selected = true;
                        periodeSelect.appendChild(option);
                    });

                    // Sélection automatique de la période active si rien n'est sélectionné
                    if (!periodeSelect.value && activeId) {
                        periodeSelect.value = activeId;
                    }
                    return true;
                }
                return false;
            } catch (error) {
                console.error('Erreur lors du chargement des périodes:', error);
                return false;
            }
        }

        // Fonction pour charger les matières
        async function loadMatieres(classeId, autoSelectFirst = false) {
            try {
                const response = await fetch(`get_matieres.php?classe_id=${classeId}`);
                if (!response.ok) throw new Error('Network response was not ok');
                const data = await response.json();
                
                // Vider le select des matières
                const currentMatiereId = matiereSelect.value;
                matiereSelect.innerHTML = '<option value="">Choisir la matière</option>';
                
                if (data.success && data.matieres && data.matieres.length > 0) {
                    data.matieres.forEach((matiere, index) => {
                        const option = document.createElement('option');
                        option.value = matiere.id;
                        option.textContent = matiere.nom;
                        if (matiere.id == currentMatiereId) option.selected = true;
                        matiereSelect.appendChild(option);
                    });

                    // Si on doit auto-sélectionner la première matière
                    if (autoSelectFirst && !matiereSelect.value) {
                        matiereSelect.selectedIndex = 1; // Le premier après "Choisir..."
                    }
                }
                return true;
            } catch (error) {
                console.error('Erreur lors du chargement des matières:', error);
                return false;
            }
        }

        // Fonction de soumission sécurisée
        function triggerUpdate() {
            console.log("Tentative de mise à jour...", {
                classe: classeSelect.value,
                periode: periodeSelect.value,
                matiere: matiereSelect.value
            });
            
            if (classeSelect.value) {
                selectionForm.submit();
            }
        }

        classeSelect.addEventListener('change', function() {
            console.log("Classe changée");
            // Quand on change de classe, on réinitialise tout le reste pour éviter les erreurs de correspondance
            const url = new URL(window.location.href.split('?')[0]);
            url.searchParams.set('classe_id', this.value);
            window.location.href = url.toString();
        });

        periodeSelect.addEventListener('change', function() {
            console.log("Période changée");
            triggerUpdate();
        });
        
        matiereSelect.addEventListener('change', function() {
            console.log("Matière changée");
            triggerUpdate();
        });

        // Navigation avec les touches du clavier
        document.addEventListener('keydown', function(e) {
            if (!e.target.matches('.note-input')) return;

            const currentCell = e.target.closest('td');
            const currentRow = currentCell ? currentCell.parentElement : null;
            if (!currentRow) return;
            
            switch(e.key) {
                case 'ArrowDown':
                    e.preventDefault();
                    navigateVertical(currentCell, currentRow, 1);
                    break;
                case 'ArrowUp':
                    e.preventDefault();
                    navigateVertical(currentCell, currentRow, -1);
                    break;
                case 'Enter':
                    e.preventDefault();
                    navigateNext(e.target);
                    break;
            }
        });

        function navigateVertical(currentCell, currentRow, direction) {
            const targetRow = direction > 0 ? currentRow.nextElementSibling : currentRow.previousElementSibling;
            if (targetRow) {
                const targetInput = targetRow.cells[currentCell.cellIndex].querySelector('input');
                if (targetInput) targetInput.focus();
            }
        }

        function navigateNext(currentInput) {
            const inputs = Array.from(document.querySelectorAll('.note-input'));
            const currentIndex = inputs.indexOf(currentInput);
            const nextInput = inputs[currentIndex + 1];
            if (nextInput) nextInput.focus();
        }

        // Validation des notes
        document.getElementById('notesForm')?.addEventListener('submit', function(e) {
            const inputs = this.querySelectorAll('input[type="number"]');
            let valid = true;
            inputs.forEach(input => {
                const value = parseFloat(input.value);
                if (input.value !== '' && (value < 0 || value > 20)) {
                    valid = false;
                    input.classList.add('is-invalid');
                } else {
                    input.classList.remove('is-invalid');
                }
            });
            if (!valid) {
                e.preventDefault();
                alert('Les notes doivent être comprises entre 0 et 20');
            }
        });
    });
    </script>
</body>
</html>