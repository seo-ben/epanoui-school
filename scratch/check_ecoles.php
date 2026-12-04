<?php
require './function_call.php';
$stmt = $con->query("SELECT id, ecole_nom FROM ecoles");
while($row = $stmt->fetch()) {
    echo "ID: " . $row['id'] . " - Nom: " . $row['ecole_nom'] . "\n";
}

echo "--- Vérification des données rattachées ---\n";
$stmt = $con->query("SELECT ecole_id, count(*) as count FROM eleves GROUP BY ecole_id");
while($row = $stmt->fetch()) {
    echo "Ecole ID " . $row['ecole_id'] . " a " . $row['count'] . " élèves\n";
}
