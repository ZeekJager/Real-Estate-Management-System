<?php
    include ("../connection.php");
    session_start();
    verify_csrf();

    // Every earlier step must have been completed in this session,
    // including email and phone verification.
    $required = ['first_name', 'last_name', 'user_name', 'user_password', 'user_email', 'user_phone', 'user_national_id'];
    foreach ($required as $key) {
        if (empty($_SESSION[$key])) {
            header("Location: ../../html/sign_up_page/first_and_last_name.php");
            exit;
        }
    }
    if (($_SESSION['signup_verified'] ?? false) !== true) {
        header("Location: ../../html/sign_up_page/user_email_and_phone.php");
        exit;
    }

    $user_location = trim(($_SESSION['long_and_lat'] ?? '') . " , " . ($_SESSION['city'] ?? '') . " , " . ($_SESSION['location'] ?? ''), ' ,');

    $sql = "INSERT INTO user_table (first_name, last_name, user_name, user_email, user_password, user_phone, user_address, user_national_id, user_chapa_api_key, date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, current_date())";
    $insert_user_into_table = mysqli_execute_query($connection, $sql, [
        $_SESSION['first_name'],
        $_SESSION['last_name'],
        $_SESSION['user_name'],
        $_SESSION['user_email'],
        $_SESSION['user_password'],   // already a password_hash() value
        $_SESSION['user_phone'],
        $user_location,
        $_SESSION['user_national_id'],
        ($_SESSION['user_chapa_api_key'] ?? '') !== '' ? $_SESSION['user_chapa_api_key'] : null,
    ]);

    // Clear the sign-up data (including the password hash) from the session.
    foreach (array_merge($required, ['user_chapa_api_key', 'signup_verified', 'verify_attempts', 'long_and_lat', 'city', 'location']) as $key) {
        unset($_SESSION[$key]);
    }

    if($insert_user_into_table == true){
        header("Location: ../../html/sign_up_page/sign_up_successfull.php");
    }
?>
