<?php
require_once('./function_call.php');
echo "NIVEAU_ID in CLASSES:\n";
print_r($con->query("SELECT DISTINCT niveau_id FROM classes")->fetchAll(PDO::FETCH_ASSOC));
echo "\nNIVEAU in PERIODES:\n";
print_r($con->query("SELECT DISTINCT niveau FROM periodes")->fetchAll(PDO::FETCH_ASSOC));
?>
