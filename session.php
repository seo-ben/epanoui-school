<?php 



    require_once('./config/all_fonction.php');

    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
        header('Location: ./index.php');
        exit();
    }
?>



    <title>EPANOUI</title>

