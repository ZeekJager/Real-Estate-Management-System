<?php
    include ("../../php/connection.php");
    session_start();
    require_once __DIR__ . '/../../php/lib/view.php';

    auth_start('How can we reach you?', 'We send a verification code to your email and phone.', 3, 'house_with_orange_lights.webp');
    alerts_from_query([
        'email_already_exists'                    => ['error', 'An account with that email already exists.'],
        'phone_already_exists'                    => ['error', 'An account with that phone number already exists.'],
        'email_verification_code_sending_failed'  => ['error', 'We could not send the email code. Check the address and try again.'],
        'phone_verification_code_sending_failed'  => ['error', 'We could not send the SMS code. Check the number and try again.'],
        'invalid_contact'                         => ['error', 'Enter a valid email address and phone number.'],
        'too_many_attempts'                       => ['error', 'Too many wrong codes. We\'ll send you new ones.'],
    ]);
?>
                <form class="form-grid" action="../../php/sign_up_page/user_email_and_phone.php" method="post"><?= csrf_field() ?>
                    <div class="field">
                        <label for="user_email">Email</label>
                        <input id="user_email" type="email" name="user_email" autocomplete="email" required autofocus>
                    </div>
                    <div class="field">
                        <label for="user_phone">Phone number</label>
                        <input id="user_phone" type="tel" name="user_phone" autocomplete="tel" inputmode="tel" pattern="[0-9+ ]{9,15}" placeholder="09xx xxx xxx" required>
                    </div>
                    <button class="btn" type="submit" name="next_3" style="justify-self: start; margin-top: 8px;">Continue <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></button>
                </form>

                <p class="muted" style="margin-top: 22px; font-size: .9rem;">Already have an account? <a class="accent" href="../log_in_page.php">Log in</a></p>
<?php auth_end(); ?>
