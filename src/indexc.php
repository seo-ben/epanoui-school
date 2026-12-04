<?php
require '../vendor/autoload.php';
require 'tFPDF-master/tfpdf.php';

$pdf = new \FPDF();

$pdf->AddPage();

/*********************************************/
//                                           //
//               Entete                      //
//                                           //
/*********************************************/
        // Obtenez les dimensions de la page
        $pageWidth = $pdf->GetPageWidth();
        $pageHeight = $pdf->GetPageHeight();

        // Dimensions de l'image (ajustez selon votre besoin)
        $imageWidth = 150; // Largeur en mm
        $imageHeight = 150; // Hauteur en mm

        // Coordonnées pour centrer l'image
        $x = ($pageWidth - $imageWidth) / 2;
        $y = ($pageHeight - $imageHeight) / 2;

        // Ajout de l'image
        $pdf->Image('./imge/lycée.png', $x, $y, $imageWidth, $imageHeight);



$width = $pdf->GetPageWidth(); 
$pdf->SetDrawColor(0, 0, 0);
$pdf->RoundedRect(10, 7,$width-20, 35, 2, 'D');
// Définir la largeur de la page
$largeur_page = $pdf->GetPageWidth();
$hauteur_page = $pdf->GetPageHeight();
$hauteur_entete = 30;

$pdf->Line(10, 10 , $largeur_page - 200, $hauteur_page-60);
$pdf->Line(200, 10 , $largeur_page - 10.2, $hauteur_page-78);
// $pdf->Line(10, $hauteur_page-10 , $largeur_page - 10.4, $hauteur_page-10);


$pdf->SetFont('Arial', '', 8);
$pdf->SetX(21);
$pdf->Cell(0, 5, 'MINISTERE DES ENSEIGNEMENTS', 0, 1, 'L');
$pdf->SetX(23);
$pdf->Cell(0, 2, 'PRIMAIRE,SECONDAIRE ET DE ', 0, 1, 'L');
$pdf->SetX(36);
$pdf->Cell(0, 5, 'L\'ARTISANAT ', 0, 1, 'L');
$pdf->SetX(38);
$pdf->Cell(0, 1, '--------------', 0, 1, 'L');
$pdf->SetX(25);
$pdf->Cell(0, 5, 'DIRECTION REGIONALE DE  ', 0, 1, 'L');
$pdf->SetX(24);
$pdf->Cell(0, 1, 'L\'EDUCATION - GOLFE/LOME  ', 0, 1, 'L');
$pdf->SetX(38);
$pdf->Cell(0, 5, '--------------', 0, 1, 'L');
$pdf->SetX(21);
$pdf->Cell(0, 3, 'INSPECTION DE L\'ENSEIGNEMENT', 0, 1, 'L');
$pdf->SetX(22.7);
$pdf->Cell(0, 4, 'SECONDAIRE GENERAL - GOLF', 0, 1, 'L');

$x = 90;$y = 10;$w = 0;$h=30;
$pdf->Image('./imge/1.png',$x,$y,$w,$h);
$pdf->Image('./imge/embleme.png',$pdf->GetPageWidth()-29,$y-1,$w,$h-20);

$pdf->SetXY(144,2);
$pdf->SetFont('Arial','',8);
$pdf->cell($w,20,'REPUBLIQUE TOGOLAISE',0,1, '');
$pdf->SetXY(143.8,5.8);
$pdf->cell($w,20,utf8_decode('TRAVAIL-LIBERTE-PATRIE'),0,1, '');

$pdf->SetDrawColor(0, 0, 0);
$pdf->RoundedRect(143, 19, 40, 16, 2, 'D');
$pdf->SetXY(145,13);
$pdf->cell($w,20,'Classe:',0,1, '');
$pdf->SetXY(155,13);
$pdf->cell($w,20,utf8_decode('2ndeA4'),0,1, '');

$pdf->SetXY(145,17);
$pdf->cell($w,20,'Effectif:',0,1, '');
$pdf->SetXY(155,17);
$pdf->cell($w,20,'40',0,1, '');

$pdf->SetXY(145,21);
$pdf->cell($w,20,utf8_decode('Année scolaire:'),0,1, '');
$pdf->SetXY(166,21);
$pdf->cell($w,20,'2023-2024',0,1, '');


/*********************************************/
//                                           //
//               Corps                       //
//                                           //
/*********************************************/
// Données des matières littéraires
$pdf->SetDrawColor(0, 0, 0);
$pdf->SetFillColor(220, 220, 220); 
$pdf->RoundedRect(10, 44,$width-20, 6 , 2, 'FD');

$pdf->SetFont('Arial','B',14);
$pdf->setX(40);
$pdf->cell($w,13,utf8_decode('RELEVET DE NOTES DU DEUXIEME TRIMETRE'),0,1, '');

$pdf->SetFont('Arial','B',8);
$pdf->RoundedRect(10, 53,$width-20, 12, 2, 'D');
$pdf->SetXY(15,47);
$pdf->cell($w,20,utf8_decode('Nom et Prénom :'),0,1, '');
$pdf->SetXY(50,47);
$pdf->cell($w,20,utf8_decode('TOURE '),0,1, '');
$pdf->SetFont('Arial','',8);
$pdf->SetXY(67,47);
$pdf->cell($w,20,utf8_decode('Bassira'),0,1, '');
$pdf->SetFont('Arial','B',8);
$pdf->SetXY(15,52);
$pdf->cell($w,20,utf8_decode('Date de naissance :'),0,1, '');
$pdf->SetFont('Arial','',8);
$pdf->SetXY(50,52);
$pdf->cell($w,20,utf8_decode('27/12/2008'),0,1, '');
$pdf->SetFont('Arial','B',8);
$pdf->SetXY(120,52);
$pdf->cell($w,20,utf8_decode('Statut:'),0,1, '');
$pdf->SetFont('Arial','',8);
$pdf->SetXY(140,52);
$pdf->cell($w,20,utf8_decode('Nouveau'),0,1, '');

