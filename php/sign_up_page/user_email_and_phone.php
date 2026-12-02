<?php
    require_once __DIR__ . '/../lib/mailer.php';
    require_once __DIR__ . '/../lib/payments.php';

    use PHPMailer\PHPMailer\Exception;

    include ("../connection.php");
    session_start();
    verify_csrf();

    $back = "../../html/sign_up_page/user_email_and_phone.php";


    if(isset($_POST['next_3'])){
        if(!isset($_SESSION['user_name'], $_SESSION['user_password'])){
            header("Location: ../../html/sign_up_page/first_and_last_name.php");
            exit;
        }

        $user_email = trim((string) ($_POST['user_email'] ?? ''));
        $user_phone = preg_replace('/[^0-9+]/', '', (string) ($_POST['user_phone'] ?? ''));

        if(!filter_var($user_email, FILTER_VALIDATE_EMAIL) || strlen($user_phone) < 9){
            header("Location: $back?invalid_contact");
            exit;
        }

        $sql = "SELECT 1 FROM user_table WHERE user_email = ?";
        if(mysqli_num_rows(mysqli_execute_query($connection, $sql, [$user_email])) > 0){
            header("Location: $back?email_already_exists");
            exit;
        }
        $sql_2 = "SELECT 1 FROM user_table WHERE user_phone = ?";
        if(mysqli_num_rows(mysqli_execute_query($connection, $sql_2, [$user_phone])) > 0){
            header("Location: $back?phone_already_exists");
            exit;
        }

        $_SESSION['user_email'] = $user_email;
        $_SESSION['user_phone'] = $user_phone;
        $_SESSION['signup_verified'] = false;
        $_SESSION['verify_attempts'] = 0;
        $_SESSION['demo_codes'] = [];

        // Fresh random codes for every attempt.
        $email_code = (string) random_int(100000, 999999);
        $sms_code = (string) random_int(100000, 999999);
        $_SESSION['email_verification_code'] = $email_code;
        $_SESSION['sms_verification_code'] = $sms_code;


        /*----------------------------***Email_verification_sending***------------------------------*/
        $email_sent = false;
        if(env('MAIL_USERNAME')){
            try {
                $mail = make_mailer();
                $mail->addAddress($user_email);
                $mail->isHTML(true);
                $mail->Subject = 'Your EthioHomes verification code';
                $mail->Body    = '<p>Your verification code is: <b style="font-size: 30px;">' . $email_code . '</b></p>';
                $mail->AltBody = 'Your verification code is: ' . $email_code;
                $mail->send();
                $email_sent = true;
            } catch (Exception $e) {
                error_log('Verification email failed: ' . $e->getMessage());
            }
        }
        if(!$email_sent){
            if(!demo_mode()){
                header("Location: $back?email_verification_code_sending_failed");
                exit;
            }
            $_SESSION['demo_codes']['email'] = $email_code;
        }


        /*----------------------------***Phone_verification_sending***------------------------------*/
        $user_full_name = trim(($_SESSION['first_name'] ?? '') . " " . ($_SESSION['last_name'] ?? ''));
        $sms_sent = send_sms($user_phone, "Hi " . $user_full_name . ", your EthioHomes verification code is " . $sms_code);
        if(!$sms_sent){
            if(!demo_mode()){
                header("Location: $back?phone_verification_code_sending_failed");
                exit;
            }
            $_SESSION['demo_codes']['sms'] = $sms_code;
        }

        header("Location: ../../html/sign_up_page/verify_email_and_phone.php");
    }
?>
