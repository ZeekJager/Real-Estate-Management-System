<?php
    include("../connection.php");
    session_start();
    verify_csrf();
    require_once __DIR__ . '/../lib/auth.php';
    require_login();

    $user_id = $_SESSION['user_id'];
    $house_id = $_GET['house_id'];

    
    $sql = "DELETE FROM house_table WHERE buy_or_sale='1' AND house_id=? AND user_id=?";
    $house_deleted = mysqli_execute_query($connection, $sql, [$house_id, $user_id]);


    if($house_deleted == true){
        header("Location: ../../html/user_page/houses_for_sale.php?house_deleted");
    }
?>