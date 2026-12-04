<?php
require_once './config/config.php';

$action = $_GET['action'] ?? '';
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
    
            if ($exists) {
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
switch ($action) {
    case 'get_matieres':
        $classe_id = $_GET['classe_id'] ?? 0;
        try {
            $stmt = $con->prepare("
                SELECT DISTINCT m.id, m.nom
                FROM matieres m
                JOIN classes c ON m.niveau_classe_id = c.niveau_classe_id
                WHERE c.id = ?
                ORDER BY m.nom
            ");
            $stmt->execute([$classe_id]);
            
            echo '<option value="">Sélectionner une matière</option>';
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                echo "<option value='{$row['id']}'>{$row['nom']}</option>";
            }
        } catch (Exception $e) {
            echo '<option value="">Erreur lors du chargement</option>';
        }
        break;

        case 'get_available_tests':
            $classe_id = $_GET['classe_id'] ?? 0;
            $testManager = new TestManager($con);
            $availableTests = $testManager->getAvailableTests($classe_id);
            
            echo "<option value=''>Sélectionner un test</option>";
            echo "<option value='{$availableTests['next']}'>Nouveau Test N° {$availableTests['next']}</option>";
            
            foreach ($availableTests['existing'] as $test) {
                echo "<option value='{$test['numero_test']}'>
                    Test N° {$test['numero_test']} 
                    ({$test['matieres_notees']}/{$test['total_matieres']} matières)
                </option>";
            }
            break;
    
        case 'get_test_notes':
            $classe_id = $_GET['classe_id'] ?? 0;
            $matiere_id = $_GET['matiere_id'] ?? 0;
            $numero_test = $_GET['numero_test'] ?? 0;
            
            $testManager = new TestManager($con);
            $students = $testManager->getStudentsForTest($classe_id, $matiere_id, $numero_test);
            
            // Vérifier si c'est un nouveau test
            $isNewTest = $numero_test == $testManager->getNextTestNumber($classe_id);
            
            $html = "";
            foreach ($students as $student) {
                // Si c'est un nouveau test, on n'affiche pas les notes existantes
                $note = $isNewTest ? '' : (isset($student['note']) ? $student['note'] : '');
                $moyenne = $isNewTest ? '' : $student['moyenne_generale'];
                $rang = $isNewTest ? '' : $student['rang'];
                
                $html .= "
                    <tr>
                        <td>{$student['matricule']}</td>
                        <td>{$student['nom']}</td>
                        <td>{$student['prenom']}</td>
                        <td>
                            <input type='number' 
                                name='notes[{$student['id']}]' 
                                class='form-control' 
                                value='{$note}' 
                                min='0' 
                                max='20' 
                                step='0.25'>
                        </td>
                        <td>{$moyenne}</td>
                        <td>{$rang}</td>
                    </tr>";
            }
            echo $html;
            break;
        default:
            echo 'Action non reconnue';
            break;
}

if ($_GET['action'] === 'get_available_tests') {
    $classe_id = $_GET['classe_id'];
    $availableTests = $testManager->getAvailableTests($classe_id);
    
    echo "<option value='{$availableTests['next']}'>Nouveau Test N° {$availableTests['next']}</option>";
    
    foreach ($availableTests['existing'] as $test) {
        echo "<option value='{$test['numero_test']}'>
            Test N° {$test['numero_test']} 
            ({$test['matieres_notees']}/{$test['total_matieres']} matières)
        </option>";
    }
}
