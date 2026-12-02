<?php
    include ("../connection.php");
    session_start();
    verify_csrf();
    require_once __DIR__ . '/../lib/auth.php';
    $from_user_id = require_login();

    $to_user_id = (int) ($_GET['to_user_id'] ?? 0);
    $report_reason = trim((string) ($_POST['report_reason'] ?? ''));
    $reported = mysqli_fetch_assoc(mysqli_execute_query($connection, "SELECT user_id FROM user_table WHERE user_id = ?", [$to_user_id]));

    // Members can report someone else once (UNIQUE key), with a reason.
    if(isset($_POST['report']) && $reported && $to_user_id !== $from_user_id && $report_reason !== ''){
        $sql_1 = "INSERT IGNORE INTO user_report_table (from_user_id, report_reason, to_user_id) VALUES (?, ?, ?)";
        mysqli_execute_query($connection, $sql_1, [$from_user_id, mb_substr($report_reason, 0, 1000), $to_user_id]);

        $sql_2 = "UPDATE user_table SET user_report = (SELECT COUNT(*) FROM user_report_table WHERE to_user_id = ?) WHERE user_id = ?";
        mysqli_execute_query($connection, $sql_2, [$to_user_id, $to_user_id]);
    }

    header("Location: ../../html/view_page/profile_view_page.php?user_id=$to_user_id");
?>
