<?php
    require_once __DIR__ . '/../config.php';
    session_start();
    verify_csrf();

    const MAX_VERIFY_ATTEMPTS = 5;

    /** The visitor's public IP, preferring proxy headers only when they hold a public address. */
    function get_IP_address(){
        foreach (array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR') as $key){
            if (array_key_exists($key, $_SERVER) === true){
                foreach (explode(',', $_SERVER[$key]) as $IPaddress){
                    $IPaddress = trim($IPaddress);
                    if (filter_var($IPaddress, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $IPaddress;
                    }
                }
            }
        }
        return '';
    }


    if(isset($_POST['next_code'])){
        if(!isset($_SESSION['email_verification_code'], $_SESSION['sms_verification_code'])){
            header("Location: ../../html/sign_up_page/user_email_and_phone.php");
            exit;
        }

        $_SESSION['verify_attempts'] = ($_SESSION['verify_attempts'] ?? 0) + 1;
        if($_SESSION['verify_attempts'] > MAX_VERIFY_ATTEMPTS){
            // Too many guesses: throw the codes away and start this step again.
            unset($_SESSION['email_verification_code'], $_SESSION['sms_verification_code'], $_SESSION['demo_codes']);
            header("Location: ../../html/sign_up_page/user_email_and_phone.php?too_many_attempts");
            exit;
        }

        $email_code = trim((string) ($_POST['email_code'] ?? ''));
        $sms_code = trim((string) ($_POST['sms_code'] ?? ''));

        if(hash_equals($_SESSION['email_verification_code'], $email_code) && hash_equals($_SESSION['sms_verification_code'], $sms_code)){
            $_SESSION['signup_verified'] = true;
            unset($_SESSION['email_verification_code'], $_SESSION['sms_verification_code'], $_SESSION['demo_codes']);

            // Approximate location from the IP address (best effort, short timeout).
            $ip = get_IP_address();
            $context = stream_context_create(['http' => ['timeout' => 4]]);
            $location_access = @file_get_contents("http://ip-api.com/json/" . rawurlencode($ip), false, $context);
            $location_decode = $location_access ? json_decode($location_access) : null;
            if($location_decode && ($location_decode->status ?? '') === 'success'){
                $_SESSION['long_and_lat'] = "Longitude: " . $location_decode->lon . " and Latitude: " . $location_decode->lat;
                $_SESSION['city'] = $location_decode->city;
                $_SESSION['location'] = $location_decode->region . " , " . $location_decode->country;
            } else {
                $_SESSION['long_and_lat'] = '';
                $_SESSION['city'] = '';
                $_SESSION['location'] = '';
            }

            header("Location: ../../html/sign_up_page/user_ip_address_and_location.php");
        }
        else{
            header("Location: ../../html/sign_up_page/verify_email_and_phone.php?invalid_verification_code");
        }
    }
?>
