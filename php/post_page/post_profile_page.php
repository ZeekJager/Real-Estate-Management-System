<?php
    include ("../connection.php");
    session_start();
    require_once __DIR__ . '/../lib/view.php';
    require_once __DIR__ . '/../../html/partials/video_grid.php';

    $user = current_user_row($connection);
    $profile_id = (int) ($_GET['user_id'] ?? 0);
    $creator = mysqli_fetch_assoc(mysqli_execute_query($connection, 'SELECT user_id, user_name, user_image, first_name, last_name FROM user_table WHERE user_id = ?', [$profile_id]));
    $videos = mysqli_fetch_all(mysqli_execute_query($connection, 'SELECT * FROM post_table WHERE user_id = ? ORDER BY post_id DESC', [$profile_id]), MYSQLI_ASSOC);

    page_head($creator ? '@' . $creator['user_name'] . ' · Video tours' : 'Video tours');
    site_header('posts', $user, true);
?>
<main id="main">
    <section class="page-hero">
        <div class="container row row--between">
            <div class="person">
                <img src="<?= e(upload_url($creator['user_image'] ?? '', 'user_profile_icon.png')) ?>" alt="" width="56" height="56" style="width: 80px; height: 80px;">
                <div>
                    <span class="eyebrow">Video tours by</span>
                    <h1 class="title" style="font-size: 2rem;">@<?= e($creator['user_name'] ?? 'unknown') ?></h1>
                </div>
            </div>
            <?php if ($creator): ?>
                <a class="btn btn--ghost" href="<?= e(app_url('html/view_page/profile_view_page.php?user_id=' . $profile_id)) ?>">View listings <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></a>
            <?php endif; ?>
        </div>
    </section>
    <section class="section section--tight">
        <div class="container">
            <?php video_grid($videos, 'No videos here yet.'); ?>
        </div>
    </section>
</main>
<?php
site_footer();
page_end();
