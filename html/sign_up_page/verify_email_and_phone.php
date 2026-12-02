<?php
    include ("../../php/connection.php");
    session_start();
    require_once __DIR__ . '/../../php/lib/view.php';

    auth_start('Verify it\'s you', 'Enter the 6-digit codes we sent to your email and phone.', 4, 'house_with_orange_lights.jpeg');
    alerts_from_query([
        'invalid_verification_code' => ['error', 'Those codes don\'t match. Check them and try again.'],
    ]);

    // Demo mode only: email/SMS are not configured, so show the codes here.
    $demo_codes = $_SESSION['demo_codes'] ?? [];
    if ($demo_codes) {
        $parts = [];
        if (isset($demo_codes['email'])) { $parts[] = 'email code ' . $demo_codes['email']; }
        if (isset($demo_codes['sms'])) { $parts[] = 'SMS code ' . $demo_codes['sms']; }
        alert('info', 'Demo mode: ' . implode(', ', $parts) . '.');
    }
?>
                <form class="form-grid" action="../../php/sign_up_page/verify_email_and_phone.php" method="post"><?= csrf_field() ?>
                    <div class="field">
                        <label for="email_code">Email code</label>
                        <input id="email_code" type="text" name="email_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required autofocus>
                    </div>
                    <div class="field">
                        <label for="sms_code">SMS code</label>
                        <input id="sms_code" type="text" name="sms_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required>
                    </div>
                    <button class="btn" type="submit" name="next_code" style="justify-self: start; margin-top: 8px;">Continue <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></button>
                </form>

                <p class="muted" style="margin-top: 22px; font-size: .9rem;">Already have an account? <a class="accent" href="../log_in_page.php">Log in</a></p>
<?php auth_end(); ?>
