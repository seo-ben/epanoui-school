<?php
require './function_call.php';
$stmt = $con->query("SHOW TABLES");
$tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
foreach($tables as $table) {
    echo $table . "\n";
}
