<?php

require_once('./session.php');
$sql_levels = "SELECT id,type_niveau as niveau FROM nivaux";
$sql_classe = "SELECT id, nom FROM classes";
$sql_semesters = "SELECT id,nom as periode FROM periodes";

$niveau_id = isset($_GET['niveau_id']) ? $_GET['niveau_id'] : "";
$classe_id = isset($_GET['classe_id']) ? $_GET['classe_id'] : "";
$periode_id = isset($_GET['periode_id']) ? $_GET['periode_id'] : "";
$matiere_id = isset($_GET['matiere_id']) ? $_GET['matiere_id'] :"";
$eleve_id = isset($_GET['eleve_id']) ? $_GET['eleve_id'] :"";


if (empty($eleve_id) || empty($classe_id) || empty($niveau_id)) {
    die("Les paramètres nécessaires ne sont pas fournis.");
}

    $stmt_levels = $con->prepare($sql_levels);
    $stmt_levels->execute();
    $all_niveau = $stmt_levels->fetchAll(PDO::FETCH_ASSOC);

    $levels = $con->prepare("SELECT type_niveau FROM nivaux WHERE id = ? ");
    $levels->execute([$niveau_id]);
    $allniveau = $levels->fetch(PDO::FETCH_ASSOC);

    $stmt_classe = $con->prepare($sql_classe);
    $stmt_classe->execute();
    $classes = $stmt_classe->fetchAll(PDO::FETCH_ASSOC);

    $stmt_p = $con->prepare($sql_semesters);
    $stmt_p->execute();
    $periode = $stmt_p->fetchAll(PDO::FETCH_ASSOC);


    $sql = "SELECT 
                e.id as eleve_id,
                e.matricule,
                e.nom,
                e.prenom,
                e.genre,
                e.date_naissance,
                e.numero_tuteur,
                e.address,
                c.nom as classe_nom,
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
                    e.id = ?
                    AND c.id = ?
                    AND n.type_niveau = ?";

    $stmt = $con->prepare($sql);
    $stmt->execute([
        $eleve_id,    
        $classe_id,   
        $allniveau['type_niveau']
    ]);
    
    $resultats = $stmt->fetch(PDO::FETCH_ASSOC);


var_dump(
    $resultats
);

$levels = $con->prepare("SELECT periodes.nom FROM periodes WHERE niveau = ? AND active = 1");
$levels->execute([$niveau_id]);
$allniveau = $levels->fetch(PDO::FETCH_ASSOC);




echo"eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee";


$sql = "SELECT id, annee as an FROM annees_scolaires WHERE statut = ?";
$stmt = $con->prepare($sql);
$stmt->execute([true]);
$annee = $stmt->fetch(PDO::FETCH_ASSOC);

$annee_id = $annee['id'];
$annees = $annee['annee'];


echo"eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee";

$stmt = $con->prepare("SELECT niveau_classe_id FROM classes WHERE id = ?");
$stmt->execute([$classe_id]);
$niveau_data = $stmt->fetch(PDO::FETCH_ASSOC);

$sql = "SELECT id, annee FROM annees_scolaires WHERE statut = 1";
$stmt = $con->prepare($sql);
$stmt->execute();
$annee = $stmt->fetch(PDO::FETCH_ASSOC);


$stmt_levels = $con->prepare($sql_levels);
$stmt_levels->execute();
$all_niveau = $stmt_levels->fetchAll(PDO::FETCH_ASSOC);

$levels = $con->prepare("SELECT periodes.nom FROM periodes WHERE niveau = ? AND active = 1");
$levels->execute([$niveau_id]);
$allniveau = $levels->fetch(PDO::FETCH_ASSOC);

$stmt_classe = $con->prepare($sql_classe);
$stmt_classe->execute();
$classes = $stmt_classe->fetchAll(PDO::FETCH_ASSOC);

