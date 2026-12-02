<?php
    include ("../connection.php");
    session_start();
    verify_csrf();
    require_once __DIR__ . '/../lib/auth.php';
    $from_user_id = require_login();

    $to_user_id = (int) ($_GET['to_user_id'] ?? 0);
    $message = trim((string) ($_POST['message'] ?? ''));

    // Only to another, existing member, and never empty.
    $recipient = mysqli_fetch_assoc(mysqli_execute_query($connection, "SELECT user_id FROM user_table WHERE user_id = ?", [$to_user_id]));

    if(isset($_POST['send']) && $recipient && $to_user_id !== $from_user_id && $message !== ''){
        $sql_1 = "INSERT INTO chat_table (from_user_id, message, to_user_id) VALUES (?, ?, ?)";
        mysqli_execute_query($connection, $sql_1, [$from_user_id, mb_substr($message, 0, 1000), $to_user_id]);
    }

    header("Location: ../../html/view_page/chat_page.php?to_user_id=" . $to_user_id);
?>
