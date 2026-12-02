<?php
    include ("../connection.php");
    session_start();
    verify_csrf();
    

    if(isset($_POST['next_2'])){
        $user_name = $_POST['user_name'];

        $sql = "SELECT * FROM user_table WHERE user_name = ?";
        $user_table = mysqli_execute_query($connection, $sql, [$user_name]);

        if(mysqli_num_rows($user_table) > 0){
            header("Location: ../../html/sign_up_page/user_name_and_password.php?user_name_already_exists");
        }
        else{
            if(strlen($_POST['user_password']) < 8){
                header("Location: ../../html/sign_up_page/user_name_and_password.php?password_length_too_short");
            }
            else{
                $_SESSION['user_name'] = $_POST['user_name'];
                $_SESSION['user_password'] = password_hash($_POST['user_password'], PASSWORD_DEFAULT);
        
                header("Location: ../../html/sign_up_page/user_email_and_phone.php");
            }
        }
    }
?>