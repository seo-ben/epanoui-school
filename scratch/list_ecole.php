<?php
require_once 'config/config.php';
$stmt = $con->query("SELECT * FROM ecole");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    print_r($row);
}
