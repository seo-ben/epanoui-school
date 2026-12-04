<?php
require './function_call.php';

$id_a_garder = 1;
$id_a_supprimer = 4;

try {
    $con->beginTransaction();
    echo "Fusion de l'école ID $id_a_supprimer vers ID $id_a_garder...\n";

    // Tables confirmées avec ecole_id
    $tables = ['classes', 'eleves', 'enseignants', 'utilisateurs'];
    
    foreach ($tables as $table) {
        $stmt = $con->prepare("UPDATE $table SET ecole_id = ? WHERE ecole_id = ?");
        $stmt->execute([$id_a_garder, $id_a_supprimer]);
        echo "Table '$table' mise à jour : " . $stmt->rowCount() . " lignes modifiées.\n";
    }

    // Supprimer l'école en doublon
    $delete = $con->prepare("DELETE FROM ecole WHERE id = ?");
    $delete->execute([$id_a_supprimer]);
    echo "École ID $id_a_supprimer supprimée de la table 'ecole'.\n";

    $con->commit();
    echo "FUSION TERMINÉE AVEC SUCCÈS.\n";
} catch (Exception $e) {
    if ($con->inTransaction()) $con->rollback();
    echo "ERREUR lors de la fusion : " . $e->getMessage() . "\n";
}
