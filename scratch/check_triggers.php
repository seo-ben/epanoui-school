<?php
require './function_call.php';
$stmt = $con->query("SHOW TRIGGERS");
$triggers = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($triggers);
