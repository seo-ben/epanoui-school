<?php
require 'config/config.php';
$s = $con->query('DESCRIBE periodes');
print_r($s->fetchAll(PDO::FETCH_ASSOC));
