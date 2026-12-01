<?php
/** Renders a grid of video posts. Rows need post_id, video, video_title (and optionally user_name). */
function video_grid(array $videos, string $empty): void
{
    if (!$videos) {
        echo '<div class="empty-state"><i class="fa-solid fa-film" aria-hidden="true"></i><p>' . e($empty) . '</p></div>';
        return;
    }
    echo '<div class="video-grid" data-stagger>';
    foreach ($videos as $video) {
        echo '<a href="' . e(app_url('html/post_page.php?post_id=' . (int) $video['post_id'])) . '">'
           . '<video muted loop playsinline preload="metadata" onmouseenter="this.play()" onmouseleave="this.pause()"><source src="' . e(upload_url($video['video'])) . '"></video>'
           . '<span>' . e($video['video_title']) . (isset($video['user_name']) ? '<br><small class="muted">@' . e($video['user_name']) . '</small>' : '') . '</span>'
           . '</a>';
    }
    echo '</div>';
}
