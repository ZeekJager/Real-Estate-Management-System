<?php
    include ("../../php/connection.php");
    session_start();
    require_once __DIR__ . '/../../php/lib/auth.php';
    require_once __DIR__ . '/../../php/lib/view.php';
    $user_id = require_login();
    $user = current_user_row($connection);

    member_start($connection, $user, 'settings', 'Edit profile', 'Update your photo, contact details and password.');
?>
            <div style="max-width: 760px;">
                <?php alerts_from_query([
                    'account_updated'           => ['success', 'Your profile was updated.'],
                    'upload_failed'             => ['error', 'Upload failed: choose a JPG, PNG, WebP or GIF image up to 5 MB.'],
                    'password_length_too_short' => ['error', 'Your new password needs at least 8 characters.'],
                ]); ?>
                <form class="panel form-grid" style="margin-top: 16px;" action="../../php/user_page/update_account.php" method="post" enctype="multipart/form-data" data-reveal><?= csrf_field() ?>
                    <div class="row" style="gap: 20px; flex-wrap: nowrap;">
                        <img src="<?= e(upload_url($user['user_image'], 'user_profile_icon.png')) ?>" alt="Current profile photo" width="96" height="96" style="width: 96px; height: 96px; border-radius: 50%; object-fit: cover; border: 2px solid var(--accent);">
                        <label class="file-drop" style="flex: 1;">
                            <i class="fa-solid fa-camera" aria-hidden="true"></i>
                            <span data-file-name="Change photo (JPG, PNG, WebP, GIF · max 5 MB)">Change photo (JPG, PNG, WebP, GIF · max 5 MB)</span>
                            <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                        </label>
                    </div>
                    <div class="form-grid form-grid--2">
                        <div class="field"><label for="user_name">User name</label><input id="user_name" type="text" name="user_name" value="<?= e($user['user_name']) ?>" autocomplete="username" required></div>
                        <div class="field"><label for="user_email">Email</label><input id="user_email" type="email" name="user_email" value="<?= e($user['user_email']) ?>" autocomplete="email" required></div>
                        <div class="field"><label for="user_phone_number">Phone</label><input id="user_phone_number" type="tel" name="user_phone_number" value="<?= e($user['user_phone']) ?>" autocomplete="tel" required></div>
                        <div class="field"><label for="user_address">Address</label><input id="user_address" type="text" name="user_address" value="<?= e($user['user_address']) ?>" autocomplete="street-address"></div>
                    </div>
                    <div class="field">
                        <label for="user_chapa_api_key">Chapa public key <span class="muted">(to receive payments)</span></label>
                        <input id="user_chapa_api_key" type="text" name="user_chapa_api_key" value="<?= e($user['user_chapa_api_key']) ?>" autocomplete="off">
                    </div>
                    <div class="field">
                        <label for="user_password">New password</label>
                        <div class="input-icon">
                            <i class="fa-solid fa-lock" aria-hidden="true"></i>
                            <input id="user_password" type="password" name="user_password" minlength="8" autocomplete="new-password" placeholder="Leave blank to keep your current password">
                            <button class="toggle" type="button" data-toggle-password="user_password" aria-label="Show password" aria-pressed="false"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                        </div>
                    </div>
                    <div class="row">
                        <button class="btn" type="submit" name="update">Save changes <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></button>
                        <button class="btn btn--ghost btn--plain" type="reset">Reset</button>
                    </div>
                </form>
            </div>
<?php member_end(); ?>
