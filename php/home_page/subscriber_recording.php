<?php
    include ("../connection.php");
    session_start();
    verify_csrf();

    if(isset($_POST['subscribe'])){
        $subscriber_email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
        if(!$subscriber_email){
            header("Location: ../../html/index.php?subscribtion_failed");
            exit;
        }

        // subscriber_email is UNIQUE, so INSERT IGNORE tells us whether it was new.
        $sql = "INSERT IGNORE INTO subscriber_table (subscriber_email) VALUES (?)";
        mysqli_execute_query($connection, $sql, [$subscriber_email]);
        header("Location: ../../html/index.php?" . (mysqli_affected_rows($connection) > 0 ? "subscribed" : "email_exists"));
    }
?>
