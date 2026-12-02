<?php
    include ("../connection.php");
    require_once __DIR__ . '/../lib/auth.php';
    session_start();
    verify_csrf();

    if(!isset($_SESSION['user_id'])){
        header("Location: ../../html/index.php");
        exit;
    }
    $user_id = $_SESSION['user_id'];

    $sql = "UPDATE user_table SET user_online ='0' WHERE user_id=?";
    $change_user_status_to_offline = mysqli_execute_query($connection, $sql, [$user_id]);


    if($change_user_status_to_offline == true){
        log_user_out();
        header("Location: ../../html/index.php");
    }
?>