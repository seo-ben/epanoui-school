<?php
try {
    $pdo = new PDO('mysql:host=localhost', 'root', '');
    foreach($pdo->query('SHOW DATABASES') as $row) {
        echo $row[0] . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
