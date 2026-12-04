<?php
require './function_call.php';
try {
    // Vérifier si la colonne existe déjà
    $check = $con->query("SHOW COLUMNS FROM utilisateurs LIKE 'can_switch_school'");
    if ($check->rowCount() == 0) {
        $con->exec("ALTER TABLE utilisateurs ADD COLUMN can_switch_school TINYINT(1) DEFAULT 1");
        echo "Colonne 'can_switch_school' ajoutée avec succès.\n";
    } else {
        echo "La colonne existe déjà.\n";
    }
} catch (Exception $e) {
    echo "Erreur : " . $e->getMessage();
}
