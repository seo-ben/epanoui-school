<?php
session_start();
require_once('./session.php');
require_once('./function_call.php');

// Sécurité : Seuls les professeurs ont accès à cette page
if ($_SESSION['user_type'] !== 'professeur') {
    header('Location: ./dashboard.php');
    exit();
}

class ProfGradesManager {
    private $con;
    private $currentYear;
    private $enseignant;
    private $errors = [];

    public function __construct($con) {
        $this->con = $con;
        $this->setCurrentYear();
        $this->setEnseignant();
    }

    private function setCurrentYear() {
        $stmt = $this->con->prepare("SELECT id, annee FROM annees_scolaires WHERE statut = 1 LIMIT 1");
        $stmt->execute();
        $this->currentYear = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function setEnseignant() {
        $stmt = $this->con->prepare("SELECT id FROM enseignants WHERE user_id = ? LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $this->enseignant = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$this->enseignant) {
            die("Erreur : Aucun profil enseignant trouvé pour ce compte utilisateur.");
        }
    }

    public function getMyClasses() {
        $ecole_id = $_SESSION['ecole_id'] ?? 1;
        // On récupère les classes distinctes où le prof enseigne au moins une matière
        $sql = "SELECT DISTINCT c.id, c.nom, c.niveau_id 
                FROM classes c 
                JOIN enseignant_matiere em ON c.id = em.classe 
                WHERE em.enseignant_id = ? AND c.annee_id = ? AND c.ecole_id = ?
                ORDER BY c.nom ASC";
        $stmt = $this->con->prepare($sql);
        $stmt->execute([$this->enseignant['id'], $this->currentYear['id'], $ecole_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMyMatieres($classe_id) {
        $sql = "SELECT m.id, m.nom 
                FROM matieres m 
                JOIN enseignant_matiere em ON m.id = em.matiere_id 
                WHERE em.enseignant_id = ? AND em.classe = ? AND em.annee_id = ?
                ORDER BY m.nom ASC";
        $stmt = $this->con->prepare($sql);
        $stmt->execute([$this->enseignant['id'], $classe_id, $this->currentYear['id']]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStudents($classe_id, $matiere_id, $periode_id) {
        // Correction de la requête : utiliser des noms de paramètres distincts
        $sql = "SELECT e.id AS eleve_id, e.nom, e.prenom,
                       n.interro1, n.interro2, n.intero3, n.devoir, n.composition
                FROM eleves e
                LEFT JOIN notes n ON e.id = n.eleve_id 
                    AND n.matiere_id = :matiere_id 
                    AND n.periode = :periode_id
                    AND n.annee = :annee_id_note
                WHERE e.classe_id = :classe_id 
                AND e.annee_id = :annee_id_eleve
                ORDER BY e.nom, e.prenom";
        
        $stmt = $this->con->prepare($sql);
        $stmt->execute([
            'matiere_id' => $matiere_id,
            'periode_id' => $periode_id,
            'classe_id' => $classe_id,
            'annee_id_note' => $this->currentYear['id'],
            'annee_id_eleve' => $this->currentYear['id']
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveNotes($data) {
        try {
            $this->con->beginTransaction();
            foreach ($data['notes'] as $eleve_id => $note_types) {
                // Vérifier si la note existe déjà
                $stmt = $this->con->prepare("SELECT id FROM notes WHERE eleve_id = ? AND matiere_id = ? AND classe_id = ? AND periode = ? AND annee = ?");
                $stmt->execute([$eleve_id, $data['matiere_id'], $data['classe_id'], $data['periode_id'], $this->currentYear['id']]);
                $existing = $stmt->fetch();

                if ($existing) {
                    $sql_update = "UPDATE notes SET interro1 = ?, interro2 = ?, intero3 = ?, devoir = ?, composition = ?, updated_at = NOW() WHERE id = ?";
                    $this->con->prepare($sql_update)->execute([
                        $this->val($note_types['interro1']), $this->val($note_types['interro2']), $this->val($note_types['intero3']), 
                        $this->val($note_types['devoir']), $this->val($note_types['composition']), $existing['id']
                    ]);
                    $this->updateAverages($eleve_id, $data);
                } else {
                    $sql_insert = "INSERT INTO notes (eleve_id, matiere_id, classe_id, periode, annee, interro1, interro2, intero3, devoir, composition, created_at) 
                                   VALUES (?,?,?,?,?,?,?,?,?,?, NOW())";
                    $this->con->prepare($sql_insert)->execute([
                        $eleve_id, $data['matiere_id'], $data['classe_id'], $data['periode_id'], $this->currentYear['id'],
                        $this->val($note_types['interro1']), $this->val($note_types['interro2']), $this->val($note_types['intero3']), 
                        $this->val($note_types['devoir']), $this->val($note_types['composition'])
                    ]);
                    $this->updateAverages($eleve_id, $data);
                }
            }
            $this->con->commit();
            return true;
        } catch (Exception $e) {
            $this->con->rollBack();
            return false;
        }
    }

    private function val($v) {
        $v = str_replace(',', '.', trim($v));
        return ($v === '') ? null : floatval($v);
    }

    private function updateAverages($eleve_id, $data) {
        // Logique de calcul identique à noteg.php
        $sql = "UPDATE notes SET 
                moy_interro = (COALESCE(interro1, 0) + COALESCE(interro2, 0) + COALESCE(intero3, 0)) / NULLIF((CASE WHEN interro1 IS NOT NULL THEN 1 ELSE 0 END + CASE WHEN interro2 IS NOT NULL THEN 1 ELSE 0 END + CASE WHEN intero3 IS NOT NULL THEN 1 ELSE 0 END), 0),
                moy_classe = (COALESCE(moy_interro, 0) + COALESCE(devoir, 0)) / NULLIF((CASE WHEN moy_interro IS NOT NULL THEN 1 ELSE 0 END + CASE WHEN devoir IS NOT NULL THEN 1 ELSE 0 END), 0),
                note_general = (COALESCE(moy_classe, 0) + COALESCE(composition, 0)) / NULLIF((CASE WHEN moy_classe IS NOT NULL THEN 1 ELSE 0 END + CASE WHEN composition IS NOT NULL THEN 1 ELSE 0 END), 0)
                WHERE eleve_id = ? AND matiere_id = ? AND classe_id = ? AND periode = ? AND annee = ?";
        $this->con->prepare($sql)->execute([$eleve_id, $data['matiere_id'], $data['classe_id'], $data['periode_id'], $this->currentYear['id']]);
    }

    public function getCurrentYear() { return $this->currentYear; }
}

$mgr = new ProfGradesManager($con);
$myClasses = $mgr->getMyClasses();
$selected_classe = $_GET['classe_id'] ?? null;
$selected_periode = $_GET['periode_id'] ?? null;
$selected_matiere = $_GET['matiere_id'] ?? null;

$myMatieres = $selected_classe ? $mgr->getMyMatieres($selected_classe) : [];

// Périodes selon le cycle de la classe
$periodes = [];
if ($selected_classe) {
    foreach($myClasses as $c) {
        if ($c['id'] == $selected_classe) {
            $stmt = $con->prepare("SELECT id, nom, active FROM periodes WHERE niveau = ? ORDER BY id");
            $stmt->execute([$c['niveau_id']]);
            $periodes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $cycle_name = ($c['niveau_id'] == 2) ? "Semestre" : "Trimestre";
            break;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_notes'])) {
    if ($mgr->saveNotes($_POST)) {
        $success = "Notes enregistrées avec succès.";
    } else {
        $error = "Une erreur est survenue.";
    }
}

$students = ($selected_classe && $selected_periode && $selected_matiere) ? $mgr->getStudents($selected_classe, $selected_matiere, $selected_periode) : [];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Epanoui - Espace Enseignant</title>
    <?php require_once('./link.php') ?>
    <style>
        .note-input:focus { border-color: #4e5af2; box-shadow: 0 0 0 0.2rem rgba(78, 90, 242, 0.25); }
        /* Zone de défilement vertical pour la liste */
        .table-scroll { 
            max-height: 550px; 
            overflow-y: auto; 
            border: 1px solid #e3e6f0;
            border-radius: 5px;
        }
        /* En-tête fixe (Sticky) */
        .sticky-header th { 
            position: sticky; 
            top: 0; 
            background: #f8f9fa !important; 
            z-index: 10; 
            box-shadow: 0 2px 2px -1px rgba(0, 0, 0, 0.1);
        }
        .prof-header { background: linear-gradient(45deg, #4e73df, #224abe); color: white; padding: 20px; border-radius: 10px; margin-bottom: 25px; }
    </style>
</head>
<body>
    <?php require_once('./navbar-sidebar.php') ?>

    <div class="content-body">
        <div class="container-fluid">
            <div class="row page-titles mx-0">
                <div class="col-sm-6 p-md-0">
                    <div class="welcome-text">
                        <h4>Saisie des Notes (Espace Enseignant)</h4>
                        <p class="mb-0">Enregistrez les résultats de vos élèves pour l'année <?= htmlspecialchars($mgr->getCurrentYear()['annee']) ?></p>
                    </div>
                </div>
            </div>

            <?php if (isset($success)): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
            <?php if (isset($error)): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

            <div class="shadow-sm mb-4">
                <div class="card-body">
                    <form method="GET" id="filterForm" class="row align-items-end">
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Classe</label>
                            <select name="classe_id" class="form-control" onchange="this.form.submit()" required>
                                <option value="">Sélectionner une classe</option>
                                <?php foreach($myClasses as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= ($selected_classe == $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Matière</label>
                            <select name="matiere_id" class="form-control" onchange="this.form.submit()" required <?= !$selected_classe ? 'disabled' : '' ?>>
                                <option value="">Sélectionner une matière</option>
                                <?php foreach($myMatieres as $m): ?>
                                    <option value="<?= $m['id'] ?>" <?= ($selected_matiere == $m['id']) ? 'selected' : '' ?>><?= htmlspecialchars($m['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label"><?= $cycle_name ?? 'Période' ?></label>
                            <select name="periode_id" class="form-control" onchange="this.form.submit()" required <?= !$selected_classe ? 'disabled' : '' ?>>
                                <option value="">Sélectionner la période</option>
                                <?php foreach($periodes as $p): ?>
                                    <option value="<?= $p['id'] ?>" <?= ($selected_periode == $p['id']) ? 'selected' : '' ?>><?= htmlspecialchars($p['nom']) ?> <?= ($p['active'] ? '(Active)' : '') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="prof-note.php" class="btn btn-light btn-block">Réinitialiser</a>
                        </div>
                    </form>
                </div>
            </div>

            <?php if (!empty($students)): ?>
            <div class="card shadow-sm">
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="classe_id" value="<?= $selected_classe ?>">
                        <input type="hidden" name="matiere_id" value="<?= $selected_matiere ?>">
                        <input type="hidden" name="periode_id" value="<?= $selected_periode ?>">
                        
                        <div class="table-scroll">
                            <table class="table table-hover">
                                <thead class="thead-light sticky-header text-center">
                                    <tr>
                                        <th class="text-left">Élève</th>
                                        <th>Interro 1</th>
                                        <th>Interro 2</th>
                                        <th>Interro 3</th>
                                        <th>Devoir</th>
                                        <th>Composition</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students as $s): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($s['nom'] . ' ' . $s['prenom']) ?></strong></td>
                                        <td><input type="number" step="0.01" min="0" max="20" name="notes[<?= $s['eleve_id'] ?>][interro1]" value="<?= $s['interro1'] ?>" class="form-control note-input text-center"></td>
                                        <td><input type="number" step="0.01" min="0" max="20" name="notes[<?= $s['eleve_id'] ?>][interro2]" value="<?= $s['interro2'] ?>" class="form-control note-input text-center"></td>
                                        <td><input type="number" step="0.01" min="0" max="20" name="notes[<?= $s['eleve_id'] ?>][intero3]" value="<?= $s['intero3'] ?>" class="form-control note-input text-center"></td>
                                        <td><input type="number" step="0.01" min="0" max="20" name="notes[<?= $s['eleve_id'] ?>][devoir]" value="<?= $s['devoir'] ?>" class="form-control note-input text-center"></td>
                                        <td><input type="number" step="0.01" min="0" max="20" name="notes[<?= $s['eleve_id'] ?>][composition]" value="<?= $s['composition'] ?>" class="form-control note-input text-center"></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-right mt-4">
                            <button type="submit" name="save_notes" class="btn btn-primary btn-lg px-5">Enregistrer les Notes</button>
                        </div>
                    </form>
                </div>
            </div>
            <?php elseif ($selected_classe && $selected_periode && $selected_matiere): ?>
                <div class="alert alert-info">Aucun élève trouvé pour cette sélection.</div>
            <?php endif; ?>
        </div>
    </div>

    <?php require_once('./footer.php') ?>
    <?php require_once('./scriptjs.php') ?>
    
    <script>
        // Navigation au clavier (Flèches et Entrée)
        document.querySelectorAll('.note-input').forEach(input => {
            input.addEventListener('keydown', function(e) {
                const row = this.closest('tr');
                const colIndex = [...row.cells].indexOf(this.closest('td'));
                
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    row.nextElementSibling?.cells[colIndex].querySelector('input')?.focus();
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    row.previousElementSibling?.cells[colIndex].querySelector('input')?.focus();
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    let next = this.closest('td').nextElementSibling?.querySelector('input');
                    if (!next) next = row.nextElementSibling?.cells[1].querySelector('input');
                    next?.focus();
                }
            });
        });
    </script>
</body>
</html>
