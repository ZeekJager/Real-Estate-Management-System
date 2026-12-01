<?php
    include ("../php/connection.php");
    session_start();
    require_once __DIR__ . '/../php/lib/auth.php';
    require_login();

    $_SESSION['from_page'] = "home_page";
    $_SESSION['from_page_2'] = "home_page";

    require_once __DIR__ . '/../php/lib/view.php';
    $user = current_user_row($connection);
    require __DIR__ . '/partials/landing.php';
