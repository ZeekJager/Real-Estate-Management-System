<?php
    session_start();
    verify_csrf();
    include ("../connection.php");


    if(isset($_POST['subscribe'])){
        $subscriber_email = $_POST['email'];
                
        $sql_1 = "SELECT * FROM subscriber_table WHERE subscriber_email = ?";
        $subscriber_table = mysqli_execute_query($connection, $sql_1, [$subscriber_email]);
                
                
        if(mysqli_num_rows($subscriber_table) > 0){
            header("Location: ../../html/index.php?email_exists");
        }
        else{
            $sql_2 = "INSERT INTO subscriber_table (subscriber_email) VALUE (?)";
            $insert_subscriber_to_table = mysqli_execute_query($connection, $sql_2, [$subscriber_email]);
                
            if($insert_subscriber_to_table == true){
                header("Location: ../../html/index.php?subscribed");
            }
            else{
                header("Location: ../../html/index.php?subscribtion_failed");
            }
        }
    }
?>