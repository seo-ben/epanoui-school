<?php
require './function_call.php';

// Check schools
$stmt = $con->query("SELECT * FROM ecole");
echo "BEFORE ACTIVATION:\n";
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

// Activate year 2 (assuming it's a different year)
$con->exec("UPDATE annees_scolaires SET statut = 0");
$con->exec("UPDATE annees_scolaires SET statut = 1 WHERE id = 2");

// Check schools again
$stmt = $con->query("SELECT * FROM ecole");
echo "\nAFTER ACTIVATION:\n";
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
