<?php
    include ("../../php/connection.php");
    session_start();
    require_once __DIR__ . '/../../php/lib/view.php';

    auth_start('Create your account', 'Start with your name as it appears on your national ID.', 1, 'house_with_orange_lights.jpeg');

?>
                <form class="form-grid" action="../../php/sign_up_page/first_and_last_name.php" method="post"><?= csrf_field() ?>
                    <div class="form-grid form-grid--2">
                    <div class="field">
                        <label for="first_name">First name</label>
                        <input id="first_name" type="text" name="first_name" autocomplete="given-name" required autofocus>
                    </div>
                    <div class="field">
                        <label for="last_name">Last name</label>
                        <input id="last_name" type="text" name="last_name" autocomplete="family-name" required>
                    </div>
                    </div>
                    <button class="btn" type="submit" name="next_1" style="justify-self: start; margin-top: 8px;">Continue <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></button>
                </form>

                <p class="muted" style="margin-top: 22px; font-size: .9rem;">Already have an account? <a class="accent" href="../log_in_page.php">Log in</a></p>
<?php auth_end(); ?>
