<?php
require_once 'config/config.php';
$stmt = $con->query("SELECT id FROM annees_scolaires WHERE statut = 1");
$row = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Active Year ID: " . $row['id'] . "\n";
