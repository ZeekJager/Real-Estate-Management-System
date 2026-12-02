<?php
    include ("../connection.php");
    session_start();
    verify_csrf();
    require_once __DIR__ . '/../lib/auth.php';
    $from_user_id = require_login();

    // The post being viewed, and its owner, come from the database, not the request.
    $post_id = (int) ($_SESSION['post_id'] ?? 0);
    $post = mysqli_fetch_assoc(mysqli_execute_query($connection, "SELECT post_id, user_id FROM post_table WHERE post_id = ?", [$post_id]));
    if(!$post){
        header("Location: ../../html/post_page.php");
        exit;
    }

    $sql = "DELETE FROM post_like_table WHERE from_user_id = ? AND post_id = ?";
    mysqli_execute_query($connection, $sql, [$from_user_id, $post_id]);

    $sql_count = "UPDATE post_table SET number_of_likes = (SELECT COUNT(*) FROM post_like_table WHERE post_id = ?) WHERE post_id = ?";
    mysqli_execute_query($connection, $sql_count, [$post_id, $post_id]);

    header("Location: ../../html/post_page.php?post_id=$post_id");
?>
