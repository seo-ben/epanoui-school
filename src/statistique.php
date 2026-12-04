<?php
session_start();
require_once '../config/config.php';
require '../vendor/autoload.php';
require 'tFPDF-master/tfpdf.php';
require_once 'tFPDF-master/font/unifont/ttfonts.php';

class StatistiquesPDF extends tFPDF {
    private $con;
    private $periode_id;
    private $semestre_id;
    private $annee_id;
    
    public function __construct($con, $periode_id, $semestre_id, $annee_id) {
        parent::__construct('L', 'mm', 'A4');
        $this->con = $con;
        $this->periode_id = $periode_id;
        $this->semestre_id = $semestre_id;
        $this->annee_id = $annee_id;
        
        $this->AddFont('DejaVu', '', 'DejaVuSans.ttf', true);
        $this->AddFont('DejaVu', 'B', 'DejaVuSans-Bold.ttf', true);
        
        $this->SetMargins(10, 10, 10);
        $this->SetAutoPageBreak(true, 10);
    }

    function Header() {
        try {
            $periode = $this->getPeriodeInfo();
            $this->SetFont('DejaVu', 'B', 14);
            $this->Cell(0, 10, 'STATISTIQUES DÉTAILLÉES : ' . ($periode['nom'] ?? ''), 0, 1, 'C');
            
            $this->SetDrawColor(78, 90, 242);
            $this->SetLineWidth(0.6);
            $this->Line(10, $this->GetY(), 287, $this->GetY());
            $this->Ln(4);
        } catch (Exception $e) {
            $this->handleError($e);
        }
    }

