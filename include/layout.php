<?php
/**
 * EPANOUÏ Layout System
 * 
 * Utilisation dans chaque page :
 * 
 *   <?php
 *   session_start();
 *   require_once('./session.php');
 *   require_once('./config/all_fonction.php');
 *   // ... logique de la page ...
 *   
 *   ob_start();
 *   ?>
 *   <!-- contenu HTML de la page -->
 *   <?php
 *   $page_content = ob_get_clean();
 *   $page_title = 'Titre de la page';
 *   require_once('./include/layout.php');
 *   ?>
 */

if (!isset($page_title)) {
    $page_title = 'EPANOUÏ';
}
if (!isset($page_content)) {
    $page_content = '';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="shortcut icon" href="favicon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png">
    <link rel="icon" type="image/png" href="/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
    <link rel="manifest" href="site.webmanifest">
    <title><?= htmlspecialchars($page_title) ?> - EPANOUÏ</title>
    <?php require_once('./include/link.php') ?>
</head>
<body>
    <?php require_once('./navbar-sidebar.php') ?>

    <?php require_once('./include/scriptjs.php') ?>

    <!-- Scripts spécifiques à la page (si définis) -->
    <?= isset($page_scripts) ? $page_scripts : '' ?>
</body>
</html>
