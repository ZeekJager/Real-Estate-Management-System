<?php
    include ("../connection.php");
    session_start();
    verify_csrf();
    require_once __DIR__ . '/../lib/auth.php';
    require_login();

    if(isset($_SESSION['user_id'])){
        $from_user_id = $_SESSION['user_id'];
    }

    if(isset($_GET['to_user_id'])){
        $to_user_id = $_GET['to_user_id'];
    }


    if(isset($_POST['send'])){
        $message = $_POST['message'];

        $sql_1 = "INSERT INTO chat_table (from_user_id, message, to_user_id) VALUE (?, ?, ?)";
        $insert_message = mysqli_execute_query($connection, $sql_1, [$from_user_id, $message, $to_user_id]);

        if($insert_message == true){
                header("Location: ../../html/view_page/chat_page.php?to_user_id=" . (int) $to_user_id);
        }
    }
?>