<?php
    include ("../../php/connection.php");
    session_start();
    require_once __DIR__ . '/../../php/lib/auth.php';
    require_once __DIR__ . '/../../php/lib/view.php';
    $user_id = require_login();
    $user = current_user_row($connection);

    $counts = mysqli_fetch_assoc(mysqli_execute_query(
        $connection,
        "SELECT COUNT(*) AS listings,
                COALESCE(SUM(buy_or_sale = 1), 0) AS for_sale,
                COALESCE(SUM(buy_or_sale = 0), 0) AS for_rent,
                COALESCE(AVG(NULLIF(house_rating, 0)), 0) AS avg_rating
           FROM house_table WHERE user_id = ?",
        [$user_id]
    ));
    $recent = mysqli_fetch_all(mysqli_execute_query(
        $connection,
        'SELECT r.house_review, r.date, r.viewed, u.user_name, u.user_image, h.house_name, h.house_id
           FROM house_review r
           LEFT JOIN user_table u ON u.user_id = r.from_user_id
           LEFT JOIN house_table h ON h.house_id = r.house_id
          WHERE r.to_user_id = ?
          ORDER BY r.id DESC
          LIMIT 4',
        [$user_id]
    ), MYSQLI_ASSOC);

    $activity = [
        'Sold'      => (int) $user['house_sold'],
        'Rented out' => (int) $user['house_rented'],
        'Bought'    => (int) $user['house_bought'],
        'Rented in' => (int) $user['house_rented_from_others'],
    ];

    $first_name = $user['first_name'] ?: $user['user_name'];
    member_start($connection, $user, 'dashboard', 'Welcome back, ' . $first_name, 'Here is how your homes are doing.',
        '<a class="btn" href="upload_page.php">List a home <span class="btn__icon"><i class="fa-solid fa-plus" aria-hidden="true"></i></span></a>');
?>
            <div class="kpi-grid" data-stagger>
                <div class="kpi"><i class="fa-solid fa-house" aria-hidden="true"></i><span>Active listings</span><strong data-count="<?= (int) $counts['listings'] ?>"><?= (int) $counts['listings'] ?></strong></div>
                <div class="kpi"><i class="fa-solid fa-tag" aria-hidden="true"></i><span>For sale / rent</span><strong><?= (int) $counts['for_sale'] ?> / <?= (int) $counts['for_rent'] ?></strong></div>
                <div class="kpi"><i class="fa-solid fa-sack-dollar" aria-hidden="true"></i><span>Total sales (ETB)</span><strong data-count="<?= (int) $user['total_sales'] ?>"><?= e(number_format((int) $user['total_sales'])) ?></strong></div>
                <div class="kpi"><i class="fa-solid fa-star" aria-hidden="true"></i><span>Average rating</span><strong><?= e(number_format((float) $counts['avg_rating'], 1)) ?></strong></div>
            </div>

            <div class="detail" style="gap: 24px;">
                <section class="panel" data-reveal>
                    <div class="row row--between">
                        <h2>Activity</h2>
                        <span class="muted" style="font-size: .85rem;">Purchases: ETB <?= e(number_format((int) $user['total_expense'])) ?></span>
                    </div>
                    <div style="position: relative; height: 280px;">
                        <canvas id="activity_chart" role="img" aria-label="Homes sold, rented out, bought and rented in"></canvas>
                    </div>
                </section>

                <section class="panel" data-reveal="right">
                    <div class="row row--between">
                        <h2>Latest reviews</h2>
                        <a class="link-arrow" href="notification_page.php">All <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                    </div>
                    <?php if ($recent): ?>
                        <?php foreach ($recent as $review): ?>
                            <div class="review">
                                <img src="<?= e(upload_url($review['user_image'] ?? '', 'user_profile_icon.png')) ?>" alt="" width="40" height="40">
                                <div>
                                    <strong><?= e($review['user_name'] ?? 'Former member') ?><?php if (!$review['viewed']): ?> <span class="badge">new</span><?php endif; ?></strong>
                                    <p><?= e($review['house_review']) ?></p>
                                    <a class="muted" style="font-size: .8rem;" href="<?= e(app_url('html/view_page/view_page.php?house_id=' . (int) $review['house_id'])) ?>">on <?= e($review['house_name'] ?? 'a removed listing') ?></a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="muted">No reviews yet.</p>
                    <?php endif; ?>
                </section>
            </div>

            <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" defer></script>
            <script type="application/json" id="activity_data"><?= json_encode($activity) ?></script>
            <script>
                window.addEventListener("load", () => {
                    const data = JSON.parse(document.getElementById("activity_data").textContent);
                    const css = getComputedStyle(document.documentElement);
                    Chart.defaults.color = css.getPropertyValue("--muted").trim();
                    Chart.defaults.font.family = "Inter, system-ui, sans-serif";
                    new Chart(document.getElementById("activity_chart"), {
                        type: "bar",
                        data: {
                            labels: Object.keys(data),
                            datasets: [{
                                label: "Homes",
                                data: Object.values(data),
                                backgroundColor: ["#2fd29a", "#1fa57a", "#d9c7a3", "#5b7a99"],
                                borderRadius: 10,
                                maxBarThickness: 56,
                            }],
                        },
                        options: {
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: {
                                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: "rgba(255,255,255,.06)" } },
                                x: { grid: { display: false } },
                            },
                        },
                    });
                });
            </script>
<?php member_end(); ?>
