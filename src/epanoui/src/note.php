<?php
session_start();
require_once '../config/config.php';
require '../vendor/autoload.php';
require 'tFPDF-master/tfpdf.php';

// Vérification de l'ID de la classe
if (!isset($_GET['classe_id'])) {
    die('ID de classe non spécifié');
}

$sql = "SELECT id, annee as an FROM annees_scolaires WHERE statut = ?";
$stmt = $con->prepare($sql);
$stmt->execute([true]);
$annee = $stmt->fetch(PDO::FETCH_ASSOC);

$classe_id = $_GET['classe_id'];

try {
    // Récupérer le nom de la classe et l'effectif pour l'année active
    $query = "SELECT c.nom as classe_nom, 
              (SELECT COUNT(*) FROM eleves 
               WHERE classe_id = c.id 
               AND annee_id = ?) as effectif
              FROM classes c 
              WHERE c.id = ? 
              AND c.annee_id = ?";
    $stmt = $con->prepare($query);
    $stmt->execute([$annee['id'], $classe_id, $annee['id']]);
    $classe_info = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$classe_info) {
        die('Classe non trouvée pour l\'année scolaire en cours');
    }

    // Récupérer la liste des élèves de l'année active
    $query = "SELECT matricule, CONCAT(nom, ' ', prenom) as nom_complet, genre 
              FROM eleves 
              WHERE classe_id = ? 
              AND annee_id = ?
              ORDER BY nom, prenom";
    $stmt = $con->prepare($query);
    $stmt->execute([$classe_id, $annee['id']]);
    $eleves = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Création du PDF
    $pdf = new tFPDF();
    $pdf->AddPage();
    $pdf->AliasNbPages();

    // En-tête du document
    $pdf->SetFont('Arial', 'B', 15);
    $pdf->Ln(5);
    $pdf->SetX(10);
    $pdf->Cell(0, 10, utf8_decode('EPANOUÏ'), 0, 1, 'L');
    $pdf->SetFont('Arial', '', 10);
    $pdf->SetXY(10,22);
    $pdf->Cell(0, 10, 'Classe: ' . utf8_decode($classe_info['classe_nom']), 0, 1, 'L');
    $pdf->SetXY(10,28);
    $pdf->Cell(0, 10, 'Effectif: ' . $classe_info['effectif'], 0, 1, 'L');
    $pdf->SetXY(140,15);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(0, 10, utf8_decode('Année scolaire '.$annee['an']), 0, 1, 'L');
    $pdf->SetXY(140,23);
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(0, 10, utf8_decode('Proffesseur : _ _ _ _ _ _ _ _ _ _ _ _ _ _'), 0, 1, 'L');
    $pdf->SetXY(140,30);
    $pdf->Cell(0, 10, utf8_decode('Matière       : _ _ _ _ _ _ _ _ _ _ _ _ _ _') , 0, 1, 'L');
    $pdf->SetXY(140,30);
    $pdf->Cell(0, 10, utf8_decode('Matière       : _ _ _ _ _ _ _ _ _ _ _ _ _ _') , 0, 1, 'L');
    
    $pdf->Ln(20);
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->SetY(45);
    $pdf->Cell(0, 10, 'LISTE DES NOTES DU _ _ _ _ _ _ _ _ _ _ _', 0, 1, 'C');
    $pdf->Ln(10);
    $pdf->SetY(55);
    // En-têtes du tableau
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->Cell(10, 10, utf8_decode('N°'), 1, 0, 'C');
    $pdf->Cell(80, 10, utf8_decode('Nom et Prénom'), 1, 0, 'C');
    $pdf->Cell(8, 10, 'Sexe', 1, 0, 'C');

    $pdf->Cell(12, 10, 'Int1', 1, 0, 'C');
    $pdf->Cell(12, 10, 'Int2', 1, 0, 'C');
    $pdf->Cell(12, 10, 'Int3', 1, 0, 'C');
    $pdf->Cell(13, 10, 'Moy.int', 1, 0, 'C');
    $pdf->Cell(13, 10, 'Devoir', 1, 0, 'C');
    $pdf->Cell(16, 10, 'Moy.classe', 1, 0, 'C');
    $pdf->Cell(15, 10, 'compo', 1, 1, 'C');

    // Contenu du tableau
    $pdf->SetFont('Arial', '', 12);
    $numero = 1;

    foreach ($eleves as $eleve) {
        // Vérifier si on a besoin d'une nouvelle page
        if ($pdf->GetY() > 250) {
            $pdf->AddPage();
            
            // // Répéter les en-têtes du tableau sur la nouvelle page
            // $pdf->SetFont('Arial', 'B', 12);
            // $pdf->Cell(15, 10, utf8_decode('N°'), 1, 0, 'C');
            // $pdf->Cell(80, 10, utf8_decode('Nom et Prénom'), 1, 0, 'C');
            // $pdf->Cell(13, 10, 'int1', 1, 0, 'C');
            // $pdf->Cell(13, 10, 'int2', 1, 0, 'C');
            // $pdf->Cell(13, 10, 'int3', 1, 0, 'C');
            // $pdf->Cell(13, 10, 'Devoir', 1, 0, 'C');
            // $pdf->Cell(13, 10, 'compo', 1, 1, 'C');        
            // $pdf->SetFont('Arial', '', 12);
        }

        $pdf->Cell(10, 8, $numero, 1, 0, 'C');
        $pdf->Cell(80, 8, utf8_decode($eleve['nom_complet']), 1, 0, 'L');
        $pdf->Cell(8, 8, ($eleve['genre'] == 'Masculin' ?'M':'F'), 1, 0, 'L');
        $pdf->Cell(12, 8, '', 1, 0, 'C');
        $pdf->Cell(12, 8, '', 1, 0, 'C');
        $pdf->Cell(12, 8, '', 1, 0, 'C');
        $pdf->Cell(13, 8, '', 1, 0, 'C');
        $pdf->Cell(13, 8, '', 1, 0, 'C');
        $pdf->Cell(16, 8, '', 1, 0, 'C');
        $pdf->Cell(15, 8, '', 1, 1, 'C');
        $numero++;
    }

    // Pied de page
    $pdf->SetY(275);
    $pdf->SetFont('Arial', 'I', 8);
    $pdf->Cell(0, 0,  $pdf->PageNo() . '/{nb}', 0, 0, 'C');

    // Sortie du PDF
    // $pdf->Output('Liste_' .urf8_decode($classe_info['classe_nom']) . '.pdf', 'D');
    $pdf->Output('I', 'liste de notes de '.utf8_decode($classe_info['classe_nom']).'.pdf');

} catch (PDOException $e) {
    die('Erreur : ' . $e->getMessage());
}
?>