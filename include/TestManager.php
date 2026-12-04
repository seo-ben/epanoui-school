<?php
class TestManager {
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
        } catch (Exception $e) {
            $this->errors[] = "Erreur: " . $e->getMessage();
        }
    }

    public function getNextTestNumber($classe_id, $matiere_id) {
        try {
            $stmt = $this->con->prepare("
                SELECT COALESCE(MAX(numero_test), 0) + 1 
                FROM teste_eleve 
                WHERE classe_id = ? 
                AND matiere_id = ?
                AND annee_id = ?
            ");
            $stmt->execute([$classe_id, $matiere_id, $this->currentYear['id']]);
            return $stmt->fetchColumn();
        } catch (Exception $e) {
            return 1;
        }
    }

    public function getAvailableTests($classe_id, $matiere_id) {
        try {
            $stmt = $this->con->prepare("
                SELECT DISTINCT numero_test
                FROM teste_eleve
                WHERE classe_id = ? 
                AND matiere_id = ?
                AND annee_id = ?
            ");
            $stmt->execute([$classe_id, $matiere_id, $this->currentYear['id']]);
            $existingTests = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            $tests = [];
            for ($i = 1; $i <= 10; $i++) {
                $tests[] = [
                    'numero_test' => $i,
                    'exists' => in_array($i, $existingTests)
                ];
            }
            
            // Trouver le prochain test suggéré
            $next = 1;
            for ($i = 1; $i <= 10; $i++) {
                if (!in_array($i, $existingTests)) {
                    $next = $i;
                    break;
                }
            }

            return [
                'list' => $tests,
                'next' => $next
            ];
        } catch (Exception $e) {
            return ['list' => [], 'next' => 1];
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
                    WHERE numero_test = ?
                        AND annee_id = ?
                    GROUP BY eleve_id
                ) rt ON e.id = rt.eleve_id
                WHERE e.classe_id = ? 
                AND e.annee_id = ?
                ORDER BY e.nom, e.prenom
            ";
            $stmt = $this->con->prepare($sql);
            $stmt->execute([
                $matiere_id, $numero_test, $this->currentYear['id'],
                $numero_test, $this->currentYear['id'],
                $classe_id, $this->currentYear['id']
            ]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }

    public function saveTestNotes($data) {
        try {
            $this->con->beginTransaction();
            foreach ($data['notes'] as $eleve_id => $note) {
                if ($note === '') continue;
                
                // Check if exists
                $stmt = $this->con->prepare("SELECT id FROM teste_eleve WHERE eleve_id = ? AND matiere_id = ? AND numero_test = ? AND annee_id = ?");
                $stmt->execute([$eleve_id, $data['matiere_id'], $data['numero_test'], $this->currentYear['id']]);
                $exists = $stmt->fetch();

                if ($exists) {
                    $upd = $this->con->prepare("UPDATE teste_eleve SET note = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $upd->execute([floatval($note), $exists['id']]);
                } else {
                    $ins = $this->con->prepare("INSERT INTO teste_eleve (eleve_id, matiere_id, classe_id, niveau_id, annee_id, numero_test, note, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)");
                    $ins->execute([$eleve_id, $data['matiere_id'], $data['classe_id'], $data['niveau_id'], $this->currentYear['id'], $data['numero_test'], floatval($note)]);
                }
            }
            $this->con->commit();
            return true;
        } catch (Exception $e) {
            $this->con->rollBack();
            $this->errors[] = $e->getMessage();
            return false;
        }
    }

    public function getErrors() { return $this->errors; }
}
?>
