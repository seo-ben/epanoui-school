<?php
session_start();
require_once('./session.php');
require_once('./config/all_fonction.php');
if (isset($_GET['id'])) {
    $professseur = $_GET['id'];


        $sql = "DELETE FROM enseignants WHERE id = ?";
        $stmt = $con->prepare($sql);
        $stmt->execute(array($professseur));
        // Redirection en cas de succès
        header('Location: ./all-professors.php');
        exit;

    
} else {
    header('Location: ./all-students.php');
    exit;
}
