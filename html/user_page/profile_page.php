<?php
    include ("../../php/connection.php");
    session_start();
    require_once __DIR__ . '/../../php/lib/auth.php';
    require_once __DIR__ . '/../../php/lib/view.php';
    $user_id = require_login();
    $user = current_user_row($connection);

    member_start($connection, $user, 'profile', 'Your profile', 'This is how other members see you.',
        '<a class="btn btn--ghost" href="update_page.php">Edit profile <span class="btn__icon"><i class="fa-solid fa-pen" aria-hidden="true"></i></span></a>');
    $details = [
        ['fa-envelope', 'Email', $user['user_email']],
        ['fa-phone', 'Phone', $user['user_phone']],
        ['fa-location-dot', 'Address', $user['user_address']],
        ['fa-key', 'Chapa public key', $user['user_chapa_api_key'] ?: 'Not set (needed to receive payments)'],
        ['fa-calendar', 'Member since', $user['date']],
    ];
?>
            <div class="detail">
                <section class="panel" data-reveal>
                    <div class="person" style="margin-bottom: 24px;">
                        <img class="avatar--lg" src="<?= e(upload_url($user['user_image'], 'user_profile_icon.png')) ?>" alt="" width="96" height="96" style="width: 96px; height: 96px;">
                        <div>
                            <strong style="font-size: 1.5rem;"><?= e(trim($user['first_name'] . ' ' . $user['last_name'])) ?></strong>
                            <span class="muted">@<?= e($user['user_name']) ?></span>
                        </div>
                    </div>
                    <dl class="stack">
                        <?php foreach ($details as [$icon, $label, $value]): ?>
                            <div class="row" style="padding: 12px 0; border-bottom: 1px solid var(--line); flex-wrap: nowrap;">
                                <i class="fa-solid <?= e($icon) ?> accent" aria-hidden="true" style="width: 20px;"></i>
                                <dt class="muted" style="width: 160px; flex-shrink: 0;"><?= e($label) ?></dt>
                                <dd style="overflow-wrap: anywhere;"><?= e($value ?: '—') ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                </section>
                <aside class="stack" data-stagger>
                    <div class="kpi"><span>Homes sold</span><strong><?= (int) $user['house_sold'] ?></strong></div>
                    <div class="kpi"><span>Homes rented out</span><strong><?= (int) $user['house_rented'] ?></strong></div>
                    <div class="kpi"><span>Reports received</span><strong><?= (int) $user['user_report'] ?></strong></div>
                </aside>
            </div>
<?php member_end(); ?>