$pdf->RoundedRect(10, 67,$width-20, 6, 2, 'D');
$pdf->SetFont('Arial','B',14);
$pdf->setX(63);
$pdf->cell($w,-3,utf8_decode('MATIERES SCIENTIFIQUES'),0,1, '');


$pdf->SetY(74);

$data_li = [
    ['Français', '16', '15', '14', '15', '14', '15', '4', '15.5', 'Bien', ''],
    ['Anglais', '14', '13', '14', '13.5', '13', '13.5', '3', '13.4', 'Passable', ''],
    ['Histoire-Géographie', '15', '15', '15', '15', '14', '14.5', '3', '15', 'Bien', ''],
    ['Philosophie', '15', '15', '15', '15', '14', '14.5', '3', '15', 'Bien', ''],
    ['Allemand', '15', '15', '15', '15', '14', '14.5', '3', '15', 'Bien', ''],
    ['Espagnol', '15', '15', '15', '15', '14', '14.5', '3', '15', 'Bien', ''],
    ['ECM', '15', '15', '15', '15', '14', '14.5', '3', '15', 'Bien', ''],
];


$pdf->SetFillColor(255, 255, 255);

// Largeur des colonnes principales 
$w_main = [40, 13, 13, 13, 20, 15, 22, 26.7, 26.7, 22];

// Première ligne d'en-tête pour les notes/20 et moyennes
$pdf->SetFont('Arial', 'B', 6.5);

// Position initiale X
$startX = $pdf->GetX();
// $pdf->SetY();

// Cellules vides pour les premières colonnes
$pdf->Cell($w_main[0], 5, '', 0, 0, 'C', true); // DISCIPLINES
$pdf->Cell($w_main[1], 5, '', 0, 0, 'C', true); // Coef

// NOTES/20 sur 2 colonnes (Devoir et Compo)
$pdf->Cell($w_main[2] + $w_main[3], 5, 'NOTES/20', 'LTR', 0, 'C', true);
// Moy. devoir+Compo sur 2 colonnes (MOY./20 et Moy.Coef)
$pdf->Cell($w_main[4] + $w_main[5], 5, 'Moy. devoir + Compo', 'LTR', 0, 'C', true);


$pdf->Ln();
$pdf->SetFillColor(220, 220, 220);

// Titres des colonnes principales
$header_main = [
    'DISCIPLINES', 
    'Coef', 
    'Devoir', 
    'Compo', 
    'Moy./20', 
    'Moy.Coef',
    'APPRECIATION',
    'NOM DES PROF', 
    'SIGNATURE', 
];
$pdf->setY(79);
// Dessiner les colonnes principales
$pdf->SetFont('Arial', 'B', 6.5);
foreach ($header_main as $colIndex => $colTitle) {
    $pdf->Cell($w_main[$colIndex], 7, utf8_decode($colTitle), 1, 0, 'C', true);
}
$pdf->Ln();

// Données des matières scientifiques
$data = [
    ['Mathématiques', '3', '15', '14', '15', '14',  'Travail insuifisant', 'M.ASSOGBA', ''],
    ['Physique-Chimie', '3', '13', '14', '13.5', '13.5', 'Travail bien', 'M.RENE', ''],
    ['SVT', '2', '15', '19', '15', '14', 'Travail passable','M.ALIDJINOU', ''],
];

$pdf->SetFont('Arial', '', 6);
$total_moy_class = 0;
$total_coef = 0;
$total_note_def = 0;

foreach ($data as $row) {
    foreach ($row as $colIndex => $cellValue) {
        if ($colIndex === 0) {
            $pdf->Cell($w_main[$colIndex], 5, utf8_decode($cellValue), 1, 0, 'L');
        } else {
            $pdf->Cell($w_main[$colIndex], 5, utf8_decode($cellValue), 1, 0, 'C');
        }

        if ($colIndex == 7) {
            $total_coef += (float)$cellValue;
        }
        if ($colIndex == 8) {
            $total_note_def += ((float)$cellValue * (float)$row[7]); // Note définitive * coefficient
        }
    }
    $pdf->Ln();
}

// Calculer les totaux pendant la boucle foreach des données
$total_coef = 0;
$total_devoir = 0;
$total_compo = 0;
$total_moy_20 = 0;
$total_moy_coef = 0;

foreach ($data as $row) {
    $total_coef += (float)$row[1];
    $total_devoir += (float)$row[2];
    $total_compo += (float)$row[3];
    $total_moy_20 += (float)$row[4];
    $total_moy_coef += (float)$row[5];
}

// Calculer les moyennes
$moyenne_devoir = $total_devoir ;
$moyenne_compo = $total_compo ;
$moyenne_moy_20 = $total_moy_20 ;
$moyenne_generale = $total_moy_coef / $total_coef ;

// Ligne du total
$pdf->SetFont('Arial', 'B', 6);
// Colonne "Total" avec fond gris
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($w_main[0], 5, 'Total', 1, 0, 'C', true);

$pdf->SetFillColor(255, 255, 255);
// Total Coefficient
$pdf->Cell($w_main[1], 5, sprintf('%.0f', $total_coef), 1, 0, 'C');

// Total Devoir
$pdf->Cell($w_main[2], 5, sprintf('%.2f', $total_devoir), 1, 0, 'C');

// Total Compo
$pdf->Cell($w_main[3], 5, sprintf('%.2f', $total_compo), 1, 0, 'C');

// Total Moy./20
$pdf->Cell($w_main[4], 5, sprintf('%.2f', $total_moy_20), 1, 0, 'C');

// Total Moy.Coef
$pdf->Cell($w_main[5], 5, sprintf('%.2f', $total_moy_coef), 1, 0, 'C');

