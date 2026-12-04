<?php
require './function_call.php';
$stmt = $con->query("SELECT id, Ecole FROM ecole");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: " . $row['id'] . " - Nom: " . $row['Ecole'] . "\n";
}
