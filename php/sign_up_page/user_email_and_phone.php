<?php
    require_once __DIR__ . '/../lib/mailer.php';

    use PHPMailer\PHPMailer\Exception;

    include ("../connection.php");
    session_start();
    

    if(isset($_POST['next_3'])){
        $user_email = $_POST['user_email'];
        $user_phone = $_POST['user_phone'];

        $sql = "SELECT * FROM user_table WHERE user_email = ?";
        $email_table = mysqli_execute_query($connection, $sql, [$user_email]);

        $sql_2 = "SELECT * FROM user_table WHERE user_phone = ?";
        $phone_table = mysqli_execute_query($connection, $sql_2, [$user_phone]);

        if(mysqli_num_rows($email_table) > 0){
            header("Location: ../../html/sign_up_page/user_email_and_phone.php?email_already_exists");
        }
        else if(mysqli_num_rows($phone_table) > 0){
            header("Location: ../../html/sign_up_page/user_email_and_phone.php?phone_already_exists");
        }
        else{
            $_SESSION['user_email'] = $_POST['user_email'];
            $_SESSION['user_phone'] = $_POST['user_phone'];


            /*----------------------------***Email_verification_sending***------------------------------*/
            try {
                $mail = make_mailer();
                $mail->addAddress($user_email);                                 //Add a recipient
            
                //Content
                $verification_code_1 = mt_rand(100000, 999999);
                $_SESSION['email_verification_code'] = $verification_code_1;
                $mail->isHTML(true);                                            //Set email format to HTML
                $mail->Subject = 'Email Verification';
                $mail->Body    = '<p>Your verification code is:- <b style="font-size: 30px;">'.$verification_code_1.'</b></p>';
            
                $mail->send();
            } catch (Exception $e) {
                header("Location: ../../html/sign_up_page/user_email_and_phone.php?email_verification_code_sending_failed");
            }




            /*----------------------------***Phone_verification_sending***------------------------------*/
            try{
                $user_full_name = $_SESSION['first_name']." ".$_SESSION['last_name'];
                // $verification_code = mt_rand(100000, 999999);
                $verification_code = 123456;
                $_SESSION['sms_verification_code'] = $verification_code;
                $message = "Hi there, ".$user_full_name." your verification code is:- ".$verification_code;
                send_sms($_POST['user_phone'], $message);
            }
            catch(Exception $e){
                // header("Location: ../../html/sign_up_page/user_email_and_phone.php?phone_verification_code_sending_failed");
            }
            

            header("Location: ../../html/sign_up_page/verify_email_and_phone.php");
        }
    }
?>