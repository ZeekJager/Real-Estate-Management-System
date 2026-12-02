<?php
/* Shared view helpers: escaping, asset URLs and the site-wide header, footer and listing card. */
require_once __DIR__ . '/../config.php';

/** Escapes a value for HTML text or attribute context. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL of an uploaded or seeded file in z_databse_assets, with a fallback image. */
function upload_url(?string $file, string $fallback = 'no_image.jpg'): string
{
    $file = trim((string) $file);
    if ($file === '' || str_contains($file, '/') || str_contains($file, '\\')) {
        $file = $fallback;
    }
    return app_url('z_databse_assets/' . rawurlencode($file));
}

/**
 * URL of a CSS/JS file with its modification time appended, so browsers can
 * cache it for a long time yet fetch the new version right after a deploy.
 */
function versioned_url(string $path): string
{
    $file = dirname(__DIR__, 2) . '/' . ltrim($path, '/');
    $version = is_file($file) ? (string) filemtime($file) : '0';
    return app_url($path) . '?v=' . $version;
}

/** URL of a file under assets/. */
function asset_url(string $path): string
{
    return app_url('assets/' . ltrim($path, '/'));
}

/** Price as "1,250,000", or "Price on request" when missing. */
function format_price(mixed $price): string
{
    $value = (float) str_replace(',', '', (string) $price);
    return $value > 0 ? number_format($value) : 'Price on request';
}

/** Opening HTML up to and including <body>. */
function page_head(string $title, string $body_class = ''): void
{
    $full_title = $title === '' ? 'EthioHomes' : $title . ' · EthioHomes';
    ?>
<!DOCTYPE html>
<html lang="en" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="EthioHomes: find, buy, rent and list homes across Ethiopia.">
    <meta name="theme-color" content="#070b12">
    <title><?= e($full_title) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="<?= e(versioned_url('css/theme.css')) ?>">
    <link rel="icon" href="<?= e(asset_url('logo.png')) ?>">
</head>
<body class="<?= e(trim('page-enter ' . $body_class)) ?>">
    <a class="skip-link" href="#main">Skip to content</a>
    <?php
}

/** Closing scripts and tags. */
function page_end(): void
{
    ?>
    <script src="<?= e(versioned_url('js/ui.js')) ?>" defer></script>
</body>
</html>
    <?php
}

/** Main navigation entries: [key, label, path]. */
function nav_items(bool $logged_in): array
{
    return [
        ['home', 'Home', $logged_in ? 'html/home_page.php' : 'html/index.php'],
        ['explore', 'Explore', 'html/explore_page/all_property_page.php'],
        ['buy', 'Buy', 'html/buy_page.php'],
        ['rent', 'Rent', 'html/rent_page.php'],
        ['posts', 'Tours', 'html/post_page.php'],
        ['contact', 'Contact', 'html/contact_page.php'],
    ];
}

/**
 * Fixed site header. $active is a nav key; $user is the logged-in user's row
 * (or null for visitors); $solid keeps the background on pages without a hero.
 */
function site_header(string $active = '', ?array $user = null, bool $solid = false): void
{
    $logged_in = $user !== null;
    ?>
    <header class="site-header<?= $solid ? ' site-header--solid' : '' ?>">
        <div class="container site-header__inner">
            <a class="brand" href="<?= e(app_url($logged_in ? 'html/home_page.php' : 'html/index.php')) ?>" aria-label="EthioHomes home">
                <span class="brand__name">ETHIO<span>HOMES</span></span>
                <span class="brand__tag">Estates</span>
            </a>

            <nav class="nav" id="site-nav" aria-label="Main">
                <?php foreach (nav_items($logged_in) as [$key, $label, $path]): ?>
                    <a class="nav__link" href="<?= e(app_url($path)) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
                <?php endforeach; ?>
                <?php if ($logged_in): ?>
                    <a class="nav__link nav__extra" href="<?= e(app_url('html/user_page/dash_board_page.php')) ?>">Dashboard</a>
                    <a class="nav__link nav__extra" href="<?= e(app_url('html/user_page/upload_page.php')) ?>">List a home</a>
                <?php else: ?>
                    <a class="nav__link nav__extra" href="<?= e(app_url('html/log_in_page.php')) ?>">Log in</a>
                    <a class="nav__link nav__extra" href="<?= e(app_url('html/sign_up_page/first_and_last_name.php')) ?>">Create an account</a>
                <?php endif; ?>
            </nav>

            <div class="header-actions">
                <?php if ($logged_in): ?>
                    <a class="btn btn--sm" href="<?= e(app_url('html/user_page/upload_page.php')) ?>">List a home <span class="btn__icon"><i class="fa-solid fa-plus" aria-hidden="true"></i></span></a>
                    <a href="<?= e(app_url('html/user_page/dash_board_page.php')) ?>" aria-label="Your dashboard">
                        <img class="avatar" src="<?= e(upload_url($user['user_image'] ?? '', 'user_profile_icon.png')) ?>" alt="" width="40" height="40">
                    </a>
                <?php else: ?>
                    <a class="btn btn--ghost btn--sm btn--plain" href="<?= e(app_url('html/log_in_page.php')) ?>">Log in</a>
                    <a class="btn btn--sm" href="<?= e(app_url('html/sign_up_page/first_and_last_name.php')) ?>">Join <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></a>
                <?php endif; ?>
                <button class="icon-btn menu-toggle" type="button" data-menu-toggle aria-controls="site-nav" aria-expanded="false" aria-label="Menu">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </header>
    <?php
}

