<?php
    include ("../php/connection.php");
    session_start();
    require_once __DIR__ . '/../php/lib/view.php';

    auth_start('Welcome back', 'Log in to save homes, chat with owners and manage your listings.', null, 'house_with_blue_swimming_pool.webp', 'Member login');
    alerts_from_query([
        'account_created' => ['success', 'Account created. You can log in now.'],
        'invalid_inputs'  => ['error', 'Invalid user name or password.'],
    ]);
?>
                <form class="form-grid" action="../php/log_in_page/log_in_page.php" method="post"><?= csrf_field() ?>
                    <div class="field">
                        <label for="user_name">User name</label>
                        <div class="input-icon">
                            <i class="fa-solid fa-user" aria-hidden="true"></i>
                            <input id="user_name" type="text" name="user_name" autocomplete="username" required autofocus>
                        </div>
                    </div>
                    <div class="field">
                        <label for="password">Password</label>
                        <div class="input-icon">
                            <i class="fa-solid fa-lock" aria-hidden="true"></i>
                            <input id="password" type="password" name="user_password" autocomplete="current-password" required>
                            <button class="toggle" type="button" data-toggle-password="password" aria-label="Show password" aria-pressed="false"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                        </div>
                    </div>
                    <button class="btn" type="submit" name="log_in" style="justify-self: start; margin-top: 8px;">Log in <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></button>
                </form>
                <p class="muted" style="margin-top: 22px; font-size: .9rem;">New to EthioHomes? <a class="accent" href="sign_up_page/first_and_last_name.php">Create an account</a></p>
<?php auth_end(); ?>
