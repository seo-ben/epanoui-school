<?php
require_once('./config/config.php');

try {
    // 1. Mise à jour de l'Enum des rôles
    $con->exec("ALTER TABLE utilisateurs MODIFY COLUMN role ENUM('Directeur', 'secretaire', 'Adjoin', 'SuperAdmin', 'professeur') DEFAULT 'secretaire'");
    
    // 2. Ajout de user_id dans enseignants
    try {
        $con->exec("ALTER TABLE enseignants ADD COLUMN user_id INT NULL AFTER id");
        echo "Colonne user_id ajoutee.\n";
    } catch (Exception $e) {
        echo "Note: user_id existe deja.\n";
    }

    // 3. Ajout de password_show dans enseignants
    try {
        $con->exec("ALTER TABLE enseignants ADD COLUMN password_show VARCHAR(255) NULL");
        echo "Colonne password_show ajoutee.\n";
    } catch (Exception $e) {
        echo "Note: password_show existe deja.\n";
    }
    
    echo "Migration structurelle reussie !";
} catch (Exception $e) {
    echo "Erreur critique : " . $e->getMessage();
}
?>
