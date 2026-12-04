<?php
require_once 'config/config.php';
$stmt = $con->query("DESCRIBE eleves");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $row['Field'] . "\n";
}
