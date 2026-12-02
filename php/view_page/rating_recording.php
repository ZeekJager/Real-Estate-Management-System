<?php
    include ("../connection.php");
    session_start();
    verify_csrf();
    require_once __DIR__ . '/../lib/auth.php';
    require_login();
    

    if(isset($_POST['rate'])){
        $from_user_id = $_SESSION['user_id'];
        $house_id = $_GET['house_id'];
        $rating = $_POST['rating'];

        $sql = "SELECT * FROM house_table WHERE house_id=?";
        $house_table = mysqli_execute_query($connection, $sql, [$house_id]);
        $row = mysqli_fetch_assoc($house_table);

        $pre_rating = $row['house_rating'];
        $final_rating = ($rating + $pre_rating) / 2;
        $final_rating_rounded = round($final_rating, 1);
        
        $sql_1 = "INSERT INTO house_rating_table (from_user_id, house_id) VALUES (?, ?)";
        $insert_rating_to_table = mysqli_execute_query($connection, $sql_1, [$from_user_id, $house_id]);

        $sql_2 = "UPDATE house_table SET  house_rating =? WHERE house_id=?";
        $updated_rating = mysqli_execute_query($connection, $sql_2, [$final_rating_rounded, $house_id]);
                
        if($insert_rating_to_table == true && $updated_rating == true){
            header("Location: ../../html/view_page/view_page.php?house_id=$house_id");
        }
    }
?>