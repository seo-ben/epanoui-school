<?php
session_start();
require_once '../config/config.php';
require '../vendor/autoload.php';
require 'tFPDF-master/tfpdf.php';

$pdf = new \FPDF();

$sql = "SELECT id, annee as an FROM annees_scolaires WHERE statut = ?";
$stmt = $con->prepare($sql);
$stmt->execute([true]);
$annee = $stmt->fetch(PDO::FETCH_ASSOC);

$annee_id = $annee['id'];
$ecole_id = $_SESSION['ecole_id'] ?? 1;

/*********************************************/
    //                                           //
    //               Entete                      //
    //                                           //
/*********************************************/


// Récupération de l'année scolaire active

$sql_levels = "SELECT id,type_niveau as niveau FROM nivaux";
$sql_classe = "SELECT id, nom FROM classes WHERE ecole_id = $ecole_id";
$sql_semesters = "SELECT id,nom as periode FROM periodes";

$matiere_id = isset($_GET['matiere_id']) ? $_GET['matiere_id'] : "";
// Récupérer les paramètres de l'URL
$classe_id = isset($_GET['classe_id']) ? $_GET['classe_id'] : null;
$niveau_id = isset($_GET['niveau_id']) ? $_GET['niveau_id'] : null;
$eleve_id = isset($_GET['eleve_id']) ? $_GET['eleve_id'] : null;
$periode_id = isset($_GET['periode_id']) ? $_GET['periode_id'] : null;

if (empty($classe_id) || empty($niveau_id)) {
    die("Les paramètres nécessaires ne sont pas fournis.");
}

$stmt_levels = $con->prepare($sql_levels);
$stmt_levels->execute();
$all_niveau = $stmt_levels->fetchAll(PDO::FETCH_ASSOC);

$levels = $con->prepare("SELECT periodes.nom FROM periodes WHERE niveau = ? AND periodes.id = ?");
$levels->execute([$niveau_id, $periode_id]);
$allniveau = $levels->fetch(PDO::FETCH_ASSOC);
$periode_nom = $allniveau['nom'];
// var_dump($periode_nom);
$stmt_classe = $con->prepare($sql_classe);
$stmt_classe->execute();
$classes = $stmt_classe->fetchAll(PDO::FETCH_ASSOC);

$stmt_p = $con->prepare($sql_semesters);
$stmt_p->execute();
$periode = $stmt_p->fetchAll(PDO::FETCH_ASSOC);


$sql = "SELECT 
                    e.id as eleve_id,
                    e.matricule,
                    e.nom as nom_eleve,
                    e.prenom,
                    e.genre,
                    e.date_naissance,
                    e.numero_tuteur,
                    e.address,
                    c.nom as nom_classe,
                    c.id as classe_id,
                    n.type_niveau,
                    n.id as niveau_id,
                    a.annee as annee_scolaire,
                    a.id as annee_id,
                    (SELECT COUNT(*) FROM eleves WHERE classe_id = c.id AND annee_id = a.id) as effectif_classe
                FROM 
                    eleves e
                    INNER JOIN classes c ON e.classe_id = c.id
                    INNER JOIN nivaux n ON c.niveau_id = n.id
                    INNER JOIN annees_scolaires a ON e.annee_id = a.id
                    WHERE 
                        e.annee_id = ?
                        AND c.id = ?
                        AND c.ecole_id = ?
                        AND n.type_niveau = 'Lycée';";

$stmt = $con->prepare($sql);
$stmt->execute([
    $annee_id,
    $classe_id,
    $ecole_id
]);

$resultats = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$resultats) {
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(0, 10, utf8_decode("Aucune donnée disponible pour les paramètres donnés."), 0, 1, 'C');
    $pdf->Output();
    exit;
}

function determinerMentionAnnuelle($moyenne)
{
    if ($moyenne >= 16) return "Tres bien";
    if ($moyenne >= 14) return "Bien";
    if ($moyenne >= 12) return "Assez Bien";
    if ($moyenne >= 10) return "Passable";
    if ($moyenne >= 8) return "Passable";
    return "Insuffisant";
}

function drawComplexHeader($pdf, $w_main)
{
    $pdf->SetFont('Arial', 'B', 7);
    $pdf->SetFillColor(230, 230, 230);
    $pdf->SetLineWidth(0.3);

    $currentX = $pdf->GetX();
    $currentY = $pdf->GetY();

    // Matière (sur 2 lignes de hauteur)
    $pdf->Cell($w_main[0], 10, utf8_decode('DISCIPLINES'), 1, 0, 'C', true);

    // Bloc Interro (Titre en haut, 1,2,3 en bas)
    $pdf->SetXY($currentX + $w_main[0], $currentY);
    $pdf->Cell($w_main[1] + $w_main[2] + $w_main[3], 5, utf8_decode('Interro'), 1, 0, 'C', true);
    $pdf->SetXY($currentX + $w_main[0], $currentY + 5);
    $pdf->Cell($w_main[1], 5, '1', 1, 0, 'C', true);
    $pdf->Cell($w_main[2], 5, '2', 1, 0, 'C', true);
    $pdf->Cell($w_main[3], 5, '3', 1, 0, 'C', true);

    // Reprendre le reste sur 2 lignes de hauteur
    $pdf->SetXY($currentX + $w_main[0] + $w_main[1] + $w_main[2] + $w_main[3], $currentY);
    $pdf->Cell($w_main[4], 10, 'De', 1, 0, 'C', true);
    $pdf->Cell($w_main[5], 10, 'Moy.Cl', 1, 0, 'C', true);
    $pdf->Cell($w_main[6], 10, 'Note.C', 1, 0, 'C', true);
    $pdf->Cell($w_main[7], 10, 'Moy.T', 1, 0, 'C', true);
    $pdf->Cell($w_main[8], 10, 'Coef', 1, 0, 'C', true);
    $pdf->Cell($w_main[9], 10, 'Note.df', 1, 0, 'C', true);
    $pdf->Cell($w_main[10], 10, 'Appr', 1, 0, 'C', true);
    $pdf->Cell($w_main[11], 10, 'Prof', 1, 0, 'C', true);
    $pdf->Cell($w_main[12], 10, 'Sign', 1, 1, 'C', true);
}
function convertirUtf8VersLatin1($texteUtf8)
{
    return mb_convert_encoding($texteUtf8, 'ISO-8859-1', 'UTF-8');
}

