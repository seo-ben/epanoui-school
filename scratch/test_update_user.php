<?php
require './function_call.php';
$id = 8;
$new_ecole = 2;
$stmt = $con->prepare("UPDATE utilisateurs SET ecole_id = ? WHERE id = ?");
$res = $stmt->execute([$new_ecole, $id]);
echo "Update result: " . ($res ? "Success" : "Failed") . "\n";

$stmt = $con->prepare("SELECT id, nom, ecole_id FROM utilisateurs WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
echo "User 8 Current School ID: " . $user['ecole_id'] . "\n";
