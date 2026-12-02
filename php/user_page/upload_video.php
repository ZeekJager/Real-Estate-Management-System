<?php
    include ("../connection.php");
    session_start();
    verify_csrf();
    require_once __DIR__ . '/../lib/auth.php';
    require_login();
    require_once __DIR__ . '/../lib/uploads.php';

    $user_id = $_SESSION['user_id'];


    if(isset($_POST['upload'])){
        $file_name = store_upload($_FILES['video'] ?? null, 'video');
        if($file_name === null){
            header("Location: ../../html/user_page/post_page.php?upload_failed");
            exit;
        }

        $video_title = $_POST['video_title'];


        $sql = "INSERT INTO post_table (user_id, video_title, video) VALUES (?, ?, ?)";
        $insert_post_into_table = mysqli_execute_query($connection, $sql, [$user_id, $video_title, $file_name]);


        if($insert_post_into_table == true){
            header("Location: ../../html/user_page/post_page.php?video_uploaded");
        }
    }
?>