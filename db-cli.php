<?php

/**
 * EPANOUÏ Database CLI Tool
 * Usage:
 * php db-cli.php "CREATE TABLE test (id INT)"
 * php db-cli.php --file filename.sql
 */

if (php_sapi_name() !== 'cli') {
    die("This script can only be run from the command line.");
}

require_once __DIR__ . '/config/config.php';

if ($argc < 2) {
    echo "Usage:\n";
    echo "  php db-cli.php \"SQL_QUERY\"        Execute a raw SQL query\n";
    echo "  php db-cli.php --file path/to.sql  Import a SQL file\n";
    exit(1);
}

try {
    if ($argv[1] === '--file' && isset($argv[2])) {
        $filePath = $argv[2];
        if (!file_exists($filePath)) {
            echo "Error: File '$filePath' not found.\n";
            exit(1);
        }

        echo "Importing $filePath...\n";
        $sql = file_get_contents($filePath);
        $con->exec($sql);
        echo "Success: File imported successfully.\n";
    } else {
        $query = $argv[1];
        echo "Executing: $query\n";
        $stmt = $con->prepare($query);
        $stmt->execute();
        
        if (stripos($query, 'select') === 0) {
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            print_r($results);
        } else {
            echo "Success: Query executed. Rows affected: " . $stmt->rowCount() . "\n";
        }
    }
} catch (PDOException $e) {
    echo "Database Error: " . $e->getMessage() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
