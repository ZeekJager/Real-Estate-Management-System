<?php
    include ("../connection.php");
    session_start();
    require_once __DIR__ . '/../lib/auth.php';
    require_login();


    $_SESSION['id'] = $_SESSION['id'] - 1;

    header("Location: ../../html/post_page.php");
?>