<?php
    include ("../php/connection.php");
    session_start();
    require_once __DIR__ . '/../php/lib/view.php';

    $user = current_user_row($connection);
    $viewer_id = $user['user_id'] ?? 0;

    // Show the requested post, or the newest one.
    $requested = (int) ($_GET['post_id'] ?? 0);
    $post = mysqli_fetch_assoc(mysqli_execute_query(
        $connection,
        'SELECT p.*, u.user_name, u.user_image
           FROM post_table p
           LEFT JOIN user_table u ON u.user_id = p.user_id
          WHERE (? = 0 OR p.post_id = ?)
          ORDER BY p.post_id DESC
          LIMIT 1',
        [$requested, $requested]
    ));

    if ($post) {
        // The like and comment handlers read the current post from the session.
        $_SESSION['post_id'] = $post['post_id'];
        $post_id = (int) $post['post_id'];

        // Neighbours for the up/down buttons (wrapping around).
        $older = mysqli_fetch_row(mysqli_execute_query($connection,
            'SELECT COALESCE((SELECT MAX(post_id) FROM post_table WHERE post_id < ?), (SELECT MAX(post_id) FROM post_table))', [$post_id]))[0];
        $newer = mysqli_fetch_row(mysqli_execute_query($connection,
            'SELECT COALESCE((SELECT MIN(post_id) FROM post_table WHERE post_id > ?), (SELECT MIN(post_id) FROM post_table))', [$post_id]))[0];

        $comments = mysqli_fetch_all(mysqli_execute_query(
            $connection,
            'SELECT c.comment, u.user_name, u.user_image
               FROM post_comment_table c
               LEFT JOIN user_table u ON u.user_id = c.from_user_id
              WHERE c.post_id = ?
              ORDER BY c.id DESC',
            [$post_id]
        ), MYSQLI_ASSOC);

        $liked = $viewer_id && mysqli_num_rows(mysqli_execute_query(
            $connection,
            'SELECT id FROM post_like_table WHERE from_user_id = ? AND post_id = ?',
            [$viewer_id, $post_id]
        )) > 0;
    }

    page_head($post ? $post['video_title'] . ' · Video tour' : 'Video tours');
    site_header('posts', $user, true);
?>
<main id="main" class="container">
    <h1 class="sr-only">Video tours</h1>
    <?php if ($post): ?>
        <div class="feed">
            <div class="reel" data-reveal="zoom">
                <video data-autoplay muted loop playsinline controls preload="metadata" aria-label="<?= e($post['video_title']) ?>">
                    <source src="<?= e(upload_url($post['video'])) ?>">
                </video>
                <div class="reel__info">
                    <a class="person" href="<?= e(app_url('php/post_page/post_profile_page.php?user_id=' . (int) $post['user_id'])) ?>">
                        <img src="<?= e(upload_url($post['user_image'] ?? '', 'user_profile_icon.png')) ?>" alt="" width="56" height="56" style="width: 40px; height: 40px;">
                        <strong>@<?= e($post['user_name'] ?? 'member') ?></strong>
                    </a>
                    <p style="margin-top: 10px;"><?= e($post['video_title']) ?></p>
                </div>
                <div class="reel__actions">
                    <?php if ($user): ?>
                        <form method="post" action="<?= e(app_url('php/post_page/' . ($liked ? 'remove_like_recording.php' : 'like_recording.php') . '?to_user_id=' . (int) $post['user_id'])) ?>"><?= csrf_field() ?><button class="icon-btn" type="submit" aria-label="<?= $liked ? 'Unlike' : 'Like' ?>" aria-pressed="<?= $liked ? 'true' : 'false' ?>" style="<?= $liked ? 'background: var(--accent); color: var(--accent-ink); border-color: var(--accent);' : '' ?>"><i class="fa-<?= $liked ? 'solid' : 'regular' ?> fa-heart" aria-hidden="true"></i></button></form>
                    <?php else: ?>
                        <a class="icon-btn" href="<?= e(app_url('html/log_in_page.php')) ?>" aria-label="Log in to like"><i class="fa-regular fa-heart" aria-hidden="true"></i></a>
                    <?php endif; ?>
                    <span><?= (int) $post['number_of_likes'] ?></span>
                    <a class="icon-btn" href="#comments" aria-label="Comments"><i class="fa-regular fa-comment" aria-hidden="true"></i></a>
                    <span><?= count($comments) ?></span>
                </div>
            </div>

            <aside class="stack" style="align-content: start;">
                <form class="row" action="<?= e(app_url('php/post_page/search.php')) ?>" method="post" role="search" style="flex-wrap: nowrap;"><?= csrf_field() ?>
                    <label class="sr-only" for="video_search">Search video tours</label>
                    <input class="input" id="video_search" type="search" name="search_input" placeholder="Search video tours">
                    <button class="icon-btn" type="submit" name="search_button" aria-label="Search"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
                </form>

                <div class="row">
                    <a class="btn btn--ghost btn--sm btn--plain" href="?post_id=<?= (int) $newer ?>"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i> Newer</a>
                    <a class="btn btn--ghost btn--sm btn--plain" href="?post_id=<?= (int) $older ?>"><i class="fa-solid fa-arrow-down" aria-hidden="true"></i> Older</a>
                    <?php if ($user): ?><a class="btn btn--sm" href="<?= e(app_url('html/user_page/post_page.php')) ?>">Upload <span class="btn__icon"><i class="fa-solid fa-plus" aria-hidden="true"></i></span></a><?php endif; ?>
                </div>

                <section class="panel" id="comments" data-reveal="right">
                    <h2>Comments</h2>
                    <div style="max-height: 360px; overflow-y: auto;">
                        <?php if ($comments): ?>
                            <?php foreach ($comments as $comment): ?>
                                <div class="review">
                                    <img src="<?= e(upload_url($comment['user_image'] ?? '', 'user_profile_icon.png')) ?>" alt="" width="40" height="40" loading="lazy">
                                    <div><strong><?= e($comment['user_name'] ?? 'Former member') ?></strong><p><?= e($comment['comment']) ?></p></div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="muted">No comments yet.</p>
                        <?php endif; ?>
                    </div>
                    <?php if ($user): ?>
                        <form class="row" style="margin-top: 14px; flex-wrap: nowrap;" action="<?= e(app_url('php/post_page/comment_recording.php?to_user_id=' . (int) $post['user_id'])) ?>" method="post"><?= csrf_field() ?>
                            <label class="sr-only" for="comment">Add a comment</label>
                            <input class="input" id="comment" type="text" name="comment" maxlength="1000" placeholder="Add a comment…" required>
                            <button class="btn btn--sm btn--plain" type="submit" name="send">Send</button>
                        </form>
                    <?php else: ?>
                        <p class="muted" style="margin-top: 12px;"><a class="accent" href="<?= e(app_url('html/log_in_page.php')) ?>">Log in</a> to comment.</p>
                    <?php endif; ?>
                </section>
            </aside>
        </div>
    <?php else: ?>
        <div class="empty-state" style="margin-top: calc(var(--header-h) + 64px);">
            <i class="fa-solid fa-film" aria-hidden="true"></i>
            <p>No video tours yet.</p>
        </div>
    <?php endif; ?>
</main>
<?php
site_footer();
page_end();
