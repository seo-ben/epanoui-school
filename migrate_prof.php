<?php
require_once('./config/config.php');

try {
    // 1. Mise à jour de l'Enum des rôles
    $con->exec("ALTER TABLE utilisateurs MODIFY COLUMN role ENUM('Directeur', 'secretaire', 'Adjoin', 'SuperAdmin', 'professeur') DEFAULT 'secretaire'");
    
    // 2. Ajout de user_id dans enseignants (utilisation de une approche compatible)
    try {
        $con->exec("ALTER TABLE enseignants ADD COLUMN user_id INT NULL AFTER id");
    } catch (Exception $e) {
        // La colonne existe probablement déjà
    }
    
    echo "Migration reussie !";
} catch (Exception $e) {
    echo "Erreur : " . $e->getMessage();
}
?>
