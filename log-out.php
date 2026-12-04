<?php 
session_start();

if(isset($_SESSION['user_id'])){
    session_unset();
    session_destroy();
    header('location: ./');
    exit();
}else {
    header('location: ./connexion.php');
    exit();
}

?>