/** Site footer with newsletter sign-up. */
function site_footer(): void
{
    ?>
    <footer class="site-footer">
        <div class="container">
            <div class="site-footer__cta" data-reveal>
                <h2 class="display display--md">Ready to find<br><span class="accent">your place?</span></h2>
                <a class="btn" href="<?= e(app_url('html/explore_page/all_property_page.php')) ?>">Browse properties <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></a>
            </div>

            <div class="site-footer__grid">
                <div>
                    <a class="brand" href="<?= e(app_url('html/index.php')) ?>">
                        <span class="brand__name">ETHIO<span>HOMES</span></span>
                        <span class="brand__tag">Estates</span>
                    </a>
                    <p class="muted" style="margin-top: 16px; max-width: 34ch;">A place to find your home: buy, rent or list properties across Ethiopia.</p>
                    <form class="subscribe" action="<?= e(app_url('php/home_page/subscriber_recording.php')) ?>" method="post"><?= csrf_field() ?>
                        <label class="sr-only" for="footer-email">Email address</label>
                        <input class="input" id="footer-email" type="email" name="email" placeholder="Your email" required autocomplete="email">
                        <button class="btn btn--sm btn--plain" type="submit" name="subscribe">Subscribe</button>
                    </form>
                </div>
                <div>
                    <h3>Explore</h3>
                    <ul>
                        <li><a href="<?= e(app_url('html/explore_page/all_property_page.php')) ?>">All properties</a></li>
                        <li><a href="<?= e(app_url('html/explore_page/featured_property_page.php')) ?>">For sale</a></li>
                        <li><a href="<?= e(app_url('html/explore_page/latest_property_page.php')) ?>">Latest listings</a></li>
                        <li><a href="<?= e(app_url('html/post_page.php')) ?>">Video tours</a></li>
                    </ul>
                </div>
                <div>
                    <h3>Company</h3>
                    <ul>
                        <li><a href="<?= e(app_url('html/contact_page.php')) ?>">Contact</a></li>
                        <li><a href="<?= e(app_url('html/sign_up_page/first_and_last_name.php')) ?>">Create an account</a></li>
                        <li><a href="<?= e(app_url('html/log_in_page.php')) ?>">Log in</a></li>
                    </ul>
                </div>
                <div>
                    <h3>Contact</h3>
                    <ul>
                        <li><i class="fa-solid fa-envelope" aria-hidden="true"></i> ethiohomes5@gmail.com</li>
                        <li><i class="fa-solid fa-phone" aria-hidden="true"></i> +251 516 7823</li>
                        <li><i class="fa-solid fa-location-dot" aria-hidden="true"></i> 4 Kilo, Addis Ababa</li>
                    </ul>
                    <div class="socials">
                        <a class="icon-btn" href="https://www.facebook.com/ethiohomes5" target="_blank" rel="noopener" aria-label="Facebook"><i class="fa-brands fa-facebook-f" aria-hidden="true"></i></a>
                        <a class="icon-btn" href="https://www.twitter.com/ethiohomes5" target="_blank" rel="noopener" aria-label="X (Twitter)"><i class="fa-brands fa-x-twitter" aria-hidden="true"></i></a>
                        <a class="icon-btn" href="https://www.tiktok.com/@ethiohomes6" target="_blank" rel="noopener" aria-label="TikTok"><i class="fa-brands fa-tiktok" aria-hidden="true"></i></a>
                    </div>
                </div>
            </div>

            <div class="site-footer__bottom">
                <span>&copy; <?= date('Y') ?> EthioHomes. All rights reserved.</span>
                <span>Built with PHP &amp; MySQL</span>
            </div>
        </div>
    </footer>
    <?php
}

