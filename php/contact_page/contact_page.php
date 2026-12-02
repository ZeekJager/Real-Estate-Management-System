<?php
    require_once __DIR__ . '/../lib/mailer.php';
    session_start();
    verify_csrf();

    use PHPMailer\PHPMailer\Exception;


    if(isset($_POST['send'])){
        $user_name = $_POST['user_name'];
        $email = $_POST['email'];
        $subject = $_POST['subject'];
        $message = $_POST['message'];
        $message_receiver = env('CONTACT_INBOX', env('MAIL_USERNAME', ''));


        /*----------------------------***Email sending***------------------------------*/
        try {
            $mail = make_mailer();

            //Recipients: send from the app's own account, reply goes to the visitor
            $mail->addAddress($message_receiver);
            $mail->addReplyTo($email, $user_name);

            //Content
            $mail->isHTML(false);
            $mail->Subject = $subject;
            $mail->Body    = $message;

            $mail->send();
            header("Location: ../../html/contact_page.php?message_sent");
        } catch (Exception $e) {
            header("Location: ../../html/contact_page.php?message_not_sent");
        }
    }
?>