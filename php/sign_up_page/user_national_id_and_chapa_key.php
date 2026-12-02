<?php
    include ("../connection.php");
    session_start();
    verify_csrf();

    if(($_SESSION['signup_verified'] ?? false) !== true){
        header("Location: ../../html/sign_up_page/user_email_and_phone.php");
        exit;
    }

    if(isset($_POST['next_5'])){
        $user_national_id = preg_replace('/\D/', '', (string) ($_POST['user_national_id'] ?? ''));
        $user_chapa_api_key = trim((string) ($_POST['user_chapa_api_key'] ?? ''));

        if($user_national_id === ''){
            header("Location: ../../html/sign_up_page/user_national_id_and_chapa_key.php");
            exit;
        }

        $sql = "SELECT 1 FROM user_table WHERE user_national_id = ?";
        if(mysqli_num_rows(mysqli_execute_query($connection, $sql, [$user_national_id])) > 0){
            header("Location: ../../html/sign_up_page/user_national_id_and_chapa_key.php?user_national_id_already_exists");
            exit;
        }

        $_SESSION['user_national_id'] = $user_national_id;
        $_SESSION['user_chapa_api_key'] = $user_chapa_api_key;

        header("Location: ../../html/sign_up_page/qr_code_scanner_page.php");
    }
?>
