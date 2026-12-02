<?php
    include ("../../php/connection.php");
    session_start();
    require_once __DIR__ . '/../../php/lib/auth.php';
    require_once __DIR__ . '/../../php/lib/view.php';
    require_once __DIR__ . '/../../php/lib/payments.php';
    $buyer_id = require_login();
    $user = current_user_row($connection);

/** Small card summarising the home being paid for. */
function payment_summary(array $house): void
{
    $for_sale = (int) $house['buy_or_sale'] === 1;
    ?>
    <div class="row" style="flex-wrap: nowrap; gap: 16px; padding: 14px; border-radius: 14px; background: var(--surface-2); margin-bottom: 22px;">
        <img class="thumb" src="<?= e(upload_url($house['house_image'])) ?>" alt="" width="96" height="72" style="width: 96px; height: 72px;">
        <div>
            <strong><?= e($house['house_name']) ?></strong>
            <p class="muted" style="font-size: .85rem;"><?= e($house['house_location']) ?> · <?= $for_sale ? 'Purchase' : 'Monthly rent' ?></p>
            <p class="accent" style="font-weight: 700;">ETB <?= e(format_price($house['house_price'])) ?></p>
        </div>
    </div>
    <?php
}

    $house_id = (int) ($_GET['house_id'] ?? $_SESSION['house_id'] ?? 0);
    $house = mysqli_fetch_assoc(mysqli_execute_query($connection, 'SELECT * FROM house_table WHERE house_id = ?', [$house_id]));

    auth_start('Checkout', 'Confirm your details. You will pay securely on Chapa.', null, 'house_with_car.webp', 'Secure payment');

    if (!$house) {
        alert('error', 'This home is no longer available.');
        echo '<a class="btn" style="margin-top: 18px;" href="' . e(app_url('html/explore_page/all_property_page.php')) . '">Browse homes <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></a>';
    } elseif ((int) $house['user_id'] === $buyer_id) {
        alert('info', 'This is your own listing.');
    } else {
        payment_summary($house);
?>
                <form class="form-grid" action="confirm_payment_page.php?house_id=<?= (int) $house['house_id'] ?>" method="post"><?= csrf_field() ?>
                    <div class="form-grid form-grid--2">
                        <div class="field"><label for="first_name">First name</label><input id="first_name" type="text" name="first_name" value="<?= e($user['first_name']) ?>" autocomplete="given-name" required></div>
                        <div class="field"><label for="last_name">Last name</label><input id="last_name" type="text" name="last_name" value="<?= e($user['last_name']) ?>" autocomplete="family-name" required></div>
                    </div>
                    <div class="field"><label for="email">Email for the receipt</label><input id="email" type="email" name="email" value="<?= e($user['user_email']) ?>" autocomplete="email" required></div>
                    <button class="btn" type="submit" name="continue" style="justify-self: start; margin-top: 8px;">Review payment <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></button>
                </form>
                <p class="muted row" style="margin-top: 20px; font-size: .82rem;"><i class="fa-solid fa-lock accent" aria-hidden="true"></i> Payments are processed by <img src="<?= e(asset_url('chapa_logo.webp')) ?>" alt="Chapa" height="18" style="height: 18px; width: auto;"></p>
<?php
    }
    auth_end();
