<?php
    include ("../../php/connection.php");
    session_start();
    require_once __DIR__ . '/../../php/lib/auth.php';
    require_once __DIR__ . '/../../php/lib/view.php';
    require_once __DIR__ . '/../../php/lib/payments.php';
    $buyer_id = require_login();
    $user = current_user_row($connection);

    $tx_ref = (string) ($_GET['tx_ref'] ?? '');
    $pending = $_SESSION['pending_payment'] ?? null;
    $ok = false;
    $message = 'We could not confirm this payment. If you were charged, contact us with your reference.';

    // Only the payment started in this session can be confirmed, and only once.
    if ($pending && hash_equals($pending['tx_ref'], $tx_ref) && $pending['buyer_id'] === $buyer_id) {
        $verified = chapa_public_key()
            ? chapa_verified_amount($tx_ref)
            : (demo_mode() ? (float) $pending['amount'] : null);

        if ($verified !== null && (int) round($verified) === $pending['amount']) {
            $house = mysqli_fetch_assoc(mysqli_execute_query($connection,
                'SELECT h.house_name, h.buy_or_sale, u.user_name FROM house_table h JOIN user_table u ON u.user_id = h.user_id WHERE h.house_id = ?',
                [$pending['house_id']]));
            if ($house && record_purchase($connection, $pending)) {
                $ok = true;
            } else {
                $message = 'This payment has already been recorded.';
            }
        } else {
            $message = 'Chapa has not confirmed this payment (yet). If you completed it, refresh this page in a minute.';
        }
        if ($ok) {
            unset($_SESSION['pending_payment']);
        }
    }

    auth_start($ok ? 'Payment complete' : 'Payment not confirmed', $ok ? 'Congratulations on your new place!' : 'Nothing was recorded.', null, 'woman_spreading_her_arm.webp', 'Checkout');
    if ($ok) {
?>
                <div class="alert alert--success" role="status" style="margin-bottom: 20px;"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                    You paid ETB <?= e(format_price($pending['amount'])) ?> to <?= e($house['user_name']) ?> for <?= e($house['house_name']) ?>.
                </div>
                <p class="muted" style="font-size: .88rem; margin-bottom: 20px;">Reference <code><?= e($tx_ref) ?></code></p>
                <div class="row">
                    <a class="btn" href="<?= e(app_url('html/user_page/dash_board_page.php')) ?>">Go to dashboard <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></a>
                    <a class="btn btn--ghost btn--plain" href="<?= e(app_url('html/view_page/chat_page.php')) ?>">Message the owner</a>
                </div>
<?php
    } else {
        alert('error', $message);
        echo '<a class="btn" style="margin-top: 18px;" href="' . e(app_url('html/explore_page/all_property_page.php')) . '">Back to homes <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></a>';
    }
    auth_end();