$stmt_p = $con->prepare($sql_semesters);
$stmt_p->execute();
$periode = $stmt_p->fetchAll(PDO::FETCH_ASSOC);

// Requête pour récupérer les notes
$sql_notes = "SELECT 
    m.nom as matiere,
    m.coefficient,
    cm.nom as categorie,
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
WHERE m.niveau = ? AND m.niveau_classe_id = ?
ORDER BY cm.id, m.nom";

$stmt_notes = $con->prepare($sql_notes);
$stmt_notes->execute([
    $eleve_id, 
    $periode_id,
    $annee['id'],
    $niveau_data['niveau_classe_id'],
    $annee['id'],
    $niveau_id,
    $niveau_data['niveau_classe_id']
]);
$notes = $stmt_notes->fetchAll(PDO::FETCH_ASSOC);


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
                    e.id = ?
                    AND c.id = ?
                    AND n.type_niveau = 'Collège';";

    $stmt = $con->prepare($sql);
    $stmt->execute([
        $eleve_id,    
        $classe_id,   
    ]);
    
$resultats = $stmt->fetch(PDO::FETCH_ASSOC);

var_dump($resultats);







// Après votre boucle foreach pour $data_additional , ajoutez :

// Récupérer la moyenne du trimestre actuel
$moyenne_trimestre_actuel = null;
$nom_periode_actuelle = '';

// Parcourir les bulletins pour trouver celui qui correspond au trimestre actuel
foreach ($bulletins_data as $bulletin) {
    if ($bulletin['periode_nom'] == "Trimestre " . $periode_id) {
        $moyenne_trimestre_actuel = $bulletin['moyenne_generale'];
        $nom_periode_actuelle = $bulletin['periode_nom'];
        break;
    }
}

// Si on a trouvé une moyenne pour le trimestre actuel
if ($moyenne_trimestre_actuel !== null) {
    // Configuration du PDF pour le cadre avec la moyenne en lettres
    $pdf->Ln(10); // Ajouter un espace après le tableau
    $pdf->SetFont('Arial', 'B', 10);
    
    // Convertir la moyenne en lettres
    $partie_entiere = floor($moyenne_trimestre_actuel);
    $decimales = round(($moyenne_trimestre_actuel - $partie_entiere) * 100);
    
    $moyenne_en_lettres = numberToWords($partie_entiere);
    if ($decimales > 0) {
        $moyenne_en_lettres .= ' virgule ' . numberToWords($decimales);
    }
    
    // Dessiner le cadre avec la moyenne
    $pdf->Cell(0, 10, "Moyenne du " . $nom_periode_actuelle . " : ", 0, 1, 'L');
    $pdf->Cell(0, 15, utf8_decode($moyenne_en_lettres), 1, 1, 'C');
}

// Fonction pour convertir les nombres en lettres (si vous ne l'avez pas déjà)
function numberToWords($number) {
    $ones = array(
        0 => 'zéro',
        1 => 'un',
        2 => 'deux',
        3 => 'trois',
        4 => 'quatre',
        5 => 'cinq',
        6 => 'six',
        7 => 'sept',
        8 => 'huit',
        9 => 'neuf',
        10 => 'dix',
        11 => 'onze',
        12 => 'douze',
        13 => 'treize',
        14 => 'quatorze',
        15 => 'quinze',
        16 => 'seize',
        17 => 'dix-sept',
        18 => 'dix-huit',
        19 => 'dix-neuf'
    );

    $tens = array(
        2 => 'vingt',
        3 => 'trente',
        4 => 'quarante',
        5 => 'cinquante',
        6 => 'soixante',
        7 => 'soixante-dix',
        8 => 'quatre-vingt',
        9 => 'quatre-vingt-dix'
    );

    if ($number < 20) {
        return $ones[$number];
    }

    $unit = $number % 10;
    $ten = floor($number / 10);

    if ($unit === 0) {
        return $tens[$ten];
    }

    return $tens[$ten] . '-' . $ones[$unit];
}