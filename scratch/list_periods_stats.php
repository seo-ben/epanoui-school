<?php
require_once('./function_call.php');
$sql = "SELECT id, nom FROM periodes WHERE annee_scolaire_id = (SELECT id FROM annees_scolaires WHERE statut = 1 LIMIT 1) ORDER BY nom";
$stmt = $con->query($sql);
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $row['id']." | ".$row['nom']."\n";
}
?>
