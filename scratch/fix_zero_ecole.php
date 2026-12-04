<?php
// Script to fix current users who have ecole_id = 0
require './function_call.php';
$stmt = $con->prepare("UPDATE utilisateurs SET ecole_id = 1 WHERE ecole_id = 0 OR ecole_id IS NULL");
$stmt->execute();
echo "Repaired " . $stmt->rowCount() . " users.\n";
