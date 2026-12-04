<?php
session_start();
require_once('./config/config.php');
require_once('./config/securite.php');

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Non autorisé']);
    exit;
}

$classe_id = $_GET['classe_id'] ?? null;

if (!$classe_id) {
    echo json_encode(['error' => 'ID de classe manquant']);
    exit;
}

try {
    $eleves = fetchElevesParClasse($con, $classe_id);
    $user_type = $_SESSION['user_type'] ?? '';
    
    echo json_encode([
        'success' => true,
        'eleves' => $eleves,
        'user_type' => $user_type
    ]);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
