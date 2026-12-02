<?php
    include ("../../php/connection.php");
    session_start();
    require_once __DIR__ . '/../../php/lib/view.php';

    auth_start('Choose your login', 'Pick a user name and a password of at least 8 characters.', 2, 'house_with_orange_lights.webp');
    alerts_from_query([
        'user_name_already_exists'  => ['error', 'That user name is taken. Try another.'],
        'password_length_too_short' => ['error', 'Your password needs at least 8 characters.'],
    ]);
?>
                <form class="form-grid" action="../../php/sign_up_page/user_name_and_password.php" method="post"><?= csrf_field() ?>
                    <div class="field">
                        <label for="user_name">User name</label>
                        <input id="user_name" type="text" name="user_name" autocomplete="username" required autofocus>
                    </div>
                    <div class="field">
                        <label for="user_password">Password</label>
                        <div class="input-icon">
                            <i class="fa-solid fa-lock" aria-hidden="true"></i>
                            <input id="user_password" type="password" name="user_password" minlength="8" autocomplete="new-password" required>
                            <button class="toggle" type="button" data-toggle-password="user_password" aria-label="Show password" aria-pressed="false"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                        </div>
                    </div>
                    <button class="btn" type="submit" name="next_2" style="justify-self: start; margin-top: 8px;">Continue <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></button>
                </form>

                <p class="muted" style="margin-top: 22px; font-size: .9rem;">Already have an account? <a class="accent" href="../log_in_page.php">Log in</a></p>
<?php auth_end(); ?>
