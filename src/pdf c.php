<?php
require '../vendor/autoload.php';
require 'tFPDF-master/tfpdf.php';

$pdf = new \FPDF();

// Ajouter une page
$pdf->AddPage();
$pdf->SetFont('Arial', '', 12);
/*********************************************/
//                                           //
//               header                      //
//                                           //
/*********************************************/
// Définir les couleurs à partir de l'image
$jaune = [244, 186, 13];
$gris_clair = [230, 230, 230];
$noir = [0, 0, 0];

// Définir la largeur de la page
$largeur_page = $pdf->GetPageWidth();
$hauteur_page = $pdf->GetPageHeight();
$hauteur_entete = 30;

// Partie gauche - Logo du lycée
// $pdf->Image('./imge/1.png', 3, 7, 50, $hauteur_entete + 7);
$pdf->Image('./imge/logoe.png', 3, 10, 50, $hauteur_entete );

// Partie droite - Informations administratives
$pdf->SetFont('Arial', 'B', 16);
$pdf->SetTextColor($noir[0], $noir[1], $noir[2]);

// Informations du lycée à gauche
$pdf->SetXY(42, 15);
$pdf->Cell(0, 5, utf8_decode('ÉLÈVE ÉPANOUI'), 0, 1);
$pdf->SetFont('Arial', '', 10);
$pdf->SetX(42);
$pdf->Cell(0, 5,  utf8_decode('BP 20176, lomé-Adidogome'), 0, 1);
$pdf->SetX(42);
$pdf->Cell(0, 5, 'Tel. 01 02 03 04 05', 0, 1);
$pdf->SetX(42);
$pdf->Cell(0, 5, 'Enseignement secondaire', 0, 1);

$largeur_bloc = 90;
$pos_x = $largeur_page - $largeur_bloc - 10; // 10 mm de marge droite
$pos_y = 10; // Position de départ en haut de la page
$background_couleur = [142, 162, 198];

// $x = 100;$y = 17;$w = 0;$h=10;
// $pdf->Image('./imge/Y.jpg',$x,$y,$w,$h );

// Informations  centrées horizontalement dans le bloc droit
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetXY($pos_x, $pos_y);
$pdf->Cell($largeur_bloc, 5,  utf8_decode('République Togolaise Démocratique et Populaire'), 0, 1, 'C');
$pdf->SetX($pos_x);
$pdf->Cell($largeur_bloc, 5,  utf8_decode('Démocratique et Populaire'), 0, 1, 'C');
$pdf->SetFont('Arial', '', 10);
$pdf->SetX($pos_x);
$pdf->Cell($largeur_bloc, 5,  utf8_decode('Ministère de l\'éducation nationale'), 0, 1, 'C');
$pdf->SetX($pos_x);
$pdf->Cell($largeur_bloc, 5,  utf8_decode('Direction de l\'académie lomé'), 0, 1, 'C');
// Position et début de la bordure
$pdf->SetXY(122, 30);

// Dessiner le rectangle englobant
$pdf->Rect(115, 30, 85, 10, 'D');
// Paramètres de style
$pdf->SetFillColor($background_couleur[0], $background_couleur[1], $background_couleur[2]);
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetTextColor(255, 255, 255);
// Première cellule pour l'année scolaire
$pdf->SetXY(115, 30);
$pdf->Cell(85, 5, utf8_decode('Bulletin de note du troisième trimestre'), 0, 1, 'C', true);

// Deuxième cellule pour le bulletin de note
$pdf->SetFont('Arial', '', 11);
$pdf->SetXY(115, 35);
$pdf->Cell(85, 5, utf8_decode('Année scolaire 2024-2025'), 0, 1, 'C', true);

// Ajouter une ligne en haut
$pdf->SetDrawColor($noir[0], $noir[1], $noir[2]); // Couleur de la ligne
$pdf->Line(10, 10, $largeur_page - 10 , 10); // Ligne en haut

// Ajouter une ligne en bas
$pdf->Line(10, 41 , $largeur_page - 10, 41);
$pdf->Cell(50, 10, "Matricule de l'eleve", 0, 0);

/*********************************************/
//                                           //
//               info eleve                  //
//                                           //
/*********************************************/

$x = 10;
$y = 40;
$pdf->SetTextColor(0, 0, 0);

// Ajouter les informations de l'étudiant directement dans les cellules
$pdf->SetXY($x, $y);
$pdf->Cell(50, 10, utf8_decode("Matricule de l'élève"), 0, 0);
$pdf->Cell(50, 10, ": 08A0005", 0, 1);

