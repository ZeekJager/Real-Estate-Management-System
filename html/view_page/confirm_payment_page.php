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

    $house_id = (int) ($_GET['house_id'] ?? 0);
    $house = mysqli_fetch_assoc(mysqli_execute_query($connection, 'SELECT * FROM house_table WHERE house_id = ?', [$house_id]));

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$house || (int) $house['user_id'] === $buyer_id) {
        header('Location: payment_page.php?house_id=' . $house_id);
        exit;
    }

    verify_csrf();

    // The amount always comes from the database, never from the browser.
    $tx_ref = new_tx_ref();
    $_SESSION['pending_payment'] = [
        'tx_ref'   => $tx_ref,
        'house_id' => (int) $house['house_id'],
        'amount'   => (int) $house['house_price'],
        'buyer_id' => $buyer_id,
    ];

    $first_name = trim((string) ($_POST['first_name'] ?? ''));
    $last_name = trim((string) ($_POST['last_name'] ?? ''));
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL) ?: $user['user_email'];
    $public_key = chapa_public_key();
    $return_url = absolute_url('html/view_page/successfull_payment_page.php?tx_ref=' . $tx_ref);

    auth_start('Review and pay', 'Check the details below, then continue to Chapa to pay.', null, 'house_with_car.webp', 'Secure payment');
    payment_summary($house);
?>
                <dl class="stack" style="margin-bottom: 22px; font-size: .92rem;">
                    <div class="row row--between"><dt class="muted">Payer</dt><dd><?= e(trim($first_name . ' ' . $last_name)) ?></dd></div>
                    <div class="row row--between"><dt class="muted">Receipt to</dt><dd><?= e($email) ?></dd></div>
                    <div class="row row--between"><dt class="muted">Reference</dt><dd><code><?= e($tx_ref) ?></code></dd></div>
                </dl>

                <?php if ($public_key): ?>
                    <form method="post" action="https://api.chapa.co/v1/hosted/pay">
                        <input type="hidden" name="public_key" value="<?= e($public_key) ?>">
                        <input type="hidden" name="tx_ref" value="<?= e($tx_ref) ?>">
                        <input type="hidden" name="amount" value="<?= (int) $house['house_price'] ?>">
                        <input type="hidden" name="currency" value="ETB">
                        <input type="hidden" name="email" value="<?= e($email) ?>">
                        <input type="hidden" name="first_name" value="<?= e($first_name) ?>">
                        <input type="hidden" name="last_name" value="<?= e($last_name) ?>">
                        <input type="hidden" name="title" value="EthioHomes">
                        <input type="hidden" name="description" value="<?= e('Payment for ' . $house['house_name']) ?>">
                        <input type="hidden" name="logo" value="<?= e(absolute_url('assets/logo.png')) ?>">
                        <input type="hidden" name="callback_url" value="<?= e($return_url) ?>">
                        <input type="hidden" name="return_url" value="<?= e($return_url) ?>">
                        <button class="btn" type="submit">Pay ETB <?= e(format_price($house['house_price'])) ?> with Chapa <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></button>
                    </form>
                <?php elseif (demo_mode()): ?>
                    <?php alert('info', 'Demo mode: Chapa is not configured, so this payment is simulated.'); ?>
                    <a class="btn" style="margin-top: 16px;" href="<?= e($return_url) ?>">Simulate payment <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></a>
                <?php else: ?>
                    <?php alert('error', 'Online payments are not configured yet. Please contact the owner directly.'); ?>
                <?php endif; ?>
                <p style="margin-top: 18px;"><a class="muted" href="<?= e(app_url('html/view_page/view_page.php?house_id=' . (int) $house['house_id'])) ?>">Cancel</a></p>
<?php auth_end(); ?>
