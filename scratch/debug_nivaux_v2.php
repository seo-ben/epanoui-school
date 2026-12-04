<?php
require_once('./function_call.php');
echo "NIVAUX:\n";
print_r($con->query("SELECT * FROM nivaux")->fetchAll(PDO::FETCH_ASSOC));
?>
