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
    // Récupérer les informations de la classe
    $query = "SELECT c.nom as classe_nom, 
            (SELECT COUNT(*) FROM eleves e 
            WHERE e.classe_id = c.id 
            AND e.annee_id = (SELECT id FROM annees_scolaires WHERE statut = 1))
            FROM classes c 
            WHERE c.id = ?";
    $stmt = $con->prepare($query);
    $stmt->execute([$classe_id]);
    $classe_info = $stmt->fetch(PDO::FETCH_ASSOC);

    $query = "SELECT id as id,annee FROM annees_scolaires WHERE statut = 1";
    $stmt = $con->prepare($query);
    $stmt->execute();
    $an = $stmt->fetch(PDO::FETCH_ASSOC);

    $query = "SELECT directeur FROM ecole WHERE annee = ?";
    $stmt = $con->prepare($query);
    $stmt->execute([$an['id']]);

    $directeur = $stmt->fetch(PDO::FETCH_ASSOC);
    $eleve_id = isset($_GET['eleve_id']) ? intval($_GET['eleve_id']) : 0;
    if ($eleve_id > 0) {
        $query = "SELECT e.id, e.matricule, CONCAT(e.nom, ' ', e.prenom) as nom_complet, e.genre,e.date_naissance,e.lieu_naissance 
        FROM eleves e 
        JOIN annees_scolaires a ON e.annee_id = a.id
        WHERE e.classe_id = ? 
        AND e.id = ?
        AND a.statut = 1
        ORDER BY e.nom, e.prenom";
        $stmt = $con->prepare($query);
        $stmt->execute([$classe_id, $eleve_id]);
    } else {
        $query = "SELECT e.id, e.matricule, CONCAT(e.nom, ' ', e.prenom) as nom_complet, e.genre,e.date_naissance,e.lieu_naissance 
        FROM eleves e 
        JOIN annees_scolaires a ON e.annee_id = a.id
        WHERE e.classe_id = ? 
        AND a.statut = 1
        ORDER BY e.nom, e.prenom";
        $stmt = $con->prepare($query);
        $stmt->execute([$classe_id]);
    }
    $eleves = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$an) {
        die("Erreur : Aucune année scolaire active trouvée.");
    }

    if (!$directeur) {
        // Fallback si pas de directeur défini pour l'année
        $directeur = ['directeur' => 'LE DIRECTEUR'];
    }

    if (!$classe_info) {
        die("Erreur : Classe non trouvée.");
    }
    // Création du PDF
    $pdf = new tFPDF();
    
    // Pour chaque élève, créer une attestation
    foreach ($eleves as $eleve) {
        $pdf->AddPage();
        

        $query = "SELECT b.moyenne_generale 
                FROM bulletins b 
                JOIN periodes p ON b.periode_id = p.id 
                WHERE b.eleve_id = ? 
                AND b.annee_id = ? 
                AND p.active = 1";
        $stmt = $con->prepare($query);
        $stmt->execute([$eleve['id'], $an['id']]);  // Utilisez $eleve['id'] directement dans la boucle
        $bulletin = $stmt->fetch(PDO::FETCH_ASSOC);

        // Définir l'observation en fonction de la moyenne
        $observation = "";
        if ($bulletin && $bulletin['moyenne_generale'] > 0) {
        if ($bulletin['moyenne_generale'] >= 10) {
            if (strpos($classe_info['classe_nom'], '3è') !== false) {
                $observation = "Admis(e) au BEPC ";
            } else {
                $observation = "Admis(e) en classe supérieure avec une moyenne de " . number_format($bulletin['moyenne_generale'], 2);
            }
        } else {
            $observation = "Non admis(e) avec une moyenne de " . number_format($bulletin['moyenne_generale'], 2);
        }
        } else {
        $observation = "Moyenne non disponible";
        }


        $pdf->SetFont('Arial', '', 8);
        $pdf->Cell(0, 4, mb_convert_encoding('MINISTÈRE DES ENSEIGNEMENTS PRIMAIRE ET SECONDAIRE', 'ISO-8859-1', 'UTF-8'), 0, 1, '');
        $pdf->SetX(24);
        $pdf->Cell(0, 6, 'ET DE LA FORMATION PROFESSIONNELLE', 0, 1, '');
        $pdf->Ln(2);

        // Sections administratives
        $pdf->SetFont('Arial', '', 9);
        $pdf->SetX(37);
        $pdf->Cell(0, 0, '------------------', 0, 1, 'L');
        $pdf->SetX(40);
        $pdf->Cell(0, 5, 'CABINET', 0, 1, 'L');
        $pdf->SetX(27);
        $pdf->Cell(0, 0, '--------------------------------------- ', 0, 1, 'L');
        $pdf->SetX(30);
        $pdf->Cell(0, 6, mb_convert_encoding('SECRÉTAIRE GÉNÉRAL', 'ISO-8859-1', 'UTF-8'), 0, 1, '');
        $pdf->SetX(17);
        $pdf->Cell(0, 5, mb_convert_encoding('DIRECTION RÉGIONALE DE L\'ÉDUCATION', 'ISO-8859-1', 'UTF-8'), 0, 1, '');
        $pdf->SetX(35);
        $pdf->Cell(0, 5, 'GOLFE - LOME', 0, 1, '');
        $pdf->SetX(14);
        $pdf->Cell(0, 6, '--------------------------------------- --------------------------', 0, 1, 'L');
        $pdf->SetX(17);
        $pdf->Cell(0, 5, mb_convert_encoding('DIRECTION RÉGIONALE DE L\'ÉDUCATION', 'ISO-8859-1', 'UTF-8'), 0, 1, '');
        $pdf->SetX(12);
        $pdf->Cell(0, 5, mb_convert_encoding('PRÉFECTURE DU GOLFE - COMMUNE DE LOMÉ', 'ISO-8859-1', 'UTF-8'), 0, 1, '');
        $pdf->SetX(9);
        $pdf->Cell(0, 6, '--------------------------------------- -----------------------------------', 0, 1, 'L');
        $pdf->SetX(11);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(0, 5, 'INSPECTION DE L\'ENSEIGNEMENT SECONDAIRE', 0, 1, '');
        $pdf->SetX(25);
        $pdf->Cell(0, 5, 'CYCLE PRIMAIRE GOLFE', 0, 1, '');
        $pdf->SetX(10);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(0, 3, '--------------------------------------- -----------------------------------', 0, 1, 'L');
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetX(17);
        $pdf->Cell(0, 5, mb_convert_encoding('DIRECTION DU CPL ÉLÈVE ÉPANOUUI', 'ISO-8859-1', 'UTF-8'), 0, 1, '');
        $pdf->Ln(10);

        $pdf->SetXY(160,10);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(0, 5, mb_convert_encoding('REPUBLIQUE TOGOLAISE', 'ISO-8859-1', 'UTF-8'), 0, 1, '');
        $pdf->SetX(165);
        $pdf->SetFont('Arial', '', 7);
        $pdf->Cell(0, 5, mb_convert_encoding('TRAVEIL-LIBERTE-PATRIE', 'ISO-8859-1', 'UTF-8'), 0, 1, '');
        $pdf->SetX(165);
        $pdf->Image('./imge/1b.png',150,20,60,50);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetY(93);
        
        // Titre
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->Cell(0, 10, mb_convert_encoding('ATTESTATION DE SCOLARITÉ', 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');
        $pdf->Line(68, 100, 142, 100);
        $pdf->Line(45, 141, 19, 141);
        
        // Contenu principal avec les informations de l'élève
        $pdf->SetX(17);
        $pdf->SetFont('Arial', '', 13);
        $pdf->Cell(0, 8, mb_convert_encoding('             Je soussigné, '.$directeur['directeur']. ', Directeur du CPL ÉLÈVE ÉPANOUI', 'ISO-8859-1', 'UTF-8'), 0, 1);
        $pdf->SetX(17);
        $pdf->Cell(0, 8, mb_convert_encoding('atteste que l\'élève : ..............' . $eleve['nom_complet'] .'....................', 'ISO-8859-1', 'UTF-8'), 0, 1);
        $pdf->SetX(17);
        $pdf->Cell(0, 8, mb_convert_encoding('Né(e) le : ........' . date('d/m/Y', strtotime($eleve['date_naissance'])) . '............. à..........' . $eleve['lieu_naissance'] . '......................... a fait la classe', 'ISO-8859-1', 'UTF-8'), 0, 1);
        $pdf->SetX(17);
        $pdf->Cell(0, 8, mb_convert_encoding('de ' . $classe_info['classe_nom'] . ' dans mon Établissement pendant l\'année scolaire : '.$an['annee'].'.', 'ISO-8859-1', 'UTF-8'), 0, 1);
        $pdf->SetX(17);
        $pdf->SetFont('Arial', 'B', 13);
        $pdf->Cell(0, 8, mb_convert_encoding('Observation : ' . $observation, 'ISO-8859-1', 'UTF-8'), 0, 1);
        
        $pdf->Ln(15);

        // Signature
        $pdf->SetX(120);
        $pdf->Cell(0, 8, mb_convert_encoding('Fait à Lomé, le ' . date('d/m/Y'), 'ISO-8859-1', 'UTF-8'), 0, 1, '');
        $pdf->SetX(150);
        $pdf->Cell(0, 8, 'Le Directeur', 0, 1, '');
        $pdf->SetX(150);
        $pdf->Cell(0, 40, mb_convert_encoding(''.$directeur['directeur']. '', 'ISO-8859-1', 'UTF-8'), 0, 1, '');

    }
    
    // Sortie du PDF
    $pdf->Output('I', 'attestations_' . $classe_info['classe_nom'] . '.pdf');

} catch (PDOException $e) {
    die('Erreur : ' . $e->getMessage());
}
?>