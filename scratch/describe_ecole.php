<?php
require './function_call.php';
$stmt = $con->query("DESCRIBE ecole");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
