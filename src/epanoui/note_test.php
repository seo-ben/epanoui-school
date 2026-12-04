<?php
session_start();
require_once('./config/config.php');

$classe_id = $_GET['classe_id']?? null;
$matiere_id = $_GET['matiere_id']?? null;
$numero_test = null;

class TestManager {
    private $con;
    private $currentYear;
    private $errors = [];
    private $success = '';
    private $availableTests = [];

    public function __construct($con) {
        $this->con = $con;
        $this->setCurrentYear();
    }

    private function setCurrentYear() {
        try {
            $stmt = $this->con->prepare("SELECT id, annee FROM annees_scolaires WHERE statut = 1 LIMIT 1");
            $stmt->execute();
            $this->currentYear = $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            $this->errors[] = "Erreur: " . $e->getMessage();
        }
    }

    public function getNextTestNumber($classe_id) {
        try {
            $stmt = $this->con->prepare("
                SELECT COALESCE(MAX(numero_test), 0) + 1 
                FROM teste_eleve 
                WHERE classe_id = ? 
                AND annee_id = ?
            ");
            $stmt->execute([$classe_id, $this->currentYear['id']]);
            return $stmt->fetchColumn();
        } catch (Exception $e) {
            $this->errors[] = "Erreur: " . $e->getMessage();
            return 1;
        }
    }

    public function getTestStatus($classe_id, $matiere_id, $numero_test) {
        try {
            // Vérifier si des notes existent déjà pour cette matière dans ce test
            $stmt = $this->con->prepare("
                SELECT COUNT(*) 
                FROM teste_eleve 
                WHERE classe_id = ? 
                AND matiere_id = ? 
                AND numero_test = ? 
                AND annee_id = ?
            ");
            $stmt->execute([$classe_id, $matiere_id, $numero_test, $this->currentYear['id']]);
            $hasNotes = $stmt->fetchColumn() > 0;

            // Obtenir le nombre total de matières pour cette classe
            $stmt = $this->con->prepare("
                SELECT COUNT(*) 
                FROM matieres 
                WHERE niveau_classe_id = (
                    SELECT niveau_classe_id FROM classes WHERE id = ?
                )
            ");
            $stmt->execute([$classe_id]);
            $totalMatieres = $stmt->fetchColumn();

            // Obtenir le nombre de matières déjà notées pour ce test
            $stmt = $this->con->prepare("
                SELECT COUNT(DISTINCT matiere_id) 
                FROM teste_eleve 
                WHERE classe_id = ? 
                AND numero_test = ? 
                AND annee_id = ?
            ");
            $stmt->execute([$classe_id, $numero_test, $this->currentYear['id']]);
            $notedMatieres = $stmt->fetchColumn();

            return [
                'hasNotes' => $hasNotes,
                'totalMatieres' => $totalMatieres,
                'notedMatieres' => $notedMatieres,
                'isComplete' => $notedMatieres == $totalMatieres
            ];
        } catch (Exception $e) {
            $this->errors[] = "Erreur: " . $e->getMessage();
            return null;
        }
    }

    public function getStudentsForTest($classe_id, $matiere_id, $numero_test) {
        try {
            $sql = "
                SELECT 
                    e.id, e.matricule, e.nom, e.prenom,
                    te.note,
                    COALESCE(rt.moyenne_generale, 0) as moyenne_generale,
                    COALESCE(rt.rang, 0) as rang
                FROM eleves e
                LEFT JOIN teste_eleve te ON e.id = te.eleve_id 
                    AND te.matiere_id = ? 
                    AND te.numero_test = ?
                    AND te.annee_id = ?
                LEFT JOIN (
                    SELECT 
                        eleve_id,
                        AVG(note) as moyenne_generale,
                        RANK() OVER (ORDER BY AVG(note) DESC) as rang
                    FROM teste_eleve
                    WHERE matiere_id = ?
                        AND numero_test = ?
                        AND annee_id = ?
                    GROUP BY eleve_id
                ) rt ON e.id = rt.eleve_id
                WHERE e.classe_id = ? 
                AND e.annee_id = ?
                ORDER BY e.nom, e.prenom
            ";
            
            $stmt = $this->con->prepare($sql);
            $stmt->execute([
                $matiere_id, 
                $numero_test,
                $this->currentYear['id'],
                $matiere_id,
                $numero_test,
                $this->currentYear['id'],
                $classe_id,
                $this->currentYear['id']
            ]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->errors[] = "Erreur: " . $e->getMessage();
            return [];
        }
    }

    public function saveTestNotes($data) {
        try {
            $this->con->beginTransaction();
    
            // Vérifier si des notes existent déjà pour cette matière et ce test
            $stmt = $this->con->prepare("
                SELECT COUNT(*) 
                FROM teste_eleve 
                WHERE classe_id = ? 
                AND matiere_id = ? 
                AND numero_test = ? 
                AND annee_id = ?
            ");
            $stmt->execute([
                $data['classe_id'],
                $data['matiere_id'],
                $data['numero_test'],
                $this->currentYear['id']
            ]);
            
            $exists = $stmt->fetchColumn() > 0;
    
            if (!$exists) {
                // Pour un nouveau test, utiliser le numéro fourni
                $insertStmt = $this->con->prepare("
                    INSERT INTO teste_eleve (
                        eleve_id, matiere_id, classe_id, niveau_id,
                        annee_id, numero_test, note, created_at, updated_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                ");
    
                foreach ($data['notes'] as $eleve_id => $note) {
                    $insertStmt->execute([
                        $eleve_id,
                        $data['matiere_id'],
                        $data['classe_id'],
                        $data['niveau_id'],
                        $this->currentYear['id'],
                        $data['numero_test'],  // Utiliser le numéro fourni
                        floatval($note)
                    ]);
                }
            } else {
                // Pour un test existant, on fait des mises à jour
                $updateStmt = $this->con->prepare("
                    UPDATE teste_eleve 
                    SET note = ?, updated_at = CURRENT_TIMESTAMP
                    WHERE eleve_id = ? 
                    AND matiere_id = ? 
                    AND classe_id = ? 
                    AND niveau_id = ? 
                    AND annee_id = ? 
                    AND numero_test = ?
                ");

                foreach ($data['notes'] as $eleve_id => $note) {
                    $updateStmt->execute([
                        floatval($note),
                        $eleve_id,
                        $data['matiere_id'],
                        $data['classe_id'],
                        $data['niveau_id'],
                        $this->currentYear['id'],
                        $data['numero_test']  // Garder le même numéro pour la mise à jour
                    ]);
                }
            }

            $this->con->commit();
            $this->success = "Notes enregistrées avec succès";
            return true;
        } catch (Exception $e) {
            $this->con->rollBack();
            $this->errors[] = "Erreur: " . $e->getMessage();
            return false;
        }
    }

    public function getTestResults($classe_id = null, $numero_test = null) {
        try {
            $sql = "
                SELECT 
                    e.nom, e.prenom,
                    rt.numero_test,
                    rt.moyenne_generale,
                    rt.rang,
                    rt.appreciation
                FROM resultats_tests rt
                JOIN eleves e ON rt.eleve_id = e.id
                WHERE rt.annee_id = ?
            ";
            $params = [$this->currentYear['id']];

            if ($classe_id) {
                $sql .= " AND rt.classe_id = ?";
                $params[] = $classe_id;
            }
            if ($numero_test) {
                $sql .= " AND rt.numero_test = ?";
                $params[] = $numero_test;
            }

            $sql .= " ORDER BY rt.numero_test, rt.rang";
            
            $stmt = $this->con->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->errors[] = "Erreur: " . $e->getMessage();
            return [];
        }
    }

    public function getAvailableTests($classe_id) {
        try {
            $stmt = $this->con->prepare("
                SELECT DISTINCT 
                    te.numero_test,
                    COUNT(DISTINCT te.matiere_id) as matieres_notees,
                    (
                        SELECT COUNT(*) 
                        FROM matieres 
                        WHERE niveau_classe_id = (
                            SELECT niveau_classe_id FROM classes WHERE id = ?
                        )
                    ) as total_matieres
                FROM teste_eleve te
                WHERE te.classe_id = ? 
                AND te.annee_id = ?
                GROUP BY te.numero_test
                ORDER BY te.numero_test DESC
            ");
            
            $stmt->execute([
                $classe_id,
                $classe_id,
                $this->currentYear['id']
            ]);
            
            $tests = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $nextTest = $this->getNextTestNumber($classe_id);
            
            return [
                'existing' => $tests,
                'next' => $nextTest
            ];
        } catch (Exception $e) {
            $this->errors[] = "Erreur: " . $e->getMessage();
            return ['existing' => [], 'next' => 1];
        }
    }

    // Getters pour les erreurs et succès
    public function getErrors() { return $this->errors; }
    public function getSuccess() { return $this->success; }
}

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
            $stmt = $this->con->prepare("
                SELECT c.id, c.nom, c.niveau_classe_id as niveau_id 
                FROM classes c 
                WHERE c.annee_id = ?
            ");
            $stmt->execute([$this->currentYear['id']]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->errors[] = "Erreur lors de la récupération des classes: " . $e->getMessage();
            return [];
        }
    }

    public function getPeriodes() {
        try {
            $stmt = $this->con->prepare("SELECT id, nom FROM periodes");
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


$testManager = new TestManager($con);
$gradeManager = new GradesManager($con);
$classes = $gradeManager->getClasses();
$semesters = $gradeManager->getPeriodes();
$matieres = $classe_id ? $gradeManager->getMatieres($classe_id) : [];

// Récupération des matières si une classe est sélectionnée
$matieres = $classe_id ? $gradeManager->getMatieres($classe_id) : [];

if ($classe_id) {
    // $numero_test = $testManager->getNextTestNumber($classe_id);
    $availableTests = $testManager->getAvailableTests($classe_id);
    $numero_test = $_GET['numero_test'] ?? $availableTests['next'];

    // Récupérer les informations de la classe pour le niveau_id
    $classe = array_filter($classes, function($c) use ($classe_id) {
        return $c['id'] == $classe_id;
    });
    $classe = reset($classe);
}

// Récupération des étudiants
$students = ($classe_id && $matiere_id) ? 
    $testManager->getStudentsForTest($classe_id, $matiere_id, $numero_test) : [];

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_notes'])) {
    if ($testManager->saveTestNotes($_POST)) {
        // Redirection avec message de succès
        $_SESSION['success_message'] = "Notes enregistrées avec succès";
        header("Location: note_test.php?classe_id=$classe_id&matiere_id=$matiere_id");
        exit();
    }
}

// Récupération des messages de la session
$success_message = $_SESSION['success_message'] ?? null;
unset($_SESSION['success_message']);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Tests</title>
    <?php require_once('./link.php') ?>
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #1cc88a;
            --danger-color: #e74a3b;
            --sidebar-width: 250px;
        }
        
        body {
            font-family: 'Nunito', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background-color: #f8f9fc;
        }
        
        .content-body {
            padding: 1.5rem;
        }
        
        .card {
            border: none;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            border-radius: 0.5rem;
        }
        
        .card-header {
            background-color: #f8f9fc;
            border-bottom: 1px solid #e3e6f0;
            padding: 1.25rem;
        }
        
        .card-title {
            color: #5a5c69;
            font-weight: 700;
            margin-bottom: 0;
        }
        
        .card-body {
            padding: 1.25rem;
        }
        
        .form-control, .form-select {
            border-radius: 0.35rem;
            padding: 0.8rem 1rem;
            font-size: 0.9rem;
            border: 1px solid #d1d3e2;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #bac8f3;
            box-shadow: 0 0 0 0.25rem rgba(78, 115, 223, 0.25);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 0.5rem 1.5rem;
            border-radius: 0.35rem;
            font-weight: 600;
            transition: all 0.2s;
        }
        
        .btn-primary:hover {
            background-color: #3a5fd9;
            border-color: #3a5fd9;
        }
        
        .btn-success {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
            padding: 0.5rem 1.5rem;
            border-radius: 0.35rem;
            font-weight: 600;
            transition: all 0.2s;
        }
        
        .btn-success:hover {
            background-color: #17a673;
            border-color: #17a673;
        }
        
        .alert {
            border-radius: 0.35rem;
            border: none;
        }
        
        .alert-success {
            background-color: #ebf9f1;
            color: #17a673;
            border-left: 4px solid var(--secondary-color);
        }
        
        .alert-danger {
            background-color: #fcf0f0;
            color: #e74a3b;
            border-left: 4px solid var(--danger-color);
        }
        
        .table {
            vertical-align: middle;
        }
        
        .table thead th {
            background-color: #f8f9fc;
            color: #5a5c69;
            font-weight: 700;
            border-bottom: 2px solid #e3e6f0;
            padding: 0.75rem;
            font-size: 0.85rem;
            text-transform: uppercase;
        }
        
        .table tbody tr:hover {
            background-color: #f8f9fc;
        }
        
        .form-label {
            font-weight: 600;
            color: #5a5c69;
            margin-bottom: 0.5rem;
        }
        
        .class-subject-selector {
            background-color: #fff;
            border-radius: 0.5rem;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 0.1rem 0.5rem 0 rgba(58, 59, 69, 0.1);
        }
        
        .note-input {
            width: 100px;
            text-align: center;
            font-weight: 600;
        }
        
        .badge-info {
            background-color: #36b9cc;
            color: white;
            padding: 0.4em 0.6em;
            border-radius: 0.25rem;
            font-size: 0.75em;
        }
        
        .test-selector {
            margin: 1.5rem 0;
            padding: 1rem;
            background-color: #fff;
            border-radius: 0.5rem;
            box-shadow: 0 0.1rem 0.5rem 0 rgba(58, 59, 69, 0.1);
        }
        
        .action-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .table-container {
            background-color: white;
            border-radius: 0.5rem;
            padding: 1rem;
            box-shadow: 0 0.1rem 0.5rem 0 rgba(58, 59, 69, 0.1);
        }
    </style>
</head>
<body>
    <?php require_once('./navbar-sidebar.php') ?>
    
    <div class="content-body">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">

                    
                    <?php if ($errors = $testManager->getErrors()): ?>
                        <div class="alert alert-danger d-flex align-items-center" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <div>
                                <?php foreach($errors as $error): ?>
                                    <p class="mb-0"><?= htmlspecialchars($error) ?></p>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($success_message): ?>
                        <div class="alert alert-success d-flex align-items-center" role="alert">
                            <div>
                                <?= htmlspecialchars($success_message) ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h4 class="card-title mb-0">
                                Gestion des Tests
                            </h4>
                        </div>
                        <div class="card-body">
                            <div class="class-subject-selector">
                                <form method="GET" action="" class="mb-4">
                                    <div class="row g-3">
                                        <div class="col-md-5">
                                            <div class="form-group">
                                                <label for="classe_id" class="form-label">
                                                    Classe
                                                </label>
                                                <select name="classe_id" id="classe_id" class="form-select shadow-none" required>
                                                    <option value="">Sélectionner une classe</option>
                                                    <?php foreach ($classes as $classe): ?>
                                                        <option value="<?= $classe['id'] ?>" 
                                                            <?= $classe_id == $classe['id'] ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($classe['nom']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-5">
                                            <div class="form-group">
                                                <label for="matiere_id" class="form-label">
                                                    Matière
                                                </label>
                                                <select name="matiere_id" id="matiere_id" class="form-select shadow-none" required>
                                                    <option value="">Sélectionner une matière</option>
                                                    <?php foreach ($matieres as $matiere): ?>
                                                        <option value="<?= $matiere['id'] ?>"
                                                            <?= $matiere_id == $matiere['id'] ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($matiere['nom']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-2 d-flex align-items-end pt-0">
                                            <div class="form-group">
                                                <label for="classe_id" class="form-label">
                                                    .
                                                </label>
                                                <button type="submit" class="btn btn-primary w-100">
                                                    Afficher
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                            
                            <?php if ($students): 
                                $testStatus = $testManager->getTestStatus($classe_id, $matiere_id, $numero_test);
                            ?>
                                <div class="test-selector">
                                    <div class="row align-items-end">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="numero_test" class="form-label">
                                                    <i class="bi bi-list-ol me-2"></i>Test N°
                                                </label>
                                                <select name="numero_test" id="numero_test" class="form-select shadow-none" required>
                                                    <?php if (isset($availableTests)): ?>
                                                        <?php if (!isset($_GET['numero_test'])): ?>
                                                            <option value="<?= $availableTests['next'] ?>" selected>
                                                                <i class="bi bi-plus-circle"></i> Nouveau Test N° <?= $availableTests['next'] ?>
                                                            </option>
                                                        <?php endif; ?>
                                                        <?php foreach ($availableTests['existing'] as $test): ?>
                                                            <option value="<?= $test['numero_test'] ?>" 
                                                                <?= (isset($_GET['numero_test']) && $_GET['numero_test'] == $test['numero_test']) ? 'selected' : '' ?>>
                                                                Test N° <?= $test['numero_test'] ?> 
                                                                (<?= $test['matieres_notees'] ?>/<?= $test['total_matieres'] ?> matières)
                                                            </option>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <form method="POST" action="">
                                    <input type="hidden" name="classe_id" value="<?= $classe_id ?>">
                                    <input type="hidden" name="matiere_id" value="<?= $matiere_id ?>">
                                    <input type="hidden" name="numero_test" id="hidden_numero_test" value="<?= $numero_test ?>">
                                    <input type="hidden" name="niveau_id" value="<?= $classe['niveau_id'] ?>">
                                    
                                    <div class="table-container">
                                        <div class="table-responsive">
                                            <table class="table table-hover" id="notes_table">
                                                <thead>
                                                    <tr>
                                                        <th>Matricule</th>
                                                        <th>Nom</th>
                                                        <th>Prénom</th>
                                                        <th>Note /20</th>
                                                        <th>Moyenne Générale</th>
                                                        <th>Rang</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($students as $student): ?>
                                                        <tr>
                                                            <td><?= htmlspecialchars($student['matricule']) ?></td>
                                                            <td><?= htmlspecialchars($student['nom']) ?></td>
                                                            <td><?= htmlspecialchars($student['prenom']) ?></td>
                                                            <td>
                                                                <input type="number" 
                                                                       class="form-control note-input" 
                                                                       name="notes[<?= $student['id'] ?>]"
                                                                       value="<?= $student['note'] ?? '' ?>"
                                                                       min="0" max="20" step="0.25" required>
                                                            </td>
                                                            <td>
                                                                <span class="badge bg-info">
                                                                    <?= number_format($student['moyenne_generale'], 2) ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <?php if ($student['rang']): ?>
                                                                    <span class="badge bg-primary"><?= $student['rang'] ?></span>
                                                                <?php else: ?>
                                                                    <span class="badge bg-secondary">-</span>
                                                                <?php endif; ?>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-end mt-4">
                                        <button type="submit" name="save_notes" class="btn btn-success action-btn">
                                            <i class="bi bi-save"></i> Enregistrer les notes
                                        </button>
                                    </div>
                                </form>
                            <?php else: ?>
                                <div class="alert alert-info d-flex align-items-center mt-4" role="alert">
                                    <div>
                                        Veuillez sélectionner une classe et une matière pour afficher les étudiants.
                                    </div>
                                </div>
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
        $(document).ready(function() {
            // Validation des notes
            $('input[type="number"]').on('input', function() {
                let value = parseFloat($(this).val());
                if (value < 0) $(this).val(0);
                if (value > 20) $(this).val(20);
            });
            
            $('#numero_test').change(function() {
                const selectedValue = $(this).val();
                $('#hidden_numero_test').val(selectedValue);
                updateNotesList();
            });

            // Mise à jour initiale du champ caché
            $('#hidden_numero_test').val($('#numero_test').val());

            $('#classe_id').change(function() {
                const classe_id = $(this).val();
                if (classe_id) {
                    // Mise à jour UI pour montrer le chargement
                    $('#matiere_id').html('<option value="">Chargement...</option>');
                    $('#numero_test').html('<option value="">Chargement...</option>');
                    
                    // Mettre à jour les matières
                    $.get('ajax_handlers.php', {
                        action: 'get_matieres',
                        classe_id: classe_id
                    }, function(data) {
                        $('#matiere_id').html(data);
                    });

                    // Mettre à jour les tests disponibles
                    $.get('ajax_handlers.php', {
                        action: 'get_available_tests',
                        classe_id: classe_id
                    }, function(data) {
                        $('#numero_test').html(data);
                    });
                } else {
                    $('#matiere_id').html('<option value="">Sélectionner une matière</option>');
                    $('#numero_test').html('<option value="">Sélectionner un test</option>');
                }
            });
            
            $('#numero_test').change(function() {
                updateNotesList();
            });

            // Gestion du changement de matière
            $('#matiere_id').change(function() {
                updateNotesList();
            });

            function updateNotesList() {
                const classe_id = $('#classe_id').val();
                const matiere_id = $('#matiere_id').val();
                const numero_test = $('#numero_test').val();

                if (classe_id && matiere_id && numero_test) {
                    // Afficher un indicateur de chargement
                    $('#notes_table tbody').html(
                        `<tr>
                            <td colspan="6" class="text-center">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Chargement...</span>
                                </div>
                                <p class="mt-2">Chargement des notes...</p>
                            </td>
                        </tr>`
                    );
                    
                    $.get('ajax_handlers.php', {
                        action: 'get_test_notes',
                        classe_id: classe_id,
                        matiere_id: matiere_id,
                        numero_test: numero_test
                    }, function(data) {
                        $('#notes_table tbody').html(data);
                    });
                }
            }

            // Highlight des lignes au survol
            $(document).on('mouseenter', '#notes_table tbody tr', function() {
                $(this).addClass('table-hover');
            }).on('mouseleave', '#notes_table tbody tr', function() {
                $(this).removeClass('table-hover');
            });
        });
    </script>
</body>
</html>