// Combinaison des colonnes Appréciation et Signature avec le texte
$pdf->Cell(($w_main[7] + $w_main[8]) -4.7, 5, utf8_decode('Moy. des Matières scientifiques'), 1, 0, 'C');


// SIGNATURE (avec la moyenne générale)
$pdf->Cell($w_main[8], 5, sprintf('%.2f', $moyenne_generale), 1, 0, 'C');

$pdf->Ln();

$pdf->RoundedRect(10, 107,$width-21, 6, 2, 'D');
$pdf->SetFont('Arial','B',13);
$pdf->setX(65);
$pdf->cell($w,8,utf8_decode('MATIERES LITTERAIRES'),0,1, '');
$pdf->SetY(114);


// Données des matières littéraires
$data_li = [
    ['Français', '16', '15', '14', '15', '14','Travail insuifisant', 'M.ASSOGBA', ''],
    ['L,V I:Anglais', '14', '13', '14', '13.5', '13','Travail insuifisant', 'M.ASSOGBA', ''],
    ['L,VII:Allemand', '15', '15', '15', '15', '14','Travail insuifisant', 'M.ASSOGBA',''],
    ['Philosophie', '15', '15', '15', '15', '14','Travail insuifisant', 'M.ASSOGBA', ''],
    ['Histoire-Géographie', '15', '15', '15', '15', '14', 'Travail insuifisant', 'M.ASSOGBA', ''],
    ['ECM', '15', '15', '15', '15', '14','Travail insuifisant', 'M.ASSOGBA', ''],
];

$pdf->SetFont('Arial', '', 6);
$total_moy_class = 0;
$total_coef = 0;

foreach ($data_li as $row) {
    foreach ($row as $colIndex => $cellValue) {
        if ($colIndex === 0) {
            $parts = explode('(', $cellValue);
            $matiere = $parts[0];
            $enseignant = isset($parts[1]) ? '(' . $parts[1] : '';
            $pdf->Cell($w_main[$colIndex], 5, utf8_decode($matiere), 1, 0, 'L');
        } else {
            $pdf->Cell($w_main[$colIndex], 5, utf8_decode($cellValue), 1, 0, 'C');
        }

        if ($colIndex == 4) {
            $total_moy_class += (float)$cellValue;
        }
        if ($colIndex == 7) {
            $total_coef += (int)$cellValue;
        }
    }
    $pdf->Ln();
}

// Calculs pour les matières littéraires
$total_coef_li = 0;
$total_devoir_li = 0;
$total_compo_li = 0;
$total_moy_20_li = 0;
$total_moy_coef_li = 0;

foreach ($data_li as $row) {
    $total_coef_li += (float)$row[1];
    $total_devoir_li += (float)$row[2];
    $total_compo_li += (float)$row[3];
    $total_moy_20_li += (float)$row[4];
    $total_moy_coef_li += (float)$row[5];
}

// Calculer les moyennes
$moyenne_devoir_li = $total_devoir_li;
$moyenne_compo_li = $total_compo_li;
$moyenne_moy_20_li = $total_moy_20_li;
$moyenne_generale_li = $total_moy_coef_li / $total_coef_li;

// Ligne du total
$pdf->SetFont('Arial', 'B', 6);

// Colonne "Total" avec fond gris
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($w_main[0], 5, 'Total', 1, 0, 'C', true);

$pdf->SetFillColor(255, 255, 255);

// Total Coefficient
$pdf->Cell($w_main[1], 5, sprintf('%.0f', $total_coef_li), 1, 0, 'C');

// Total Devoir
$pdf->Cell($w_main[2], 5, sprintf('%.2f', $total_devoir_li), 1, 0, 'C');

// Total Compo
$pdf->Cell($w_main[3], 5, sprintf('%.2f', $total_compo_li), 1, 0, 'C');

// Total Moy./20
$pdf->Cell($w_main[4], 5, sprintf('%.2f', $total_moy_20_li), 1, 0, 'C');


// Total Moy.Coef
$pdf->Cell($w_main[5], 5, sprintf('%.2f', $total_moy_coef_li), 1, 0, 'C');

// Combinaison des colonnes Appréciation et NOM DU PROF
$pdf->Cell($w_main[6] + $w_main[8], 5, utf8_decode('Moy. des Matières littéraires'), 1, 0, 'C');

// SIGNATURE (avec la moyenne générale)
$pdf->Cell($w_main[8], 5, sprintf('%.2f', $moyenne_generale_li), 1, 0, 'C');

$pdf->Ln();


$pdf->RoundedRect(10, 150,$width-21, 6, 2, 'D');
$pdf->SetFont('Arial','B',15);
$pdf->setX(57);
$pdf->cell($w,9,utf8_decode('MATIERES FACULTATIVES'),0,1, '');
$pdf->SetY(157);

$pdf->SetFillColor(220, 220, 220);
$header_f = [
    'DISCIPLINES', 
    'EPS', 
    'DES', 
    'MUS', 
    'EWE', 
    'ARABE', 
    'AGRICULTURE',
    'INFORMATIQUE', 
    'ALLMAND', 
];

// Dessiner les colonnes principales
$pdf->SetFont('Arial', 'B', 6.5);
foreach ($header_f as $colIndex => $colTitle) {
    $pdf->Cell($w_main[$colIndex], 7, utf8_decode($colTitle), 1, 0, 'C', true);
}
$pdf->Ln();

// Données des matières littéraires
$data_f = [
    ['COEFFICIENT', '1', '1', '1', '1', '1','1', '1', '1'],
    ['NOTE CLASSE', '14', '', '', '', '','', '', ''],
    ['NOTE COMPO', '15', '', '', '', '','', '',''],
];

