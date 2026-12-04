<?php
require './function_call.php';

try {
    $con->beginTransaction();
    echo "Démarrage de la restauration de l'historique...\n";

    // 1. Trouver les classes qui ont des élèves d'années différentes de l'année de la classe
    $sql = "SELECT DISTINCT e.classe_id, e.annee_id as student_year, c.nom, c.niveau_classe_id, c.niveau_id, c.ecole_id 
            FROM eleves e 
            JOIN classes c ON e.classe_id = c.id 
            WHERE e.annee_id != c.annee_id";
    $stmt = $con->query($sql);
    $mismatches = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $repaired_count = 0;
    foreach ($mismatches as $m) {
        $old_classe_id = $m['classe_id'];
        $correct_year = $m['student_year'];
        
        // Vérifier si une classe identique existe déjà pour cette année là
        $check = $con->prepare("SELECT id FROM classes WHERE nom = ? AND annee_id = ? AND ecole_id = ?");
        $check->execute([$m['nom'], $correct_year, $m['ecole_id']]);
        $existing = $check->fetch();

        if ($existing) {
            $new_classe_id = $existing['id'];
        } else {
            // Créer la classe manquante pour l'historique
            $insert = $con->prepare("INSERT INTO classes (nom, niveau_classe_id, niveau_id, ecole_id, annee_id) VALUES (?, ?, ?, ?, ?)");
            $insert->execute([$m['nom'], $m['niveau_classe_id'], $m['niveau_id'], $m['ecole_id'], $correct_year]);
            $new_classe_id = $con->lastInsertId();
        }

        // Mettre à jour les élèves de cette année là pour qu'ils pointent vers la bonne classe
        $update = $con->prepare("UPDATE eleves SET classe_id = ? WHERE classe_id = ? AND annee_id = ?");
        $update->execute([$new_classe_id, $old_classe_id, $correct_year]);
        
        // Mettre à jour aussi les bulletins/notes si nécessaire (souvent lié au classe_id)
        // Note: Selon votre structure, d'autres tables pourraient avoir besoin de cette mise à jour.
        
        $repaired_count++;
        echo "Restauré : Classe '".$m['nom']."' pour l'année ID $correct_year\n";
    }

    $con->commit();
    echo "\nTerminé ! $repaired_count classes ont été restaurées dans l'historique.\n";
} catch (Exception $e) {
    if ($con->inTransaction()) $con->rollback();
    echo "Erreur lors de la réparation : " . $e->getMessage();
}
