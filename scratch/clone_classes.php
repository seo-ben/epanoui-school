<?php
require '../config/config.php';

// IDs des établissements vers lesquels nous voulons cloner les classes
$ecoles_cibles = [2, 3]; // On part du principe que Epanoui 1 est l'école source (ID: 1)

try {
    // 1. Récupérer toutes les classes de l'école 1
    $stmt = $con->prepare("SELECT * FROM classes WHERE ecole_id = 1 OR ecole_id IS NULL");
    $stmt->execute();
    $classes_source = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<h3>Trouvé " . count($classes_source) . " classes dans Epanouï 1.</h3>";
    flush();
    ob_flush();

    // 2. Si on a trouvé des classes, on prépare la duplication
    if (count($classes_source) > 0) {
        
        // On récupère dynamiquement toutes les colonnes de la table "classes"
        $cols = array_keys($classes_source[0]);
        
        // On enlève "id" car c'est auto-incrémenté, et "ecole_id" qu'on va redéfinir
        $cols = array_filter($cols, function($c) { 
            return $c !== 'id' && $c !== 'ecole_id'; 
        });
        
        $colList = implode(', ', $cols);
        $placeholders = implode(', ', array_fill(0, count($cols), '?')); // "?, ?, ?"

        // Préparation de la requête dynamique : INSERT INTO classes (nom, niveau_id, ..., ecole_id) VALUES (?, ?, ..., ?)
        $insertSql = "INSERT INTO classes ($colList, ecole_id) VALUES ($placeholders, ?)";
        $insertStmt = $con->prepare($insertSql);

        $totalInserted = 0;

        foreach ($ecoles_cibles as $ecole_id_cible) {
            echo "<br><b>====== Duplication pour l'Établissement ID $ecole_id_cible ======</b><br>";
            
            foreach ($classes_source as $classe) {
                // Vérifier si cette classe existe déjà pour l'établissement cible pour éviter les doublons
                $checkStmt = $con->prepare("SELECT id FROM classes WHERE nom = ? AND ecole_id = ?");
                $checkStmt->execute([$classe['nom'], $ecole_id_cible]);
                
                if ($checkStmt->rowCount() > 0) {
                    echo "La classe <i>{$classe['nom']}</i> existe déjà pour l'école $ecole_id_cible.<br>";
                    continue;
                }

                // Construire le tableau de variables à insérer
                $values = [];
                foreach ($cols as $col) {
                    $values[] = $classe[$col];
                }
                $values[] = $ecole_id_cible; // On ajoute l'ID de la nouvelle école à la fin

                // Copie dans la DB
                $insertStmt->execute($values);
                echo "✅ Copié : <b>{$classe['nom']}</b> vers l'école $ecole_id_cible.<br>";
                $totalInserted++;
                flush();
                ob_flush();
            }
        }
        
        echo "<br><h3 style='color:green'>Opération terminée ! $totalInserted classes ont été créées.</h3><br>";
    } else {
        echo "Aucune classe source trouvée (soit l'école 1 est vide, soit le script n'a pas accès).";
    }

} catch (Exception $e) {
    echo "<b style='color:red;'>Erreur SQL : " . $e->getMessage() . "</b>";
}
?>
