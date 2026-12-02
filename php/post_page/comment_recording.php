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


    if(isset($_POST['send'])){
        $comment = $_POST['comment'];

        $sql = "INSERT INTO post_comment_table (post_id, from_user_id, comment, to_user_id) VALUES (?, ?, ?, ?)";
        $insert_comment_to_table = mysqli_execute_query($connection, $sql, [$post_id, $from_user_id, $comment, $to_user_id]);

        $sql_2 = "SELECT * FROM post_table WHERE post_id=?";
        $post_table = mysqli_execute_query($connection, $sql_2, [$post_id]);
        $row = mysqli_fetch_assoc($post_table);

        $number_of_comments = $row['number_of_comments'] + 1;

        $sql_3 = "UPDATE post_table SET number_of_comments =? WHERE post_id=?";
        $update_comment_number = mysqli_execute_query($connection, $sql_3, [$number_of_comments, $post_id]);

        if($insert_comment_to_table == true && $update_comment_number == true){
            header("Location: ../../html/post_page.php");
        }
    }
?>