$pdf->SetXY($x, $y + 7);
$pdf->Cell(50, 10, utf8_decode("Nom et prenom de l'élève"), 0, 0);
$pdf->Cell(50, 10, utf8_decode(": BELOUADEH Abderrazak"), 0, 1);

$pdf->SetXY($x, $y + 14);
$pdf->Cell(50, 10, "Date et lieu de naissance", 0, 0);
$pdf->Cell(50, 10, utf8_decode(": 12/06/1988 a Mazouna"), 0, 1);

$pdf->SetXY($x +120, $y);
$pdf->Cell(50, 10, "Classe/effectif", 0, 0);
$pdf->SetXY($x +152, $y);
$pdf->Cell(10, 10, ": 2nde A4", 0, 1);

$pdf->SetXY($x +120, $y + 7);
$pdf->Cell(50, 10, utf8_decode("Classe doublée"), 0, 0);
$pdf->SetXY($x +152, $y + 7);
$pdf->Cell(10, 10, ": -", 0, 1);

$pdf->SetXY($x +120, $y + 14);
$pdf->Cell(50, 10, "Adresse", 0, 0);
$pdf->SetXY($x +152, $y + 14);
$pdf->Cell(10, 10, utf8_decode(": Tamda Mazouna"), 0, 1);
/*********************************************/
//                                           //
//               corps                       //
//                                           //
/*********************************************/




// Largeurs des colonnes principales
$w_main = [35, 15, 15, 15, 17, 10, 19, 18, 20, 26, 26];

// Titres des colonnes principales
$header_main = [
    'Matière', 
    'Devoir', 
    'Moy. Classe', 
    'Note Compo', 
    'Moy. Trim',
    'Coef.',
    'Note Définitive', 
    'Appréciation', 
    'Nom des prof',
    'Signature'
];

// Dessiner les colonnes principales
$pdf->SetFont('Arial', 'B', 6.5);
foreach ($header_main as $colIndex => $colTitle) {
    $pdf->Cell($w_main[$colIndex], 7, utf8_decode($colTitle), 1, 0, 'C', true);
}
$pdf->Ln();

// Fonction pour afficher une section et calculer les totaux
function addSection($pdf, $title, $data, $w_main) {
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->Cell(array_sum($w_main), 6, utf8_decode($title), 1, 0, 'L', false);
    $pdf->Ln();

    $pdf->SetFont('Arial', '', 6);
    $total_moy_class = 0;
    $total_coef = 0;

    foreach ($data as $row) {
        foreach ($row as $colIndex => $cellValue) {
            $pdf->Cell($w_main[$colIndex], 6, utf8_decode($cellValue), 1, 0, 'C');
            if ($colIndex == 3) {
                $total_moy_class += (float)$cellValue;
            }
            if ($colIndex == 6) {
                $total_coef += (int)$cellValue;
            }
        }
        $pdf->Ln();
    }

    $pdf->SetFont('Arial', '', 8);
    $pdf->Cell(array_sum(array_slice($w_main, 0, 6)), 6, utf8_decode('Total ' . $title), 1, 0, 'C', false);
    $pdf->Cell($w_main[6], 6, '', 1, 0, 'C'); // Cellule vide après Moy. Trim
    $pdf->Cell($w_main[7], 6, $total_coef, 1, 0, 'C'); // Total des coefficients
    $pdf->Cell($w_main[8], 6, sprintf('%.2f', $total_moy_class / count($data)), 1, 0, 'C'); // Moyenne des moyennes
    $pdf->Ln();

    return [$total_coef, $total_moy_class / count($data)];
}

// Données des sections
$data_scientifiques = [
    ['Mathématiques', '14', '15', '14', '15', '4', '15.5','Bien','Tantos', ''],
    ['Physique-Chimie','14', '13.5', '13', '13.5', '3', '13.4', 'Passable','Tantos', ''],
    ['SVT', '15', '15', '14', '14.5', '3', '15', 'Bien','Tantos', ''],
];

$data_litteraires = [
    ['Français', '14', '15', '14', '15', '4', '15.5', 'Bien','Tantos', ''],
    ['Anglais', '14', '13.5', '13', '13.5', '3', '13.4', 'Passable','Tantos', ''],
    ['Histoire-Géographie', '15', '15', '14', '14.5', '3', '15', 'Bien','Tantos', ''],
    ['Philosophie', '15', '15', '14', '14.5', '3', '15', 'Bien','Tantos', ''],
    ['Allemand', '15', '15', '14', '14.5', '3', '15', 'Bien','Tantos', ''],
    ['Espagnol', '15', '15', '14', '14.5', '3', '15', 'Bien','Tantos', ''],
    ['ECM', '15', '15', '14', '14.5', '3', '15', 'Bien','Tantos', ''],
];

