<?php
header('Content-Type: application/json');
require_once '../config/config.php';

if (!isset($_GET['classe_id'])) {
    echo json_encode([]);
    exit;
}

$classe_id = $_GET['classe_id'];

try {
    // Récupérer les matières en fonction du niveau_classe_id de la classe
    $query = "SELECT DISTINCT m.id, m.nom 
              FROM matieres m 
              WHERE m.niveau_classe_id = (SELECT niveau_classe_id FROM classes WHERE id = ?)
              ORDER BY m.nom ASC";
    $stmt = $con->prepare($query);
    $stmt->execute([$classe_id]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($results);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
