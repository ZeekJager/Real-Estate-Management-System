<?php
    include ("../connection.php");
    session_start();
    verify_csrf();
    require_once __DIR__ . '/../lib/auth.php';
    $from_user_id = require_login();

    $house_id = (int) ($_GET['house_id'] ?? 0);


    if(isset($_POST['submit'])){
        $house_review = trim($_POST['house_review'] ?? '');

        // The review goes to the listing's owner, looked up from the house itself.
        $sql_2 = "SELECT * FROM house_table WHERE house_id=?";
        $house_table = mysqli_execute_query($connection, $sql_2, [$house_id]);
        $row = mysqli_fetch_assoc($house_table);

        if(!$row || $house_review === ''){
            header("Location: ../../html/view_page/view_page.php?house_id=$house_id");
            exit;
        }

        $sql_1 = "INSERT INTO house_review (from_user_id, house_review, house_id, to_user_id, date) VALUES (?, ?, ?, ?, current_date())";
        mysqli_execute_query($connection, $sql_1, [$from_user_id, $house_review, $house_id, $row['user_id']]);

        $sql_3 = "UPDATE house_table SET house_review_number = house_review_number + 1 WHERE house_id=?";
        mysqli_execute_query($connection, $sql_3, [$house_id]);

        header("Location: ../../html/view_page/view_page.php?house_id=$house_id");
    }
?>
