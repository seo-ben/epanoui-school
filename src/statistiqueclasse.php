<?php
session_start();
require_once '../config/config.php';
require '../vendor/autoload.php';
require 'tFPDF-master/tfpdf.php';
require_once 'tFPDF-master/font/unifont/ttfonts.php';

class GlobalStatsPDF extends tFPDF {
    private $con;
    private $annee_id;
    private $periode_id;
    
    public function __construct($con, $annee_id, $periode_id) {
        parent::__construct('L', 'mm', 'A4');
        $this->con = $con;
        $this->annee_id = $annee_id;
        $this->periode_id = $periode_id;
        
        $this->AddFont('DejaVu', '', 'DejaVuSans.ttf', true);
        $this->AddFont('DejaVu', 'B', 'DejaVuSans-Bold.ttf', true);
        
        $this->SetMargins(10, 10, 10);
        $this->SetAutoPageBreak(true, 15);
    }

    function Header() {
        try {
            $stmt = $this->con->prepare("
                SELECT a.annee, p.nom as periode_nom 
                FROM annees_scolaires a 
                JOIN periodes p ON p.id = ?
                WHERE a.id = ?
            ");
            $stmt->execute([$this->periode_id, $this->annee_id]);
            $info = $stmt->fetch(PDO::FETCH_ASSOC);

            $this->SetFont('DejaVu', 'B', 16);
            $this->Cell(0, 12, 'STATISTIQUES GÉNÉRALES DES RÉSULTATS', 0, 1, 'C');
            $this->SetFont('DejaVu', '', 12);
            $this->Cell(0, 8, 'ANNÉE SCOLAIRE : ' . ($info['annee'] ?? '') . ' | PÉRIODE : ' . ($info['periode_nom'] ?? ''), 0, 1, 'C');
            
            $this->SetDrawColor(78, 90, 242);
            $this->SetLineWidth(0.8);
            $this->Line(10, $this->GetY(), 287, $this->GetY());
            $this->Ln(5);
        } catch (Exception $e) {
            error_log($e->getMessage());
        }
    }

    private function getPeriodeInfo() {
        $stmt = $this->con->prepare("SELECT nom FROM periodes WHERE id = ?");
        $stmt->execute([$this->periode_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function getClassStats($classe_id) {
        $ecole_id = $_SESSION['ecole_id'] ?? 1;
        $stmt = $this->con->prepare("
            SELECT 
                SUM(CASE WHEN e.genre = 'Masculin' THEN 1 ELSE 0 END) as garcons,
                SUM(CASE WHEN e.genre = 'Feminin' THEN 1 ELSE 0 END) as filles,
                COUNT(e.id) as total,
                SUM(CASE WHEN e.genre = 'Masculin' AND b.moyenne_generale >= 10 THEN 1 ELSE 0 END) as garcons_admis,
                SUM(CASE WHEN e.genre = 'Feminin' AND b.moyenne_generale >= 10 THEN 1 ELSE 0 END) as filles_admis,
                SUM(CASE WHEN b.moyenne_generale >= 10 THEN 1 ELSE 0 END) as total_admis,
                SUM(CASE WHEN e.genre = 'Masculin' AND b.moyenne_generale < 10 AND b.moyenne_generale IS NOT NULL THEN 1 ELSE 0 END) as garcons_recales,
                SUM(CASE WHEN e.genre = 'Feminin' AND b.moyenne_generale < 10 AND b.moyenne_generale IS NOT NULL THEN 1 ELSE 0 END) as filles_recales,
                SUM(CASE WHEN b.moyenne_generale < 10 AND b.moyenne_generale IS NOT NULL THEN 1 ELSE 0 END) as total_recales
            FROM eleves e
            LEFT JOIN bulletins b ON e.id = b.eleve_id AND b.periode_id = :periode AND b.annee_id = :annee
            WHERE e.classe_id = :classe_id AND e.ecole_id = :ecole_id
        ");
        
        $stmt->execute([
            'annee' => $this->annee_id,
            'periode' => $this->periode_id,
            'classe_id' => $classe_id,
            'ecole_id' => $ecole_id
        ]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function generateReport() {
        $info = $this->getPeriodeInfo();
        $nom_periode = $info['nom'] ?? '';
        
        $is_trimestre = (stripos($nom_periode, 'Trimestre') !== false);
        $is_semestre = (stripos($nom_periode, 'Semestre') !== false);

        if ($is_trimestre) {
            $classes = $this->getClassesByCycle(1);
            if (!empty($classes)) {
                $this->AddPage();
                $this->renderCycleTable("SECTION COLLÈGE", $classes, 1);
            }
        } elseif ($is_semestre) {
            $classes = $this->getClassesByCycle(2);
            if (!empty($classes)) {
                $this->AddPage();
                $this->renderCycleTable("SECTION LYCÉE", $classes, 2);
            }
        } else {
            // Cas par défaut : on affiche les deux si on ne peut pas déterminer le type
            $college = $this->getClassesByCycle(1);
            $lycee = $this->getClassesByCycle(2);
            
            if (!empty($college)) {
                $this->AddPage();
                $this->renderCycleTable("SECTION COLLÈGE", $college, 1);
            }
            if (!empty($lycee)) {
                $this->AddPage();
                $this->renderCycleTable("SECTION LYCÉE", $lycee, 2);
            }
        }
    }

    private function renderCycleTable($title, $classes, $cycle_id) {
        $this->SetFont('DejaVu', 'B', 14);
        $this->SetTextColor(78, 90, 242);
        $this->Cell(0, 10, $title, 0, 1, 'L');
        $this->SetTextColor(0, 0, 0);
        $this->Ln(2);

        // Configuration des colonnes
        $colLabel = 35;
        $colGroup = 48; 
        $colSub = $colGroup / 3; 
        
        // En-têtes
        $this->SetFont('DejaVu', 'B', 10);
        $this->SetFillColor(230, 230, 230);
        $this->Cell($colLabel, 10, 'CLASSES', 1, 0, 'C', true);
        $this->Cell($colGroup, 10, 'INSCRITS', 1, 0, 'C', true);
        $this->Cell($colGroup, 10, 'ADMIS', 1, 0, 'C', true);
        $this->Cell($colGroup, 10, 'RECALÉS', 1, 0, 'C', true);
        $this->Cell($colGroup, 10, '% ADMIS', 1, 0, 'C', true);
        $this->Cell($colGroup, 10, '% RECALÉS', 1, 1, 'C', true);

        // Sous-en-têtes
        $this->SetFont('DejaVu', 'B', 9);
        $this->Cell($colLabel, 7, '', 1, 0, 'C', true);
        for($i=0; $i<5; $i++) {
            $this->Cell($colSub, 7, 'G', 1, 0, 'C', true);
            $this->Cell($colSub, 7, 'F', 1, 0, 'C', true);
            $this->Cell($colSub, 7, 'T', 1, 0, 'C', true);
        }
        $this->Ln();

        // Données
        $this->SetFont('DejaVu', '', 9);
        foreach ($classes as $classe) {
            $stats = $this->getClassStats($classe['id']);
            $this->Cell($colLabel, 8, $classe['nom'], 1, 0, 'L');
            
            $this->drawStatCells($stats['garcons'], $stats['filles'], $stats['total'], $colSub);
            $this->drawStatCells($stats['garcons_admis'], $stats['filles_admis'], $stats['total_admis'], $colSub);
            $this->drawStatCells($stats['garcons_recales'], $stats['filles_recales'], $stats['total_recales'], $colSub);
            
            $pT = $stats['total'] ? round(($stats['total_admis'] * 100) / $stats['total'], 1) : 0;
            $this->drawStatCells(
                $stats['garcons'] ? round(($stats['garcons_admis']*100)/$stats['garcons'], 1).'%' : '0%',
                $stats['filles'] ? round(($stats['filles_admis']*100)/$stats['filles'], 1).'%' : '0%',
                $pT.'%', 
                $colSub, true, $pT
            );
            
            $rT = $stats['total'] ? round(($stats['total_recales'] * 100) / $stats['total'], 1) : 0;
            $this->drawStatCells(
                $stats['garcons'] ? round(($stats['garcons_recales']*100)/$stats['garcons'], 1).'%' : '0%',
                $stats['filles'] ? round(($stats['filles_recales']*100)/$stats['filles'], 1).'%' : '0%',
                $rT.'%', 
                $colSub
            );
            $this->Ln();
        }
        
        $this->generateTotalsRow($cycle_id, $colLabel, $colSub);
    }

    private function drawStatCells($g, $f, $t, $width, $isPercentage = false, $totalVal = 0) {
        if ($isPercentage) {
            if ($totalVal >= 50) $this->SetTextColor(0, 120, 0);
            else $this->SetTextColor(180, 0, 0);
            $this->SetFont('DejaVu', 'B', 9);
        }
        $this->Cell($width, 8, $g, 1, 0, 'C');
        $this->Cell($width, 8, $f, 1, 0, 'C');
        if (!$isPercentage) $this->SetFont('DejaVu', 'B', 9);
        $this->Cell($width, 8, $t, 1, 0, 'C');
        $this->SetFont('DejaVu', '', 9);
        $this->SetTextColor(0, 0, 0);
    }

    private function getClassesByCycle($cycle_id) {
        $ecole_id = $_SESSION['ecole_id'] ?? 1;
        $stmt = $this->con->prepare("
            SELECT c.id, c.nom 
            FROM classes c 
            JOIN niveau_classes nc ON c.niveau_classe_id = nc.id 
            WHERE c.annee_id = ? AND nc.niveau_id = ? AND c.ecole_id = ?
            ORDER BY c.nom
        ");
        $stmt->execute([$this->annee_id, $cycle_id, $ecole_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function generateTotalsRow($cycle_id, $colLabel, $colSub) {
        $ecole_id = $_SESSION['ecole_id'] ?? 1;
        $stmt = $this->con->prepare("
            SELECT 
                SUM(CASE WHEN e.genre = 'Masculin' THEN 1 ELSE 0 END) as garcons,
                SUM(CASE WHEN e.genre = 'Feminin' THEN 1 ELSE 0 END) as filles,
                COUNT(e.id) as total,
                SUM(CASE WHEN e.genre = 'Masculin' AND b.moyenne_generale >= 10 THEN 1 ELSE 0 END) as garcons_admis,
                SUM(CASE WHEN e.genre = 'Feminin' AND b.moyenne_generale >= 10 THEN 1 ELSE 0 END) as filles_admis,
                SUM(CASE WHEN b.moyenne_generale >= 10 THEN 1 ELSE 0 END) as total_admis,
                SUM(CASE WHEN e.genre = 'Masculin' AND b.moyenne_generale < 10 AND b.moyenne_generale IS NOT NULL THEN 1 ELSE 0 END) as garcons_recales,
                SUM(CASE WHEN e.genre = 'Feminin' AND b.moyenne_generale < 10 AND b.moyenne_generale IS NOT NULL THEN 1 ELSE 0 END) as filles_recales,
                SUM(CASE WHEN b.moyenne_generale < 10 AND b.moyenne_generale IS NOT NULL THEN 1 ELSE 0 END) as total_recales
            FROM eleves e
            JOIN classes c ON e.classe_id = c.id
            JOIN niveau_classes nc ON c.niveau_classe_id = nc.id
            LEFT JOIN bulletins b ON e.id = b.eleve_id AND b.periode_id = :periode AND b.annee_id = :annee
            WHERE e.annee_id = :annee_total AND nc.niveau_id = :cycle AND e.ecole_id = :ecole_id AND c.ecole_id = :ecole_id2
        ");
        $stmt->execute([
            'annee' => $this->annee_id, 
            'periode' => $this->periode_id,
            'annee_total' => $this->annee_id,
            'cycle' => $cycle_id,
            'ecole_id' => $ecole_id,
            'ecole_id2' => $ecole_id
        ]);
        $t = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->SetFont('DejaVu', 'B', 10);
        $this->SetFillColor(240, 240, 240);
        $this->Cell($colLabel, 10, 'TOTAL SECTION', 1, 0, 'L', true);
        
        $this->drawStatCells($t['garcons'], $t['filles'], $t['total'], $colSub);
        $this->drawStatCells($t['garcons_admis'], $t['filles_admis'], $t['total_admis'], $colSub);
        $this->drawStatCells($t['garcons_recales'], $t['filles_recales'], $t['total_recales'], $colSub);
        
        $pT = $t['total'] ? round(($t['total_admis'] * 100) / $t['total'], 1) : 0;
        $this->drawStatCells(
            $t['garcons'] ? round(($t['garcons_admis']*100)/$t['garcons'], 1).'%' : '0%',
            $t['filles'] ? round(($t['filles_admis']*100)/$t['filles'], 1).'%' : '0%',
            $pT.'%', $colSub, true, $pT
        );

        $rT = $t['total'] ? round(($t['total_recales'] * 100) / $t['total'], 1) : 0;
        $this->drawStatCells(
            $t['garcons'] ? round(($t['garcons_recales']*100)/$t['garcons'], 1).'%' : '0%',
            $t['filles'] ? round(($t['filles_recales']*100)/$t['filles'], 1).'%' : '0%',
            $rT.'%', $colSub
        );
        $this->Ln();
    }
}

try {
    $annee_active = $_GET['annee_id'] ?? null;
    $periode_active = $_GET['periode_id'] ?? $_GET['semestre_id'] ?? null;
    
    if (!$annee_active) {
        $stmt = $con->query("SELECT id FROM annees_scolaires WHERE statut = 1 LIMIT 1");
        $annee_active = $stmt->fetchColumn();
    }
    
    if (!$periode_active) {
        $stmt = $con->prepare("SELECT id FROM periodes WHERE annee_scolaire_id = ? AND active = 1 LIMIT 1");
        $stmt->execute([$annee_active]);
        $periode_active = $stmt->fetchColumn();
    }

    if (!$annee_active || !$periode_active) {
        throw new Exception("Période ou année non définie.");
    }

    $pdf = new GlobalStatsPDF($con, $annee_active, $periode_active);
    $pdf->generateReport();
    $pdf->Output('I', 'Statistiques_Globales.pdf');
    
} catch (Exception $e) {
    die('Erreur : ' . $e->getMessage());
}
?>