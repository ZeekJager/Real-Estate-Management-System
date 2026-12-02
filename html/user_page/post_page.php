<?php
    include ("../../php/connection.php");
    session_start();
    require_once __DIR__ . '/../../php/lib/auth.php';
    require_once __DIR__ . '/../../php/lib/view.php';
    $user_id = require_login();
    $user = current_user_row($connection);

    $videos = mysqli_fetch_all(mysqli_execute_query(
        $connection,
        'SELECT * FROM post_table WHERE user_id = ? ORDER BY post_id DESC',
        [$user_id]
    ), MYSQLI_ASSOC);

    member_start($connection, $user, 'videos', 'Video tours', 'Upload a short walkthrough to promote a home you are selling or renting.',
        '<a class="btn btn--ghost" href="../post_page.php">Watch tours <span class="btn__icon"><i class="fa-solid fa-play" aria-hidden="true"></i></span></a>');
?>
            <div class="detail">
                <div>
                    <?php alerts_from_query([
                        'video_uploaded' => ['success', 'Video uploaded.'],
                        'upload_failed'  => ['error', 'Upload failed: choose an MP4, WebM or MOV video up to 64 MB.'],
                    ]); ?>
                    <h2 class="title" style="margin: 8px 0 16px;">Your videos</h2>
                    <?php if ($videos): ?>
                        <div class="video-grid" data-stagger>
                            <?php foreach ($videos as $video): ?>
                                <a href="<?= e(app_url('html/post_page.php?post_id=' . (int) $video['post_id'])) ?>">
                                    <video muted loop playsinline preload="metadata" onmouseenter="this.play()" onmouseleave="this.pause()"><source src="<?= e(upload_url($video['video'])) ?>"></video>
                                    <span><?= e($video['video_title']) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state"><i class="fa-solid fa-film" aria-hidden="true"></i><p>No videos yet.</p></div>
                    <?php endif; ?>
                </div>

                <form class="panel form-grid sticky" action="../../php/user_page/upload_video.php" method="post" enctype="multipart/form-data" data-reveal="right"><?= csrf_field() ?>
                    <h2>Upload a video</h2>
                    <label class="file-drop">
                        <i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i>
                        <span data-file-name="MP4, WebM or MOV · max 64 MB">MP4, WebM or MOV · max 64 MB</span>
                        <input type="file" name="video" accept="video/mp4,video/webm,video/quicktime" required>
                    </label>
                    <div class="field"><label for="video_title">Title</label><input id="video_title" type="text" name="video_title" maxlength="100" required></div>
                    <button class="btn" type="submit" name="upload" style="justify-self: start;">Upload <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></button>
                </form>
            </div>
<?php member_end(); ?>
