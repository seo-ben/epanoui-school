<?php
require './function_call.php';

// Repair user ID 7 (Directeur) and ID 8 (Beni)
$con->prepare("UPDATE utilisateurs SET role='Directeur', ecole_id=1 WHERE id=7")->execute();
$con->prepare("UPDATE utilisateurs SET role='Directeur', ecole_id=1 WHERE id=8")->execute();

echo "Users repaired!\n";

// Verify
$stmt = $con->query("SELECT id, nom, role, ecole_id FROM utilisateurs");
foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $u) {
    echo "ID:{$u['id']} | {$u['nom']} | role:{$u['role']} | ecole_id:{$u['ecole_id']}\n";
}
