<?php
    include ("../../php/connection.php");
    session_start();
    require_once __DIR__ . '/../../php/lib/auth.php';
    require_once __DIR__ . '/../../php/lib/view.php';
    $user_id = require_login();
    $user = current_user_row($connection);

    $filter = $listing_filter ?? ($_GET['type'] ?? 'all');
    $where = 'user_id = ?';
    $params = [$user_id];
    if ($filter === 'sale' || $filter === 'rent') {
        $where .= ' AND buy_or_sale = ?';
        $params[] = $filter === 'sale' ? 1 : 0;
    }
    $houses = mysqli_fetch_all(mysqli_execute_query(
        $connection,
        "SELECT * FROM house_table WHERE $where ORDER BY house_id DESC",
        $params
    ), MYSQLI_ASSOC);

    member_start($connection, $user, 'listings', 'My listings', 'Edit, review or remove the homes you have listed.',
        '<a class="btn" href="upload_page.php">List a home <span class="btn__icon"><i class="fa-solid fa-plus" aria-hidden="true"></i></span></a>');
?>
            <?php alerts_from_query(['house_deleted' => ['success', 'Listing deleted.']]); ?>

            <div class="toolbar" style="margin-top: 16px;">
                <nav class="tabs" aria-label="Filter listings">
                    <a href="houses_page.php"<?= $filter === 'all' ? ' aria-current="page"' : '' ?>>All</a>
                    <a href="houses_for_sale.php"<?= $filter === 'sale' ? ' aria-current="page"' : '' ?>>For sale</a>
                    <a href="houses_for_rent.php"<?= $filter === 'rent' ? ' aria-current="page"' : '' ?>>For rent</a>
                </nav>
                <span class="muted"><?= count($houses) ?> listing<?= count($houses) === 1 ? '' : 's' ?></span>
            </div>

            <?php if ($houses): ?>
                <div class="panel table-wrap" data-reveal>
                    <table class="table">
                        <thead>
                            <tr><th scope="col">Home</th><th scope="col">Type</th><th scope="col">Price (ETB)</th><th scope="col">Rating</th><th scope="col">Listed</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($houses as $house):
                                $kind = (int) $house['buy_or_sale'] === 1 ? 'buy' : 'rent'; ?>
                                <tr>
                                    <td>
                                        <a class="row" href="<?= e(app_url('html/view_page/view_page.php?house_id=' . (int) $house['house_id'])) ?>" style="flex-wrap: nowrap;">
                                            <img class="thumb" src="<?= e(upload_url($house['house_image'])) ?>" alt="" loading="lazy" width="64" height="48">
                                            <span><strong><?= e($house['house_name']) ?></strong><br><span class="muted" style="font-size: .82rem;"><?= e($house['house_location']) ?></span></span>
                                        </a>
                                    </td>
                                    <td><span class="chip<?= $kind === 'buy' ? ' chip--accent' : '' ?>"><?= $kind === 'buy' ? 'Sale' : 'Rent' ?></span></td>
                                    <td><?= e(format_price($house['house_price'])) ?></td>
                                    <td><i class="fa-solid fa-star" style="color: var(--oak);" aria-hidden="true"></i> <?= e(number_format((float) $house['house_rating'], 1)) ?></td>
                                    <td class="muted"><?= e($house['date']) ?></td>
                                    <td>
                                        <div class="row" style="justify-content: flex-end; flex-wrap: nowrap;">
                                            <a class="icon-btn" href="<?= e(app_url('php/user_page/update_' . $kind . '_house.php?house_id=' . (int) $house['house_id'])) ?>" aria-label="Edit <?= e($house['house_name']) ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                                            <form method="post" action="<?= e(app_url('php/user_page/delete_' . $kind . '_house.php?house_id=' . (int) $house['house_id'])) ?>" onsubmit="return confirm('Delete this listing? This cannot be undone.');"><?= csrf_field() ?><button class="icon-btn" type="submit" aria-label="Delete <?= e($house['house_name']) ?>"><i class="fa-solid fa-trash" aria-hidden="true"></i></button></form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state" data-reveal>
                    <i class="fa-solid fa-house-circle-exclamation" aria-hidden="true"></i>
                    <p>You have no listings here yet.</p>
                    <p style="margin-top: 16px;"><a class="btn" href="upload_page.php">List your first home <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></a></p>
                </div>
            <?php endif; ?>
<?php member_end(); ?>
