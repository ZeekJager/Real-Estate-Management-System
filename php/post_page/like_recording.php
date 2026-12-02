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

    // UNIQUE (post_id, from_user_id): liking twice has no effect.
    $sql = "INSERT IGNORE INTO post_like_table (post_id, from_user_id, liked, to_user_id) VALUES (?, ?, '1', ?)";
    mysqli_execute_query($connection, $sql, [$post_id, $from_user_id, $post['user_id']]);

    $sql_count = "UPDATE post_table SET number_of_likes = (SELECT COUNT(*) FROM post_like_table WHERE post_id = ?) WHERE post_id = ?";
    mysqli_execute_query($connection, $sql_count, [$post_id, $post_id]);

    header("Location: ../../html/post_page.php?post_id=$post_id");
?>
