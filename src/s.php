<?php
session_start();
require_once '../config/config.php';
require '../vendor/autoload.php';
require 'tFPDF-master/tfpdf.php';

$pdf = new \FPDF();

// Récupération des paramètres nécessaires
$classe_id = isset($_GET['classe_id']) ? $_GET['classe_id'] : null;
$niveau_id = isset($_GET['niveau_id']) ? $_GET['niveau_id'] : null;
$periode_id = isset($_GET['periode_id']) ? $_GET['periode_id'] : null;

if (empty($classe_id) || empty($niveau_id) || empty($periode_id)) {
    die("Les paramètres nécessaires ne sont pas fournis.");
}

try {
    // Récupérer l'année scolaire active
    $sql_annee = "SELECT id, annee FROM annees_scolaires WHERE statut = 1";
    $stmt_annee = $con->prepare($sql_annee);
    $stmt_annee->execute();
    $annee = $stmt_annee->fetch(PDO::FETCH_ASSOC);
    $annee_id = $annee['id'];

    // Récupérer tous les élèves de la classe
    $sql_eleves = "SELECT id FROM eleves WHERE classe_id = ? AND annee_id = ?";
    $stmt_eleves = $con->prepare($sql_eleves);
    $stmt_eleves->execute([$classe_id, $annee_id]);
    $eleves = $stmt_eleves->fetchAll(PDO::FETCH_ASSOC);

    // Initialisation du PDF
    // $pdf = new PDF('P', 'mm', 'A4');

    foreach ($eleves as $eleve) {
        $eleve_id = $eleve['id'];

        // Récupérer les informations de l'élève
        $sql_eleve_info = "SELECT 
            e.id AS eleve_id,
            e.matricule,
            e.nom AS nom_eleve,
            e.prenom,
            e.genre,
            e.date_naissance,
            e.numero_tuteur,
            e.address,
            c.nom AS nom_classe,
            c.id AS classe_id,
            n.type_niveau,
            n.id AS niveau_id,
            a.annee AS annee_scolaire,
            a.id AS annee_id,
            (SELECT COUNT(*) FROM eleves WHERE classe_id = c.id AND annee_id = a.id) AS effectif_classe
        FROM eleves e
        INNER JOIN classes c ON e.classe_id = c.id
        INNER JOIN nivaux n ON c.niveau_id = n.id
        INNER JOIN annees_scolaires a ON e.annee_id = a.id
        WHERE e.id = ? AND c.id = ? AND n.type_niveau = 'Lycée';";

        $stmt_eleve_info = $con->prepare($sql_eleve_info);
        $stmt_eleve_info->execute([$eleve_id, $classe_id]);
        $resultats = $stmt_eleve_info->fetch(PDO::FETCH_ASSOC);

        if (!$resultats) {
            continue; // Passer à l'élève suivant si aucune donnée n'est trouvée
        }

        // Ajouter une nouvelle page pour cet élève
        $pdf->AddPage();

        // Dimensions de la page
        $pageWidth = $pdf->GetPageWidth();
        $pageHeight = $pdf->GetPageHeight();

        // Entête
        $pdf->Image('./imge/1.png', ($pageWidth - 200) / 2, ($pageHeight - 200) / 2, 200, 200);
        $pdf->SetFont('Arial', '', 8);
        $pdf->SetX(21);
        $pdf->Cell(0, 5, 'MINISTERE DES ENSEIGNEMENTS', 0, 1, 'L');
        $pdf->SetX(23);
        $pdf->Cell(0, 2, 'PRIMAIRE, SECONDAIRE ET DE L\'ARTISANAT', 0, 1, 'L');
        $pdf->SetX(36);
        $pdf->Cell(0, 5, 'DIRECTION REGIONALE DE L\'EDUCATION GRAND LOME', 0, 1, 'L');
        $pdf->SetX(22.7);
        $pdf->Cell(0, 4, 'INSPECTION DE L\'ENSEIGNEMENT SECONDAIRE GENERAL - GOLFE', 0, 1, 'L');

        // Informations de l'élève
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->SetXY(15, 47);
        $pdf->Cell(0, 5, utf8_decode('Nom et Prénom :'), 0, 0, 'L');
        $pdf->SetFont('Arial', '', 8);
        $pdf->Cell(0, 5, utf8_decode($resultats['nom_eleve'] . ' ' . $resultats['prenom']), 0, 1, 'L');

        if ($resultats['date_naissance'] == null) {
            $day = '';
        } else {
            $day = $resultats['date_naissance'];
        }
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->SetXY(15, 52);
        $pdf->Cell(0, 5, utf8_decode('Date de naissance :'), 0, 0, 'L');
        $pdf->SetFont('Arial', '', 8);
        $pdf->Cell(0, 5, utf8_decode($day), 0, 1, 'L');

        // Notes et matières
        $stmt = $con->prepare("SELECT niveau_classe_id FROM classes WHERE id = ?");
        $stmt->execute([$classe_id]);
        $niveau_data = $stmt->fetch(PDO::FETCH_ASSOC);

        $sql_notes = "SELECT 
            m.nom AS matiere,
            m.coefficient,
            cm.nom AS categorie,
            n.devoir,
            n.moy_classe,
            n.composition,
            n.note_general AS moy_trim,
            n.appreciation,
            e.nom AS prof_nom,
            e.prenom AS prof_prenom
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
            $eleve_id,
            $periode_id,
            $annee['id'],
            $classe_id,
            $annee['id'],
            $niveau_data['niveau_classe_id']
        ]);
        $notes = $stmt_notes->fetchAll(PDO::FETCH_ASSOC);

        $data_scientifiques = [];
        $data_litteraires = [];
        $data_facultatives = [];

        foreach ($notes as $note) {
            $note_row = [
                $note['matiere'],
                $note['coefficient'],
                $note['devoir'] !== null ? number_format($note['devoir'], 2) : '',
                $note['composition'] !== null ? number_format($note['composition'], 2) : '',
                $note['moy_trim'] !== null ? number_format($note['moy_trim'], 2) : '',
                ($note['moy_trim'] !== null && $note['coefficient'] !== null) ? 
                    number_format($note['moy_trim'] * $note['coefficient'], 2) : '',
                $note['appreciation'] ?? '',
                ($note['prof_nom']) ? 'Mr ' . $note['prof_nom'] : '',
                '' // Espace pour signature
            ];

            switch ($note['categorie']) {
                case 'Scientifiques':
                    $data_scientifiques[] = $note_row;
                    break;
                case 'Littéraires':
                    $data_litteraires[] = $note_row;
                    break;
                case 'Facultatives':
                    $data_facultatives[] = $note_row;
                    break;
            }
        }

        // Afficher les sections
        list($coef_sci, $moy_sci) = addSection($pdf, 'Matières Scientifiques', $data_scientifiques);
        list($coef_lit, $moy_lit) = addSection($pdf, 'Matières Littéraires', $data_litteraires);
        list($coef_comp, $moy_comp) = addSection($pdf, 'Matières Complémentaires', $data_facultatives);

        // Calculs finaux
        $total_coef = $coef_sci + $coef_lit + $coef_comp;
        $total_note_definitif = ($moy_sci + $moy_lit + $moy_comp);

        // Informations supplémentaires
        $pdf->SetFont('Arial', '', 8);
        $pdf->SetXY(10, 192);
        $header_additional = ['Trimestre', 'Moyenne', 'Rang', 'Travail', 'Moy. min', 'Moy. max', 'Moy. Générale'];
        $w_additional = [28, 22, 17, 35, 17, 17, 22];

        foreach ($header_additional as $colIndex => $colTitle) {
            $pdf->Cell($w_additional[$colIndex], 7, utf8_decode($colTitle), 1, 0, 'C', true);
        }
        $pdf->Ln();

        // Autres détails...
    }

    // Exporter le PDF final
    $class_info = $con->prepare("SELECT nom FROM classes WHERE id = ?");
    $class_info->execute([$classe_id]);
    $class_name = $class_info->fetchColumn();

    $pdf->Output('I', utf8_decode('Bulletins_' . $class_name . '_' . $annee['annee'] . '.pdf'));

} catch (PDOException $e) {
    die("Erreur : " . $e->getMessage());
}