foreach ($data_f as $row) {
    foreach ($row as $colIndex => $cellValue) {
        if ($colIndex === 0) {
            $parts = explode('(', $cellValue);
            $matiere = $parts[0];
            $enseignant = isset($parts[1]) ? '(' . $parts[1] : '';
            $pdf->Cell($w_main[$colIndex], 5, utf8_decode($matiere), 1, 0, 'L');
        } else {
            $pdf->Cell($w_main[$colIndex], 5, utf8_decode($cellValue), 1, 0, 'C');
        }

        if ($colIndex == 4) {
            $total_moy_class += (float)$cellValue;
        }
        if ($colIndex == 7) {
            $total_coef += (int)$cellValue;
        }
    }
    $pdf->Ln();
}


$total_fe = 0;
$total_fd = 0;
$total_feps =0;
foreach ($data_f as $row) {
    $total_feps += (float)$row[1];
}



$pdf->SetFont('Arial', 'B', 6);

// Colonne "Total" avec fond gris
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($w_main[0], 5, 'TOTAL', 1, 0, 'L', true);
$pdf->SetFillColor(255, 255, 255);
$pdf->Cell($w_main[1], 5, sprintf('%.0f', $total_feps)-1, 1, 0, 'C');
$pdf->Cell($w_main[2], 5, '', 1, 0, 'C');
$pdf->Cell($w_main[3], 5, '', 1, 0, 'C');
$pdf->Cell($w_main[4], 5, '', 1, 0, 'C');
$pdf->Cell($w_main[5], 5, '', 1, 0, 'C');
$pdf->Cell($w_main[6], 5, '', 1, 0, 'C');
$pdf->Cell($w_main[7], 5, '', 1, 0, 'C');
$pdf->Cell($w_main[8], 5, '', 1, 0, 'C');
$pdf->Ln();

$pdf->SetFont('Arial', 'B', 6);
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($w_main[0], 5, 'MOYENNE', 1, 0, 'L', true);
$pdf->SetFillColor(255, 255, 255);
$pdf->Cell($w_main[1], 5, 15.13, 1, 0, 'C');
$pdf->Cell($w_main[2], 5, '', 1, 0, 'C');
$pdf->Cell($w_main[3], 5, '', 1, 0, 'C');
$pdf->Cell($w_main[4], 5, '', 1, 0, 'C');
$pdf->Cell($w_main[5], 5, '', 1, 0, 'C');
$pdf->Cell($w_main[6], 5, '', 1, 0, 'C');
$pdf->Cell($w_main[7], 5, '', 1, 0, 'C');
$pdf->Cell($w_main[8], 5, '', 1, 0, 'C');
$pdf->Ln();


$pdf->SetFillColor(220, 220, 220);
$pdf->setFont('Arial','B',8);
$pdf->Cell($w_main[0], 5, 'Somme M.Facultatives', 1, 0, 'C', true);
$pdf->setFont('Arial','',6);
$pdf->SetFillColor(255, 255, 255);
$pdf->Cell($w_main[2] + $w_main[1], 5, '15, 25', 1, 0, 'C');
$pdf->SetFillColor(220, 220, 220);
$pdf->setFont('Arial','B',5);
$pdf->Cell($w_main[3], 5, 'COEF', 1, 0, 'C', true); // Activation du fond

$pdf->setFont('Arial','',5);
$pdf->SetFillColor(255, 255, 255);
$pdf->Cell($w_main[4], 5, '', 1, 0, 'C', true); // Fond blanc

$pdf->SetFillColor(220, 220, 220);
$pdf->setFont('Arial','B',5);
$pdf->Cell($w_main[5], 5, 'Moy.MF', 1, 0, 'C', true);

$pdf->SetFillColor(255, 255, 255);
$pdf->setFont('Arial','',6);
$pdf->Cell($w_main[6], 5, '', 1, 0, 'C', );

$pdf->SetFillColor(220, 220, 220);
$pdf->setFont('Arial','B',6);
$pdf->Cell($w_main[7], 5, 'TOTAL GENERAL', 1, 0, 'C', true);

$pdf->setFont('Arial','',6);
$pdf->SetFillColor(255, 255, 255);
$pdf->Cell($w_main[8], 5, '', 1, 0, 'C', true);

$pdf->Ln();


$pdf->SetFillColor(220, 220, 220);
$pdf->setFont('Arial','B',9);
$pdf->Cell($w_main[0] +$w_main[2] + $w_main[1], 5, 'TOTAL DES COEFICIENTS', 1, 0, 'C', true);
$pdf->SetFillColor(255, 255, 255);
$pdf->setFont('Arial','B',6);
$pdf->Cell($w_main[3], 5, '20', 1, 0, 'C');
$pdf->setFont('Arial','B',7);
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($w_main[4]+$w_main[5] + $w_main[6], 5, 'MOYENNE TRIMESTRIELLE', 1, 0, 'C',true);
$pdf->setFont('Arial','',5);
$pdf->Cell($w_main[7], 5, '11,33', 1, 0, 'C');
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($w_main[8], 5, 'Rappel moy', 1, 0, 'C',true);
$pdf->SetFillColor(255, 255, 255);
$pdf->Ln();

$pdf->SetFillColor(220, 220, 220);
$pdf->setFont('Arial','B',9);
$pdf->Cell($w_main[0] +$w_main[2] + $w_main[1], 5, 'MOYENNE ANNUELLE', 1, 0, 'C', true);
$pdf->SetFillColor(255, 255, 255);
$pdf->setFont('Arial','B',6);
$pdf->Cell($w_main[3], 5, '', 1, 0, 'C');
$pdf->setFont('Arial','B',7);
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($w_main[4], 5, 'RANG', 1, 0, 'C',true);
$pdf->setFont('Arial','B',7);
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($w_main[5], 5, '5eme', 1, 0, 'C');
$pdf->setFont('Arial','B',7);
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($w_main[6] ,5, utf8_decode('ont composé'), 1, 0, 'C',true);
$pdf->setFont('Arial','',5);
$pdf->Cell($w_main[7], 5, '7', 1, 0, 'C');
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($w_main[8], 5, '1er Trim', 1, 0, 'C',true);
$pdf->SetFillColor(255, 255, 255);
$pdf->Ln();