function moisEnFrancais($date)
{
    $mois = array(
        'January' => ucfirst('janvier'),
        'February' => ucfirst('février'),
        'March' => ucfirst('mars'),
        'April' => ucfirst('avril'),
        'May' => ucfirst('mai'),
        'June' => ucfirst('juin'),
        'July' => ucfirst('juillet'),
        'August' => ucfirst('août'),
        'September' => ucfirst('septembre'),
        'October' => ucfirst('octobre'),
        'November' => ucfirst('novembre'),
        'December' => ucfirst('décembre')
    );

    $date_en = date('d F Y');
    return str_replace(array_keys($mois), array_values($mois), $date_en);
}
foreach ($resultats as $resultat) {
    $pdf->AddPage();

    // Obtenez les dimensions de la page
    $pageWidth = $pdf->GetPageWidth();
    $pageHeight = $pdf->GetPageHeight();

    // Dimensions de l'image (ajustez selon votre besoin)
    $imageWidth = 200; // Largeur en mm
    $imageHeight = 200; // Hauteur en mm

    // Coordonnées pour centrer l'image
    $x = ($pageWidth - $imageWidth) / 2;
    $y = ($pageHeight - $imageHeight) / 2;
    // Ajout de l'image
    $pdf->Image('./imge/1.png', $x, $y, $imageWidth, $imageHeight);



    $width = $pdf->GetPageWidth();
    $pdf->SetDrawColor(0, 0, 0);
    $pdf->RoundedRect(10, 7, $width - 20, 35, 2, 'D');
    // Définir la largeur de la page
    $largeur_page = $pdf->GetPageWidth();
    $hauteur_page = $pdf->GetPageHeight();
    $hauteur_entete = 30;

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
    $pdf->Cell(0, 1, 'L\'EDUCATION - GRAND LOME  ', 0, 1, 'L');
    $pdf->SetX(38);
    $pdf->Cell(0, 5, '--------------', 0, 1, 'L');
    $pdf->SetX(21);
    $pdf->Cell(0, 3, 'INSPECTION DE L\'ENSEIGNEMENT', 0, 1, 'L');
    $pdf->SetX(22.7);
    $pdf->Cell(0, 4, 'SECONDAIRE GENERAL - GOLF', 0, 1, 'L');

    $x = 90;
    $y = 10;
    $w = 0;
    $h = 30;
    $pdf->Image('./imge/3 - Copie (3).png', $x, $y, $w, $h);
    $pdf->Image('./imge/embleme.png', $pdf->GetPageWidth() - 29, $y - 1, $w, $h - 20);

    $pdf->SetXY(144, 2);
    $pdf->SetFont('Arial', '', 8);
    $pdf->cell($w, 20, 'REPUBLIQUE TOGOLAISE', 0, 1, '');
    $pdf->SetXY(143.8, 5.8);
    $pdf->cell($w, 20, utf8_decode('TRAVAIL-LIBERTE-PATRIE'), 0, 1, '');

    $pdf->SetDrawColor(0, 0, 0);
    $pdf->RoundedRect(143, 19, 40, 16, 2, 'D');
    $pdf->SetXY(145, 13);
    $pdf->cell($w, 20, 'Classe:', 0, 1, '');
    $pdf->SetXY(155, 13);
    $pdf->cell($w, 20, utf8_decode($resultat['nom_classe']), 0, 1, '');

    $pdf->SetXY(145, 17);
    $pdf->cell($w, 20, 'Effectif:', 0, 1, '');
    $pdf->SetXY(155, 17);
    $pdf->cell($w, 20, $resultat['effectif_classe'], 0, 1, '');

    $pdf->SetXY(145, 21);
    $pdf->cell($w, 20, utf8_decode('Année scolaire:'), 0, 1, '');
    $pdf->SetXY(166, 21);
    $pdf->cell($w, 20, $resultat['annee_scolaire'], 0, 1, '');


    /*********************************************/
            //                                           //
            //               Corps                       //
            //                                           //
    /*********************************************/
    // Données des matières littéraires
    $pdf->SetDrawColor(0, 0, 0);
    $pdf->SetFillColor(220, 220, 220);
    $pdf->RoundedRect(10, 44, $width - 20, 6, 2, 'FD');


    $levels = $con->prepare("SELECT periodes.nom FROM periodes WHERE niveau = ? AND periodes.id = ?");
    $levels->execute([$niveau_id, $periode_id]);
    $allniveau = $levels->fetch(PDO::FETCH_ASSOC);
    if ($allniveau['nom'] == "Semestre 1") {
        $periode = "PREMIER TRIMESTRE";
    } elseif ($allniveau['nom'] == "Semestre 2") {
        $periode = "DEUXIEME TRIMESTRE";
    } else {
        $periode = "TROISIEME TRIMESTRE";
    }
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->setX(40);
    $pdf->cell($w, 13, utf8_decode('RELEVE DE NOTES DU ' . $periode), 0, 1, '');


    $pdf->SetFont('Arial', 'B', 8);
    $pdf->RoundedRect(10, 53, $width - 20, 12, 2, 'D');
    $pdf->SetXY(15, 47);
    $pdf->cell($w, 20, utf8_decode('Nom et Prénom :'), 0, 1, '');
    $pdf->SetXY(50, 47);
    $pdf->cell($w, 20, utf8_decode($resultat['nom_eleve']), 0, 1, '');
    $pdf->SetFont('Arial', '', 8);
    $pdf->SetXY(90, 47);
    $pdf->cell($w, 20, utf8_decode($resultat['prenom']), 0, 1, '');
    if ($resultat['date_naissance'] == null) {
        $day = $resultat['date_naissance'];
    } else {
        $day = '';
    }
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->SetXY(15, 52);
    $pdf->cell($w, 20, utf8_decode('Date de naissance :'), 0, 1, '');
    $pdf->SetFont('Arial', '', 8);
    $pdf->SetXY(50, 52);
    $pdf->cell($w, 20, utf8_decode($day), 0, 1, '');
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->SetXY(120, 52);
    $pdf->cell($w, 20, utf8_decode('Statut:'), 0, 1, '');
    $pdf->SetFont('Arial', '', 8);
    $pdf->SetXY(140, 52);
    $pdf->cell($w, 20, utf8_decode('Nouveau'), 0, 1, '');

    $pdf->SetY(67);

    $pdf->SetFillColor(255, 255, 255);

    // Largeurs des colonnes principales [Matiere, I1, I2, I3, De, Moy.Cl, Note.C, Moy.T, Coef, Note.df, Appr, Prof, Sign] (Total 190mm)
    $w_main = [40, 9, 9, 9, 10, 13, 13, 13, 8, 14, 16, 20, 16];

    drawComplexHeader($pdf, $w_main);


    $currentY = $pdf->GetY();
    $pdf->RoundedRect(10, $currentY, $width - 20, 7, 2, 'D');
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->Cell($width - 20, 7, utf8_decode('MATIERES SCIENTIFIQUES'), 0, 1, 'C');


    $pdf->Ln();
    $pdf->SetFillColor(220, 220, 220);


    $stmt = $con->prepare("SELECT niveau_classe_id FROM classes WHERE id = ?");
    $stmt->execute([$classe_id]);
    $niveau_data = $stmt->fetch(PDO::FETCH_ASSOC);
    try {
        // Récupérer l'année scolaire actuelle
        $sql = "SELECT id, annee FROM annees_scolaires WHERE statut = 1";
        $stmt = $con->prepare($sql);
        $stmt->execute();
        $annee = $stmt->fetch(PDO::FETCH_ASSOC);

        // Requête pour récupérer les notes
        $sql_notes = "SELECT DISTINCT
                m.nom as matiere,
                m.coefficient,
                cm.nom as categorie,
                n.interro1,
                n.interro2,
                n.intero3,
                n.devoir,
                n.moy_classe,
                n.composition,
                n.note_general as moy_trim,
                n.appreciation,
                e.nom as prof_nom,
                e.prenom as prof_prenom
            FROM matieres m
            JOIN categories_matieres cm ON m.categorie_id = cm.id
            LEFT JOIN notes n ON m.id = n.matiere_id 
                AND n.eleve_id = ?
                AND n.periode = ?
                AND n.annee = ?
            LEFT JOIN enseignant_matiere em ON m.id = em.matiere_id 
                AND em.classe = ? 
                AND em.annee_id = ?
            LEFT JOIN enseignants e ON em.enseignant_id = e.id
            WHERE m.niveau_classe_id = ?
            ORDER BY cm.id, m.nom;";

        $stmt_notes = $con->prepare($sql_notes);
        $stmt_notes->execute([
            $resultat['eleve_id'],
            $periode_id,
            $annee['id'],
            $classe_id,
            $annee['id'],
            $niveau_data['niveau_classe_id']
        ]);
        $notes = $stmt_notes->fetchAll(PDO::FETCH_ASSOC);
        // Initialiser les tableaux
        $data = []; // Pour les matières scientifiques
        $data_li = []; // Pour les matières littéraires
        $data_f = []; // Pour les matières facultatives

        // Organiser les notes par catégorie
        foreach ($notes as $note) {
            $note_row = [
                $note['matiere'],
                $note['interro1'] !== null ? number_format($note['interro1'], 1) : '',
                $note['interro2'] !== null ? number_format($note['interro2'], 1) : '',
                $note['intero3'] !== null ? number_format($note['intero3'], 1) : '',
                $note['devoir'] !== null ? number_format($note['devoir'], 1) : '',
                $note['moy_classe'] !== null ? number_format($note['moy_classe'], 1) : '',
                $note['composition'] !== null ? number_format($note['composition'], 1) : '',
                $note['moy_trim'] !== null ? number_format($note['moy_trim'], 1) : '',
                $note['coefficient'],
                ($note['moy_trim'] !== null && $note['coefficient'] !== null) ?
                    number_format($note['moy_trim'] * $note['coefficient'], 2) : '',
                $note['appreciation'] ?? '',
                ($note['prof_nom']) ? 'Mr ' . $note['prof_nom'] : '',
                '' // Espace pour signature
            ];

            switch ($note['categorie']) {
                case 'Scientifiques':
                    $data[] = $note_row;
                    break;
                case 'Littéraires':
                    $data_li[] = $note_row;
                    break;
                case 'Facultatives':
                    $data_f[] = $note_row;
                    break;
            }
        }
    } catch (PDOException $e) {
        die("Erreur : " . $e->getMessage());
    }
    $pdf->setY(85);

    $pdf->SetFont('Arial', '', 8);
    $total_moy_class = 0;
    $total_coef = 0;
    $total_moy_coef = 0;
    $total_note_def = 0;

    foreach ($data as $row) {
        foreach ($row as $colIndex => $cellValue) {
            if ($colIndex === 0) {
                $pdf->Cell($w_main[$colIndex], 5, utf8_decode($cellValue), 1, 0, 'L');
            } else {
                $pdf->Cell($w_main[$colIndex], 5, utf8_decode($cellValue), 1, 0, 'C');
            }

            if ($colIndex == 8) {
                $total_coef += (float)$cellValue;
            }
            if ($colIndex == 9) {
                $total_note_def += (float)$cellValue;
            }
        }
        $pdf->Ln();
    }

    // Calculer les moyennes
    $moyenne_generale = $total_coef != 0 ? $total_note_def / $total_coef : 0;
    $total_moy_coef = $total_note_def; // Pour rester cohérent avec les noms de variables

    // Ligne du total
    $pdf->SetFont('Arial', '', 8);
    // Colonne "Total" avec fond gris
    $pdf->SetFillColor(220, 220, 220);
    $pdf->Cell($w_main[0], 5, 'Total', 1, 0, 'C', true);

    $pdf->SetFillColor(255, 255, 255);
    // Cellules vides jusqu'à Coef
    $pdf->Cell($w_main[1] + $w_main[2] + $w_main[3] + $w_main[4] + $w_main[5] + $w_main[6] + $w_main[7], 5, '', 1, 0, 'C');

    // Total Coefficient (index 8)
    $pdf->Cell($w_main[8], 5, sprintf('%.0f', $total_coef), 1, 0, 'C');

    // Total Note.df (index 9)
    $pdf->Cell($w_main[9], 5, sprintf('%.2f', $total_moy_coef), 1, 0, 'C');

    // Reste vide
    $pdf->Cell($w_main[10] + $w_main[11] + $w_main[12], 5, '', 1, 0, 'C');

    $pdf->Ln(5);
    $currentY = $pdf->GetY();
    $pdf->RoundedRect(10, $currentY, $width - 20, 7, 2, 'D');
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->Cell($width - 20, 7, utf8_decode('MATIERES LITTERAIRES'), 0, 1, 'C');



    $pdf->SetFont('Arial', '', 8);
    $total_moy_class = 0;
    $total_coef = 0;

    foreach ($data_li as $row) {
        foreach ($row as $colIndex => $cellValue) {
            if ($colIndex === 0) {
                $parts = explode('(', $cellValue);
                $matiere = $parts[0];
                $pdf->Cell($w_main[$colIndex], 5, utf8_decode($matiere), 1, 0, 'L');
            } else {
                $pdf->Cell($w_main[$colIndex], 5, utf8_decode($cellValue), 1, 0, 'C');
            }
        }
        $pdf->Ln();
    }

    // Calculs pour les matières littéraires
    $total_coef_li = 0;
    $total_moy_coef_li = 0;
    $total_devoir_li = 0;
    $total_compo_li = 0;
    $total_moy_20_li = 0;
    $total_note_def_li = 0;

    foreach ($data_li as $row) {
        $total_coef_li += (float)$row[8];
        $total_note_def_li += (float)$row[9];
    }
    $total_moy_coef_li = $total_note_def_li;

    // Calculer les moyennes
    $moyenne_devoir_li = $total_devoir_li;
    $moyenne_compo_li = $total_compo_li;
    $moyenne_moy_20_li = $total_moy_20_li;
    $moyenne_generale_li = $total_moy_coef_li / $total_coef_li;

    // Ligne du total
    $pdf->SetFont('Arial', '', 8);

    // Colonne "Total" avec fond gris
    $pdf->SetFillColor(220, 220, 220);
    $pdf->Cell($w_main[0], 5, 'Total', 1, 0, 'C', true);

    $pdf->SetFillColor(255, 255, 255);

    // Cellules vides jusqu'à Coef
    $pdf->Cell($w_main[1] + $w_main[2] + $w_main[3] + $w_main[4] + $w_main[5] + $w_main[6] + $w_main[7], 5, '', 1, 0, 'C');

    // Total Coefficient
    $pdf->Cell($w_main[8], 5, sprintf('%.0f', $total_coef_li), 1, 0, 'C');

    // Total Note.df
    $pdf->Cell($w_main[9], 5, sprintf('%.2f', $total_moy_coef_li), 1, 0, 'C');

    // Combinaison des colonnes Appréciation, Prof et Sign
    $pdf->Cell($w_main[10] + $w_main[11] + $w_main[12], 5, utf8_decode('Moy. Littéraires: ') . sprintf('%.2f', $moyenne_generale_li), 1, 0, 'C');

    $pdf->Ln();


    $pdf->Ln(5);
    $currentY = $pdf->GetY();
    $pdf->RoundedRect(10, $currentY, $width - 20, 7, 2, 'D');
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->Cell($width - 20, 7, utf8_decode('MATIERES FACULTATIVES'), 0, 1, 'C');



    $pdf->SetFont('Arial', '', 8);


    foreach ($data_f as $row) {
        foreach ($row as $colIndex => $cellValue) {
            if ($colIndex === 0) {
                $parts = explode('(', $cellValue);
                $matiere = $parts[0];
                $pdf->Cell($w_main[$colIndex], 5, utf8_decode($matiere), 1, 0, 'L');
            } else {
                $pdf->Cell($w_main[$colIndex], 5, utf8_decode($cellValue), 1, 0, 'C');
            }
        }
        $pdf->Ln();
    }


    $total_fe = 0;
    $total_fd = 0;
    $total_feps = 0;
    $total_devoir_f = 0;
    $total_compo_f = 0;
    $total_moy_20_f = 0;
    $total_moy_coef_f = 0;
    foreach ($data_f as $row) {
        $total_feps += (float)$row[8]; // Coef
        $total_moy_coef_f += (float)$row[9]; // Note.df
    }
    $moyenne_devoir_f = $total_devoir_f;
    $moyenne_compo_f = $total_compo_f;
    $moyenne_moy_20_f = $total_moy_20_f;
    $moyenne_generale_f = $total_feps != 0 ? $total_moy_coef_f / $total_feps : 0;

    // Ligne du total
    $pdf->SetFont('Arial', '', 8);
    // Colonne "Total" avec fond gris
    $pdf->SetFillColor(220, 220, 220);
    $pdf->Cell($w_main[0], 5, 'Total', 1, 0, 'C', true);

    $pdf->SetFillColor(255, 255, 255);
    // Cellules vides jusqu'à Coef
    $pdf->Cell($w_main[1] + $w_main[2] + $w_main[3] + $w_main[4] + $w_main[5] + $w_main[6] + $w_main[7], 5, '', 1, 0, 'C');

    // Total Coefficient (index 8)
    $pdf->Cell($w_main[8], 5, sprintf('%.0f', $total_feps), 1, 0, 'C');

    // Total Note.df (index 9)
    $pdf->Cell($w_main[9], 5, sprintf('%.2f', $total_moy_coef_f), 1, 0, 'C');

    // Combinaison des colonnes Appréciation, Prof et Sign
    $pdf->Cell($w_main[10] + $w_main[11] + $w_main[12], 5, utf8_decode('Moy. Facultatives: ') . sprintf('%.2f', $moyenne_generale_f), 1, 0, 'C');

    $pdf->Ln();


    try {
        // Vérifier le type de niveau (Collège/Lycée)
        $sql_niveau_type = "SELECT n.type_niveau 
                        FROM eleves e
                        JOIN classes c ON e.classe_id = c.id
                        JOIN nivaux n ON c.niveau_id = n.id
                        WHERE e.id = ?";
        $stmt_niveau = $con->prepare($sql_niveau_type);
        $stmt_niveau->execute([$resultat['eleve_id']]);
        $type_niveau = $stmt_niveau->fetchColumn();

        // Requête pour récupérer les informations des bulletins jusqu'à la période actuelle
        $sql_bulletins = "SELECT 
            p.nom as periode_nom,
            b.moyenne_generale,
            b.rang,
            b.travail,
            b.moy_min,
            b.moy_max,
            b.mention,
            mc.effectif_classe,
            mc.somme_moyennes,
            mc.moyenne_classe
        FROM bulletins b
        JOIN periodes p ON b.periode_id = p.id
        LEFT JOIN moyennes_classes mc ON mc.classe_id = (SELECT classe_id FROM eleves WHERE id = b.eleve_id AND ecole_id = ?)
            AND mc.periode_id = b.periode_id 
            AND mc.annee_id = b.annee_id
        WHERE b.eleve_id = ? 
        AND b.periode_id <= ?
        AND b.annee_id = ?
        GROUP BY p.id
        ORDER BY p.id";
        $stmt_bulletins = $con->prepare($sql_bulletins);
        $stmt_bulletins->execute([$ecole_id, $resultat['eleve_id'], $periode_id, $annee_id]);
        $bulletins_data = $stmt_bulletins->fetchAll(PDO::FETCH_ASSOC);

        // Calculer la moyenne annuelle seulement si on est au dernier semestre
        $moyennes_annuelles = null;
        $rang_t3 = null;
        if ($periode_nom == "Trimestre 3") {
            // Requête pour la moyenne annuelle
            $sql_moyenne_annuelle = "SELECT 
                AVG(b.moyenne_generale) as moyenne_annuelle,
                AVG(mc.moyenne_classe) as moyenne_classe_a,
                MIN(b.moy_min) as min_annuel,
                MAX(b.moy_max) as max_annuel
            FROM bulletins b
            LEFT JOIN moyennes_classes mc ON mc.classe_id = (SELECT classe_id FROM eleves WHERE id = b.eleve_id AND ecole_id = ?)
                AND mc.periode_id = b.periode_id 
                AND mc.annee_id = b.annee_id
            WHERE b.eleve_id = ? 
            AND b.annee_id = ?";
            $stmt_moyenne = $con->prepare($sql_moyenne_annuelle);
            $stmt_moyenne->execute([$ecole_id, $resultat['eleve_id'], $annee_id]);
            $moyennes_annuelles = $stmt_moyenne->fetch(PDO::FETCH_ASSOC);

            // Récupérer le rang du 3e semestre
            $sql_rang_t3 = "SELECT rang 
                        FROM bulletins 
                        WHERE eleve_id = ? 
                        AND periode_id = ? 
                        AND annee_id = ?";
            $stmt_rang_t3 = $con->prepare($sql_rang_t3);
            $stmt_rang_t3->execute([$resultat['eleve_id'], $periode_id, $annee_id]);
            $rang_t3 = $stmt_rang_t3->fetchColumn();
        }

        // Préparer les données pour l'affichage
        $data_additional = [];

        // Définir le nombre total de lignes selon le niveau
        $total_periodes = ($type_niveau == 'Collège') ? 3 : 3; // Ajusté à 3 pour le lycée

        // Ajouter les données de chaque semestre disponible
        // Ajouter les données de chaque semestre disponible
        foreach ($bulletins_data as $bulletin) {
            $trimestre_num = match ($bulletin['periode_nom']) {
                'Semestre 1' => 1,
                'Semestre 2' => 2,
                'Semestre 3' => 3,
                default => 0
            };
            $data_additional[] = [
                "Trimestre " . $trimestre_num,
                number_format($bulletin['moyenne_generale'], 2),
                $bulletin['rang'] == 1 ? '1er' : $bulletin['rang'] . 'eme',
                utf8_decode($bulletin['mention']), // Affichage de la mention
                number_format($bulletin['moy_min'], 2),
                number_format($bulletin['moy_max'], 2),
                number_format($bulletin['moyenne_classe'], 2)
            ];
        }

        // Ajouter des lignes vides pour les semestres futurs
        for ($i = count($bulletins_data); $i < $total_periodes; $i++) {
            $data_additional[] = [
                "Trimestre " . ($i + 1),
                "",
                "",
                "",
                "",
                "",
                ""
            ];
        }

        // Ajouter la ligne du résultat annuel seulement si on est au dernier semestre
        if ($periode_nom == "Trimestre 3" && !empty($moyennes_annuelles)) {
            $data_additional[] = [
                'Résultat Annuel',
                number_format($moyennes_annuelles['moyenne_annuelle'], 2),
                $rang_t3 == 1 ? '1er' : ($rang_t3 ?? '') . 'eme',
                '', // Travail vide
                number_format($moyennes_annuelles['min_annuel'], 2),
                number_format($moyennes_annuelles['max_annuel'], 2),
                number_format($moyennes_annuelles['moyenne_classe_a'], 2)
            ];
        }

        // Titres des colonnes
        $header_additional = ['Trimestre', 'Moyenne', 'Rang', 'Travail', 'Moy. min', 'Moy. max', 'Moy. Générale'];
        $w_additional = [28, 22, 17, 35, 17, 17, 22]; // Largeur de chaque colonne

        // Affichage du tableau récapitulatif
        $pdf->SetFont('Arial', 'B', 8);

        // Positionnement fixe comme dans index.php
        $pdf->SetXY(10, 200);
        foreach ($header_additional as $colIndex => $colTitle) {
            $pdf->Cell($w_additional[$colIndex], 7, utf8_decode($colTitle), 1, 0, 'C', true);
        }
        $pdf->Ln();

        // Dessiner les données des Trimestres
        $pdf->SetFont('Arial', '', 8);
        foreach ($data_additional as $row) {
            foreach ($row as $colIndex => $cellValue) {
                $pdf->Cell($w_additional[$colIndex], 6, utf8_decode($cellValue), 1, 0, 'C');
            }
            $pdf->Ln();
        }
    } catch (PDOException $e) {
        die("Erreur : " . $e->getMessage());
    }

    $nextY = 226;
    if ($nextY < 225) $nextY = 225;

    $pdf->SetY($nextY);
    $pdf->cell(($largeur_page / 4) - 5, 17, '', 1, 0,);

    $pdf->SetFont('Arial', '', 8);
    $pdf->SetY($nextY);
    $pdf->cell(($largeur_page / 4) - 5, 7, 'FELICITATION : _ _ _ _ _ _ _ _ _ _', 0, 0,);
    $pdf->SetY($nextY);
    $pdf->cell(($largeur_page / 4) - 5, 17, 'ENCOURAGEMENT :_ _ _ _ _ _ _ _', 0, 0,);
    $pdf->SetY($nextY);
    $pdf->cell(($largeur_page / 4) - 5, 27, 'TABLEAU D\'HONNEUR :_ _ _ _ _ _ ', 0, 0,);

    $pdf->SetXY(($largeur_page / 2) - 46, $nextY);
    $pdf->cell(($largeur_page / 4) + 39, 17, '', 1, 0,);
    $pdf->SetXY(($largeur_page / 2) - 46, $nextY);
    $pdf->cell(($largeur_page / 4) - 39, 17, 'AVERTISSEMENT', 0, 0,);
    $pdf->SetXY(($largeur_page / 2) - 17, $nextY);
    $pdf->cell(($largeur_page / 4) - 5, 9, 'TRAV. : _ _ _ _ ', 0, 0,);
    $pdf->SetXY(($largeur_page / 2) - 17, $nextY);
    $pdf->cell(($largeur_page / 4) - 5, 25, 'DISC. : _ _ _ _ ', 0, 0,);

    $pdf->SetXY(($largeur_page / 2) + 47.3, $nextY);
    $pdf->cell(($largeur_page / 4) - 5, 17, '', 1, 0,);
    $pdf->SetXY(($largeur_page / 2) + 47, $nextY);
    $pdf->cell(($largeur_page / 4) - 5, 6, 'RETARD: _ _ _ _ _ _ _ _ _ _ _ _ _ _ ', 0, 0,);
    $pdf->SetXY(($largeur_page / 2) + 47, $nextY);
    $pdf->cell(($largeur_page / 4) - 5, 13, 'ABSENCE: _ _ _ _ _ _ _ _ _ _ _ _ _', 0, 0,);
    $pdf->SetXY(($largeur_page / 2) + 47, $nextY);
    $pdf->cell(($largeur_page / 4) - 5, 21, 'PUNITIONS: _ _ _ _ _ _ _ _ _ _ _  _', 0, 0,);
    $pdf->SetXY(($largeur_page / 2) + 47, $nextY);
    $pdf->cell(($largeur_page / 4) - 5, 29, 'ESCLUSIONS: _ _ _ _ _ _ _ _ _ _ _ ', 0, 0,);

    $pdf->Line(10, $hauteur_page - 53, $largeur_page - 10.4, $hauteur_page - 53);
    $pdf->Line(10, 10, $largeur_page - 200, $hauteur_page - 10);
    $pdf->Line(200, 10, $largeur_page - 10.2, $hauteur_page - 10);
    $pdf->Line(10, $hauteur_page - 10, $largeur_page - 10.4, $hauteur_page - 10);

    $query = "SELECT CONCAT(e.nom, ' ', e.prenom) as titulaire 
                    FROM titulaires t
                    JOIN enseignants e ON t.enseignant = e.id
                    JOIN classes c ON t.classe = c.id
                    WHERE t.classe = ? AND t.annee_scolaire = (
                        SELECT id FROM annees_scolaires WHERE statut = 1
                    )";

    $stmt = $con->prepare($query);
    $stmt->execute([$classe_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);


    $sigY = $nextY + 20;
    if ($sigY < 244) $sigY = 244;

    $pdf->SetFont('Arial', '', 8);
    $pdf->SetY(244);
    $pdf->cell(($largeur_page / 4) + 3, 19, '', 1, 0,);
    $pdf->SetXY(25, 244);
    $pdf->cell(($largeur_page / 4) - 5, 8, 'Professeur Titulaire', 0, 0,);
    $pdf->SetXY(22, 256);
    if ($result != null) {
        $pdf->cell(($largeur_page / 4) - 5, 8, $result['titulaire'], 0, 0,);
    } else {
        $pdf->cell(($largeur_page / 4) - 5, 8, '', 0, 0,);
    }


    require_once('./function.php');

    $moyenne_trimestre_actuel = null;
    $nom_periode_actuelle = '';

    // Parcourir les bulletins pour trouver celui qui correspond au trimestre actuel
    foreach ($bulletins_data as $bulletin) {
        if ($periode_nom == "Trimestre 1") {
            $moyenne_trimestre_actuel = $bulletin['moyenne_generale'];
            $nom_periode_actuelle = "Trimestre 1";
            break;
        } elseif ($periode_nom == "Trimestre 2") {
            $moyenne_trimestre_actuel = $bulletin['moyenne_generale'];
            $nom_periode_actuelle = "Trimestre 2";
            break;
        } else {
            $moyenne_trimestre_actuel = $bulletin['moyenne_generale'];
            $nom_periode_actuelle = "Trimestre 3";
            break;
        }
    }
    $sql_note = "SELECT b.moyenne_generale 
                            FROM bulletins b 
                            JOIN eleves e ON b.eleve_id = e.id 
                            WHERE e.classe_id = ? 
                                AND e.id = ?  
                                AND b.periode_id = ?
                                AND b.annee_id = (SELECT id FROM annees_scolaires WHERE statut = 1)";

    $stmt = $con->prepare($sql_note);
    $stmt->execute([$classe_id, $resultat['eleve_id'], $periode_id]);
    $moyenne = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($periode_nom == "Trimestre 3") {
        // Vérifier si on a bien récupéré la moyenne
        if ($moyenne && isset($moyenne['moyenne_generale'])) {
            $pdf->SetXY(73, $sigY + 5.5);
            $pdf->SetFont('Arial', '', 10);
            $pdf->Cell(($largeur_page / 4) - 5, 8, ucfirst(utf8_decode(nombreEnLettres(number_format($moyennes_annuelles['moyenne_annuelle'], 2)))), 0, 0);
        } else {
            // Gérer le cas où il n'y a pas de moyenne
            $pdf->SetXY(73, $sigY + 5.5);
            $pdf->SetFont('Arial', '', 10);
            $pdf->Cell(($largeur_page / 4) - 5, 8, 'Non disponible', 0, 0);
        }
    } else {
        // Vérifier si on a bien récupéré la moyenne
        if ($moyenne && isset($moyenne['moyenne_generale'])) {
            $pdf->SetXY(73, $sigY + 5.5);
            $pdf->SetFont('Arial', '', 10);
            $pdf->Cell(($largeur_page / 4) - 5, 8, ucfirst(utf8_decode(nombreEnLettres(number_format($moyenne['moyenne_generale'], 2)))), 0, 0);
        } else {
            // Gérer le cas où il n'y a pas de moyenne
            $pdf->SetXY(73, $sigY + 5.5);
            $pdf->SetFont('Arial', '', 10);
            $pdf->Cell(($largeur_page / 4) - 5, 8, 'Non disponible', 0, 0);
        }
    }

$pdf->SetFont('Arial', '', 12);
$pdf->SetXY(65.5, 244);
$pdf->cell(($largeur_page / 4) + 24, 13, '', 1, 0,);
$pdf->SetXY(73, 244);
$pdf->cell(($largeur_page / 4) - 5, 8, 'Moyenne en lettre', 0, 0,);
$pdf->SetXY(22, 256);
$pdf->line(74, 250, 109, 250);

$pdf->SetFont('Arial', '', 8);

$pdf->SetXY(80, 258);
$pdf->cell(($largeur_page / 4) - 5, 8, 'APPRECIATION ET DECISION ', 0, 0,);
$pdf->SetXY(76, 261);
$pdf->cell(($largeur_page / 4) - 5, 8, 'DU CONSEIL DES PROFESSEURS ', 0, 0,);

    $pdf->SetDrawColor(0, 0, 0);
    // $pdf->RoundedRect(70, 265, ($largeur_page/3)-5, 18, 2, 'D');

    // Récupérer la mention et la moyenne du trimestre actuel
    $requet = "SELECT mention, moyenne_generale FROM bulletins WHERE eleve_id = ? AND periode_id = ? AND annee_id = ?";
    $mention = $con->prepare($requet);
    $mention->execute([$resultat['eleve_id'], $periode_id, $annee_id]);
    $resulter = $mention->fetch(PDO::FETCH_ASSOC);

    // Déterminer la mention à utiliser
    $mention_to_use = $resulter['mention'] ?? null;
    if ($periode_nom == "Trimestre 3") {
        // Pour le 3e Trimestre, utiliser la moyenne annuelle
        $sql_moyenne_annuelle = "SELECT AVG(b.moyenne_generale) as moyenne_annuelle
                                        FROM bulletins b
                                        WHERE b.eleve_id = ? 
                                        AND b.annee_id = ?";
        $stmt_moyenne = $con->prepare($sql_moyenne_annuelle);
        $stmt_moyenne->execute([$resultat['eleve_id'], $annee_id]);
        $moyennes_annuelles = $stmt_moyenne->fetch(PDO::FETCH_ASSOC);
        $moyenne_annuelle = !empty($moyennes_annuelles['moyenne_annuelle']) ? $moyennes_annuelles['moyenne_annuelle'] : 0;
        $mention_to_use = determinerMentionAnnuelle($moyenne_annuelle);
    } elseif (empty($mention_to_use) && !empty($resulter['moyenne_generale'])) {
        // Pour les 1er et 2e semestres, si la mention est vide, utiliser la moyenne du trimestre
        $mention_to_use = determinerMentionAnnuelle($resulter['moyenne_generale']);
    } else {
        // Si aucune mention ni moyenne n'est disponible, utiliser "Insuffisant"
        $mention_to_use = $mention_to_use ?? 'Insuffisant';
    }

    /*
            // Afficher la mention
            $pdf->SetFont('Arial', '', 13);
            $pdf->SetXY(80, 267);
            $pdf->cell(0, 0, 'Travail ' . utf8_decode($mention_to_use), 0, 0);
            $pdf->SetFont('Arial', '', 10);
            $pdf->SetXY(90, 273);
            $pdf->cell(5, 0, utf8_decode($resultat['prenom']), 0, 0, 'C');

            $pdf->SetXY(87, 280);

            // Afficher l'appréciation en fonction de la mention
            if(($mention_to_use == "passable") OR ($mention_to_use == "Passable")){
                $pdf->SetFont('Arial', '', 8);
                $pdf->cell(0, -4, 'Tu peux faire mieux', 0, 0);
            } elseif ($mention_to_use == "Insuffisant") {
                $pdf->SetFont('Arial', '', 10);
                $pdf->cell(0, -4, utf8_decode('Redouble d\'effort'), 0, 0);
            } elseif ($mention_to_use == "Assez Bien") {
                $pdf->SetFont('Arial', '', 10);
                $pdf->cell(0, -4, utf8_decode('Bon Travail'), 0, 0);
            } elseif ($mention_to_use == "Bien" || $mention_to_use == "Tres Bien" || $mention_to_use == "Excellent") {
                $pdf->SetFont('Arial', '', 10);
                $pdf->cell(0, -4, 'Excellent Travail', 0, 0);
            }
            */

    setlocale(LC_TIME, 'fr_FR.UTF-8'); // Définit la locale en français
    // $pdf->SetXY(146, 50);
    $pdf->SetXY(146, 253);
    $pdf->cell(-2, -9, utf8_decode('Fait à Lomé le, ' . ucfirst(moisEnFrancais(date('Y-m-d')))), 0, 0,);
    $pdf->cell(($largeur_page / 4) - 5, 0, 'LE DIRECTEUR DES ETUDES', 0, 0,);

    $stmt = $con->prepare("SELECT ecole.directeur,annees_scolaires.annee as annees FROM ecole JOIN annees_scolaires ON ecole.annee = annees_scolaires.id");
    $stmt->execute();
    $directeur = $stmt->fetch(PDO::FETCH_ASSOC);
    $pdf->SetFont('Arial', '', 11);
    $pdf->SetXY(152, 273);
    $pdf->cell(($largeur_page / 4) - 5, 0, utf8_decode('' . $directeur['directeur']), 0, 0,);

    // if ($allniveau['nom'] == "Semestre 3") {
    //     // Récupérer la moyenne du troisième trimestre
    //     $sql_moyenne_t3 = "SELECT moyenne_generale 
    //                       FROM bulletins 
    //                       WHERE eleve_id = ? 
    //                       AND periode_id = ? 
    //                       AND annee_id = ?";
    //     $stmt_moyenne_t3 = $con->prepare($sql_moyenne_t3);
    //     $stmt_moyenne_t3->execute([$resultat['eleve_id'], $periode_id, $annee_id]);
    //     $moyenne_t3 = $stmt_moyenne_t3->fetchColumn();
    //     // if (strpos($resultat['nom_classe'], '2nd') !== false){
    //     //     if ($moyenne_t3 > 9) {
    //     //         // Ajouter le texte en rouge pour indiquer le passage en classe supérieure
    //     //         $pdf->SetTextColor(255, 0, 0); // Rouge
    //     //         $pdf->SetFont('Arial', 'B', 11);
    //     //         $pdf->SetXY(15, 275);
    //     //         $pdf->Cell(58, 0, utf8_decode('PASSE EN CLASSE SUPÉRIEURE'), 0, 0, 'C');
    //     //         $pdf->SetTextColor(0, 0, 0); // Remettre la couleur en noir
    //     //     }else {
    //     //         $pdf->SetTextColor(255, 0, 0); // Rouge
    //     //         $pdf->SetFont('Arial', 'B', 12);
    //     //         $pdf->SetXY(17, 275);
    //     //         $pdf->Cell(60, 0, utf8_decode('REDOUBLE LA CLASSE'), 0, 0, 'C');
    //     //         $pdf->SetTextColor(0, 0, 0); // Remettre la couleur en noir

    //     //     }
    //     // }


    //     $moyenne_annuelle = $moyennes_annuelles['moyenne_annuelle'] ?? 0; // Valeur par défaut si non définie
    //     if (strpos($resultat['nom_classe'], '2nd') !== false) {
    //         if ($moyenne_annuelle > 9) {
    //             // Ajouter le texte en rouge pour indiquer le passage en classe supérieure
    //             $pdf->SetTextColor(255, 0, 0); // Rouge
    //             $pdf->SetFont('Arial', 'B', 11);
    //             $pdf->SetXY(15, 270);
    //             $pdf->Cell(58, 0, utf8_decode('PASSE EN CLASSE SUPÉRIEURE'), 0, 0, 'C');
    //             $pdf->SetTextColor(0, 0, 0); // Remettre la couleur en noir
    //         } else {
    //             $pdf->SetTextColor(255, 0, 0); // Rouge
    //             $pdf->SetFont('Arial', 'B', 11);
    //             $pdf->SetXY(17, 275);
    //             $pdf->Cell(60, 0, utf8_decode('REDOUBLE LA CLASSE'), 0, 0, 'C');
    //             $pdf->SetTextColor(0, 0, 0); // Remettre la couleur en noir
    //         }
    //     }


    // }

    if ($allniveau['nom'] == "Trimestre 3") {
        // Récupérer la moyenne annuelle
        $sql_moyenne_annuelle = "SELECT 
                    AVG(b.moyenne_generale) as moyenne_annuelle
                FROM bulletins b
                WHERE b.eleve_id = ? 
                AND b.annee_id = ?";
        $stmt_moyenne = $con->prepare($sql_moyenne_annuelle);
        $stmt_moyenne->execute([$resultat['eleve_id'], $annee_id]);
        $moyennes_annuelles = $stmt_moyenne->fetch(PDO::FETCH_ASSOC);

        // Vérifier si la moyenne annuelle existe
        $moyenne_annuelle = !empty($moyennes_annuelles['moyenne_annuelle']) ? $moyennes_annuelles['moyenne_annuelle'] : 0;

        if (strpos($resultat['nom_classe'], '2nd') !== false) {
            if ($moyenne_annuelle > 9) {
                // Ajouter le texte en rouge pour indiquer le passage en classe supérieure
                $pdf->SetTextColor(255, 0, 0); // Rouge
                $pdf->SetFont('Arial', 'B', 11);
                $pdf->SetXY(15, 270);
                $pdf->Cell(58, 0, utf8_decode('PASSE EN CLASSE SUPÉRIEURE'), 0, 0, 'C');
                $pdf->SetTextColor(0, 0, 0); // Remettre la couleur en noir
            } elseif ($moyenne_annuelle < 9) {
                $pdf->SetTextColor(255, 0, 0); // Rouge
                $pdf->SetFont('Arial', 'B', 11);
                $pdf->SetXY(17, 275);
                $pdf->SetTextColor(0, 0, 0); // Remettre la couleur en noir
            } else {
                $pdf->SetTextColor(255, 0, 0); // Rouge
                $pdf->SetFont('Arial', 'B', 11);
                $pdf->SetXY(17, 275);
                $pdf->Cell(60, 0, utf8_decode('REDOUBLE LA CLASSE'), 0, 0, 'C');
                $pdf->SetTextColor(0, 0, 0); // Remettre la couleur en noir
            }
        }
    }
}
// Output the PDF with all students
$class_info = $con->prepare("SELECT nom FROM classes WHERE id = ?");
$class_info->execute([$classe_id]);
$class_name = $class_info->fetchColumn();
$pdf->Output('I', utf8_decode('Bulletins_' . $class_name . '_' . $annee['annee'] . '.pdf'));
