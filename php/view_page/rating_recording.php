<?php
    include ("../connection.php");
    session_start();
    verify_csrf();
    require_once __DIR__ . '/../lib/auth.php';
    $from_user_id = require_login();

    $house_id = (int) ($_GET['house_id'] ?? 0);
    $rating = (int) ($_POST['rating'] ?? 0);
    $back = "../../html/view_page/view_page.php?house_id=$house_id";

    $house = mysqli_fetch_assoc(mysqli_execute_query($connection, "SELECT user_id FROM house_table WHERE house_id = ?", [$house_id]));

    // Valid 1-5 ratings only, never on your own listing.
    if(isset($_POST['rate']) && $house && $rating >= 1 && $rating <= 5 && (int) $house['user_id'] !== $from_user_id){
        // One rating per member per house (UNIQUE key); the score is the true average of all ratings.
        $sql_1 = "INSERT IGNORE INTO house_rating_table (from_user_id, house_id, rating) VALUES (?, ?, ?)";
        mysqli_execute_query($connection, $sql_1, [$from_user_id, $house_id, $rating]);

        $sql_2 = "UPDATE house_table
                     SET house_rating = (SELECT ROUND(AVG(rating), 1) FROM house_rating_table WHERE house_id = ? AND rating > 0)
                   WHERE house_id = ?";
        mysqli_execute_query($connection, $sql_2, [$house_id, $house_id]);
    }

    header("Location: $back");
?>
