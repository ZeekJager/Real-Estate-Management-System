<?php
    include ("../connection.php");
    session_start();
    verify_csrf();

    if(isset($_POST['next_4'])){
        header("Location: ../../html/sign_up_page/user_national_id_and_chapa_key.php");
    }
?>