$pdf->SetFont('Arial', 'B', 6);
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($w_main[0], 5, 'RANG ANNUEL', 1, 0, 'L', true);
$pdf->SetFillColor(255, 255, 255);
$pdf->Cell($w_main[1], 5, '15.13', 1, 0, 'C');
$pdf->Cell($w_main[2]+$w_main[3] +$w_main[4] + $w_main[5], 5, '', 0, 0, 'C');
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($w_main[6], 5, 'Tableau d\'honneur', 1, 0, 'C' , true);
$pdf->Cell($w_main[7], 5, 'Conduite', 1, 0, 'C',true);
$pdf->Cell($w_main[8], 5, '11,50', 1, 0, 'C');
$pdf->Ln();
$pdf->SetFont('Arial', 'B', 6);
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($w_main[0], 5, 'Plus forte Moyenne', 1, 0, 'L', true);
$pdf->SetFillColor(255, 255, 255);
$pdf->Cell($w_main[1], 5, '15.13', 1, 0, 'C');
$pdf->Cell($w_main[2]+$w_main[3] +$w_main[4] + $w_main[5], 5, '', 0, 0, 'C');
$pdf->Cell($w_main[6], 5, '', 1, 0, 'C');
$pdf->Cell($w_main[7], 5, 'Bonne', 1, 0, 'C');
$pdf->Cell($w_main[8], 5, '2e Trim', 1, 0, 'C');
$pdf->Ln();
$pdf->SetFont('Arial', 'B', 6);
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($w_main[0], 5, 'Plus faible Moyenne', 1, 0, 'L', true);
$pdf->SetFillColor(255, 255, 255);
$pdf->Cell($w_main[1], 5, '15.13', 1, 0, 'C');
$pdf->Cell($w_main[2]+$w_main[3] +$w_main[4] + $w_main[5], 5, '', 0, 0, 'C',true);
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($w_main[6], 5, 'Exclusion', 1, 0, 'L',true);
$pdf->Cell($w_main[7], 5, 'Non', 1, 0, 'C');
$pdf->Cell($w_main[8], 5, '11,33', 1, 0, 'C');
$pdf->Ln();

$pdf->line(10,219,$pdf->Getpagewidth()-11,219);

$pdf->SetFont('Arial', 'B', 6);
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($w_main[0], 5, 'Moy.de classe', 1, 0, 'L', true);
$pdf->SetFillColor(255, 255, 255);
$pdf->Cell($w_main[1], 5, '15.13', 1, 0, 'C');
$pdf->Ln();
$pdf->SetFont('Arial', 'B', 6);
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($w_main[0], 5, 'DISCIPLINE', 1, 0, 'C', true);
$pdf->SetFillColor(255, 255, 255);
$pdf->Cell($w_main[1], 5, '', 1, 0, 'C');
$pdf->Ln();
$pdf->SetFont('Arial', 'B', 6);
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($w_main[0], 5, 'Nbre de ratards', 1, 0, 'L', true);
$pdf->SetFillColor(255, 255, 255);
$pdf->Cell($w_main[1], 5, '', 1, 0, 'C');
$pdf->Ln();
$pdf->SetFont('Arial', 'B', 6);
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($w_main[0], 5, 'Nbre d\'absences', 1, 0, 'L', true);
$pdf->SetFillColor(255, 255, 255);
$pdf->Cell($w_main[1], 5, '', 1, 0, 'C');
$pdf->Ln();
$pdf->SetFont('Arial', 'B', 6);
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($w_main[0], 5, 'Avertissement', 1, 0, 'L', true);
$pdf->SetFillColor(255, 255, 255);
$pdf->Cell($w_main[1], 5, 'non', 1, 0, 'C');
$pdf->Ln();
$pdf->SetFont('Arial', 'B', 6);
$pdf->SetFillColor(220, 220, 220);
$pdf->Cell($w_main[0], 5, utf8_decode('Blâme'), 1, 0, 'L', true);
$pdf->SetFillColor(255, 255, 255);
$pdf->Cell($w_main[1], 5, 'Non', 1, 0, 'C');

$pdf->SetFillColor(255, 255, 255);

$pdf->SetXY(80,205.5);
$pdf->SetFont('Arial', 'B', 6);
$pdf->Cell($w, 5, utf8_decode('Moyenne Génerale en lettre'), 0, 0, '', );
$pdf->line(81,209,109,209);
$pdf->SetXY(76,210.5);
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell($w, 5, utf8_decode('Moyenne Génerale en lettre'), 0, 0, '', );

$pdf->SetFont('Arial', 'B', 7);
$pdf->SetXY(83,220);
$pdf->cell(($largeur_page/4)-5,8,'APPRECIATION ET DECISION ',0,0,);
$pdf->SetXY(79,223.7);
$pdf->cell(($largeur_page/4)-5,8,'DU CONSEIL DES PROFESSEURS ',0,0,);


$pdf->SetDrawColor(0, 0, 0);
$pdf->RoundedRect(76, 230, ($largeur_page/4)-5, 18, 2, 'D');
$pdf->SetFont('Arial','',13);
$pdf->SetXY(83,229);
$pdf->cell(($largeur_page/4)-5,8,'Travail passable ',0,0,);
$pdf->SetFont('Arial','',8);
$pdf->SetXY(93,235);
$pdf->cell(($largeur_page/4)-5,8,'Bassira',0,0,);
$pdf->SetXY(86,245);
$pdf->cell(($largeur_page/4)-5,0,'Tu peux faiire mieux',0,0,);

$pdf->SetXY(154,229);
$pdf->cell(($largeur_page/4)-5,0,utf8_decode('Fait à Lomé le 02 Mais 2024'),0,0,);
$pdf->SetXY(152,224);
$pdf->cell(($largeur_page/4)-5,0,'LE DIRECTEUR DES ETUDES',0,0,);

