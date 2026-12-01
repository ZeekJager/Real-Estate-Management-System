<?php
    include ("../connection.php");
    session_start();
    require_once __DIR__ . '/../lib/auth.php';
    require_login();

    if(isset($_SESSION['user_id'])){
        $from_user_id = $_SESSION['user_id'];
    }

    if(isset($_SESSION['to_user_id'])){
        $to_user_id = $_SESSION['to_user_id'];
    }

    if(isset($_GET['house_id'])){
        $house_id = $_GET['house_id'];
    }

    


    
    if(isset($_POST['submit'])){
        $house_review = $_POST['house_review'];
        
        $sql_1 = "INSERT INTO house_review (from_user_id, house_review, house_id, to_user_id, date) VALUES (?, ?, ?, ?, current_date())";
        $house_review_table = mysqli_execute_query($connection, $sql_1, [$from_user_id, $house_review, $house_id, $to_user_id]);
        echo "out";

        $sql_2 = "SELECT * FROM house_table WHERE house_id=?";
        $house_table = mysqli_execute_query($connection, $sql_2, [$house_id]);
        $row = mysqli_fetch_assoc($house_table);
        $house_review_1 = $row['house_review_number'] + 1;

        $sql_3 = "UPDATE house_table SET house_review_number=? WHERE house_id=?";
        $update_house_review = mysqli_execute_query($connection, $sql_3, [$house_review_1, $house_id]);
                
        if($house_review_table == true){
            header("Location: ../../html/view_page/view_page.php?house_id= $house_id");
            echo "in";
        }
    }
?>