$data_complementaires = [
    ['Informatique', '14', '15', '14', '15', '4', '15.5', 'Bien','Tantos', ''],
    ['EPS','14', '13.5', '13', '13.5', '3', '13.4', 'Passable','Tantos', ''],
];

// Ajouter les sections et accumuler les totaux
list($coef_sci, $moy_sci) = addSection($pdf, 'Matières Scientifiques', $data_scientifiques, $w_main);
list($coef_lit, $moy_lit) = addSection($pdf, 'Matières Littéraires', $data_litteraires, $w_main);
list($coef_comp, $moy_comp) = addSection($pdf, 'Matières Complémentaires', $data_complementaires, $w_main);

// Calculer les totaux finaux
$total_coef = $coef_sci + $coef_lit + $coef_comp;
// $total_moy = ($moy_sci * $coef_sci + $moy_lit * $coef_lit + $moy_comp * $coef_comp) / $total_coef;
$total_note_definitif = ($moy_sci + $moy_lit  + $moy_comp );

// Ajouter la ligne finale
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(array_sum(array_slice($w_main, 0, 6)), 6, utf8_decode('Total Général :'), 1, 0, 'C', false);
$pdf->Cell($w_main[6], 6, $total_coef, 0, 0, 'C'); // Cellule vide après Moy. Trim
$pdf->Cell($w_main[7], 6, sprintf('%.2f', $total_note_definitif), 1, 0, 'C'); // Total des coefficients
$pdf->Cell($w_main[8], 6, '', 1, 0, 'C'); // Moyenne définitive
$pdf->Cell(array_sum(array_slice($w_main,10)), 6, '', 1, 0, 'C'); // Cellules vides pour le reste






// Titres des nouvelles colonnes
$header_additional = [
    'Trimestre', 
    'Moyenne', 
    'Rang', 
    'Travail', 
    'Moy. min', 
    'Moy. max', 
    'Moy. Générale', 
];

// Largeurs des nouvelles colonnes (ajustées pour la nouvelle structure)
$w_additional = [28, 22,17, 35, 17, 17, 22];  // Largeur de chaque colonne

// Dessiner les titres des nouvelles colonnes
$pdf->SetFont('Arial', 'B', 6.5);
$pdf->SetXY(10,185);
foreach ($header_additional as $colIndex => $colTitle) {
    $pdf->Cell($w_additional[$colIndex], 7, utf8_decode($colTitle), 1, 0, 'C', true);
}
$pdf->Ln();

// Données pour les lignes supplémentaires
$data_additional = [
    ['1er Trimèstre', '14.5', '2', '', '13.0', '15.0', '14.0'],
    ['2è Trimèstre', '15.0', '1', '', '14.5', '15.5', '14.75'],
    ['3è Trimèstre', '14.0', '3', '', '13.5', '14.5', '14.0'],
    ['Resultat Annuel', '14.0', '3', '', '13.5', '14.5', '14.0']
];

// Dessiner les données des nouvelles lignes
$pdf->SetFont('Arial', '', 6);
foreach ($data_additional as $row) {
    foreach ($row as $colIndex => $cellValue) {
        // Si la colonne est vide (dernière colonne), ne mettre aucun bordure et laisser la cellule vide
        if ($colIndex == 7) {
            $pdf->Cell($w_additional[$colIndex], 6, '', 0, 0, 'C'); // Pas de bordure et vide
        } else {
            $pdf->Cell($w_additional[$colIndex], 6, utf8_decode($cellValue), 1, 0, 'C'); // Bordure pour les autres colonnes
        }
    }
    $pdf->Ln();
}
$pdf->SetY(218);
$pdf->cell(($largeur_page/4)-5,17,'',1,0,);

$pdf->SetFont('Arial','',8);
$pdf->SetY(218);
$pdf->cell(($largeur_page/4)-5,7,'FELECITATION : _ _ _ _ _ _ _ _ _ _',0,0,);
$pdf->SetY(218);
$pdf->cell(($largeur_page/4)-5,17,'ENCOURAGEMENT :_ _ _ _ _ _ _ _',0,0,);
$pdf->SetY(218);
$pdf->cell(($largeur_page/4)-5,27,'TABLEAU D\'HONNEUR :_ _ _ _ _ _ ',0,0,);

$pdf->SetXY(($largeur_page/2)-46,218);
$pdf->cell(($largeur_page/4)+39,17,'',1,0,);

