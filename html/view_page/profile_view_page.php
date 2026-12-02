<?php
    include ("../../php/connection.php");
    session_start();
    require_once __DIR__ . '/../../php/lib/auth.php';
    require_once __DIR__ . '/../../php/lib/view.php';
    $from_user_id = require_login();
    $user = current_user_row($connection);

    $profile_id = (int) ($_GET['user_id'] ?? 0);
    // Only public fields: no email, phone, national id or payment keys.
    $profile = mysqli_fetch_assoc(mysqli_execute_query(
        $connection,
        'SELECT user_id, user_name, user_image, first_name, last_name, user_online, house_sold, house_rented, date FROM user_table WHERE user_id = ?',
        [$profile_id]
    ));
    $houses = $profile ? mysqli_fetch_all(mysqli_execute_query(
        $connection,
        'SELECT * FROM house_table WHERE user_id = ? ORDER BY buy_or_sale DESC, house_price ASC',
        [$profile_id]
    ), MYSQLI_ASSOC) : [];
    $already_reported = $profile && mysqli_num_rows(mysqli_execute_query(
        $connection,
        'SELECT id FROM user_report_table WHERE from_user_id = ? AND to_user_id = ?',
        [$from_user_id, $profile_id]
    )) > 0;

    page_head($profile ? $profile['user_name'] : 'Member not found');
    site_header('', $user, true);
?>
<main id="main">
    <?php if (!$profile): ?>
        <div class="container empty-state" style="margin-top: calc(var(--header-h) + 64px);"><i class="fa-solid fa-user-slash" aria-hidden="true"></i><p>That member doesn't exist.</p></div>
    <?php else: ?>
        <section class="page-hero">
            <div class="container row row--between">
                <div class="person" data-reveal>
                    <img src="<?= e(upload_url($profile['user_image'], 'user_profile_icon.png')) ?>" alt="" width="56" height="56" style="width: 96px; height: 96px;">
                    <div>
                        <span class="eyebrow">Property owner</span>
                        <h1 class="title" style="font-size: 2.2rem;"><?= e(trim($profile['first_name'] . ' ' . $profile['last_name']) ?: $profile['user_name']) ?></h1>
                        <span class="muted">@<?= e($profile['user_name']) ?> · member since <?= e(substr((string) $profile['date'], 0, 4)) ?><?= $profile['user_online'] ? ' · <span class="accent">online</span>' : '' ?></span>
                    </div>
                </div>
                <?php if ((int) $profile['user_id'] !== $from_user_id): ?>
                    <div class="row" data-reveal>
                        <a class="btn" href="chat_page.php?to_user_id=<?= (int) $profile['user_id'] ?>">Message <span class="btn__icon"><i class="fa-solid fa-comment" aria-hidden="true"></i></span></a>
                        <a class="btn btn--ghost btn--plain" href="<?= e(app_url('php/post_page/post_profile_page.php?user_id=' . (int) $profile['user_id'])) ?>">Video tours</a>
                    </div>
                <?php endif; ?>
            </div>
            <div class="container" style="margin-top: 32px;">
                <div class="stats" data-reveal>
                    <div class="stat"><strong><?= count($houses) ?></strong><span>Listings</span></div>
                    <div class="stat"><strong><?= count(array_filter($houses, fn ($h) => (int) $h['buy_or_sale'] === 1)) ?></strong><span>For sale</span></div>
                    <div class="stat"><strong><?= (int) $profile['house_sold'] ?></strong><span>Sold</span></div>
                    <div class="stat"><strong><?= (int) $profile['house_rented'] ?></strong><span>Rented out</span></div>
                </div>
            </div>
        </section>

        <section class="section section--tight">
            <div class="container">
                <h2 class="title" style="margin-bottom: 24px;">Listings</h2>
                <div class="listing-grid" data-stagger>
                    <?php if ($houses): foreach ($houses as $house) { listing_card($house); } else: ?>
                        <div class="empty-state"><i class="fa-solid fa-house" aria-hidden="true"></i><p>No listings right now.</p></div>
                    <?php endif; ?>
                </div>

                <?php if ((int) $profile['user_id'] !== $from_user_id): ?>
                    <details class="panel" style="margin-top: 48px; max-width: 560px;">
                        <summary class="muted" style="cursor: pointer;"><i class="fa-solid fa-flag" aria-hidden="true"></i> Report this member</summary>
                        <?php if ($already_reported): ?>
                            <p class="muted" style="margin-top: 14px;">You have already reported this member. Thanks for keeping EthioHomes safe.</p>
                        <?php else: ?>
                            <form class="form-grid" style="margin-top: 14px;" action="<?= e(app_url('php/view_page/report_recording.php?to_user_id=' . (int) $profile['user_id'])) ?>" method="post"><?= csrf_field() ?>
                                <div class="field"><label for="report_reason">Reason</label><textarea id="report_reason" name="report_reason" maxlength="1000" required></textarea></div>
                                <button class="btn btn--danger btn--plain" type="submit" name="report" style="justify-self: start;">Send report</button>
                            </form>
                        <?php endif; ?>
                    </details>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
</main>
<?php
site_footer();
page_end();