function addSection($pdf, $title, $data, $w_main = [40, 13, 13, 13, 20, 15, 22, 26.7, 26.7, 22]) {
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->Cell(array_sum($w_main), 6, utf8_decode($title), 0, 0, 'L', false);
    $pdf->Ln();
    $pdf->SetFont('Arial', '', 9);

    $total_moy_class = 0;
    $total_coef = 0;

    foreach ($data as $row) {
        foreach ($row as $colIndex => $cellValue) {
            $pdf->Cell($w_main[$colIndex], 6, utf8_decode($cellValue), 1, 0, 'C');
            if ($colIndex == 5) {
                $total_coef += (int)$cellValue;
            }
            if ($colIndex == 6) {
                $total_moy_class += (float)$cellValue;
            }
        }
        $pdf->Ln();
    }

    $pdf->SetFont('Arial', '', 8);
    $pdf->Cell(array_sum(array_slice($w_main, 0, 5)), 6, utf8_decode('Total ' . $title), 1, 0, 'C', false);
    $pdf->Cell($w_main[5], 6, $total_coef, 1, 0, 'C');
    $pdf->Cell($w_main[6], 6, sprintf('%.2f', $total_moy_class), 1, 0, 'C');
    $pdf->Ln();

    return [$total_coef, $total_moy_class];
}
?>