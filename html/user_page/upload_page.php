<?php
    include ("../../php/connection.php");
    session_start();
    require_once __DIR__ . '/../../php/lib/auth.php';
    require_once __DIR__ . '/../../php/lib/view.php';
    $user_id = require_login();
    $user = current_user_row($connection);

    /** @var array<string, mixed> $house  The listing fields are shared with the edit form. */
    $house = [];
    member_start($connection, $user, 'upload', 'List a home', 'Add photos and details. Your listing goes live straight away.');
?>
            <div style="max-width: 760px;">
                <?php alerts_from_query([
                    'house_uploaded' => ['success', 'Your home is listed!'],
                    'upload_failed'  => ['error', 'Upload failed: choose a JPG, PNG, WebP or GIF image up to 5 MB.'],
                ]); ?>
                <form class="panel form-grid" style="margin-top: 16px;" action="../../php/user_page/upload_house.php" method="post" enctype="multipart/form-data" data-reveal><?= csrf_field() ?>
                    <label class="file-drop">
                        <i class="fa-solid fa-image" aria-hidden="true"></i>
                        <strong>Cover photo</strong>
                        <span class="muted" data-file-name="JPG, PNG, WebP or GIF · max 5 MB">JPG, PNG, WebP or GIF · max 5 MB</span>
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" required>
                    </label>
                    <fieldset style="border: 0;">
                        <legend class="field" style="margin-bottom: 8px;"><span style="font-size: .82rem; font-weight: 600; color: var(--muted);">Listing type</span></legend>
                        <div class="radio-pills">
                            <label><input type="radio" name="sale" value="1" required checked><span><i class="fa-solid fa-tag" aria-hidden="true"></i> For sale</span></label>
                            <label><input type="radio" name="sale" value="0"><span><i class="fa-solid fa-key" aria-hidden="true"></i> For rent</span></label>
                        </div>
                    </fieldset>
                    <div class="field"><label for="house_name">Title</label><input id="house_name" type="text" name="house_name" maxlength="100" placeholder="e.g. Modern villa with garden" value="<?= e($house['house_name'] ?? '') ?>" required></div>
                    <div class="form-grid form-grid--2">
                        <div class="field"><label for="house_price">Price (ETB)</label><input id="house_price" type="number" name="house_price" min="0" step="1" value="<?= e($house['house_price'] ?? '') ?>" required></div>
                        <div class="field"><label for="house_location">Location</label><input id="house_location" type="text" name="house_location" maxlength="100" placeholder="Neighbourhood, city" value="<?= e($house['house_location'] ?? '') ?>" required></div>
                    </div>
                    <div class="form-grid" style="grid-template-columns: repeat(3, 1fr);">
                        <div class="field"><label for="house_bedroom">Bedrooms</label><input id="house_bedroom" type="number" name="house_bedroom" min="0" value="<?= e($house['house_bedroom'] ?? '') ?>" required></div>
                        <div class="field"><label for="house_bathroom">Bathrooms</label><input id="house_bathroom" type="number" name="house_bathroom" min="0" value="<?= e($house['house_bathroom'] ?? '') ?>" required></div>
                        <div class="field"><label for="house_area">Area (m²)</label><input id="house_area" type="number" name="house_area" min="0" value="<?= e($house['house_area'] ?? '') ?>" required></div>
                    </div>
                    <div class="row">
                        <button class="btn" type="submit" name="upload">Publish listing <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></button>
                        <button class="btn btn--ghost btn--plain" type="reset">Clear</button>
                    </div>
                </form>
            </div>
<?php member_end(); ?>
