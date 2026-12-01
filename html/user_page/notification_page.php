<?php
    include ("../../php/connection.php");
    session_start();
    require_once __DIR__ . '/../../php/lib/auth.php';
    require_once __DIR__ . '/../../php/lib/view.php';
    $user_id = require_login();
    $user = current_user_row($connection);

    $reviews = mysqli_fetch_all(mysqli_execute_query(
        $connection,
        'SELECT r.*, u.user_id AS author_id, u.user_name, u.user_image, h.house_name
           FROM house_review r
           LEFT JOIN user_table u ON u.user_id = r.from_user_id
           LEFT JOIN house_table h ON h.house_id = r.house_id
          WHERE r.to_user_id = ?
          ORDER BY r.id DESC',
        [$user_id]
    ), MYSQLI_ASSOC);

    // Opening the page marks your reviews as read.
    mysqli_execute_query($connection, "UPDATE house_review SET viewed = '1' WHERE to_user_id = ?", [$user_id]);
    $_SESSION['number_of_notifications'] = 0;

    member_start($connection, $user, 'notifications', 'Notifications', 'Reviews people left on your homes.');
?>
            <div class="panel" data-reveal>
                <?php if ($reviews): ?>
                    <?php foreach ($reviews as $review): ?>
                        <div class="review">
                            <a href="<?= e(app_url('html/view_page/profile_view_page.php?user_id=' . (int) $review['author_id'])) ?>" aria-label="<?= e($review['user_name'] ?? 'Member') ?>'s profile">
                                <img src="<?= e(upload_url($review['user_image'] ?? '', 'user_profile_icon.png')) ?>" alt="" width="40" height="40">
                            </a>
                            <div style="flex: 1;">
                                <div class="row row--between">
                                    <strong><?= e($review['user_name'] ?? 'Former member') ?><?php if (!$review['viewed']): ?> <span class="badge">new</span><?php endif; ?></strong>
                                    <span class="muted" style="font-size: .8rem;"><?= e($review['date']) ?></span>
                                </div>
                                <p><?= e($review['house_review']) ?></p>
                                <a class="link-arrow" style="font-size: .85rem;" href="<?= e(app_url('html/view_page/view_page.php?house_id=' . (int) $review['house_id'])) ?>"><?= e($review['house_name'] ?? 'Removed listing') ?> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state" style="border: 0;"><i class="fa-regular fa-bell" aria-hidden="true"></i><p>You're all caught up.</p></div>
                <?php endif; ?>
            </div>
<?php member_end(); ?>
