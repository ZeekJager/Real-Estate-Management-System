<?php
    include ("../connection.php");
    session_start();
    require_once __DIR__ . '/../lib/view.php';
    require_once __DIR__ . '/../../html/partials/video_grid.php';

    $user = current_user_row($connection);
    $search_input = trim((string) ($_POST['search_input'] ?? $_GET['q'] ?? ''));

    $videos = mysqli_fetch_all(mysqli_execute_query(
        $connection,
        "SELECT p.*, u.user_name
           FROM post_table p
           LEFT JOIN user_table u ON u.user_id = p.user_id
          WHERE p.video_title LIKE CONCAT('%', ?, '%')
          ORDER BY p.post_id DESC",
        [$search_input]
    ), MYSQLI_ASSOC);

    page_head('Search video tours');
    site_header('posts', $user, true);
?>
<main id="main">
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow">Video tours</span>
            <h1 class="display display--md" style="margin-top: 14px;"><?= $search_input === '' ? 'All tours' : 'Results for “' . e($search_input) . '”' ?></h1>
            <form class="row" style="margin-top: 24px; max-width: 520px; flex-wrap: nowrap;" method="post" role="search"><?= csrf_field() ?>
                <label class="sr-only" for="search_input">Search video tours</label>
                <input class="input" id="search_input" type="search" name="search_input" value="<?= e($search_input) ?>" placeholder="Search video tours">
                <button class="btn btn--plain" type="submit" name="search_button">Search</button>
            </form>
        </div>
    </section>
    <section class="section section--tight">
        <div class="container">
            <?php video_grid($videos, 'No video tours match that search.'); ?>
        </div>
    </section>
</main>
<?php
site_footer();
page_end();