/** One property card. $owner is the uploader's user row when known. */
function listing_card(array $house, ?array $owner = null): void
{
    $for_sale = (int) ($house['buy_or_sale'] ?? 1) === 1;
    $url = app_url('html/view_page/view_page.php?house_id=' . (int) $house['house_id']);
    $rating = (float) ($house['house_rating'] ?? 0);
    ?>
    <article class="listing-card">
        <div class="listing-card__media">
            <img src="<?= e(upload_url($house['house_image'] ?? '')) ?>" alt="<?= e($house['house_name'] ?? 'Property') ?>" loading="lazy" width="400" height="300">
            <div class="listing-card__chips">
                <span class="chip chip--accent"><?= $for_sale ? 'For sale' : 'For rent' ?></span>
                <?php if ($rating > 0): ?>
                    <span class="chip"><i class="fa-solid fa-star" aria-hidden="true"></i> <?= e(number_format($rating, 1)) ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="listing-card__body">
            <div class="listing-card__price"><small>ETB</small><?= e(format_price($house['house_price'] ?? 0)) ?><?= $for_sale ? '' : ' <small>/ month</small>' ?></div>
            <h3 class="listing-card__title"><a class="stretched" href="<?= e($url) ?>"><?= e($house['house_name'] ?: 'Untitled property') ?></a></h3>
            <div class="listing-card__meta">
                <span><i class="fa-solid fa-location-dot" aria-hidden="true"></i><?= e($house['house_location'] ?: 'Location on request') ?></span>
            </div>
            <div class="listing-card__meta">
                <span><i class="fa-solid fa-bed" aria-hidden="true"></i><?= (int) ($house['house_bedroom'] ?? 0) ?> bd</span>
                <span><i class="fa-solid fa-bath" aria-hidden="true"></i><?= (int) ($house['house_bathroom'] ?? 0) ?> ba</span>
                <span><i class="fa-solid fa-ruler-combined" aria-hidden="true"></i><?= (int) ($house['house_area'] ?? 0) ?> m²</span>
            </div>
            <div class="listing-card__footer">
                <?php if ($owner): ?>
                    <span class="listing-card__owner">
                        <img src="<?= e(upload_url($owner['user_image'] ?? '', 'user_profile_icon.png')) ?>" alt="" loading="lazy" width="30" height="30">
                        <?= e($owner['user_name'] ?? '') ?>
                    </span>
                <?php else: ?>
                    <span><i class="fa-regular fa-calendar" aria-hidden="true"></i> <?= e($house['date'] ?? '') ?></span>
                <?php endif; ?>
                <span class="link-arrow" aria-hidden="true">View <i class="fa-solid fa-arrow-right"></i></span>
            </div>
        </div>
    </article>
    <?php
}

/** Status message box. $type is error, success or info. */
function alert(string $type, string $message): void
{
    $icon = ['error' => 'circle-exclamation', 'success' => 'circle-check', 'info' => 'circle-info'][$type] ?? 'circle-info';
    ?>
    <div class="alert alert--<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
        <i class="fa-solid fa-<?= e($icon) ?>" aria-hidden="true"></i> <?= e($message) ?>
    </div>
    <?php
}

/** Shows the first alert whose query-string key is present: [key => [type, message]]. */
function alerts_from_query(array $messages): void
{
    foreach ($messages as $key => [$type, $message]) {
        if (isset($_GET[$key])) {
            alert($type, $message);
            return;
        }
    }
}

const SIGN_UP_STEPS = 8;

/**
 * Opens the split-screen auth layout (photo left, form card right).
 * $step is the sign-up step number (1-8) or null for pages outside the flow.
 */
function auth_start(string $title, string $subtitle, ?int $step = null, string $image = 'house_with_orange_lights.webp', string $eyebrow = ''): void
{
    page_head($title);
    site_header('', null, true);
    ?>
    <main id="main" class="auth">
        <div class="auth__visual" aria-hidden="true">
            <img src="<?= e(asset_url($image)) ?>" alt="" width="1920" height="1080" fetchpriority="high">
            <div class="auth__quote">
                <span class="eyebrow">EthioHomes</span>
                <p class="display display--md" style="margin-top: 14px;">Find the place<br>that feels <span class="accent">right.</span></p>
            </div>
        </div>
        <div class="auth__panel">
            <div class="form-card glass">
                <?php if ($step !== null): ?>
                    <div class="steps" role="progressbar" aria-label="Sign-up progress" aria-valuemin="1" aria-valuemax="<?= SIGN_UP_STEPS ?>" aria-valuenow="<?= $step ?>">
                        <?php for ($i = 1; $i <= SIGN_UP_STEPS; $i++): ?>
                            <span<?= $i <= $step ? ' class="is-done"' : '' ?>></span>
                        <?php endfor; ?>
                    </div>
                    <span class="eyebrow">Step <?= $step ?> of <?= SIGN_UP_STEPS ?></span>
                <?php elseif ($eyebrow !== ''): ?>
                    <span class="eyebrow"><?= e($eyebrow) ?></span>
                <?php endif; ?>
                <h1 class="title" style="font-size: 2rem;"><?= e($title) ?></h1>
                <p class="muted" style="margin-bottom: 24px;"><?= e($subtitle) ?></p>
    <?php
}

