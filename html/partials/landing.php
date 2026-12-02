<?php
/**
 * Landing page shared by index.php (visitors) and home_page.php (members).
 * Expects $connection and $user (user row or null).
 */
require_once __DIR__ . '/../../php/lib/view.php';

$logged_in = $user !== null;

// Latest six listings with their owners in one query.
$latest = mysqli_query(
    $connection,
    'SELECT h.*, u.user_name, u.user_image
       FROM house_table h
       LEFT JOIN user_table u ON u.user_id = h.user_id
      ORDER BY h.house_id DESC
      LIMIT 6'
);
$latest = $latest ? mysqli_fetch_all($latest, MYSQLI_ASSOC) : [];

// Featured: the best rated listing (falls back to the newest).
$featured = mysqli_fetch_assoc(mysqli_query(
    $connection,
    'SELECT * FROM house_table ORDER BY house_rating DESC, house_id DESC LIMIT 1'
)) ?: null;

$stats = mysqli_fetch_assoc(mysqli_query(
    $connection,
    "SELECT COUNT(*) AS listings,
            COALESCE(SUM(buy_or_sale = 1), 0) AS for_sale,
            COALESCE(SUM(buy_or_sale = 0), 0) AS for_rent,
            (SELECT COUNT(*) FROM user_table) AS members
       FROM house_table"
));

