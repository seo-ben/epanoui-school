<?php
require './function_call.php';
$stmt = $con->query("DESCRIBE utilisateurs");
$cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach($cols as $c) {
    echo $c['Field'] . " | " . $c['Type'] . " | " . $c['Null'] . " | Default: " . $c['Default'] . "\n";
}

echo "\n--- Current Users ---\n";
$stmt = $con->query("SELECT id, nom, email, role, ecole_id FROM utilisateurs");
foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $u) {
    echo "ID:{$u['id']} | {$u['nom']} | {$u['email']} | role:{$u['role']} | ecole_id:{$u['ecole_id']}\n";
}
