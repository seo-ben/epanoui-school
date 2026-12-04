<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
$_SESSION['user_id'] = 1;
$_SESSION['user_type'] = 'SuperAdmin';
include 'releve.php';
