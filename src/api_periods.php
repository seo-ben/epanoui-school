<?php
header('Content-Type: application/json');
require_once '../config/config.php';

if (!isset($_GET['niveau_id'])) {
    echo json_encode([]);
    exit;
}

$niveau_id = $_GET['niveau_id'];

try {
    $query = "SELECT id, nom as periode FROM periodes WHERE niveau = ? ORDER BY id ASC";
    $stmt = $con->prepare($query);
    $stmt->execute([$niveau_id]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Remplacer 'Semestre' par 'Trimestre' pour l'affichage si nécessaire
    foreach ($results as &$row) {
        $row['periode'] = str_replace('Semestre', 'Trimestre', $row['periode']);
    }
    
    echo json_encode($results);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
