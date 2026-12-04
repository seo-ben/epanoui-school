<?php
require './function_call.php';
$stmt = $con->query("SHOW TABLES");
$tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

foreach($tables as $table) {
    $desc = $con->query("DESCRIBE $table");
    $cols = $desc->fetchAll(PDO::FETCH_COLUMN);
    if(in_array('ecole_id', $cols)) {
        echo "$table\n";
    }
}
