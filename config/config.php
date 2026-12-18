<?php

require_once(__DIR__ . '/env_helper.php');

$host = getenv('DB_HOST') ?: '127.0.0.1';
$db   = getenv('DB_NAME') ?: 'epanou';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';
$charset = getenv('DB_CHARSET') ?: 'utf8mb4';

$dns = "mysql:host=$host;dbname=$db;charset=$charset";
$username = $user;
$password = $pass;
$option = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false
];

try {
    $con = new PDO($dns, $username, $password, $option);
} catch (\Throwable $e) {
    error_log("DB Connection Error: " . $e->getMessage());
    $db_connection_error = "Erreur de connexion à la base de données. Veuillez contacter l'administrateur.";
}

if (!function_exists('ep_latin1')) {
    function ep_latin1($str): string
    {
        if ($str === null) {
            return '';
        }
        return mb_convert_encoding((string)$str, 'ISO-8859-1', 'UTF-8');
    }
}
