<?php
require_once('./function_call.php');
echo "TABLES:\n";
print_r($con->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN));
?>
