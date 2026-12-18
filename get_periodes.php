<?php
// get_periodes.php - API endpoint pour récupérer les périodes (trimestres/semestres)
session_start();
require_once('./function_call.php');

header('Content-Type: application/json');

$classe_id = filter_input(INPUT_GET, 'classe_id', FILTER_VALIDATE_INT);
if (!$classe_id) {
    exit(json_encode(['success' => false, 'error' => 'Classe ID required']));
}

try {
    // Récupérer le niveau_id pour la classe
    $stmt = $con->prepare("SELECT niveau_id FROM classes WHERE id = ?");
    $stmt->execute([$classe_id]);
    $classe = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$classe) {
        exit(json_encode(['success' => false, 'error' => 'Classe not found']));
    }

    // Récupérer les périodes de l'année active pour ce niveau
    $stmt_periodes = $con->prepare("
        SELECT id, REPLACE(nom, 'Semestre', 'Trimestre') AS nom, active
        FROM periodes
        WHERE niveau = ?
          AND annee_scolaire_id = (SELECT id FROM annees_scolaires WHERE statut = 1 LIMIT 1)
        ORDER BY id
    ");
    $stmt_periodes->execute([$classe['niveau_id']]);
    $periodes = $stmt_periodes->fetchAll(PDO::FETCH_ASSOC);

    exit(json_encode([
        'success' => true,
        'niveau_id' => $classe['niveau_id'],
        'periodes' => $periodes
    ]));

} catch (PDOException $e) {
    exit(json_encode(['success' => false, 'error' => $e->getMessage()]));
}
?>
