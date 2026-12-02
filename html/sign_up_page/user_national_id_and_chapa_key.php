<?php
    include ("../../php/connection.php");
    session_start();
    require_once __DIR__ . '/../../php/lib/view.php';

    auth_start('Verify your identity', 'Your national ID keeps the marketplace trustworthy. Sellers can add a Chapa key to receive payments.', 6, 'house_with_orange_lights.jpeg');
    alerts_from_query([
        'user_national_id_already_exists' => ['error', 'An account with that national ID already exists.'],
    ]);
?>
                <form class="form-grid" action="../../php/sign_up_page/user_national_id_and_chapa_key.php" method="post"><?= csrf_field() ?>
                    <div class="field">
                        <label for="user_national_id">National ID number</label>
                        <input id="user_national_id" type="text" name="user_national_id" inputmode="numeric" pattern="[0-9]{6,20}" required autofocus>
                    </div>
                    <div class="field">
                        <label for="user_chapa_api_key">Chapa public key <span class="muted">(optional, for sellers)</span></label>
                        <input id="user_chapa_api_key" type="text" name="user_chapa_api_key" autocomplete="off" placeholder="CHAPUBK-…">
                    </div>
                    <button class="btn" type="submit" name="next_5" style="justify-self: start; margin-top: 8px;">Continue <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></button>
                </form>

                <p class="muted" style="margin-top: 22px; font-size: .9rem;">Already have an account? <a class="accent" href="../log_in_page.php">Log in</a></p>
<?php auth_end(); ?>
