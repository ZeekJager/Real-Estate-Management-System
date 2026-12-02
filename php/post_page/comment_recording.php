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

    $comment = trim((string) ($_POST['comment'] ?? ''));
    if(isset($_POST['send']) && $comment !== ''){
        $sql = "INSERT INTO post_comment_table (post_id, from_user_id, comment, to_user_id) VALUES (?, ?, ?, ?)";
        mysqli_execute_query($connection, $sql, [$post_id, $from_user_id, mb_substr($comment, 0, 1000), $post['user_id']]);

        $sql_count = "UPDATE post_table SET number_of_comments = (SELECT COUNT(*) FROM post_comment_table WHERE post_id = ?) WHERE post_id = ?";
        mysqli_execute_query($connection, $sql_count, [$post_id, $post_id]);
    }

    header("Location: ../../html/post_page.php?post_id=$post_id#comments");
?>
