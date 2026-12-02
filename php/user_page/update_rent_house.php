<?php
    include ("../connection.php");
    session_start();
    require_once __DIR__ . '/../lib/auth.php';
    require_once __DIR__ . '/../lib/view.php';
    $user_id = require_login();
    $user = current_user_row($connection);

    $house_id = (int) ($_GET['house_id'] ?? 0);
    $updated = false;

    if (isset($_POST['update'])) {
        verify_csrf();
        $sql_1 = "UPDATE house_table SET house_name = ?, house_price = ?, house_location = ?, house_bedroom = ?, house_bathroom = ?, house_area = ? WHERE buy_or_sale = '0' AND house_id = ? AND user_id = ?";
        $updated = (bool) mysqli_execute_query($connection, $sql_1, [
            $_POST['house_name'] ?? '',
            (int) str_replace(',', '', (string) ($_POST['house_price'] ?? 0)),
            $_POST['house_location'] ?? '',
            (int) ($_POST['house_bedroom'] ?? 0),
            (int) ($_POST['house_bathroom'] ?? 0),
            (int) ($_POST['house_area'] ?? 0),
            $house_id,
            $user_id,
        ]);
    }

    // Only the owner can open the edit form.
    $sql = "SELECT * FROM house_table WHERE buy_or_sale = '0' AND house_id = ? AND user_id = ?";
    $house = mysqli_fetch_assoc(mysqli_execute_query($connection, $sql, [$house_id, $user_id]));
    if (!$house) {
        header("Location: ../../html/user_page/houses_page.php");
        exit;
    }

    member_start($connection, $user, 'listings', 'Edit listing', $house['house_name'],
        '<a class="btn btn--ghost btn--plain" href="../../html/user_page/houses_for_rent.php">Back to listings</a>');
?>
            <div style="max-width: 760px;">
                <?php if ($updated) { alert('success', 'Listing updated.'); } ?>
                <form class="panel form-grid" style="margin-top: 16px;" action="" method="post" data-reveal><?= csrf_field() ?>
                    <div class="row" style="flex-wrap: nowrap; gap: 16px;">
                        <img class="thumb" src="<?= e(upload_url($house['house_image'])) ?>" alt="" width="96" height="72" style="width: 96px; height: 72px;">
                        <a class="link-arrow" href="<?= e(app_url('html/view_page/view_page.php?house_id=' . $house_id)) ?>">View public page <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                    </div>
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
                        <button class="btn" type="submit" name="update">Save changes <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></button>
                        <button class="btn btn--ghost btn--plain" type="reset">Reset</button>
                    </div>
                </form>
            </div>
<?php member_end(); ?>
