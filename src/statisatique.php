<?php
session_start();
require_once '../config/config.php';
require '../vendor/autoload.php';
require 'tFPDF-master/tfpdf.php';
require_once('tFPDF-master/font/unifont/ttfonts.php');

// Utiliser tFPDF au lieu de FPDF pour le support UTF-8
// $pdf = new tFPDF('L', 'mm', 'A4');
$pdf = new tFPDF();
    $pdf->AddPage();
    $pdf->AliasNbPages();

// Ajouter la police pour les caractères spéciaux
$pdf->AddFont('DejaVu','','DejaVuSansCondensed.ttf',true);
$pdf->SetFont('DejaVu','',12);

// En-tête
$pdf->Cell(0, 10, utf8_decode('STATISTIQUES DES AJOURNÉS BEPC 2023'), 0, 1, 'C');

$pdf->SetX(7);
// Configuration des colonnes
$colonne_numero = 10;
$colonne_nom = 65;
$colonne_note = 13;
$colonne_total = 15;
$colonne_moyenne = 15;

// En-têtes du tableau
$pdf->SetFont('DejaVu','',8);
$headers = ['N°', 'NOM ET PRENOM', 'ANG', 'ECM', 'FR', 'HG', 'MATH', 'SVT', 'PCT', 'TOTAL', 'MOY'];

// Dessiner les en-têtes
foreach ($headers as $index => $header) {
    
    if ($index == 0) {
        $pdf->Cell($colonne_numero, 7, $header, 1, 0, 'C');
    } elseif ($index == 1) {
        $pdf->Cell($colonne_nom, 7, $header, 1, 0, 'C');
    } elseif ($index == 9) {
        $pdf->Cell($colonne_total, 7, $header, 1, 0, 'C');
    } elseif ($index == 10) {
        $pdf->Cell($colonne_moyenne, 7, $header, 1, 0, 'C');
    } else {
        $pdf->Cell($colonne_note, 7, $header, 1, 0, 'C');
    }
}
$pdf->Ln();

// Données des étudiants
$students = [
    ['id' => 1, 'nom' => 'AGBODO Adjo Enyonam', 'notes' => [24, 30, 18, 22, 21, 26, 21], 'total' => 162, 'moyenne' => 9.53],
    ['id' => 2, 'nom' => 'AHOU Simson', 'notes' => [24, 28, 27, 22, 12, 24, 21], 'total' => 158, 'moyenne' => 9.29],
    ['id' => 3, 'nom' => 'AJAVON Ayélé Aksa', 'notes' => [24, 30, 24, 22, 12, 24, 15], 'total' => 151, 'moyenne' => 8.88],
    ['id' => 4, 'nom' => 'AKOUETE Ayélé Mathilde Gracia', 'notes' => [18, 30, 27, 20, 9, 22, 21], 'total' => 147, 'moyenne' => 8.65],
    ['id' => 5, 'nom' => 'AMADOU Madina', 'notes' => [22, 32, 21, 18, 12, 18, 24], 'total' => 147, 'moyenne' => 8.65],
    ['id' => 6, 'nom' => 'AMAVI Mawuko Kaleb', 'notes' => [22, 32, 24, 22, 18, 26, 18], 'total' => 162, 'moyenne' => 9.53],
    ['id' => 7, 'nom' => 'ARMATTOE David Abdoul Latif', 'notes' => [16, 28, 21, 18, 18, 22, 15], 'total' => 138, 'moyenne' => 8.12],
    ['id' => 8, 'nom' => 'BADIAKA Sokona', 'notes' => [20, 32, 21, 18, 18, 28, 24], 'total' => 161, 'moyenne' => 9.47],
    ['id' => 9, 'nom' => 'GERALDO Mariam Elektra Jeanette', 'notes' => [22, 24, 30, 22, 18, 24, 21], 'total' => 161, 'moyenne' => 9.47],
    ['id' => 10, 'nom' => 'HUNLEDE Ayélé Akpé Bénonia', 'notes' => [18, 18, 21, 18, 21, 28, 15], 'total' => 139, 'moyenne' => 8.18],
    ['id' => 11, 'nom' => 'KODA Atékana Sandra', 'notes' => [16, 26, 30, 20, 18, 20, 18], 'total' => 148, 'moyenne' => 8.71],
    ['id' => 12, 'nom' => 'LAWSON BOEMIGAN Veronica Da-Do Gracia Akoivi', 'notes' => [18, 20, 18, 20, 21, 24, 36], 'total' => 157, 'moyenne' => 9.24],
    ['id' => 13, 'nom' => 'SANGARE Youma', 'notes' => [16, 30, 27, 16, 21, 28, 21], 'total' => 159, 'moyenne' => 9.35],
    ['id' => 14, 'nom' => 'SIMONS de FANTI Akuélé Jeanne Sarte', 'notes' => [14, 34, 30, 22, 9, 20, 24], 'total' => 153, 'moyenne' => 9.00],
    ['id' => 15, 'nom' => 'TETTEH Akuété Sergion', 'notes' => [20, 24, 18, 20, 21, 18, 27], 'total' => 148, 'moyenne' => 8.71],
    ['id' => 16, 'nom' => 'TOULAN Kangni Habib', 'notes' => [14, 30, 27, 20, 18, 18, 24], 'total' => 151, 'moyenne' => 8.88],
    ['id' => 17, 'nom' => 'de SOUZA Elvire', 'notes' => [20, 26, 18, 18, 12, 20, 21], 'total' => 135, 'moyenne' => 7.94]
];

