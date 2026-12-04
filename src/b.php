
$stmt = $con->prepare("
    SELECT 
        p.nom as trimestre,
        b.moyenne_generale as moyenne,
        b.rang,
        b.travail,
        b.moy_min,
        b.moy_max,
        b.moyenne_classe as moyenne_classe
    FROM bulletins b
    JOIN periodes p ON b.periode = p.id
    WHERE b.eleve_id = ?
    AND p.annee_scolaire_id = ?
    ORDER BY p.id
");
$stmt->execute([$eleve_id,$annee_id]);
$data_additional = $stmt->fetchAll(PDO::FETCH_NUM);

// Récupération des matières et leurs catégories
$stmt = $con->prepare("
    SELECT 
        cm.nom as categorie,
        m.nom as matiere,
        m.coefficient
    FROM matieres m
    JOIN categories_matieres cm ON m.categorie_id = cm.id
    JOIN matiere_classe mc ON mc.matiere = m.id
    WHERE mc.classe = :classe_id
    ORDER BY cm.id, m.nom
");
$stmt->execute(['classe_id' => $classe_id]);
$matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Organiser les matières par catégorie
$data_scientifiques = [];
$data_litteraires = [];
$data_complementaires = [];

foreach($matieres as $matiere) {
    // Récupérer les notes pour cette matière
    $stmt = $con->prepare("
        SELECT 
            MAX(CASE WHEN type_note = 'interro1' THEN note END) as int1,
            MAX(CASE WHEN type_note = 'interro2' THEN note END) as int2,
            MAX(CASE WHEN type_note = 'devoir' THEN note END) as devoir,
            MAX(CASE WHEN type_note = 'composition' THEN note END) as compo
        FROM notes_colege
        WHERE eleve_id = :eleve_id 
        AND matiere_id = :matiere_id
        AND periode = :periode
        GROUP BY matiere_id
    ");
    // ... récupérer les moyennes et autres informations ...

    $row = [
        $matiere['matiere'],       // Nom de la matière
        $notes['int1'] ?? '',      // Interro 1
        $notes['int2'] ?? '',      // Interro 2
        $notes['devoir'] ?? '',    // Devoir
        $moyenne_classe ?? '',     // Moyenne de classe
        $notes['compo'] ?? '',     // Note composition
        $moyenne_trim ?? '',       // Moyenne trimestrielle
        $matiere['coefficient'],   // Coefficient
        $note_definitive ?? '',    // Note définitive
        $appreciation ?? '',       // Appréciation
        ''                         // Signature
    ];

    // Classer la matière dans la bonne catégorie
    switch($matiere['categorie']) {
        case 'Matières Scientifiques':
            $data_scientifiques[] = $row;
            break;
        case 'Matières Littéraires':
            $data_litteraires[] = $row;
            break;
        case 'Matières Complémentaires':
            $data_complementaires[] = $row;
            break;
    }
}




// function calculateTotals($data) {
//     $totalCoef = 0;
//     $totalMoyClass = 0;
//     foreach ($data as $row) {
//         $totalCoef += (int)$row['coef'];
//         $totalMoyClass += (float)$row['moy_class'];
//     }
//     return [$totalCoef, $totalMoyClass];
// }

// $query = $con->prepare("SELECT 
//                         notes_colege.*, 
//                         matieres.*,
//                         moyennes_colege.*

//                         FROM matieres
//                         LEFT JOIN notes_colege ON notes_colege.matiere_id = matieres.id AND notes_colege.eleve_id = ?
//                         LEFT JOIN categories_matieres  ON matieres.categorie_id = categories_matieres.id
//                         LEFT JOIN moyennes_colege  ON moyennes_colege.matiere_id = matieres.id AND moyennes_colege.eleve_id = ?
//                         WHERE matieres.niveau = ?
//                 ");
// $query->execute([
//                 $eleve_id,
//                 $eleve_id,
//                 $niveau_id
//         ]);

// $notes = $query->fetchAll(PDO::FETCH_ASSOC);


// -- Pour le collège
// SELECT 
//     m.nom as matiere,
//     MAX(CASE WHEN n.type_note = 'interro1' THEN n.note END) as interro1,
//     MAX(CASE WHEN n.type_note = 'interro2' THEN n.note END) as interro2,
//     MAX(CASE WHEN n.type_note = 'devoir' THEN n.note END) as devoir,
//     mc.moy_classe,
//     MAX(CASE WHEN n.type_note = 'composition' THEN n.note END) as composition,
//     mc.moy_trim,
//     m.coefficient as coef,
//     mc.note_definitive,
//     mc.appreciation
// FROM notes_colege n
// JOIN matieres m ON n.matiere_id = m.id
// JOIN moyennes_colege mc ON mc.eleve_id = n.eleve_id 
//     AND mc.matiere_id = m.id 
//     AND mc.periode_id = n.periode
// WHERE n.eleve_id = :eleve_id 
// AND n.periode = :periode_id
// AND n.annee = :annee_id
// GROUP BY m.id, mc.id;

// Pour récupérer les moyennes trimestrielles de l'élève:
// SELECT 
//     p.nom as trimestre,
//     b.moyenne_generale as moyenne,
//     b.rang,
//     b.travail,
//     b.moy_min,
//     b.moy_max,
//     b.moyenne_classe as moyenne_classe
// FROM bulletins b
// JOIN periodes p ON b.periode = p.id
// WHERE b.eleve_id = :eleve_id
// AND p.annee_scolaire_id = :annee_id
// ORDER BY p.id;


// Pour regrouper les matières par catégorie:
// SELECT 
//     cm.nom as categorie,
//     m.nom as matiere,
//     m.coefficient
// FROM matieres m
// JOIN categories_matieres cm ON m.categorie_id = cm.id
// JOIN matiere_classe mc ON mc.matiere = m.id
// WHERE mc.classe = :classe_id
// ORDER BY cm.id, m.nom;
// Largeurs des colonnes principales