/** Closes the auth layout opened by auth_start(). */
function auth_end(): void
{
    ?>
            </div>
        </div>
    </main>
    <?php
    page_end();
}

/**
 * Opens the member area layout: sidebar navigation plus a page title bar.
 * $active is the sidebar key; $actions is optional HTML for the title bar.
 */
function member_start(mysqli $connection, array $user, string $active, string $title, string $subtitle = '', string $actions = ''): void
{
    $unread = (int) mysqli_fetch_row(mysqli_execute_query(
        $connection,
        "SELECT COUNT(*) FROM house_review WHERE to_user_id = ? AND viewed = '0'",
        [$user['user_id']]
    ))[0];

    $links = [
        'dashboard'     => ['fa-gauge-high', 'Dashboard', 'html/user_page/dash_board_page.php'],
        'listings'      => ['fa-house', 'My listings', 'html/user_page/houses_page.php'],
        'upload'        => ['fa-circle-plus', 'List a home', 'html/user_page/upload_page.php'],
        'videos'        => ['fa-clapperboard', 'Video tours', 'html/user_page/post_page.php'],
        'notifications' => ['fa-bell', 'Notifications', 'html/user_page/notification_page.php'],
        'profile'       => ['fa-user', 'Profile', 'html/user_page/profile_page.php'],
        'settings'      => ['fa-user-pen', 'Edit profile', 'html/user_page/update_page.php'],
    ];

    page_head($title);
    ?>
    <div class="app">
        <aside class="sidebar" id="member-nav" aria-label="Member area">
            <a class="brand" href="<?= e(app_url('html/home_page.php')) ?>">
                <span class="brand__name">ETHIO<span>HOMES</span></span>
                <span class="brand__tag">Members</span>
            </a>
            <nav class="sidebar__nav">
                <?php foreach ($links as $key => [$icon, $label, $path]): ?>
                    <a class="sidebar__link" href="<?= e(app_url($path)) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>>
                        <i class="fa-solid <?= e($icon) ?>" aria-hidden="true"></i> <?= e($label) ?>
                        <?php if ($key === 'notifications' && $unread > 0): ?><span class="badge" aria-label="<?= $unread ?> unread"><?= $unread ?></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>
            <div class="sidebar__foot stack">
                <a class="sidebar__link" href="<?= e(app_url('html/home_page.php')) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to site</a>
                <form method="post" action="<?= e(app_url('php/user_page/log_out.php')) ?>"><?= csrf_field() ?><button class="sidebar__link" type="submit"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> Log out</button></form>
                <div class="person" style="padding: 12px 6px 0; border-top: 1px solid var(--line);">
                    <img src="<?= e(upload_url($user['user_image'] ?? '', 'user_profile_icon.png')) ?>" alt="" width="56" height="56" style="width: 40px; height: 40px;">
                    <div style="min-width: 0;">
                        <strong style="font-size: .9rem;"><?= e($user['user_name']) ?></strong>
                        <span class="muted" style="font-size: .78rem; display: block; overflow: hidden; text-overflow: ellipsis;"><?= e($user['user_email']) ?></span>
                    </div>
                </div>
            </div>
        </aside>

        <main id="main" class="app__main">
            <div class="app__top" data-reveal>
                <div class="row" style="gap: 16px;">
                    <button class="icon-btn app__menu" type="button" data-menu-toggle aria-controls="member-nav" aria-expanded="false" aria-label="Menu"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
                    <div>
                        <h1><?= e($title) ?></h1>
                        <?php if ($subtitle !== ''): ?><p class="muted"><?= e($subtitle) ?></p><?php endif; ?>
                    </div>
                </div>
                <?php if ($actions !== ''): ?><div class="row"><?= $actions ?></div><?php endif; ?>
            </div>
    <?php
}

/** Closes the member area layout. */
function member_end(): void
{
    ?>
        </main>
    </div>
    <?php
    page_end();
}

/** Loads the logged-in user's row, or null for visitors. */
function current_user_row(mysqli $connection): ?array
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    $result = mysqli_execute_query($connection, 'SELECT * FROM user_table WHERE user_id = ?', [$_SESSION['user_id']]);
    return mysqli_fetch_assoc($result) ?: null;
}
