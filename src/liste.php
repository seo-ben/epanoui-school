<?php
session_start();
require_once '../config/config.php';
require '../vendor/autoload.php';
require 'tFPDF-master/tfpdf.php';

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
set_time_limit(0);
ini_set('memory_limit', '256M');

// Vérification de l'ID de la classe
if (!isset($_GET['classe_id'])) {
    die('ID de classe non spécifié');
}

$classe_id = $_GET['classe_id'];

try {
    // Récupérer le nom de la classe et l'effectif
    $query = "SELECT c.nom as classe_nom, 
            (SELECT COUNT(*) FROM eleves e 
            WHERE e.classe_id = c.id 
            AND e.annee_id = (SELECT id FROM annees_scolaires WHERE statut = 1)) as effectif
            FROM classes c 
            WHERE c.id = ?";
    $stmt = $con->prepare($query);
    $stmt->execute([$classe_id]);
    $classe_info = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$classe_info) {
        die('Classe non trouvée (ID: ' . htmlspecialchars($classe_id) . ')');
    }

    // Récupérer la liste des élèves
    $query = "SELECT e.matricule, CONCAT(e.nom, ' ', e.prenom) as nom_complet, e.genre 
          FROM eleves e 
          JOIN annees_scolaires a ON e.annee_id = a.id
          WHERE e.classe_id = ? 
          AND a.statut = 1
          ORDER BY e.nom, e.prenom";
    $stmt = $con->prepare($query);
    $stmt->execute([$classe_id]);
    $eleves = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Création du PDF
    $pdf = new tFPDF();
    $pdf->AddPage();
    $pdf->AliasNbPages();

    // En-tête du document
    $pdf->SetFont('Arial', 'B', 15);
    $pdf->Ln(5);
    $pdf->SetX(63);
    $pdf->Cell(0, 10, mb_convert_encoding('EPANOUÏ', 'ISO-8859-1', 'UTF-8'), 0, 1, 'R');
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(0, 10, 'Classe: ' . mb_convert_encoding($classe_info['classe_nom'], 'ISO-8859-1', 'UTF-8'), 0, 1, 'R');
    $pdf->Cell(0, 10, 'Effectif: ' . $classe_info['effectif'], 0, 1, 'R');
    
    $pdf->Ln(20);
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->SetY(53);
    $pdf->Cell(0, 10, 'LISTE DES ELEVES', 0, 1, 'C');
    $pdf->Ln(10);
    $pdf->SetY(63);
    // En-têtes du tableau
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(15, 10, mb_convert_encoding('N°', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C');
    $pdf->Cell(40, 10, 'Matricule', 1, 0, 'C');
    $pdf->Cell(100, 10, mb_convert_encoding('Nom et Prénom', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C');
    $pdf->Cell(35, 10, 'Genre', 1, 1, 'C');

    // Contenu du tableau
    $pdf->SetFont('Arial', '', 8);
    $numero = 1;

    foreach ($eleves as $eleve) {
        // Vérifier si on a besoin d'une nouvelle page
        if ($pdf->GetY() > 250) {
            $pdf->AddPage();
            
            // Répéter les en-têtes du tableau sur la nouvelle page
            $pdf->SetFont('Arial', 'B', 12);
            $pdf->Cell(15, 5, mb_convert_encoding('N°', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C');
            $pdf->Cell(40, 5, 'Matricule', 1, 0, 'C');
            $pdf->Cell(100, 5, mb_convert_encoding('Nom et Prénom', 'ISO-8859-1', 'UTF-8'), 1, 0, 'C');
            $pdf->Cell(35, 5, 'Genre', 1, 1, 'C');
            $pdf->SetFont('Arial', '', 12);
        }

        $pdf->Cell(15, 5, $numero, 1, 0, 'C');
        $pdf->Cell(40, 5, $eleve['matricule'], 1, 0, 'L');
        $pdf->Cell(100, 5, mb_convert_encoding($eleve['nom_complet'], 'ISO-8859-1', 'UTF-8'), 1, 0, 'L');
        $pdf->Cell(35, 5, ($eleve['genre']=='Masculin')?'M':'F', 1, 1, 'C');
        $numero++;
    }

    // Pied de page
    $pdf->SetY(275);
    $pdf->SetFont('Arial', 'I', 8);
    $pdf->Cell(0, 0,  $pdf->PageNo() . '/{nb}', 0, 0, 'C');

    // Sortie du PDF
    // $pdf->Output('Liste_' .utf8_decode($classe_info['classe_nom']) . '.pdf', 'D');
    $pdf->Output('I', 'liste_de_classe_'.mb_convert_encoding($classe_info['classe_nom'], 'ISO-8859-1', 'UTF-8').'.pdf');

} catch (PDOException $e) {
    die('Erreur : ' . $e->getMessage());
}
?>