<?php
    include ("../connection.php");
    session_start();
    verify_csrf();
    require_once __DIR__ . '/../lib/auth.php';
    require_login();


    $from_user_id = $_SESSION['user_id'];

    if(isset($_GET['to_user_id']) && isset($_SESSION['post_id'])){
        $to_user_id = $_GET['to_user_id'];
        $post_id = $_SESSION['post_id'];
    }


    $sql = "DELETE FROM post_like_table WHERE from_user_id=? AND post_id=?";
    $delete_like_from_table = mysqli_execute_query($connection, $sql, [$from_user_id, $post_id]);

    $sql_2 = "SELECT * FROM post_table WHERE post_id=?";
    $post_table = mysqli_execute_query($connection, $sql_2, [$post_id]);
    $row = mysqli_fetch_assoc($post_table);

    $number_of_likes = $row['number_of_likes'] - 1;

    $sql_3 = "UPDATE post_table SET number_of_likes =? WHERE post_id=?";
    $update_like_number = mysqli_execute_query($connection, $sql_3, [$number_of_likes, $post_id]);

    if($delete_like_from_table == true && $update_like_number == true){
        header("Location: ../../html/post_page.php");
    }
?>