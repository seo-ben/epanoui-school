<?php
require './function_call.php';

$id_a_garder = 1;
$ids_a_supprimer = [5, 6];

try {
    $con->beginTransaction();
    echo "Fusion des écoles en doublon vers ID $id_a_garder...\n";

    $tables = ['classes', 'eleves', 'enseignants', 'utilisateurs']; // tables confirmées
    
    // Certaines tables pourraient avoir ecole_id même si non listées avant
    $check_tables = $con->query("SHOW TABLES");
    $all_tables = $check_tables->fetchAll(PDO::FETCH_COLUMN);
    $tables_with_ecole = [];
    foreach($all_tables as $table) {
        $desc = $con->query("DESCRIBE $table");
        $cols = $desc->fetchAll(PDO::FETCH_COLUMN);
        if(in_array('ecole_id', $cols)) {
            $tables_with_ecole[] = $table;
        }
    }

    foreach ($ids_a_supprimer as $id_suppr) {
        foreach ($tables_with_ecole as $table) {
            $stmt = $con->prepare("UPDATE $table SET ecole_id = ? WHERE ecole_id = ?");
            $stmt->execute([$id_a_garder, $id_suppr]);
            if ($stmt->rowCount() > 0) {
                echo "Table '$table' mise à jour : " . $stmt->rowCount() . " lignes (de $id_suppr vers $id_a_garder).\n";
            }
        }
        
        $delete = $con->prepare("DELETE FROM ecole WHERE id = ?");
        $delete->execute([$id_suppr]);
        echo "École ID $id_suppr supprimée.\n";
    }

    $con->commit();
    echo "FUSION TERMINÉE AVEC SUCCÈS.\n";
} catch (Exception $e) {
    if ($con->inTransaction()) $con->rollback();
    echo "ERREUR : " . $e->getMessage() . "\n";
}
