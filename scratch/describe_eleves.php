<?php
require_once('./function_call.php');
$res = $con->query("DESCRIBE eleves")->fetchAll(PDO::FETCH_ASSOC);
print_r($res);
?>
