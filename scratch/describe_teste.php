<?php
require_once('./function_call.php');
print_r($con->query("DESCRIBE teste_eleve")->fetchAll(PDO::FETCH_ASSOC));
?>
