<?php
session_start();
require_once '../config/config.php';
require '../vendor/autoload.php';
require 'tFPDF-master/tfpdf.php';


$pdf = new \FPDF();

$sql = "SELECT id, annee FROM annees_scolaires WHERE statut = ?";
$stmt = $con->prepare($sql);
$stmt->execute([true]);
$annee = $stmt->fetch(PDO::FETCH_ASSOC);

$annee_id = $annee['id'];
$ecole_id = $_SESSION['ecole_id'] ?? 1;

/*********************************************/
//                                           //
//               header                      //
//                                           //
/*********************************************/
// Get the list of levels, filières, semesters, and matières

$sql_levels = "SELECT id,type_niveau as niveau FROM nivaux";
$sql_classe = "SELECT id, nom FROM classes WHERE ecole_id = $ecole_id";
$sql_semesters = "SELECT id,nom as periode FROM periodes";

$matiere_id = isset($_GET['matiere_id']) ? $_GET['matiere_id'] : "";
// Récupérer les paramètres de l'URL
$classe_id = isset($_GET['classe_id']) ? $_GET['classe_id'] : null;
$niveau_id = isset($_GET['niveau_id']) ? $_GET['niveau_id'] : null;
$eleve_id = isset($_GET['eleve_id']) ? $_GET['eleve_id'] : null;
$periode_id = isset($_GET['periode_id']) ? $_GET['periode_id'] : null;

if (empty($classe_id) || empty($periode_id)) {
    die("Les paramètres nécessaires ne sont pas fournis.");
}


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
                    AND n.type_niveau = 'Collège';";

$stmt = $con->prepare($sql);
$stmt->execute([
    $annee_id,
    $classe_id,
    $ecole_id
]);