// Afficher les données des étudiants
foreach ($students as $student) {
    $pdf->SetX(7);

    $pdf->Cell($colonne_numero, 7, $student['id'], 1, 0, 'C');
    $pdf->Cell($colonne_nom, 7, $student['nom'], 1, 0, 'L');
    
    foreach ($student['notes'] as $note) {
        $pdf->Cell($colonne_note, 7, $note, 1, 0, 'C');
    }
    
    $pdf->Cell($colonne_total, 7, $student['total'], 1, 0, 'C');
    $pdf->Cell($colonne_moyenne, 7, $student['moyenne'], 1, 0, 'C');
    $pdf->Ln();
}
// Statistiques
$stats_headers = ['ANG', 'ECM', 'FR', 'HG', 'MATH', 'SVT', 'PCT', 'ADMIS', 'TAUX'];
$moyennes = [9, 16, 3, 11, 0, 14, 1, 0, '0%'];
$pourcentages = ['52.94%', '94.12%', '17.65%', '64.71%', '0.00%', '82.35%', '5.88%', '', ''];
$sommes = [328, 474, 402, 338, 279, 390, 366, '', ''];
$notes_qualite = [0, 7, 0, 0, 0, 11, 1, '', ''];

// Définition des dimensions (identiques au tableau des étudiants)
$colonne_libelle = 65;
$colonne_valeur = 15;

// Afficher les statistiques (sans Ln() supplémentaire)
$pdf->SetFont('ARIAL','B',8);
$pdf->SetX(17);

// MATIERES
$pdf->Cell($colonne_libelle, 7, 'MATIERES', 1, 0, 'R');
$pdf->SetFont('DejaVu','',8);

foreach ($stats_headers as $index => $header) {
    if ($index == 7) { // ADMIS
        $pdf->Cell($colonne_total, 7, $header, 1, 0, 'C');
    } elseif ($index == 8) { // TAUX
        $pdf->Cell($colonne_moyenne, 7, $header, 1, 0, 'C');
    } else {
        $pdf->Cell($colonne_note, 7, $header, 1, 0, 'C');
    }
}
$pdf->Ln();

// NOMBRE DE MOYENNES
$pdf->SetX(17);
$pdf->SetFont('ARIAL','B',8);
$pdf->Cell($colonne_libelle, 7, 'NOMBRE DE MOYENNES', 1, 0, 'R');
$pdf->SetFont('ARIAL','',8);
foreach ($moyennes as $index => $moyenne) {
    if ($index == 7) {
        $pdf->Cell($colonne_total, 7, $moyenne, 1, 0, 'C');
    } elseif ($index == 8) {
        $pdf->Cell($colonne_moyenne, 7, $moyenne, 1, 0, 'C');
    } else {
        $pdf->Cell($colonne_note, 7, $moyenne, 1, 0, 'C');
    }
}
$pdf->Ln();

// POURCENTAGE
$pdf->SetX(17);
$pdf->SetFont('ARIAL','B',8);
$pdf->Cell($colonne_libelle, 7, 'POURCENTAGE', 1, 0, 'R');
$pdf->SetFont('ARIAL','',8);
foreach ($pourcentages as $index => $pourcentage) {
    if ($index == 7) {
        $pdf->Cell($colonne_total, 7, $pourcentage, 1, 0, 'C');
    } elseif ($index == 8) {
        $pdf->Cell($colonne_moyenne, 7, $pourcentage, 1, 0, 'C');
    } else {
        $pdf->Cell($colonne_note, 7, $pourcentage, 1, 0, 'C');
    }
}
$pdf->Ln();

// SOMME DES NOTES
$pdf->SetX(17);
$pdf->SetFont('ARIAL','B',8);
$pdf->Cell($colonne_libelle, 7, 'SOMME DES NOTES', 1, 0, 'R');
$pdf->SetFont('ARIAL','',8);

foreach ($sommes as $index => $somme) {
    if ($index == 7) {
        $pdf->Cell($colonne_total, 7, $somme, 0, 0, 'C');
    } elseif ($index == 8) {
        $pdf->Cell($colonne_moyenne, 7, $somme, 0, 0, 'C');
    } else {
        $pdf->Cell($colonne_note, 7, $somme, 1, 0, 'C');
    }
}
$pdf->Ln();

// NOMBRE DE NOTES DE QUALITE
$pdf->SetX(17);
$pdf->SetFont('ARIAL','B',8);
$pdf->Cell($colonne_libelle, 9, 'NOMBRE DE NOTES DE QUALITE DE CHAQUE ', 1, 0, 'R');
$pdf->SetFont('ARIAL','',8);

foreach ($notes_qualite as $index => $note) {
    if ($index == 7) {
        $pdf->Cell($colonne_total, 9, $note, 0, 0, 'C');
    } elseif ($index == 8) {
        $pdf->Cell($colonne_moyenne, 9, $note, 0, 0, 'C');
    } else {
        $pdf->Cell($colonne_note, 9, $note, 1, 0, 'C');
    }
}
$pdf->Ln();
$pdf->SetXY(16,177);
$pdf->SetFont('ARIAL','B',8);
$pdf->Cell($colonne_libelle, 9, 'MATIERE', 0, 0, 'R');

// Générer le PDF
$pdf->Output('I', 'statistiques_ajournes.pdf');
