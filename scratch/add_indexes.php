<?php
require '../config/config.php';
$tables = ['enseignants', 'notes', 'bulletin', 'classes', 'eleves', 'utilisateurs', 'annees_scolaires', 'matieres', 'titulaires'];

foreach ($tables as $t) {
    echo "Checking table $t...<br>";
    flush();
    ob_flush();
    try {
        // Check if index exists
        $stmt = $con->query("SHOW INDEX FROM $t WHERE Key_name = 'ecole_id_idx'");
        if ($stmt->rowCount() > 0) {
            echo "Index already exists on $t.<br>";
            flush();
            ob_flush();
            continue;
        }

        // Add index
        $con->exec("ALTER TABLE $t ADD INDEX ecole_id_idx (ecole_id)");
        echo "Successfully added index to $t.<br>";
        flush();
        ob_flush();
    } catch (Exception $e) {
        echo "Error on $t: " . $e->getMessage() . "<br>";
        flush();
        ob_flush();
    }
}