$pdf->SetFont('Arial','',11);
$pdf->SetXY(152,246);
$pdf->cell(($largeur_page/4)-5,0,utf8_decode('BALOUKI Akpélousin'),0,0,);


$pdf->Output('I','document.pdf');
?>

// // Colonne "Total" avec fond gris
// $pdf->SetFillColor(220, 220, 220);
// $pdf->Cell($w_main[0], 5, 'TOTAL', 1, 0, 'L', true);
// $pdf->SetFillColor(255, 255, 255);
// $pdf->Cell($w_main[1], 5, sprintf('%.0f', $total_feps)-1, 1, 0, 'C');
// $pdf->Cell($w_main[2], 5, '', 1, 0, 'C');
// $pdf->Cell($w_main[3], 5, '', 1, 0, 'C');
// $pdf->Cell($w_main[4], 5, '', 1, 0, 'C');
// $pdf->Cell($w_main[5], 5, '', 1, 0, 'C');
// $pdf->Cell($w_main[6], 5, '', 1, 0, 'C');
// $pdf->Cell($w_main[7], 5, '', 1, 0, 'C');
// $pdf->Cell($w_main[8], 5, '', 1, 0, 'C');
// $pdf->Ln();
// // Ligne du total
// $pdf->SetFont('Arial', 'B', 6);

// // Colonne "Total" avec fond gris
// $pdf->SetFillColor(220, 220, 220);
// $pdf->Cell($w_main[0], 5, 'Total', 1, 0, 'C', true);

// $pdf->SetFillColor(255, 255, 255);

// // Total Coefficient
// $pdf->Cell($w_main[1], 5, sprintf('%.0f', $total_feps), 1, 0, 'C');

// // vide
// $pdf->Cell($w_main[2]+$w_main[3]+$w_main[4]+$w_main[5], 5, '', 1, 0, 'C');

// // Combinaison des colonnes Appréciation et NOM DU PROF
// $pdf->Cell($w_main[6] + $w_main[8], 5, utf8_decode('Moy. des Matières facultatif'), 1, 0, 'C');

// // SIGNATURE (avec la moyenne générale)
// $pdf->Cell($w_main[8], 5, sprintf('%.2f', $moyenne_generale_f), 1, 0, 'C');

// $pdf->Ln();

// // $pdf->SetFont('Arial', 'B', 6);
// // $pdf->SetFillColor(220, 220, 220);
// // $pdf->Cell($w_main[0], 5, 'MOYENNE', 1, 0, 'L', true);
// // $pdf->SetFillColor(255, 255, 255);
// // $pdf->Cell($w_main[1], 5, 15.13, 1, 0, 'C');
// // $pdf->Cell($w_main[2], 5, '', 1, 0, 'C');
// // $pdf->Cell($w_main[3], 5, '', 1, 0, 'C');
// // $pdf->Cell($w_main[4], 5, '', 1, 0, 'C');
// // $pdf->Cell($w_main[5], 5, '', 1, 0, 'C');
// // $pdf->Cell($w_main[6], 5, '', 1, 0, 'C');
// // $pdf->Cell($w_main[7], 5, '', 1, 0, 'C');
// // $pdf->Cell($w_main[8], 5, '', 1, 0, 'C');
// // $pdf->Ln();


//     $sql_bulletin = "SELECT 
//         b.moyenne_generale,
//         b.rang,
//         b.mention,
//         b.moy_min,
//         b.moy_max,
//         COUNT(DISTINCT e2.id) as total_eleves
//     FROM bulletins b
//     JOIN eleves e ON b.eleve_id = e.id
//     JOIN eleves e2 ON e.classe_id = e2.classe_id
//     WHERE b.eleve_id = ? 
//     AND b.periode_id = ? 
//     AND b.annee_id = ?
//     GROUP BY b.id";

//     $stmt_bulletin = $con->prepare($sql_bulletin);
//     $stmt_bulletin->execute([$eleve_id, $periode_id, $annee['id']]);
//     $bulletin = $stmt_bulletin->fetch(PDO::FETCH_ASSOC);


//     // Récupérer la somme des coefficients
//     $sql_coef = "SELECT SUM(coefficient) as total_coef 
//                  FROM matieres 
//                  WHERE niveau_classe_id = ?";
//     $stmt_coef = $con->prepare($sql_coef);
//     $stmt_coef->execute([$classe_id]);
//     $total_coef = $stmt_coef->fetchColumn();
    

    
// $pdf->SetFillColor(220, 220, 220);
// $pdf->setFont('Arial','B',8);
// $pdf->Cell($w_main[0], 5, 'Somme M.Facultatives', 1, 0, 'C', true);
// $pdf->setFont('Arial','',6);
// $pdf->SetFillColor(255, 255, 255);
// $pdf->Cell($w_main[2] + $w_main[1], 5, '15, 25', 1, 0, 'C');
// $pdf->SetFillColor(220, 220, 220);
// $pdf->setFont('Arial','B',5);
// $pdf->Cell($w_main[3], 5, 'COEF', 1, 0, 'C', true); // Activation du fond

// $pdf->setFont('Arial','',5);
// $pdf->SetFillColor(255, 255, 255);
// $pdf->Cell($w_main[4], 5, '', 1, 0, 'C', true); // Fond blanc

// $pdf->SetFillColor(220, 220, 220);
// $pdf->setFont('Arial','B',5);
// $pdf->Cell($w_main[5], 5, 'Moy.MF', 1, 0, 'C', true);

// $pdf->SetFillColor(255, 255, 255);
// $pdf->setFont('Arial','',6);
// $pdf->Cell($w_main[6], 5, '', 1, 0, 'C', );

// $pdf->SetFillColor(220, 220, 220);
// $pdf->setFont('Arial','B',6);
// $pdf->Cell($w_main[7], 5, 'TOTAL GENERAL', 1, 0, 'C', true);

