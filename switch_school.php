<?php
session_start();
require_once('./config/all_fonction.php'); // For security/logging

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ecole_id'])) {
    // Basic verification - only allowed for SuperAdmin
    if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'SuperAdmin') {
        $new_ecole_id = intval($_POST['ecole_id']);
        
        // Log the switch if logging is enabled
        if (isset($con)) {
            $user_id = $_SESSION['user_id'] ?? 0;
            log_action($con, $user_id, 'SWITCH_SCHOOL', 'ecole', $new_ecole_id, "User switched session to ecole_id = $new_ecole_id");
        }
        
        $_SESSION['ecole_id'] = $new_ecole_id;
    }
}

// Redirect back to the previous page or dashboard
if (isset($_SERVER['HTTP_REFERER'])) {
    header("Location: " . $_SERVER['HTTP_REFERER']);
} else {
    header("Location: dashboard.php");
}
exit();