$pdf->SetXY(($largeur_page/2)-46,218);
$pdf->cell(($largeur_page/4)-39,17,'AVERTISSEMENT',0,0,);
$pdf->SetXY(($largeur_page/2)-17,218);
$pdf->cell(($largeur_page/4)-5,9,'TRAV. : _ _ _ _ ',0,0,);
$pdf->SetXY(($largeur_page/2)-17,218);
$pdf->cell(($largeur_page/4)-5,25,'DISC. : _ _ _ _ ',0,0,);

$pdf->SetXY(($largeur_page/2)+7,218);
$pdf->cell(($largeur_page/4)-39,17,'BLAM',0,0,);
$pdf->SetXY(($largeur_page/2)+20,218);
$pdf->cell(($largeur_page/4)-5,9,'TRAV. : _ _ _ _ _ ',0,0,);
$pdf->SetXY(($largeur_page/2)+20,218);
$pdf->cell(($largeur_page/4)-5,25,'DISC. : _ _ _ _ _ ',0,0,);

$pdf->SetXY(($largeur_page/2)+47.3,218);
$pdf->cell(($largeur_page/4)-5,17,'',1,0,);
$pdf->SetXY(($largeur_page/2)+47,218);
$pdf->cell(($largeur_page/4)-5,6,'RETARD: _ _ _ _ _ _ _ _ _ _ _ _ _ _ ',0,0,);
$pdf->SetXY(($largeur_page/2)+47,218);
$pdf->cell(($largeur_page/4)-5,13,'ABSENCE: _ _ _ _ _ _ _ _ _ _ _ _ _',0,0,);
$pdf->SetXY(($largeur_page/2)+47,218);
$pdf->cell(($largeur_page/4)-5,21,'PUNITIONS: _ _ _ _ _ _ _ _ _ _ _  _',0,0,);
$pdf->SetXY(($largeur_page/2)+47,218);
$pdf->cell(($largeur_page/4)-5,29,'ESCLUSIONS: _ _ _ _ _ _ _ _ _ _ _ ',0,0,);

$pdf->Line(10, $hauteur_page-60 , $largeur_page - 10.4, $hauteur_page-60);
$pdf->Line(10, 10 , $largeur_page - 200, $hauteur_page-10);
$pdf->Line(200, 10 , $largeur_page - 10.2, $hauteur_page-10);
$pdf->Line(10, $hauteur_page-10 , $largeur_page - 10.4, $hauteur_page-10);

$pdf->SetY(237);
$pdf->cell(($largeur_page/4)+3,19,'',1,0,);
$pdf->SetXY(25,237);
$pdf->cell(($largeur_page/4)-5,8,'Professeur Titulaire',0,0,);
$pdf->SetXY(27,249);
$pdf->cell(($largeur_page/4)-5,8,'DOTSE Atsou',0,0,);

$pdf->SetXY(80,235);
$pdf->cell(($largeur_page/4)-5,8,'APPRECIATION ET DECISION ',0,0,);
$pdf->SetXY(76,238.7);
$pdf->cell(($largeur_page/4)-5,8,'DU CONSEIL DES PROFESSEURS ',0,0,);

// $pdf->SetXY(76,258);
// $pdf->cell(($largeur_page/4)-5,18,'',1,1,);
// $pdf->SetXY(76,258);
// $pdf->cell(($largeur_page/4)-5,18,'',1,1,);

$pdf->SetDrawColor(0, 0, 0);
// $pdf->RoundedRect(76, 245, ($largeur_page/4)-5, 18, 2, 'D');

/*
$pdf->SetFont('Arial','',13);
$pdf->SetXY(83,244);
$pdf->cell(($largeur_page/4)-5,8,'Travail passable ',0,0,);
$pdf->SetFont('Arial','',8);
$pdf->SetXY(93,250);
$pdf->cell(($largeur_page/4)-5,8,'Bassira',0,0,);
$pdf->SetXY(86,260);
$pdf->cell(($largeur_page/4)-5,0,'Tu peux faiire mieux',0,0,);
*/

$pdf->SetXY(154,240);
$pdf->cell(($largeur_page/4)-5,0,utf8_decode('Fait à Lomé le 02 Mais 2024'),0,0,);
$pdf->SetXY(152,244);
$pdf->cell(($largeur_page/4)-5,0,'LE DIRECTEUR DES ETUDES',0,0,);

$pdf->SetFont('Arial','',11);
$pdf->SetXY(152,262);
$pdf->cell(($largeur_page/4)-5,0,utf8_decode('BALOUKI Akpélousin'),0,0,);


$pdf->Output('I', 'tableau_resultats.pdf');
?>