// $pdf->setFont('Arial','',6);
// $pdf->SetFillColor(255, 255, 255);
// $pdf->Cell($w_main[8], 5, '', 1, 0, 'C', true);

// $pdf->Ln();


// $pdf->SetFillColor(220, 220, 220);
// $pdf->setFont('Arial','B',9);
// $pdf->Cell($w_main[0] +$w_main[2] + $w_main[1], 5, 'TOTAL DES COEFICIENTS', 1, 0, 'C', true);
// $pdf->SetFillColor(255, 255, 255);
// $pdf->setFont('Arial','B',6);
// $pdf->Cell($w_main[3], 5, '', 1, 0, 'C');
// $pdf->setFont('Arial','B',7);
// $pdf->SetFillColor(220, 220, 220);
// $pdf->Cell($w_main[4]+$w_main[5] + $w_main[6], 5, 'MOYENNE TRIMESTRIELLE', 1, 0, 'C',true);
// $pdf->setFont('Arial','',5);
// $pdf->Cell($w_main[7], 5, number_format($bulletin['moyenne_generale'], 2), 1, 0, 'C');
// $pdf->SetFillColor(220, 220, 220);
// $pdf->Cell($w_main[8], 5, 'Rappel moy', 1, 0, 'C',true);
// $pdf->SetFillColor(255, 255, 255);
// $pdf->Ln();

// $pdf->SetFillColor(220, 220, 220);
// $pdf->setFont('Arial','B',9);
// $pdf->Cell($w_main[0] +$w_main[2] + $w_main[1], 5, 'MOYENNE ANNUELLE', 1, 0, 'C', true);
// $pdf->SetFillColor(255, 255, 255);
// $pdf->setFont('Arial','B',6);
// $pdf->Cell($w_main[3], 5, '12', 1, 0, 'C');
// $pdf->setFont('Arial','B',7);
// $pdf->SetFillColor(220, 220, 220);
// $pdf->Cell($w_main[4], 5, 'RANG', 1, 0, 'C',true);
// $pdf->setFont('Arial','B',7);
// $pdf->SetFillColor(220, 220, 220);
// if($bulletin['rang'] == 1){
//     $pdf->Cell($w_main[5], 5, utf8_decode($bulletin['rang'].'ère'), 1, 0, 'C');
// }else{
//     $pdf->Cell($w_main[5], 5, utf8_decode($bulletin['rang'].'ème'), 1, 0, 'C');
// }
// $pdf->setFont('Arial','B',7);
// $pdf->SetFillColor(220, 220, 220);
// $pdf->Cell($w_main[6] ,5, utf8_decode('ont composé'), 1, 0, 'C',true);
// $pdf->setFont('Arial','',5);
// $pdf->Cell($w_main[7], 5, $bulletin['total_eleves'], 1, 0, 'C');
// $pdf->SetFillColor(220, 220, 220);
// $pdf->Cell($w_main[8], 5, '1er Trim', 1, 0, 'C',true);
// $pdf->SetFillColor(255, 255, 255);
// $pdf->Ln();

// $pdf->SetFont('Arial', 'B', 6);
// $pdf->SetFillColor(220, 220, 220);
// $pdf->Cell($w_main[0], 5, 'RANG ANNUEL', 1, 0, 'L', true);
// $pdf->SetFillColor(255, 255, 255);
// $pdf->Cell($w_main[1], 5, '15.13', 1, 0, 'C');
// $pdf->Cell($w_main[2]+$w_main[3] +$w_main[4] + $w_main[5], 5, '', 0, 0, 'C');
// $pdf->SetFillColor(220, 220, 220);
// $pdf->Cell($w_main[6], 5, 'Tableau d\'honneur', 1, 0, 'C' , true);
// $pdf->Cell($w_main[7], 5, 'Conduite', 1, 0, 'C',true);
// $pdf->Cell($w_main[8], 5, number_format($bulletin['moyenne_generale'], 2), 1, 0, 'C');
// $pdf->Ln();
// $pdf->SetFont('Arial', 'B', 6);
// $pdf->SetFillColor(220, 220, 220);
// $pdf->Cell($w_main[0], 5, 'Plus forte Moyenne', 1, 0, 'L', true);
// $pdf->SetFillColor(255, 255, 255);
// $pdf->Cell($w_main[1], 5, number_format($bulletin['moy_max'], 2), 1, 0, 'C');
// $pdf->Cell($w_main[2]+$w_main[3] +$w_main[4] + $w_main[5], 5, '', 0, 0, 'C');
// $pdf->Cell($w_main[6], 5, '', 1, 0, 'C');
// $pdf->Cell($w_main[7], 5, 'Bonne', 1, 0, 'C');
// $pdf->Cell($w_main[8], 5, '2e Trim', 1, 0, 'C');
// $pdf->Ln();
// $pdf->SetFont('Arial', 'B', 6);
// $pdf->SetFillColor(220, 220, 220);
// $pdf->Cell($w_main[0], 5, 'Plus faible Moyenne', 1, 0, 'L', true);
// $pdf->SetFillColor(255, 255, 255);
// $pdf->Cell($w_main[1], 5, number_format($bulletin['moy_min'], 2), 1, 0, 'C');
// $pdf->Cell($w_main[2]+$w_main[3] +$w_main[4] + $w_main[5], 5, '', 0, 0, 'C',true);
// $pdf->SetFillColor(220, 220, 220);
// $pdf->Cell($w_main[6], 5, 'Exclusion', 1, 0, 'L',true);
// $pdf->Cell($w_main[7], 5, 'Non', 1, 0, 'C');
// $pdf->Cell($w_main[8], 5, '11,33', 1, 0, 'C');
// $pdf->Ln();

// $pdf->line(10,232,$pdf->Getpagewidth()-11,232);

