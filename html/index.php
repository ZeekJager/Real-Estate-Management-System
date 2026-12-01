<?php
    include ("../php/connection.php");
    session_start();

    $_SESSION['from_page'] = "index";
    $_SESSION['from_page_2'] = "index";
    $_SESSION['post_id'] = "not_set";

    require_once __DIR__ . '/../php/lib/view.php';
    $user = current_user_row($connection);
    require __DIR__ . '/partials/landing.php';