    private function getPeriodeInfo() {
        $id = $this->periode_id ?: $this->semestre_id;
        $stmt = $this->con->prepare("SELECT nom FROM periodes WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function generateAllStats() {
        $info = $this->getPeriodeInfo();
        $nom = $info['nom'] ?? '';
        
        $cycle = 0;
        if (stripos($nom, 'Trimestre') !== false) $cycle = 1;
        elseif (stripos($nom, 'Semestre') !== false) $cycle = 2;

        $classes = $this->getAllClasses($cycle);
        foreach ($classes as $classe) {
            $this->AddPage();
            $this->generateClassHeader($classe);
            $this->generateStatsTable($classe);
        }
    }

    private function getAllClasses($cycle = 0) {
        $ecole_id = $_SESSION['ecole_id'] ?? 1;
        $sql = "
            SELECT c.id, c.nom as classe_nom, nc.nom as niveau_nom, 
                   CONCAT(e.nom, ' ', e.prenom) as titulaire,
                   (SELECT COUNT(*) FROM eleves WHERE classe_id = c.id AND annee_id = ?) as effectif 
            FROM classes c 
            JOIN niveau_classes nc ON c.niveau_classe_id = nc.id 
            LEFT JOIN titulaires t ON c.id = t.classe AND t.annee_scolaire = ? 
            LEFT JOIN enseignants e ON t.enseignant = e.id 
            WHERE c.annee_id = ? AND c.ecole_id = ?
        ";
        
        $params = [$this->annee_id, $this->annee_id, $this->annee_id, $ecole_id];
        
        if ($cycle > 0) {
            $sql .= " AND nc.niveau_id = ? ";
            $params[] = $cycle;
        }
        
        $sql .= " ORDER BY nc.id, c.nom ";
        
        $stmt = $this->con->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function generateClassHeader($classe) {
        $this->SetFillColor(240, 242, 255);
        $this->SetFont('DejaVu', 'B', 11);
        $titulaire = $classe['titulaire'] ? $classe['titulaire'] : 'Non défini';
        
        $this->Cell(80, 8, " CLASSE : " . $classe['classe_nom'], 1, 0, 'L', true);
        $this->Cell(120, 8, " TITULAIRE : " . $titulaire, 1, 0, 'L', true);
        $this->Cell(77, 8, " EFFECTIF : " . $classe['effectif'], 1, 1, 'L', true);
        $this->Ln(3);
    }

    private function generateStatsTable($classe) {
        $matieres = $this->getMatieres($classe['id']);
        if (empty($matieres)) return;

        $labelWidth = 45;
        $availableWidth = 287 - 10 - $labelWidth;
        $subjectWidth = max(14, floor($availableWidth / count($matieres)));
        
        $this->SetFont('DejaVu', 'B', 9);
        $this->SetFillColor(230, 230, 230);
        $this->Cell($labelWidth, 8, 'MATIÈRES', 1, 0, 'C', true);
        
        foreach ($matieres as $matiere) {
            $nom_court = $this->getAbbreviatedSubjectName($matiere['nom']);
            $this->Cell($subjectWidth, 8, $nom_court, 1, 0, 'C', true);
        }
        $this->Ln();

        $stats_structure = $this->getStatsStructure();
        
        foreach ($stats_structure as $label => $getValue) {
            $isPercentage = (strpos($label, 'POURCENTAGE') !== false);
            $isMoyenne = (strpos($label, 'MOYENNE') !== false);
            
            if ($isPercentage || $isMoyenne) {
                $this->SetFont('DejaVu', 'B', 9);
                $this->SetFillColor(245, 245, 255);
            } else {
                $this->SetFont('DejaVu', '', 9);
                $this->SetFillColor(255, 255, 255);
            }

            $this->Cell($labelWidth, 7.5, $label, 1, 0, 'L', true);
            
            foreach ($matieres as $matiere) {
                $stats = $this->getMatiereStat($matiere['id'], $classe['id']);
                $value = $getValue($stats);
                
                if ($isPercentage) {
                    $numVal = floatval($value);
                    if ($numVal >= 50) $this->SetTextColor(0, 100, 0);
                    else $this->SetTextColor(180, 0, 0);
                }
                
                $this->Cell($subjectWidth, 7.5, $value, 1, 0, 'C', true);
                $this->SetTextColor(0, 0, 0);
            }
            $this->Ln();
        }
    }

    private function getMatieres($classe_id) {
        $stmt = $this->con->prepare("
            SELECT m.* 
            FROM matieres m
            JOIN classes c ON m.niveau_classe_id = c.niveau_classe_id
            WHERE c.id = ?
            ORDER BY m.id
        ");
        $stmt->execute([$classe_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getAbbreviatedSubjectName($nom) {
        $map = [
            "Histoire-Géographie" => "H-G",
            "Physique-Chimie" => "SP",
            "L.V 2 : Allemand" => "All",
            "L.V 1 : Anglais" => "Ang",
            "Mathematiques" => "MATH",
            "Francais" => "Fr",
            "Philosophie" => "Philo",
            "Informatique" => "Info",
            "AGRICULTURE" => "Agri"
        ];
        return $map[$nom] ?? (strlen($nom) > 8 ? substr($nom, 0, 7) . '.' : $nom);
    }

    private function getStatsStructure() {
        return [
            'ONT COMPOSÉ' => fn($stats) => $stats['total_compose'],
            'MOYENNE ≥ 10' => fn($stats) => $stats['total_sup_10'],
            'POURCENTAGE %' => fn($stats) => $stats['total_compose'] > 0 ? 
                round(($stats['total_sup_10'] * 100) / $stats['total_compose'], 1) . '%' : '-',
            'EXCELLENCE ≥ 15' => fn($stats) => $stats['total_sup_15'],
            'INFÉRIEUR < 8' => fn($stats) => $stats['n_inf_8'],
            '[19 - 20]' => fn($stats) => $stats['n_19_20'],
            '[18 - 19[' => fn($stats) => $stats['n_18_19'],
            '[17 - 18[' => fn($stats) => $stats['n_17_18'],
            '[16 - 17[' => fn($stats) => $stats['n_16_17'],
            '[15 - 16[' => fn($stats) => $stats['n_15_16'],
            '[14 - 15[' => fn($stats) => $stats['n_14_15'],
            '[13 - 14[' => fn($stats) => $stats['n_13_14'],
            '[12 - 13[' => fn($stats) => $stats['n_12_13'],
            '[11 - 12[' => fn($stats) => $stats['n_11_12'],
            '[10 - 11[' => fn($stats) => $stats['n_10_11'],
            '[09 - 10[' => fn($stats) => $stats['n_9_10'],
            '[08 - 09[' => fn($stats) => $stats['n_8_9'],
            '[00 - 08[' => fn($stats) => $stats['n_inf_8']
        ];
    }

    private function getMatiereStat($matiere_id, $classe_id) {
        $current_periode_id = $this->periode_id ?: $this->semestre_id;
        $stmt = $this->con->prepare("
            WITH note_stats AS (
                SELECT note_general
                FROM notes 
                WHERE matiere_id = :matiere_id 
                AND classe_id = :classe_id
                AND periode = :periode_id
                AND annee = :annee_id
                AND note_general IS NOT NULL
            )
            SELECT 
                COUNT(*) as total_compose,
                SUM(CASE WHEN note_general >= 10 THEN 1 ELSE 0 END) as total_sup_10,
                SUM(CASE WHEN note_general >= 15 THEN 1 ELSE 0 END) as total_sup_15,
                COUNT(CASE WHEN note_general < 8 THEN 1 END) as n_inf_8,
                COUNT(CASE WHEN note_general >= 19 THEN 1 END) as n_19_20,
                COUNT(CASE WHEN note_general >= 18 AND note_general < 19 THEN 1 END) as n_18_19,
                COUNT(CASE WHEN note_general >= 17 AND note_general < 18 THEN 1 END) as n_17_18,
                COUNT(CASE WHEN note_general >= 16 AND note_general < 17 THEN 1 END) as n_16_17,
                COUNT(CASE WHEN note_general >= 15 AND note_general < 16 THEN 1 END) as n_15_16,
                COUNT(CASE WHEN note_general >= 14 AND note_general < 15 THEN 1 END) as n_14_15,
                COUNT(CASE WHEN note_general >= 13 AND note_general < 14 THEN 1 END) as n_13_14,
                COUNT(CASE WHEN note_general >= 12 AND note_general < 13 THEN 1 END) as n_12_13,
                COUNT(CASE WHEN note_general >= 11 AND note_general < 12 THEN 1 END) as n_11_12,
                COUNT(CASE WHEN note_general >= 10 AND note_general < 11 THEN 1 END) as n_10_11,
                COUNT(CASE WHEN note_general >= 9 AND note_general < 10 THEN 1 END) as n_9_10,
                COUNT(CASE WHEN note_general >= 8 AND note_general < 9 THEN 1 END) as n_8_9
            FROM note_stats
        ");
    
        $stmt->execute([
            'matiere_id' => $matiere_id,
            'classe_id' => $classe_id,
            'periode_id' => $current_periode_id,
            'annee_id' => $this->annee_id
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function handleError($e) {
        error_log($e->getMessage());
        die('Erreur PDF : ' . $e->getMessage());
    }
}

try {
    $periode_id = $_GET['periode_id'] ?? null;
    $annee_id = $_GET['annee_id'] ?? null;
    $semestre_id = $_GET['semestre_id'] ?? null;
    
    if (!$periode_id && !$semestre_id || !$annee_id) {
        throw new Exception('Paramètres manquants');
    }
    
    $pdf = new StatistiquesPDF($con, $periode_id, $semestre_id, $annee_id);
    $pdf->generateAllStats();
    $pdf->Output('I', 'Statistiques.pdf');
    
} catch (Exception $e) {
    die('Erreur : ' . $e->getMessage());
}
?>