// $pdf->SetFont('Arial', 'B', 6);
// $pdf->SetFillColor(220, 220, 220);
// $pdf->Cell($w_main[0], 5, 'Moy.de classe', 1, 0, 'L', true);
// $pdf->SetFillColor(255, 255, 255);
// $pdf->Cell($w_main[1], 5, '15.13', 1, 0, 'C');
// $pdf->Ln();
// $pdf->SetFont('Arial', 'B', 6);
// $pdf->SetFillColor(220, 220, 220);
// $pdf->Cell($w_main[0], 5, 'DISCIPLINE', 1, 0, 'C', true);
// $pdf->SetFillColor(255, 255, 255);
// $pdf->Cell($w_main[1], 5, '', 1, 0, 'C');
// $pdf->Ln();
// $pdf->SetFont('Arial', 'B', 6);
// $pdf->SetFillColor(220, 220, 220);
// $pdf->Cell($w_main[0], 5, 'Nbre de ratards', 1, 0, 'L', true);
// $pdf->SetFillColor(255, 255, 255);
// $pdf->Cell($w_main[1], 5, '', 1, 0, 'C');
// $pdf->Ln();
// $pdf->SetFont('Arial', 'B', 6);
// $pdf->SetFillColor(220, 220, 220);
// $pdf->Cell($w_main[0], 5, 'Nbre d\'absences', 1, 0, 'L', true);
// $pdf->SetFillColor(255, 255, 255);
// $pdf->Cell($w_main[1], 5, '', 1, 0, 'C');
// $pdf->Ln();
// $pdf->SetFont('Arial', 'B', 6);
// $pdf->SetFillColor(220, 220, 220);
// $pdf->Cell($w_main[0], 5, 'Avertissement', 1, 0, 'L', true);
// $pdf->SetFillColor(255, 255, 255);
// $pdf->Cell($w_main[1], 5, 'non', 1, 0, 'C');
// $pdf->Ln();
// $pdf->SetFont('Arial', 'B', 6);
// $pdf->SetFillColor(220, 220, 220);
// $pdf->Cell($w_main[0], 5, utf8_decode('Blâme'), 1, 0, 'L', true);
// $pdf->SetFillColor(255, 255, 255);
// $pdf->Cell($w_main[1], 5, 'Non', 1, 0, 'C');

// $pdf->SetFillColor(255, 255, 255);

// $pdf->SetXY(80,216.5);
// $pdf->SetFont('Arial', 'B', 6);
// $pdf->Cell($w, 5, utf8_decode('Moyenne Génerale en lettre'), 0, 0, '', );
// $pdf->line(81,220,109,220);
// $pdf->SetXY(76,223.5);
// $pdf->SetFont('Arial', 'B', 8);
// $pdf->Cell($w, 5, utf8_decode('Moyenne Génerale en lettre'), 0, 0, '', );

// $pdf->SetFont('Arial', 'B', 7);
// $pdf->SetXY(83,236);
// $pdf->cell(($largeur_page/4)-5,8,'APPRECIATION ET DECISION ',0,0,);
// $pdf->SetXY(79,239.7);
// $pdf->cell(($largeur_page/4)-5,8,'DU CONSEIL DES PROFESSEURS ',0,0,);




// $pdf->SetDrawColor(0, 0, 0);
// $pdf->RoundedRect(76, 246, ($largeur_page/4)-5, 18, 2, 'D');
// $pdf->SetFont('Arial','',13);
// $pdf->SetXY(83,245);
// if($bulletin['mention'] == "Insuffisant"){
//     $pdf->cell(($largeur_page/4)-5,8,'Travail insuffisant ',0,0,);$pdf->SetFont('Arial','',8);
// } elseif ($bulletin['mention'] == "Passable") {
//     $pdf->cell(($largeur_page/4)-5,8,'Travail passable ',0,0,);$pdf->SetFont('Arial','',8);
// } elseif ($bulletin['mention'] == "Assez Bien"){
//     $pdf->cell(($largeur_page/4)-5,8,'Travail Assez Bien',0,0,);$pdf->SetFont('Arial','',8);
// } elseif (($bulletin['mention'] == "Bien")){
//     $pdf->cell(($largeur_page/4)-5,8,'Travail bien ',0,0,);$pdf->SetFont('Arial','',8);
// }elseif($bulletin['mention'] == "Très Bien"){
//     $pdf->cell(($largeur_page/4)-5,8,'Travail excelent',0,0,);$pdf->SetFont('Arial','',8);

// }

// $pdf->SetXY(93,251);
// $pdf->cell(($largeur_page/4)-5,8,'Bassira',0,0,);
// $pdf->SetXY(86,261);
//     // Ajouter les messages en fonction de la mention (comme dans le code du collège)
//     if($bulletin['mention'] == "Insuffisant"){
//         $pdf->cell(($largeur_page/4)-5,0,'Tu peux faire mieux',0,0);
//     } elseif ($bulletin['mention'] == "Passable") {
//         $pdf->cell(($largeur_page/4)-5,0,'Redouble d\'effort',0,0);
//     } elseif ($bulletin['mention'] == "Assez Bien"){
//         $pdf->cell(($largeur_page/4)-5,0,'Continue tes efforts',0,0);
//     } elseif (($bulletin['mention'] == "Bien") || ($bulletin['mention'] == "Très Bien")){
//         $pdf->cell(($largeur_page/4)-5,0,'Félicitations',0,0);
//     }
// $pdf->SetFont('Arial','',8);

// $pdf->SetXY(152,245);
// $pdf->cell(($largeur_page/4)-5,0,utf8_decode('Fait à Lomé le 02 Mais 2024'),0,0,);
// $pdf->SetXY(152,240);
// $pdf->cell(($largeur_page/4)-5,0,'LE DIRECTEUR DES ETUDES',0,0,);

// $pdf->SetFont('Arial','',11);
// $pdf->SetXY(152,262);
// $pdf->cell(($largeur_page/4)-5,0,utf8_decode('BALOUKI Akpélousin'),0,0,);



// $pdf->Output('I','document.pdf');