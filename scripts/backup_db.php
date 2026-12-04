<?php
require_once(__DIR__ . '/../config/config.php');

$backupDir = __DIR__ . '/../backups';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0777, true);
}

$date = date('Y-m-d_H-i-s');
$filename = "backup_$date.sql";
$filePath = $backupDir . '/' . $filename;

// Database credentials from config.php (via .env)
$host = getenv('DB_HOST') ?: '127.0.0.1';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';
$db   = getenv('DB_NAME') ?: 'epanou';

// On Windows with XAMPP, mysqldump is usually in C:\xampp\mysql\bin\mysqldump.exe
$mysqldumpPath = 'C:\xampp\mysql\bin\mysqldump.exe';

if (!file_exists($mysqldumpPath)) {
    // Fallback to system path
    $mysqldumpPath = 'mysqldump';
}

$command = sprintf(
    '"%s" --user=%s --password=%s --host=%s %s > "%s"',
    $mysqldumpPath,
    escapeshellarg($user),
    escapeshellarg($pass),
    escapeshellarg($host),
    escapeshellarg($db),
    $filePath
);

exec($command, $output, $returnVar);

if ($returnVar === 0) {
    echo "Backup successful: $filename\n";
} else {
    echo "Backup failed with error code: $returnVar\n";
}