$resultat = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$resultat) {
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(0, 10, convertirUtf8VersLatin1("Aucune donnée disponible pour les paramètres donnés."), 0, 1, 'C');
    $pdf->Output();
    exit;
}
function addSection($pdf, $title, $data, $w_main)
{
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->Cell(array_sum($w_main), 6, convertirUtf8VersLatin1($title), 0, 0, 'L', false);
    $pdf->Ln();

    $pdf->SetFont('Arial', '', 8);
    $total_moy_class = 0;
    $total_coef = 0;

    if (empty($data)) {
        return [0, 0];
    }

    foreach ($data as $row) {
        foreach ($row as $colIndex => $cellValue) {
            $pdf->Cell($w_main[$colIndex], 6, convertirUtf8VersLatin1($cellValue), 1, 0, 'C');
            // La colonne Coef est à l'index 8, Note.df à l'index 9
            if ($colIndex == 9) {
                $total_moy_class += (float)$cellValue;
            }
            if ($colIndex == 8) {
                $total_coef += (int)$cellValue;
            }
        }
        $pdf->Ln();
    }

    $pdf->SetFont('Arial', '', 8);
    $sum_w_prev = array_sum(array_slice($w_main, 0, 8)); // Jusqu'à Moy.T
    $pdf->Cell($sum_w_prev, 6, convertirUtf8VersLatin1('Total ' . $title), 1, 0, 'C', false);
    $pdf->Cell($w_main[8], 6, $total_coef, 1, 0, 'C');
    $pdf->Cell($w_main[9], 6, sprintf('%.2f', $total_moy_class), 1, 0, 'C');
    $pdf->Cell($w_main[10] + $w_main[11] + $w_main[12], 6, '', 1, 0, 'C');
    $pdf->Ln();
    $moyenne = count($data) > 0 ? $total_moy_class  : 0;
    return [$total_coef, $moyenne];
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
function convertirUtf8VersLatin1($texteUtf8)
{
    return mb_convert_encoding($texteUtf8, 'ISO-8859-1', 'UTF-8');
}


foreach ($resultat as $resultats) {
    // Ajouter une page
    $pdf->AddPage();

    $stmt_levels = $con->prepare($sql_levels);
    $stmt_levels->execute();
    $all_niveau = $stmt_levels->fetchAll(PDO::FETCH_ASSOC);

    $levels = $con->prepare("SELECT periodes.nom FROM periodes WHERE niveau = ? AND periodes.id = ?");
    $levels->execute([$niveau_id, $periode_id]);
    $allniveau = $levels->fetch(PDO::FETCH_ASSOC);

    $stmt_classe = $con->prepare($sql_classe);
    $stmt_classe->execute();
    $classes = $stmt_classe->fetchAll(PDO::FETCH_ASSOC);

    $stmt_p = $con->prepare($sql_semesters);
    $stmt_p->execute();
    $periode = $stmt_p->fetchAll(PDO::FETCH_ASSOC);


    if (!$all_niveau or !$allniveau or !$classes or !$periode) {
        $pdf->SetFont('Arial', '', 12);
        $pdf->Cell(0, 10, convertirUtf8VersLatin1("Aucune donnée disponible pour les paramètres donnés."), 0, 1, 'C');
        $pdf->Output();
        exit;
    }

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


    $pdf->SetFont('Arial', '', 12);
    // Définir les couleurs à partir de l'image
    $jaune = [244, 186, 13];
    $gris_clair = [230, 230, 230];
    $noir = [0, 0, 0];

    // Définir la largeur de la page
    $largeur_page = $pdf->GetPageWidth();
    $hauteur_page = $pdf->GetPageHeight();
    $hauteur_entete = 30;

    // Partie gauche - Logo du lycée
    $pdf->Image('./imge/logoe.png', 3, 7, 50, $hauteur_entete + 7);

    // $pdf->Image('./imge/logoe.png', 3, 10, 50, $hauteur_entete );

    // Partie droite - Informations administratives
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->SetTextColor($noir[0], $noir[1], $noir[2]);

    // Informations du lycée à gauche
    $pdf->SetXY(42, 15);
    $pdf->Cell(0, 5, convertirUtf8VersLatin1('ÉLÈVE ÉPANOUI'), 0, 1);
    $pdf->SetFont('Arial', '', 10);
    $pdf->SetX(42);
    $pdf->Cell(0, 5,  convertirUtf8VersLatin1('BP 31410, Doulassamé'), 0, 1);
    $pdf->SetX(42);
    $pdf->Cell(0, 5, 'Tel. 93 32 45 20', 0, 1);
    $pdf->SetX(42);
    $pdf->Cell(0, 5, '', 0, 1);

    $largeur_bloc = 90;
    $pos_x = $largeur_page - $largeur_bloc - 10; // 10 mm de marge droite
    $pos_y = 10; // Position de départ en haut de la page
    $background_couleur = [142, 162, 198];

    // $x = 100;$y = 17;$w = 0;$h=10;
    // $pdf->Image('./imge/Y.jpg',$x,$y,$w,$h );

    // Informations  centrées horizontalement dans le bloc droit
    $pdf->SetFont('Arial', '', 6);
    $pdf->SetXY($pos_x, $pos_y + 1);
    $pdf->Cell($largeur_bloc, 3,  convertirUtf8VersLatin1('MINISTERE DES ENSEIGNEMENTS PRIMAIRE,SECONDAIRE ET DE L\' ARTISANAT'), 0, 1, 'C');
    $pdf->SetFont('Arial', '', 8);
    $pdf->SetX($pos_x);
    $pdf->Cell($largeur_bloc, 1.5,  convertirUtf8VersLatin1('............... '), 0, 1, 'C');
    $pdf->SetX($pos_x);
    $pdf->SetFont('Arial', '', 6);
    $pdf->Cell($largeur_bloc, 4,  convertirUtf8VersLatin1('DIRECTION REGIONALE DE L\'EDUCATION GRAND LOME'), 0, 1, 'C');
    $pdf->SetFont('Arial', '', 8);
    $pdf->SetX($pos_x);
    $pdf->Cell($largeur_bloc, 1,  convertirUtf8VersLatin1('............... '), 0, 1, 'C');
    $pdf->SetFont('Arial', '', 6);
    $pdf->SetX($pos_x);
    $pdf->Cell($largeur_bloc, 4,  convertirUtf8VersLatin1('INSPECTION DE L\'ENSEIGNEMENT SECONDAIRE GENERAE-GOLFE'), 0, 1, 'C');
    $pdf->SetX($pos_x);
    $pdf->Cell($largeur_bloc, 6,  convertirUtf8VersLatin1('LOME-TOGO'), 0, 1, 'C');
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
    $pdf->Cell(85, 5, convertirUtf8VersLatin1('Bulletin de note du ' . str_replace('Semestre', 'Trimestre', $allniveau['nom'])), 0, 1, 'C', true);

    // Deuxième cellule pour le bulletin de note
    $pdf->SetFont('Arial', '', 11);
    $pdf->SetXY(115, 35);
    // var_dump($annee);
    $pdf->Cell(85, 5, convertirUtf8VersLatin1('Année scolaire ' . $annee['annee']), 0, 1, 'C', true);

    // Ajouter une ligne en haut
    $pdf->SetDrawColor($noir[0], $noir[1], $noir[2]); // Couleur de la ligne
    $pdf->Line(10, 10, $largeur_page - 10, 10); // Ligne en haut

    // Ajouter une ligne en bas
    $pdf->Line(10, 41, $largeur_page - 10, 41);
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
    $pdf->Cell(50, 10, convertirUtf8VersLatin1("Matricule de l'élève"), 0, 0);
    $pdf->Cell(50, 10, convertirUtf8VersLatin1(': ' . $resultats['matricule']), 0, 1);

    $pdf->SetXY($x, $y + 7);
    $pdf->Cell(50, 10, convertirUtf8VersLatin1("Nom et prenom de l'élève"), 0, 0);
    $pdf->Cell(50, 10, convertirUtf8VersLatin1(': ' . $resultats['nom_eleve'] . ' ' . $resultats['prenom']), 0, 1);
    if ($resultats['date_naissance'] == null) {
        $day = $resultats['date_naissance'];
    } else {
        $day = '';
    }
    $pdf->SetXY($x, $y + 14);
    $pdf->Cell(50, 10, "Date de naissance", 0, 0);
    $pdf->Cell(50, 10, convertirUtf8VersLatin1(': ' . $day), 0, 1);

    $pdf->SetXY($x + 120, $y);
    $pdf->Cell(50, 10, "Classe/effectif", 0, 0);
    $pdf->SetXY($x + 152, $y);
    $pdf->Cell(10, 10, convertirUtf8VersLatin1(': ' . $resultats['nom_classe']) . '/' . $resultats['effectif_classe'], 0, 1);

    $pdf->SetXY($x + 120, $y + 7);
    //$pdf->Cell(50, 10, convertirUtf8VersLatin1("Statut "), 0, 0);
    $pdf->SetXY($x + 152, $y + 7);
    //$pdf->Cell(10, 10, ": ", 0, 1);

    $pdf->SetXY($x + 120, $y + 14);
    $pdf->Cell(50, 10, "Statut ", 0, 0);
    $pdf->SetXY($x + 152, $y + 14);
    $pdf->Cell(10, 10, convertirUtf8VersLatin1(': ' . $resultats['address']), 0, 1);
    /*********************************************/
        //                                           //
        //               corps                       //
        //                                           //
    /*********************************************/


    // Largeurs des colonnes principales [Matiere, I1, I2, I3, De, Moy.Cl, Note.C, Moy.T, Coef, Note.df, Appr, Prof, Sign] (Total 190mm)
    $w_main = [40, 9, 9, 9, 10, 13, 13, 13, 8, 14, 16, 20, 16];

    // Dessiner l'en-tête complexe
    $pdf->SetFont('Arial', 'B', 7);
    $pdf->SetFillColor(230, 230, 230);
    $pdf->SetLineWidth(0.3);

    $currentX = $pdf->GetX();
    $currentY = $pdf->GetY();

    // Matière (sur 2 lignes de hauteur)
    $pdf->Cell($w_main[0], 10, convertirUtf8VersLatin1('Matière'), 1, 0, 'C', true);

    // Bloc Interro (Titre en haut, 1,2,3 en bas)
    $pdf->SetXY($currentX + $w_main[0], $currentY);
    $pdf->Cell($w_main[1] + $w_main[2] + $w_main[3], 5, convertirUtf8VersLatin1('Interro'), 1, 0, 'C', true);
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

    // Fonction pour afficher une section et calculer les totaux
    $pdf->SetFont('Arial', 'B', 8);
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
            $resultats['eleve_id'],
            $periode_id,
            $annee['id'],
            $classe_id,
            $annee['id'],
            $niveau_data['niveau_classe_id']
        ]);
        $notes = $stmt_notes->fetchAll(PDO::FETCH_ASSOC);
        // Initialiser les tableaux pour chaque catégorie
        $data_scientifiques = [];
        $data_litteraires = [];
        $data_complementaires = [];

        // Organiser les notes par catégorie

        foreach ($notes as $note) {
            // Formater les données de la note [Mat, I1, I2, I3, De, MoyCl, NoteC, MoyT, Coef, NoteDf, Appr, Prof, Sign]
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
                ($note['prof_nom']) ? $note['prof_nom']  : '',
                '' // Espace pour signature
            ];

            // Ajouter la note au tableau approprié selon la catégorie
            switch ($note['categorie']) {
                case 'Scientifiques':
                    $data_scientifiques[] = $note_row;
                    break;
                case 'Littéraires':
                    $data_litteraires[] = $note_row;
                    break;
                case 'Facultatives':
                    $data_complementaires[] = $note_row;
                    break;
            }
        }
    } catch (PDOException $e) {
        die("Erreur : " . $e->getMessage());
    }
    $pdf->SetFont('Arial', '', 8);
    // Ajouter les sections et accumuler les totaux
    list($coef_sci, $moy_sci) = addSection($pdf, 'Matières Scientifiques', $data_scientifiques, $w_main);
    list($coef_lit, $moy_lit) = addSection($pdf, 'Matières Littéraires', $data_litteraires, $w_main);
    list($coef_comp, $moy_comp) = addSection($pdf, 'Matières Complémentaires', $data_complementaires, $w_main);

    // Calculer les totaux finaux
    $total_coef = $coef_sci + $coef_lit + $coef_comp;
    // $total_moy = ($moy_sci * $coef_sci + $moy_lit * $coef_lit + $moy_comp * $coef_comp) / $total_coef;
    $total_note_definitif = ($moy_sci + $moy_lit  + $moy_comp);

    // Ajouter la ligne finale
    $pdf->SetFont('Arial', 'B', 8);
    $sum_w_label = array_sum(array_slice($w_main, 0, 8)); // Jusqu'à Moy.T
    $pdf->Cell($sum_w_label, 6, convertirUtf8VersLatin1('Total Général :'), 0, 0, 'C', false);
    $pdf->Cell($w_main[8], 6, $total_coef, 1, 0, 'C');
    $pdf->Cell($w_main[9], 6, sprintf('%.2f', $moy_sci + $moy_lit  + $moy_comp), 1, 0, 'C');
    $pdf->Cell($w_main[10] + $w_main[11] + $w_main[12], 6, '', 0, 0, 'C');

    // Titres des nouvelles colonnes
    $header_additional = [
        'Trimèstre',
        'Moyenne',
        'Rang',
        'Travail',
        'Moy. min',
        'Moy. max',
        'Moy. Générale',
    ];

    // Largeurs des nouvelles colonnes (ajustées pour la nouvelle structure)
    $w_additional = [28, 22, 17, 35, 17, 17, 22];  // Largeur de chaque colonne


    $pdf->SetXY(10, 185);
    // foreach ($header_additional as $colIndex => $colTitle) {
    //     $pdf->SetFont('Arial', '', 8);
    //     $pdf->Cell($w_additional[$colIndex], 7, convertirUtf8VersLatin1($colTitle), 1, 0, 'C', true);
    // }
    $pdf->Ln();

    // Remplacer la partie des données statiques par une requête dynamique
    // try {
    //     // D'abord, vérifions le type de niveau (Collège/Lycée)
    //     $sql_niveau_type = "SELECT n.type_niveau 
    //                        FROM eleves e
    //                        JOIN classes c ON e.classe_id = c.id
    //                        JOIN nivaux n ON c.niveau_id = n.id
    //                        WHERE e.id = ?";

    //     $stmt_niveau = $con->prepare($sql_niveau_type);
    //     $stmt_niveau->execute([$resultats['eleve_id']]);
    //     $type_niveau = $stmt_niveau->fetchColumn();

    //     // Requête pour récupérer les informations des bulletins jusqu'à la période actuelle
    //     $sql_bulletins = "SELECT 
    //             p.nom as periode_nom,
    //             b.moyenne_generale,
    //             b.rang,
    //             b.travail,
    //             b.moy_min,
    //             b.moy_max,
    //             b.mention,
    //             mc.effectif_classe,
    //             mc.somme_moyennes,
    //             mc.moyenne_classe
    //         FROM bulletins b
    //         JOIN periodes p ON b.periode_id = p.id
    //         LEFT JOIN moyennes_classes mc ON mc.classe_id = (SELECT classe_id FROM eleves WHERE id = b.eleve_id)
    //             AND mc.periode_id = b.periode_id 
    //             AND mc.annee_id = b.annee_id
    //         WHERE b.eleve_id = ? 
    //         AND b.periode_id <= ?
    //         AND b.annee_id = (SELECT id FROM annees_scolaires WHERE statut = 1)
    //         ORDER BY p.id";

    //     $stmt_bulletins = $con->prepare($sql_bulletins);
    //     $stmt_bulletins->execute([$resultats['eleve_id'], $periode_id]);
    //     $bulletins_data = $stmt_bulletins->fetchAll(PDO::FETCH_ASSOC);

    //     // Calculer la moyenne annuelle seulement si on est au dernier trimestre
    //     if ($bulletins_data[count($bulletins_data)-1]['periode_nom'] == "Trimestre 3") {
    //         $sql_moyenne_annuelle = "SELECT 
    //                     AVG(b.moyenne_generale) as moyenne_annuelle,
    //                     AVG(mc.moyenne_classe) as moyenne_classe_a,
    //                     MIN(b.moy_min) as min_annuel,
    //                     MAX(b.moy_max) as max_annuel,
    //                     b.rang as rang_annuel
    //                 FROM bulletins b
    //                 LEFT JOIN moyennes_classes mc ON mc.classe_id = (SELECT classe_id FROM eleves WHERE id = b.eleve_id)
    //                         AND mc.periode_id = b.periode_id 
    //                         AND mc.annee_id = b.annee_id
    //                 WHERE b.eleve_id = ? 
    //                 AND b.annee_id = (SELECT id FROM annees_scolaires WHERE statut = 1)";


    //         $stmt_moyenne = $con->prepare($sql_moyenne_annuelle);
    //         $stmt_moyenne->execute([$resultats['eleve_id']]);
    //         $moyennes_annuelles = $stmt_moyenne->fetch(PDO::FETCH_ASSOC);

    //         // Calculer le rang annuel
    //         // $sql_rang_annuel = "SELECT 
    //         //     eleve_id,
    //         //     AVG(moyenne_generale) as moy_annuelle,
    //         //     RANK() OVER (ORDER BY AVG(moyenne_generale) DESC) as rang_annuel
    //         // FROM bulletins 
    //         // WHERE annee_id = (SELECT id FROM annees_scolaires WHERE statut = 1)
    //         // GROUP BY eleve_id
    //         // HAVING eleve_id = ?";

    //         // $stmt_rang = $con->prepare($sql_rang_annuel);
    //         // $stmt_rang->execute([$resultats['eleve_id']]);
    //         // $rang_annuel = $stmt_rang->fetch(PDO::FETCH_ASSOC);
    //     }

    //     // Préparer les données pour l'affichage
    //     $data_additional = [];

    //     // Définir le nombre total de lignes selon le niveau
    //     $total_periodes = ($type_niveau == 'Collège') ? 3 : 2;

    //     // Ajouter les données de chaque trimestre disponible
    //     foreach ($bulletins_data as $bulletin) {
    //         $data_additional[] = [
    //             $bulletin['periode_nom'],
    //             number_format($bulletin['moyenne_generale'], 2),
    //             $bulletin['rang'] == 1 ? $bulletin['rang'] .'er' : $bulletin['rang'].'eme',
    //             $bulletin['mention'],
    //             number_format($bulletin['moy_min'], 2),
    //             number_format($bulletin['moy_max'], 2),
    //             number_format($bulletin['moyenne_classe'], 2)
    //         ];
    //     }

    //     // Ajouter des lignes vides pour les trimestres futurs
    //     for ($i = count($bulletins_data); $i < $total_periodes; $i++) {
    //         $data_additional[] = [
    //             "Trimestre " . ($i + 1),
    //             "",
    //             "",
    //             "",
    //             "",
    //             "",
    //             ""
    //         ];
    //     }

    //     // Ajouter la ligne du résultat annuel seulement si on est au dernier trimestre
    //     if ($bulletins_data[count($bulletins_data)-1]['periode_nom'] == "Trimestre 3") {
    //         $data_additional[] = [
    //             'Résultat Annuel',
    //             number_format($moyennes_annuelles['moyenne_annuelle'], 2),
    //             $moyennes_annuelles['rang_annuel'] == 1 ? '1er' : $moyennes_annuelles['rang_annuel'].'eme', 
    //             determinerMentionAnnuelle($moyennes_annuelles['moyenne_annuelle']),
    //             number_format($moyennes_annuelles['min_annuel'], 2),
    //             number_format($moyennes_annuelles['max_annuel'], 2),
    //             number_format($moyennes_annuelles['moyenne_classe_a'], 2)
    //         ];
    //     }

    //     // Affichage du tableau
    //     $pdf->SetFont('Arial', 'B', 8);
    //     $pdf->SetXY(10, 185);
    //     foreach ($header_additional as $colIndex => $colTitle) {
    //         $pdf->Cell($w_additional[$colIndex], 7, convertirUtf8VersLatin1($colTitle), 1, 0, 'C', true);
    //     }
    //     $pdf->Ln();

    //     // Dessiner les données des trimestres
    //     $pdf->SetFont('Arial', '', 8);
    //     foreach ($data_additional as $row) {
    //         foreach ($row as $colIndex => $cellValue) {
    //             if ($colIndex == 7) {
    //                 $pdf->Cell($w_additional[$colIndex], 6, '', 0, 0, 'C');
    //             } else {
    //                 $pdf->Cell($w_additional[$colIndex], 6, convertirUtf8VersLatin1($cellValue), 1, 0, 'C');
    //             }
    //         }
    //         $pdf->Ln();
    //     }

    // } catch (PDOException $e) {
    //     die("Erreur : " . $e->getMessage());
    // }

    try {
        // Vérifier le type de niveau (Collège/Lycée)
        $sql_niveau_type = "SELECT n.type_niveau 
                        FROM eleves e
                        JOIN classes c ON e.classe_id = c.id
                        JOIN nivaux n ON c.niveau_id = n.id
                        WHERE e.id = ?";
        $stmt_niveau = $con->prepare($sql_niveau_type);
        $stmt_niveau->execute([$resultats['eleve_id']]);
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
        $stmt_bulletins->execute([$ecole_id, $resultats['eleve_id'], $periode_id, $annee_id]);
        $bulletins_data = $stmt_bulletins->fetchAll(PDO::FETCH_ASSOC);

        // Calculer la moyenne annuelle et le rang pour le 3e trimestre
        $moyennes_annuelles = null;
        $rang_t3 = null;
        if ($allniveau['nom'] == "Trimestre 3") {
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
            $stmt_moyenne->execute([$ecole_id, $resultats['eleve_id'], $annee_id]);
            $moyennes_annuelles = $stmt_moyenne->fetch(PDO::FETCH_ASSOC);

            // Récupérer le rang du 3e trimestre
            $sql_rang_t3 = "SELECT rang 
                        FROM bulletins 
                        WHERE eleve_id = ? 
                        AND periode_id = ? 
                        AND annee_id = ?";
            $stmt_rang_t3 = $con->prepare($sql_rang_t3);
            $stmt_rang_t3->execute([$resultats['eleve_id'], $periode_id, $annee_id]);
            $rang_t3 = $stmt_rang_t3->fetchColumn();
        }

        // Préparer les données pour l'affichage
        $data_additional = [];

        // Définir le nombre total de lignes selon le niveau
        $total_periodes = ($type_niveau == 'Collège') ? 3 : 2;

        // Ajouter les données de chaque trimestre disponible
        foreach ($bulletins_data as $bulletin) {
            $trimestre_num = match ($bulletin['periode_nom']) {
                'Trimestre 1' => 1,
                'Trimestre 2' => 2,
                'Trimestre 3' => 3,
                default => 0
            };
            $data_additional[] = [
                "Trimestre " . $trimestre_num,
                number_format($bulletin['moyenne_generale'], 2),
                $bulletin['rang'] == 1 ? '1er' : $bulletin['rang'] . 'eme',
                convertirUtf8VersLatin1($bulletin['mention']), // Affichage de la mention
                number_format($bulletin['moy_min'], 2),
                number_format($bulletin['moy_max'], 2),
                number_format($bulletin['moyenne_classe'], 2)
            ];
        }

        // Ajouter des lignes vides pour les trimestres futurs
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

        // Ajouter la ligne du résultat annuel seulement si on est au dernier trimestre
        if ($allniveau['nom'] == "Trimestre 3" && !empty($moyennes_annuelles)) {
            $data_additional[] = [
                'Résultat Annuel',
                number_format($moyennes_annuelles['moyenne_annuelle'] ?? 0, 2),
                $rang_t3 == 1 ? '1er' : ($rang_t3 ? $rang_t3 . 'eme' : ''),
                '', // Mention vide
                number_format($moyennes_annuelles['min_annuel'] ?? 0, 2),
                number_format($moyennes_annuelles['max_annuel'] ?? 0, 2),
                number_format($moyennes_annuelles['moyenne_classe_a'] ?? 0, 2)
            ];
        }

        // Titres des colonnes
        $header_additional = ['Trimestre', 'Moyenne', 'Rang', 'Travail', 'Moy. min', 'Moy. max', 'Moy. Générale'];
        $w_additional = [28, 22, 17, 35, 17, 17, 22]; // Largeur de chaque colonne

        // Affichage du tableau récapitulatif
        $pdf->SetFont('Arial', 'B', 8);

        // Positionnement dynamique pour éviter le chevauchement
        $currentY = $pdf->GetY() + 10;
        if ($currentY < 2) $currentY = 170; // Garder une position minimale si le tableau est court

        $pdf->SetXY(10, 188);
        foreach ($header_additional as $colIndex => $colTitle) {
            $pdf->Cell($w_additional[$colIndex], 7, convertirUtf8VersLatin1($colTitle), 1, 0, 'C', true);
        }
        $pdf->Ln();

        // Dessiner les données des trimestres
        $pdf->SetFont('Arial', '', 8);
        foreach ($data_additional as $row) {
            foreach ($row as $colIndex => $cellValue) {
                $pdf->Cell($w_additional[$colIndex], 6, convertirUtf8VersLatin1($cellValue), 1, 0, 'C');
            }
            $pdf->Ln();
        }

        // Récupérer la mention et la moyenne du trimestre actuel
        $requet = "SELECT mention, moyenne_generale FROM bulletins WHERE eleve_id = ? AND periode_id = ? AND annee_id = ?";
        $mention = $con->prepare($requet);
        $mention->execute([$resultats['eleve_id'], $periode_id, $annee_id]);
        $resulter = $mention->fetch(PDO::FETCH_ASSOC);

        // Déterminer la mention à utiliser
        $mention_to_use = $resulter['mention'] ?? null;
        if ($allniveau['nom'] == "Trimestre 3") {
            // Pour le 3e trimestre, utiliser la moyenne annuelle
            $moyenne_annuelle = !empty($moyennes_annuelles['moyenne_annuelle']) ? $moyennes_annuelles['moyenne_annuelle'] : 0;
            $mention_to_use = determinerMentionAnnuelle($moyenne_annuelle);
        } elseif (empty($mention_to_use) && !empty($resulter['moyenne_generale'])) {
            // Pour les 1er et 2e trimestres, si la mention est vide, utiliser la moyenne du trimestre
            $mention_to_use = determinerMentionAnnuelle($resulter['moyenne_generale']);
        } else {
            // Si aucune mention ni moyenne n'est disponible, utiliser "Insuffisant"
            $mention_to_use = $mention_to_use ?? 'Insuffisant';
        }

        // Afficher la mention
        /*
    $pdf->SetFont('Arial', '', 13);
    $pdf->SetXY(80, 262);
    $pdf->cell(0, 0, 'Travail ' . convertirUtf8VersLatin1($mention_to_use), 0, 0);
    $pdf->SetFont('Arial', '', 10);
    $pdf->SetXY(94, 268);
    $pdf->cell(5, 0, convertirUtf8VersLatin1($resultats['prenom']), 0, 0, 'C');

    $pdf->SetXY(87, 275);

    // Afficher l'appréciation en fonction de la mention
    if (strcasecmp($mention_to_use, "Passable") == 0) {
        $pdf->SetFont('Arial', '', 10);
        $pdf->cell(0, -4, 'Tu peux faire mieux', 0, 0);
    } elseif (strcasecmp($mention_to_use, "Insuffisant") == 0) {
        $pdf->SetFont('Arial', '', 10);
        $pdf->cell(0, -4, convertirUtf8VersLatin1('Redouble d\'effort'), 0, 0);
    } elseif (strcasecmp($mention_to_use, "Assez Bien") == 0) {
        $pdf->SetFont('Arial', '', 10);
        $pdf->cell(0, -4, convertirUtf8VersLatin1('Bon Travail'), 0, 0);
    } elseif (strcasecmp($mention_to_use, "Bien") == 0 || strcasecmp($mention_to_use, "Tres Bien") == 0 || strcasecmp($mention_to_use, "Excellent") == 0) {
        $pdf->SetFont('Arial', '', 10);
        $pdf->cell(0, -4, 'Excellent Travail', 0, 0);
    }
    */

        // Gestion du passage/redoublement pour le 3e trimestre
        if ($allniveau['nom'] == "Trimestre 3" && !empty($moyennes_annuelles)) {
            $moyenne_annuelle = $moyennes_annuelles['moyenne_annuelle'] ?? 0;
            if (strpos($resultats['nom_classe'], '3') === false) {
                $pdf->SetFont('Arial', 'B', 11);
                $pdf->SetTextColor(255, 0, 0);
                if ($moyenne_annuelle > 9) {
                    $pdf->SetXY(12, 270);
                    $pdf->Cell(60, 0, utf8_decode('PASSE EN CLASSE SUPÉRIEURE'), 0, 0, 'C');
                } elseif ($moyenne_annuelle < 9) {
                    $pdf->SetXY(12, 270);
                    $pdf->Cell(60, 0, utf8_decode(''), 0, 0, 'C');
                } else {
                    $pdf->SetXY(15, 270);
                    $pdf->Cell(60, 0, utf8_decode('REDOUBLE LA CLASSE'), 0, 0, 'C');
                }
                $pdf->SetTextColor(0, 0, 0);
            }
        }
    } catch (PDOException $e) {
        die("Erreur : " . $e->getMessage());
    }

    $nextY = $pdf->GetY() + 7;
    if ($nextY < 218) $nextY = 218;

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

    $pdf->Line(10, $hauteur_page - 60, $largeur_page - 10.4, $hauteur_page - 60);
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

    $sigY = $nextY + 19;
    if ($sigY < 237) $sigY = 237;

    $pdf->SetFont('Arial', '', 10);
    $pdf->SetY($sigY);
    $pdf->cell(($largeur_page / 4) + 3, 19, '', 1, 0,);
    $pdf->SetXY(25, $sigY);
    $pdf->cell(($largeur_page / 4) - 5, 8, 'Professeur Titulaire', 0, 0,);
    $pdf->SetXY(22, $sigY + 12);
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
        if ($bulletin['periode_nom'] == "Trimestre 1") {
            $moyenne_trimestre_actuel = $bulletin['moyenne_generale'];
            $nom_periode_actuelle = $bulletin['periode_nom'];
            $bu  =  $bulletin['periode_nom'];
            break;
        } elseif ($bulletin['periode_nom'] == "Trimestre 2") {
            $moyenne_trimestre_actuel = $bulletin['moyenne_generale'];
            $nom_periode_actuelle = $bulletin['periode_nom'];
            break;
        } elseif ($bulletin['periode_nom'] == "Trimestre 3") {
            $moyenne_trimestre_actuel = $bulletin['moyenne_generale'];
            $nom_periode_actuelle = $bulletin['periode_nom'];
            break;
        }
    }
    // if ($moyenne_trimestre_actuel) {

    //     // Dessiner le cadre avec la moyenne
    //     $pdf->SetXY(73,242.5);
    //     $pdf->SetFont('Arial','',10);
    //     $pdf->cell(($largeur_page/4)-5,8,ucfirst(convertirUtf8VersLatin1(nombreEnLettres($moyenne_trimestre_actuel))),0,0,);
    // }
    $sql_note = "SELECT 
            b.moyenne_generale 
            FROM bulletins b 
            JOIN eleves e ON b.eleve_id = e.id 
            WHERE e.classe_id = ? 
                AND e.id = ?  
                AND b.periode_id = ?
                AND b.annee_id = (SELECT id FROM annees_scolaires WHERE statut = 1)
                AND b.moyenne_generale > 0";

    $stmt = $con->prepare($sql_note);
    $stmt->execute([$classe_id, $resultats['eleve_id'], $periode_id]);
    $moyenne = $stmt->fetch(PDO::FETCH_ASSOC);
    // var_dump($moyenne);
    // Afficher la moyenne sur le bulletin de l'élève courant
    if ($moyenne && isset($moyenne['moyenne_generale'])) {
        $pdf->SetXY(73, $sigY + 5.5);
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(($largeur_page / 4) - 5, 8, ucfirst(convertirUtf8VersLatin1(nombreEnLettres(number_format($moyenne['moyenne_generale'], 2)))), 0, 0);
    } else {
        $pdf->SetXY(73, $sigY + 5.5);
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(($largeur_page / 4) - 5, 8, 'Non disponible', 0, 0);
    }

    // $pdf->cell(($largeur_page/4)-5,8,$moyenne_trimestre_actuel,0,0,);

    $pdf->SetFont('Arial', '', 12);
    $pdf->SetXY(65.5, $sigY);
    $pdf->cell(($largeur_page / 4) + 24, 13, '', 1, 0,);
    $pdf->SetXY(73, $sigY);
    $pdf->cell(($largeur_page / 4) - 5, 8, 'Moyenne en lettre', 0, 0,);
    $pdf->line(74, $sigY + 6, 109, $sigY + 6);
    // $pdf->SetXY(70,242.5);
    // $pdf->SetFont('Arial','',10);
    // $pdf->cell(($largeur_page/4)-5,8,convertirUtf8VersLatin1(nombreEnLettres($moyenne_trimestre_actuel)),0,0,);

    $pdf->SetFont('Arial', '', 8);

    $pdf->SetXY(80, $sigY + 12);
    $pdf->cell(($largeur_page / 4) - 5, 8, 'APPRECIATION ET DECISION ', 0, 0,);
    $pdf->SetXY(76, $sigY + 15.7);
    $pdf->cell(($largeur_page / 4) - 5, 8, 'DU CONSEIL DES PROFESSEURS ', 0, 0,);

    // $pdf->SetXY(76,258);
    // $pdf->cell(($largeur_page/4)-5,18,'',1,1,);
    // $pdf->SetXY(76,258);
    // $pdf->cell(($largeur_page/4)-5,18,'',1,1,);

    $pdf->SetDrawColor(0, 0, 0);
    // $pdf->RoundedRect(70, 258, ($largeur_page/3)-5, 18, 2, 'D');

    // $requet = "SELECT mention FROM bulletins WHERE eleve_id =  ? AND periode_id = ? AND annee_id = ? ";
    // $mention=$con->prepare($requet);
    // $mention->execute([$resultats['eleve_id'],$periode_id, $annee_id]);
    // $resultat = $mention->fetch(PDO::FETCH_ASSOC);

    // // var_dump($resultat);
    // $pdf->SetFont('Arial','',11);
    // $pdf->SetXY(83,257);
    // $pdf->cell(($largeur_page/4)-5,8,'Travail '.convertirUtf8VersLatin1($resultat['mention']),0,0,);
    // $pdf->SetFont('Arial','',8);
    // $pdf->SetXY(87,263);
    // $pdf->cell(($largeur_page/4)-5,8,convertirUtf8VersLatin1($resultats['prenom']),0,0,);

    // if($resultat['mention'] == "Passable"){
    //     $pdf->SetFont('Arial','',10);
    //     $pdf->SetXY(86,273);
    //     $pdf->cell(($largeur_page/4)-5,0,'Tu peux faire mieux',0,0);

    // }elseif ($resultat['mention'] == "Insuffisant") {
    //     $pdf->SetFont('Arial','',10);
    //     $pdf->SetXY(86,273);
    //     $pdf->cell(($largeur_page/4)-5,0,convertirUtf8VersLatin1('Redouble d\'éffort'),0,0);
    // }elseif ($resultat['mention'] == "Assez Bien"){
    //     $pdf->SetFont('Arial','',10);
    //     $pdf->SetXY(86,273);
    //     $pdf->cell(($largeur_page/4)-5,0,convertirUtf8VersLatin1('Redouble d\'éffort'),0,0);
    // }elseif (($resultat['mention'] == "Bien") OR ($resultat['mention'] == ("Très Bien")) OR ($resultat['mention'] == "Excellent")){
    //     $pdf->SetFont('Arial','',10);
    //     $pdf->SetXY(86,273);
    //     $pdf->cell(($largeur_page/4)-5,0,'Courage',0,0);
    // }
    $pdf->SetFont('Arial', '', 10);
    setlocale(LC_TIME, 'fr_FR.UTF-8'); // Définit la locale en français
    $pdf->SetXY(146, 240);
    $pdf->cell(($largeur_page / 4) - 5, 0, convertirUtf8VersLatin1('Fait à Lomé le ' . moisEnFrancais(date('Y-m-d'))), 0, 0,);
    $pdf->SetXY(146, 244);
    $pdf->cell(($largeur_page / 4) - 5, 0, 'LE DIRECTEUR DES ETUDES', 0, 0,);


    $stmt = $con->prepare("SELECT ecole.directeur,annees_scolaires.annee as annees FROM ecole JOIN annees_scolaires ON ecole.annee = annees_scolaires.id");
    $stmt->execute();
    $directeur = $stmt->fetch(PDO::FETCH_ASSOC);
    $pdf->SetXY(152, 262);
    $pdf->cell(($largeur_page / 4) - 5, 0, convertirUtf8VersLatin1('' . $directeur['directeur']), 0, 0,);

    // if ($allniveau['nom'] == "Trimestre 3") {
    //     // Récupérer la moyenne du troisième trimestre
    //     $sql_moyenne_t3 = "SELECT moyenne_generale 
    //                       FROM bulletins 
    //                       WHERE eleve_id = ? 
    //                       AND periode_id = ? 
    //                       AND annee_id = ?";
    //     $stmt_moyenne_t3 = $con->prepare($sql_moyenne_t3);
    //     $stmt_moyenne_t3->execute([$resultats['eleve_id'], $periode_id, $annee_id]);
    //     $moyenne_t3 = $stmt_moyenne_t3->fetchColumn();

    //                 // var_dump(strpos($resultats['nom_classe'], '3è'));
    //                 // var_dump($resultats['nom_classe']);

    //     if (strpos($resultats['nom_classe'], '3') === false){
    //         if ($moyenne_t3 > 9) {
    //             // Ajouter le texte en rouge pour indiquer le passage en classe supérieure
    //             $pdf->SetTextColor(255, 0, 0); // Rouge
    //             $pdf->SetFont('Arial', 'B', 11);
    //             $pdf->SetXY(13, 263);
    //             $pdf->Cell(60, 10, convertirUtf8VersLatin1('PASSE EN CLASSE SUPÉRIEURE'), 0, 0, 'C');
    //             $pdf->SetTextColor(0, 0, 0); // Remettre la couleur en noir
    //         }else {
    //             $pdf->SetTextColor(255, 0, 0); // Rouge
    //             $pdf->SetFont('Arial', 'B', 11);
    //             $pdf->SetXY(13, 263);
    //             $pdf->Cell(60, 10, convertirUtf8VersLatin1('REDOUBLE LA CLASSE'), 0, 0, 'C');
    //             $pdf->SetTextColor(0, 0, 0); // Remettre la couleur en noir

    //         }
    //     }
    // }

    // Output the PDF with all students
    $class_info = $con->prepare("SELECT nom FROM classes WHERE id = ?");
    $class_info->execute([$classe_id]);
    $class_name = $class_info->fetchColumn();
}
$pdf->Output('I', convertirUtf8VersLatin1('Bulletins_' . $class_name . '_' . $annee['annee'] . '.pdf'));
