<?php
session_start();
require_once('./session.php');
require_once('./config/all_fonction.php');
if (isset($_GET['id'])) {
    $etudiant_id = $_GET['id'];

        // Récupération des informations de l'étudiant
        $etudiant = fetchUsersetudiant($con, $etudiant_id);

        if (!$etudiant) {
            header('Location: ./all-students.php');
            exit;
        }
        $sql = "DELETE FROM eleves WHERE id = ?";
        $stmt = $con->prepare($sql);
        $stmt->execute(array($etudiant_id));
        
        log_action($con, $_SESSION['user_id'], 'DELETE_STUDENT', 'eleves', $etudiant_id, "Suppression de l'élève ID: " . $etudiant_id);
        // Redirection en cas de succès
        header('Location: ./all-students.php');
        exit;

    
} else {
    header('Location: ./all-students.php');
    exit;
}