page_head('Find your place in Ethiopia');
site_header('home', $user);
?>
<main id="main">
    <section class="hero" aria-labelledby="hero-title">
        <div class="hero__media" aria-hidden="true">
            <video id="hero-video" data-autoplay muted loop playsinline preload="metadata" poster="<?= e(asset_url('house_with_blue_swimming_pool.webp')) ?>">
                <source src="<?= e(asset_url('house_with_swimming_pool.mp4')) ?>" type="video/mp4">
            </video>
        </div>
        <button class="icon-btn hero__video-toggle" type="button" data-video-toggle="#hero-video" aria-label="Pause background video"><i class="fa-solid fa-pause" aria-hidden="true"></i></button>

        <div class="container hero__content">
            <div>
                <span class="eyebrow">Ethiopia's home marketplace</span>
                <h1 class="display display--xl hero__title" id="hero-title">
                    <span class="line"><span>Find your</span></span>
                    <span class="line"><span>place in</span></span>
                    <span class="line"><span class="accent">Ethiopia.</span></span>
                </h1>
                <p class="lead" data-reveal>Exceptional homes, thoughtful spaces and a better way to find, rent or sell the place that feels right.</p>
                <div class="hero__actions" data-reveal style="--delay: .15s">
                    <a class="btn" href="<?= e(app_url('html/explore_page/all_property_page.php')) ?>">Explore properties <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></a>
                    <?php if ($logged_in): ?>
                        <a class="btn btn--ghost" href="<?= e(app_url('html/user_page/upload_page.php')) ?>">List your home <span class="btn__icon"><i class="fa-solid fa-plus" aria-hidden="true"></i></span></a>
                    <?php else: ?>
                        <a class="btn btn--ghost" href="<?= e(app_url('html/post_page.php')) ?>">Watch tours <span class="btn__icon"><i class="fa-solid fa-play" aria-hidden="true"></i></span></a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($featured): ?>
                <a class="hero__badge glass" href="<?= e(app_url('html/view_page/view_page.php?house_id=' . (int) $featured['house_id'])) ?>">
                    <img src="<?= e(upload_url($featured['house_image'])) ?>" alt="" width="320" height="150">
                    <span class="eyebrow">Featured residence</span>
                    <strong><?= e($featured['house_name']) ?></strong>
                    <span class="muted"><i class="fa-solid fa-location-dot accent" aria-hidden="true"></i> <?= e($featured['house_location']) ?> · ETB <?= e(format_price($featured['house_price'])) ?></span>
                </a>
            <?php endif; ?>
        </div>
        <span class="scroll-cue" aria-hidden="true"></span>
    </section>

    <?php
    if (isset($_GET['subscribed'])) {
        echo '<div class="container" style="margin-top: 24px;">'; alert('success', 'Thanks! You are subscribed to new listings.'); echo '</div>';
    } elseif (isset($_GET['email_exists'])) {
        echo '<div class="container" style="margin-top: 24px;">'; alert('info', 'That email is already subscribed.'); echo '</div>';
    } elseif (isset($_GET['subscribtion_failed'])) {
        echo '<div class="container" style="margin-top: 24px;">'; alert('error', 'We could not subscribe that email. Please try again.'); echo '</div>';
    }
    ?>

    <nav class="category-strip" aria-label="Browse by category">
        <div class="container category-strip__list" data-stagger>
            <a class="category-strip__item" href="<?= e(app_url('html/explore_page/featured_property_page.php')) ?>">
                <i class="fa-solid fa-house-chimney" aria-hidden="true"></i>
                <span><strong>Homes for sale</strong><small>Villas, duplexes, apartments</small></span>
            </a>
            <a class="category-strip__item" href="<?= e(app_url('html/rent_page.php')) ?>">
                <i class="fa-solid fa-key" aria-hidden="true"></i>
                <span><strong>Rentals</strong><small>Monthly homes &amp; flats</small></span>
            </a>
            <a class="category-strip__item" href="<?= e(app_url('html/post_page.php')) ?>">
                <i class="fa-solid fa-circle-play" aria-hidden="true"></i>
                <span><strong>Video tours</strong><small>Walk through before you visit</small></span>
            </a>
            <a class="category-strip__item" href="<?= e(app_url('html/user_page/upload_page.php')) ?>">
                <i class="fa-solid fa-handshake" aria-hidden="true"></i>
                <span><strong>Sell with us</strong><small>List a property in minutes</small></span>
            </a>
        </div>
    </nav>

    <section class="section" aria-labelledby="beyond-title">
        <div class="container">
            <div class="split">
                <div data-reveal="left">
                    <span class="eyebrow">Beyond the address</span>
                    <h2 class="display display--lg" id="beyond-title" style="margin-top: 14px;">Spaces that shape<br>the way we live.</h2>
                </div>
                <div data-reveal="right">
                    <p>We connect people with homes chosen for how they feel to live in: architecture, light, neighbourhood and community. Browse listings from real owners, chat with them directly and pay securely online.</p>
                    <a class="link-arrow" href="<?= e(app_url('html/explore_page/all_property_page.php')) ?>">Discover more <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                </div>
            </div>

            <div class="tile-grid" data-stagger>
                <a class="tile" href="<?= e(app_url('html/explore_page/featured_property_page.php')) ?>">
                    <img src="<?= e(asset_url('house_with_orange_lights.webp')) ?>" alt="Modern house lit at dusk" loading="lazy" width="400" height="533">
                    <span class="tile__label">Modern residences <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
                </a>
                <a class="tile" href="<?= e(app_url('html/rent_page.php')) ?>">
                    <img src="<?= e(asset_url('house_with_blue_swimming_pool.webp')) ?>" alt="House with a swimming pool" loading="lazy" width="400" height="533">
                    <span class="tile__label">Homes for rent <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
                </a>
                <a class="tile" href="<?= e(app_url('html/explore_page/latest_property_page.php')) ?>">
                    <img src="<?= e(asset_url('stair_case.webp')) ?>" alt="Bright interior staircase" loading="lazy" width="400" height="533">
                    <span class="tile__label">Latest listings <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
                </a>
            </div>
        </div>
    </section>

    <div class="marquee" aria-hidden="true">
        <div class="marquee__track">
            <?php for ($i = 0; $i < 2; $i++): ?>
                <span data-word="Addis Ababa"></span><span data-word="Bole"></span><span data-word="Ayat"></span><span data-word="Summit"></span><span data-word="Megenagna"></span><span data-word="Kera"></span><span data-word="Merkato"></span><span data-word="CMC"></span>
            <?php endfor; ?>
        </div>
    </div>

    <section class="section" aria-labelledby="latest-title">
        <div class="container">
            <div class="section-head">
                <div data-reveal>
                    <span class="eyebrow">Fresh on the market</span>
                    <h2 class="display display--md" id="latest-title">Latest homes</h2>
                </div>
                <a class="btn btn--ghost" href="<?= e(app_url('html/explore_page/latest_property_page.php')) ?>" data-reveal>View all <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></a>
            </div>

            <div class="listing-grid listing-grid--3" data-stagger>
                <?php if ($latest): ?>
                    <?php foreach ($latest as $house) {
                        listing_card($house, ['user_name' => $house['user_name'], 'user_image' => $house['user_image']]);
                    } ?>
                <?php else: ?>
                    <div class="empty-state"><i class="fa-solid fa-house-circle-xmark" aria-hidden="true"></i><p>No properties to display yet.</p></div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="section" aria-labelledby="why-title" style="background: var(--bg-soft); border-block: 1px solid var(--line);">
        <div class="container">
            <div class="section-head">
                <div data-reveal>
                    <span class="eyebrow">Why EthioHomes</span>
                    <h2 class="display display--md" id="why-title">A lifestyle,<br>not just a listing.</h2>
                </div>
                <p class="lead" data-reveal>Upload a house you want to sell or rent, or explore homes from owners across the country.</p>
            </div>

            <div class="feature-grid" data-stagger>
                <div class="feature"><i class="fa-solid fa-compass-drafting" aria-hidden="true"></i><h3>Best house designs</h3><p>Architect-designed homes in every style and budget.</p></div>
                <div class="feature"><i class="fa-solid fa-tree-city" aria-hidden="true"></i><h3>Beautiful compounds</h3><p>Green, gated communities with room to breathe.</p></div>
                <div class="feature"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i><h3>Secured houses</h3><p>Verified owners, reviews and ratings on every listing.</p></div>
                <div class="feature"><i class="fa-solid fa-mug-hot" aria-hidden="true"></i><h3>Desired lifestyle</h3><p>Find the neighbourhood that fits the way you live.</p></div>
            </div>

            <div class="stats" style="margin-top: 40px;" data-reveal>
                <div class="stat"><strong data-count="<?= (int) $stats['listings'] ?>"><?= (int) $stats['listings'] ?></strong><span>Listings</span></div>
                <div class="stat"><strong data-count="<?= (int) $stats['for_sale'] ?>"><?= (int) $stats['for_sale'] ?></strong><span>For sale</span></div>
                <div class="stat"><strong data-count="<?= (int) $stats['for_rent'] ?>"><?= (int) $stats['for_rent'] ?></strong><span>For rent</span></div>
                <div class="stat"><strong data-count="<?= (int) $stats['members'] ?>"><?= (int) $stats['members'] ?></strong><span>Members</span></div>
            </div>
        </div>
    </section>
</main>
<?php
site_footer();
page_end();
