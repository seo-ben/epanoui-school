<?php
session_start();
require_once '../config/config.php';
require '../vendor/autoload.php';
require 'tFPDF-master/tfpdf.php';

    // Création du PDF
    $pdf = new \FPDF();
    $pdf->AliasNbPages();
    $pdf->AddPage();
    $sql = "SELECT id, annee as an FROM annees_scolaires WHERE statut = ?";
    $stmt = $con->prepare($sql);
    $stmt->execute([true]);
    $annee = $stmt->fetch(PDO::FETCH_ASSOC);

    // En-tête
   
        // Police Arial gras 15
        $pdf->SetFont('Arial', 'B', 15);
        // Décalage à droite
        $pdf->Cell(60);
        // Titre
        $pdf->Cell(70, 10, utf8_decode('EPANOUÏ '.$annee['an']), 1, 0, 'C');
        // Saut de ligne
        $pdf->Ln(20);
    
class PDF extends FPDF {
    // Pied de page
    function Footer() {
        // Positionnement à 1,5 cm du bas
        $this->SetY(-15);
        // Police Arial italique 8
        $this->SetFont('Arial', 'I', 8);
        // Numéro de page
        $this->Cell(0, 10, 'Page ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }
}

// Récupération des paramètres
$classe_id = isset($_GET['classe_id']) ? $_GET['classe_id'] : null;
$periode_id = isset($_GET['periode_id']) ? $_GET['periode_id'] : null;

if (!$classe_id || !$periode_id) {
    die("Paramètres manquants");
}

try {
    // Récupération de l'année scolaire active
    $sql = "SELECT id FROM annees_scolaires WHERE statut = ?";
    $stmt = $con->prepare($sql);
    $stmt->execute([true]);
    $annee = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Récupération du nom de la classe
    $sql_classe = "SELECT nom FROM classes WHERE id = ?";
    $stmt_classe = $con->prepare($sql_classe);
    $stmt_classe->execute([$classe_id]);
    $classe = $stmt_classe->fetch(PDO::FETCH_ASSOC);

    $sql_periode = "SELECT periodes.nom 
                    FROM periodes 
                    JOIN nivaux ON periodes.niveau = nivaux.id
                    JOIN classes ON nivaux.id = classes.niveau_classe_id WHERE periodes.id = ?";
    $stmt_periode = $con->prepare($sql_periode);
    $stmt_periode->execute([$periode_id]);
    $periode = $stmt_periode->fetch(PDO::FETCH_ASSOC);

    // Récupération des élèves classés par rang
    $sql_students = "SELECT 
                        e.nom,
                        e.prenom,
                        b.rang,
                        b.moyenne_generale
                    FROM eleves e
                    JOIN bulletins b ON e.id = b.eleve_id 
                    WHERE e.classe_id = ? 
                    AND b.periode_id = ?
                    AND b.annee_id = ?
                    ORDER BY b.rang ASC";

    $stmt_students = $con->prepare($sql_students);
    $stmt_students->execute([$classe_id, $periode_id, $annee['id']]);
    $students = $stmt_students->fetchAll(PDO::FETCH_ASSOC);


    
    // Titre du classement
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 10, 'Classement de la ' . utf8_decode($classe['nom']).' '.($periode['nom']), 0, 1, 'C');
    $pdf->Ln(10);

    // En-têtes du tableau
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(30, 7, 'Rang', 1, 0, 'C');
    $pdf->Cell(130, 7, 'Nom et Prenom', 1, 0, 'C');
    $pdf->Cell(30, 7, 'Moyenne', 1, 1, 'C');

    // Contenu du tableau
    $pdf->SetFont('Arial', '', 8);
    foreach($students as $student) {
        $rang = ($student['rang'] == 1) ? $student['rang'].'er' : $student['rang'].'ème';
        $pdf->Cell(30, 5, utf8_decode($rang), 1, 0, 'L');
        $pdf->Cell(130, 5, utf8_decode($student['nom'] . ' ' . $student['prenom']), 1, 0, 'L');
        $pdf->Cell(30, 5, utf8_decode(number_format($student['moyenne_generale'],2)), 1, 1, 'L');

    }

    // Génération du PDF
    $pdf->Output('I','Classement_'.utf8_decode($classe['nom']).'.pdf', 'D');

} catch (PDOException $e) {
    die("Erreur : " . $e->getMessage());
}
?>