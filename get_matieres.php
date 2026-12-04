<?php
// get_matieres.php - API endpoint pour récupérer les matières
session_start();
require_once('./function_call.php');

// Activation du rapport d'erreurs pour le développement
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Définir les headers pour JSON
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Vérifier qu'aucun contenu n'a été envoyé avant
if (headers_sent($filename, $linenum)) {
    error_log("Headers already sent in $filename on line $linenum");
    exit(json_encode([
        'success' => false,
        'error' => 'Headers already sent'
    ]));
}

// Vérifier la connexion à la base de données
if (!isset($con) || !$con) {
    exit(json_encode([
        'success' => false,
        'error' => 'Database connection not available'
    ]));
}

// Vérifier le paramètre classe_id
$classe_id = filter_input(INPUT_GET, 'classe_id', FILTER_VALIDATE_INT);
if (!$classe_id) {
    exit(json_encode([
        'success' => false,
        'error' => 'Classe ID required'
    ]));
}

try {
    // Récupérer le niveau_id pour la classe sélectionnée
    $sql_classe = "SELECT niveau_classe_id as niveau_id FROM classes WHERE id = :classe_id";
    $stmt_classe = $con->prepare($sql_classe);
    $stmt_classe->execute([':classe_id' => $classe_id]);
    $classe = $stmt_classe->fetch(PDO::FETCH_ASSOC);
    
    if (!$classe) {
        exit(json_encode([
            'success' => false,
            'error' => 'Classe not found'
        ]));
    }
    
    // Récupérer les matières pour ce niveau
    $sql_matieres = "SELECT DISTINCT m.id, m.nom 
                    FROM matieres m 
                    JOIN classes c ON m.niveau_classe_id = ?
                    WHERE c.id = ?
                    ORDER BY m.nom";
    $stmt_matieres = $con->prepare($sql_matieres);
    $stmt_matieres->execute([ $classe['niveau_id'],$classe_id]);
    $matieres = $stmt_matieres->fetchAll(PDO::FETCH_ASSOC);
    
    // Renvoyer les résultats
    exit(json_encode([
        'success' => true,
        'matieres' => $matieres
    ]));
    
} catch (PDOException $e) {
    // Log l'erreur pour l'administrateur
    error_log("Database error in get_matieres.php: " . $e->getMessage());
    
    // Renvoyer une réponse d'erreur générique à l'utilisateur
    exit(json_encode([
        'success' => false,
        'error' => 'Une erreur est survenue lors de la récupération des matières'
    ]));
}