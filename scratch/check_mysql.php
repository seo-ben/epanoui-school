<?php
require_once('./function_call.php');
echo "MYSQL VERSION: " . $con->query("SELECT VERSION()")->fetchColumn();
?>
