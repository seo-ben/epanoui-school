<?php
session_start();
require_once '../config/config.php';
require '../vendor/autoload.php';
require 'tFPDF-master/tfpdf.php';
require_once('tFPDF-master/font/unifont/ttfonts.php');

class PDF extends FPDF {
    private $con;
    private $classe_id;
    private $periode_id;
    private $annee_id;
    
    public function __construct($con, $classe_id, $periode_id, $annee_id) {
        parent::__construct();
        $this->con = $con;
        $this->classe_id = $classe_id;
        $this->periode_id = $periode_id;
        $this->annee_id = $annee_id;
    }

    function Header() {
        // Récupérer les informations de la classe et du titulaire
        $stmt = $this->con->prepare("
            SELECT 
                c.nom as classe,
                CONCAT(e.nom, ' ', e.prenom) as titulaire,
                (SELECT COUNT(*) FROM eleves WHERE classe_id = c.id AND annee_id = ?) as effectif
            FROM classes c
            LEFT JOIN titulaires t ON c.id = t.classe AND t.annee_scolaire = ?
            LEFT JOIN enseignants e ON t.enseignant = e.id
            WHERE c.id = ?
        ");
        $stmt->execute([$this->annee_id, $this->annee_id, $this->classe_id]);
        $info = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 10, 'STATISTIQUES DETAILLEES', 0, 1, 'C');
        
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 10, utf8_decode(sprintf("CLASSE: %s     TITULAIRE: %s     EFFECTIF: %s", 
            $info['classe'], 'Mr '.$info['titulaire'], $info['effectif'])), 0, 1, 'L');
        
        $this->Ln(5);
    }
    private function getMatiereStats($matiere_id) {
        // D'abord, déterminons si c'est une classe de collège ou de lycée
        $stmt = $this->con->prepare("
            SELECT n.type_niveau 
            FROM classes c 
            JOIN nivaux n ON c.niveau_id = n.id 
            WHERE c.id = :classe_id
        ");
        $stmt->execute(['classe_id' => $this->classe_id]);
        $niveau_type = $stmt->fetchColumn();
    
        // Maintenant, construisons la requête principale
        $stmt = $this->con->prepare("
            WITH note_stats AS (
                SELECT 
                    CASE 
                        WHEN :niveau_type = 'Collège' THEN n.note_general
                        WHEN :niveau_type = 'Lycée' THEN n.note_final
                    END as note_final
                FROM notes n
                WHERE n.matiere_id = :matiere_id 
                AND n.classe_id = :classe_id
                AND n.periode = :periode_id
                AND n.annee = :annee_id
                AND (
                    (:niveau_type = 'Collège' AND n.note_general IS NOT NULL)
                    OR 
                    (:niveau_type = 'Lycée' AND n.note_final IS NOT NULL)
                )
            ),
            total_stats AS (
                SELECT 
                    COUNT(*) as total_compose,
                    COALESCE(SUM(CASE WHEN note_general >= 10 THEN 1 ELSE 0 END), 0) as total_sup_10,
                    COALESCE(SUM(CASE WHEN note_general >= 15 THEN 1 ELSE 0 END), 0) as total_sup_15
                FROM note_stats
            ),
            interval_stats AS (
                SELECT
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
                    COUNT(CASE WHEN note_general >= 8 AND note_general < 9 THEN 1 END) as n_8_9,
                    COUNT(CASE WHEN note_general >= 7 AND note_general < 8 THEN 1 END) as n_7_8,
                    COUNT(CASE WHEN note_general >= 6 AND note_general < 7 THEN 1 END) as n_6_7,
                    COUNT(CASE WHEN note_general >= 5 AND note_general < 6 THEN 1 END) as n_5_6,
                    COUNT(CASE WHEN note_general >= 4 AND note_general < 5 THEN 1 END) as n_4_5,
                    COUNT(CASE WHEN note_general >= 3 AND note_general < 4 THEN 1 END) as n_3_4
                FROM note_stats
            )
            SELECT 
                t.total_compose,
                t.total_sup_10,
                t.total_sup_15,
                i.*
            FROM total_stats t
            CROSS JOIN interval_stats i
        ");
        
        $stmt->execute([
            'matiere_id' => $matiere_id,
            'classe_id' => $this->classe_id,
            'periode_id' => $this->periode_id,
            'annee_id' => $this->annee_id
        ]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    function StatTable() {
        $this->SetFont('Arial', '', 8);
        
        // En-tête du tableau
        $this->Cell(40, 7, 'MATIERES', 1, 0, 'C');
        
        // Récupérer toutes les matières avec une requête optimisée
        $stmt = $this->con->prepare("
            SELECT DISTINCT m.* 
            FROM matieres m
            JOIN classes c ON m.niveau_classe_id = c.niveau_classe_id
            WHERE c.id = ?
            ORDER BY m.ordre, m.id
        ");
        $stmt->execute([$this->classe_id]);
        $matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // En-têtes des matières
        foreach ($matieres as $matiere) {
            $nom_matiere = ($matiere['nom'] == "Histoire-Géographie") ? "H-G" : $matiere['nom'];
            $this->Cell(20, 7, utf8_decode($nom_matiere), 1, 0, 'C');
        }
        $this->Ln();
        
        // Structure des lignes avec gestion améliorée des calculs
        $rows = [
            'ONT COMPOSE' => function($stats) {
                return $stats['total_compose'] ?? 0;
            },
            'ONT 10+ (MOY)' => function($stats) {
                return $stats['total_sup_10'] ?? 0;
            },
            'POURCENTAGE' => function($stats) {
                $total = $stats['total_compose'] ?? 0;
                $sup_10 = $stats['total_sup_10'] ?? 0;
                return $total > 0 ? number_format(($sup_10 * 100) / $total, 2) . '%' : '0%';
            },
            'ONT 15+' => function($stats) {
                return $stats['total_sup_15'] ?? 0;
            },
            'POURCENTAGES' => function($stats) {
                $total = $stats['total_compose'] ?? 0;
                $sup_15 = $stats['total_sup_15'] ?? 0;
                return $total > 0 ? number_format(($sup_15 * 100) / $total, 2) . '%' : '0%';
            },
            // ... rest of the interval calculations
        ];
        
        // Générer chaque ligne avec gestion d'erreurs améliorée
        foreach ($rows as $label => $callback) {
            $this->Cell(40, 6, utf8_decode($label), 1, 0, 'L');
            
            foreach ($matieres as $matiere) {
                try {
                    $stats = $this->getMatiereStats($matiere['id']);
                    $value = $callback($stats);
                    $this->Cell(20, 6, $value, 1, 0, 'C');
                } catch (Exception $e) {
                    // Log error and display 0 or N/A
                    error_log("Error calculating stats for matiere {$matiere['id']}: " . $e->getMessage());
                    $this->Cell(20, 6, 'N/A', 1, 0, 'C');
                }
            }
            $this->Ln();
        }
    }
}

// Utilisation
try {
    $classe_id = $_GET['classe_id'] ?? null;
    $periode_id = $_GET['periode_id'] ?? null;
    $annee_id = $_GET['annee_id'] ?? null;
    
    if (!$classe_id || !$periode_id || !$annee_id) {
        throw new Exception('Paramètres manquants');
    }
    
    $pdf = new PDF($con, $classe_id, $periode_id, $annee_id);
    $pdf->AddPage('L');
    $pdf->StatTable();
    $pdf->Output();    
} catch (Exception $e) {
    die('Erreur : ' . $e->getMessage());
}
?>