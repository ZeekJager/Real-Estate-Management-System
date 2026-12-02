<?php
    include ("../../php/connection.php");
    session_start();
    require_once __DIR__ . '/../../php/lib/view.php';

    $city = $_SESSION['city'] ?? '';
    $region = $_SESSION['location'] ?? '';
    $coordinates = $_SESSION['long_and_lat'] ?? '';

    auth_start('Confirm your location', 'We use your approximate location to show nearby homes. It comes from your internet connection.', 5);
?>
                <form class="form-grid" action="../../php/sign_up_page/user_ip_address_and_location.php" method="post"><?= csrf_field() ?>
                    <div class="panel" style="padding: 18px;">
                        <p><i class="fa-solid fa-location-dot accent" aria-hidden="true"></i> <strong><?= e(trim($city . ', ' . $region, ' ,') ?: 'Location unavailable') ?></strong></p>
                        <p class="muted" style="font-size: .88rem; margin-top: 6px;"><?= e($coordinates ?: 'We could not detect coordinates for this connection.') ?></p>
                    </div>
                    <button class="btn" type="submit" name="next_4" style="justify-self: start; margin-top: 8px;">Looks right <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></button>
                </form>
<?php auth_end(); ?>
