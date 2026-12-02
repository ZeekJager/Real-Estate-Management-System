<?php
    include ("../../php/connection.php");
    session_start();
    require_once __DIR__ . '/../../php/lib/view.php';

    $house_id = (int) ($_GET['house_id'] ?? 0);
    $user = current_user_row($connection);

    $house = mysqli_fetch_assoc(mysqli_execute_query(
        $connection,
        'SELECT h.*, u.user_name, u.user_image, u.first_name, u.last_name, u.user_online
           FROM house_table h
           LEFT JOIN user_table u ON u.user_id = h.user_id
          WHERE h.house_id = ?',
        [$house_id]
    ));

    if (!$house) {
        http_response_code(404);
        page_head('Property not found');
        site_header('explore', $user, true);
        ?>
        <main id="main" class="section" style="padding-top: calc(var(--header-h) + 80px);">
            <div class="container empty-state">
                <i class="fa-solid fa-house-circle-xmark" aria-hidden="true"></i>
                <h1 class="title" style="margin-bottom: 8px;">Property not found</h1>
                <p>It may have been sold or removed.</p>
                <p style="margin-top: 20px;"><a class="btn" href="<?= e(app_url('html/explore_page/all_property_page.php')) ?>">Browse properties <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></a></p>
            </div>
        </main>
        <?php
        site_footer();
        page_end();
        exit;
    }

    // The payment pages read these from the session.
    $_SESSION['house_id'] = $house['house_id'];
    $_SESSION['house_price'] = $house['house_price'];
    $_SESSION['to_user_id'] = $house['user_id'];
    $_SESSION['buy_or_sale'] = (int) $house['buy_or_sale'];

    $for_sale = (int) $house['buy_or_sale'] === 1;
    $is_owner = $user && (int) $user['user_id'] === (int) $house['user_id'];

    $images = array_values(array_filter([
        $house['image_1'] ?: $house['house_image'],
        $house['image_2'], $house['image_3'], $house['image_4'], $house['image_5'],
    ]));
    if (!$images) {
        $images = [''];
    }

    $reviews = mysqli_fetch_all(mysqli_execute_query(
        $connection,
        'SELECT r.*, u.user_name, u.user_image
           FROM house_review r
           LEFT JOIN user_table u ON u.user_id = r.from_user_id
          WHERE r.house_id = ?
          ORDER BY r.id DESC',
        [$house_id]
    ), MYSQLI_ASSOC);

    $already_rated = $user && mysqli_num_rows(mysqli_execute_query(
        $connection,
        'SELECT id FROM house_rating_table WHERE from_user_id = ? AND house_id = ?',
        [$user['user_id'], $house_id]
    )) > 0;

    // Similar homes: same type, nearest in price.
    $related = mysqli_fetch_all(mysqli_execute_query(
        $connection,
        'SELECT h.*, u.user_name, u.user_image
           FROM house_table h
           LEFT JOIN user_table u ON u.user_id = h.user_id
          WHERE h.house_id <> ? AND h.buy_or_sale = ?
          ORDER BY ABS(CAST(h.house_price AS SIGNED) - ?) ASC
          LIMIT 3',
        [$house_id, $house['buy_or_sale'], (int) $house['house_price']]
    ), MYSQLI_ASSOC);

    $rating = (float) $house['house_rating'];
    $owner_name = trim(($house['first_name'] ?? '') . ' ' . ($house['last_name'] ?? '')) ?: ($house['user_name'] ?? 'Owner');

    page_head($house['house_name'] ?: 'Property');
    site_header($for_sale ? 'buy' : 'rent', $user, true);
?>
<main id="main" style="padding-top: calc(var(--header-h) + 32px);">
    <div class="container">
        <nav class="row muted" aria-label="Breadcrumb" style="font-size: .88rem; margin-bottom: 20px;">
            <a href="<?= e(app_url('html/explore_page/all_property_page.php')) ?>">Properties</a>
            <i class="fa-solid fa-chevron-right" aria-hidden="true" style="font-size: .7rem;"></i>
            <a href="<?= e(app_url($for_sale ? 'html/buy_page.php' : 'html/rent_page.php')) ?>"><?= $for_sale ? 'For sale' : 'For rent' ?></a>
            <i class="fa-solid fa-chevron-right" aria-hidden="true" style="font-size: .7rem;"></i>
            <span aria-current="page"><?= e($house['house_name']) ?></span>
        </nav>

        <div class="detail">
            <div>
                <div class="gallery" data-gallery data-reveal="zoom">
                    <img src="<?= e(upload_url($images[0])) ?>" alt="<?= e($house['house_name']) ?>" data-gallery-image width="1200" height="675" fetchpriority="high">
                    <div class="listing-card__chips" style="top: 18px; left: 18px; right: 18px;">
                        <span class="chip chip--accent"><?= $for_sale ? 'For sale' : 'For rent' ?></span>
                        <?php if (count($images) > 1): ?>
                            <span class="chip" data-gallery-count aria-live="polite">1 / <?= count($images) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (count($images) > 1): ?>
                        <div class="gallery__nav">
                            <button class="icon-btn" type="button" data-gallery-prev aria-label="Previous photo"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i></button>
                            <button class="icon-btn" type="button" data-gallery-next aria-label="Next photo"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
                        </div>
                        <script type="application/json" data-gallery-sources><?= json_encode(array_map('upload_url', $images), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?></script>
                    <?php endif; ?>
                </div>

                <section class="panel" style="margin-top: 24px;" data-reveal>
                    <div class="row row--between">
                        <div>
                            <h1 class="title" style="font-size: clamp(1.6rem, 3vw, 2.3rem);"><?= e($house['house_name'] ?: 'Untitled property') ?></h1>
                            <p class="muted" style="margin-top: 6px;"><i class="fa-solid fa-location-dot accent" aria-hidden="true"></i> <?= e($house['house_location'] ?: 'Location on request') ?> · Listed <?= e($house['date']) ?></p>
                        </div>
                        <div class="row">
                            <span class="stars" role="img" aria-label="Rated <?= e(number_format($rating, 1)) ?> out of 5">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="<?= $rating >= $i ? 'fa-solid fa-star' : ($rating >= $i - 0.5 ? 'fa-solid fa-star-half-stroke' : 'fa-regular fa-star') ?>" aria-hidden="true"></i>
                                <?php endfor; ?>
                            </span>
                            <a class="muted" href="#reviews"><?= e(number_format($rating, 1)) ?> · <?= count($reviews) ?> review<?= count($reviews) === 1 ? '' : 's' ?></a>
                        </div>
                    </div>

                    <div class="spec-list" style="margin-top: 24px;">
                        <div class="spec"><i class="fa-solid fa-bed" aria-hidden="true"></i><strong><?= (int) $house['house_bedroom'] ?></strong><span>Bedrooms</span></div>
                        <div class="spec"><i class="fa-solid fa-bath" aria-hidden="true"></i><strong><?= (int) $house['house_bathroom'] ?></strong><span>Bathrooms</span></div>
                        <div class="spec"><i class="fa-solid fa-ruler-combined" aria-hidden="true"></i><strong><?= (int) $house['house_area'] ?> m²</strong><span>Living area</span></div>
                    </div>
                </section>

                <section class="panel" id="reviews" data-reveal>
                    <h2>Reviews</h2>
                    <?php if ($reviews): ?>
                        <div>
                            <?php foreach ($reviews as $review): ?>
                                <div class="review">
                                    <img src="<?= e(upload_url($review['user_image'] ?? '', 'user_profile_icon.png')) ?>" alt="" loading="lazy" width="40" height="40">
                                    <div>
                                        <strong><?= e($review['user_name'] ?? 'Former member') ?> <span class="muted" style="font-weight: 400; font-size: .8rem;">· <?= e($review['date']) ?></span></strong>
                                        <p><?= e($review['house_review']) ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="muted">No reviews yet. Be the first to share your impression.</p>
                    <?php endif; ?>

                    <?php if ($user): ?>
                        <form class="row" style="margin-top: 18px; flex-wrap: nowrap;" action="<?= e(app_url('php/view_page/review_recording.php?house_id=' . $house_id)) ?>" method="post"><?= csrf_field() ?>
                            <label class="sr-only" for="house_review">Write a review</label>
                            <input class="input" id="house_review" type="text" name="house_review" maxlength="1000" placeholder="Write a review…" required>
                            <button class="btn btn--plain" type="submit" name="submit">Post</button>
                        </form>
                    <?php else: ?>
                        <p class="muted" style="margin-top: 14px;"><a class="accent" href="<?= e(app_url('html/log_in_page.php')) ?>">Log in</a> to leave a review.</p>
                    <?php endif; ?>
                </section>
            </div>

            <aside class="sticky">
                <div class="panel glass" data-reveal="right">
                    <span class="eyebrow"><?= $for_sale ? 'Asking price' : 'Monthly rent' ?></span>
                    <div class="listing-card__price" style="font-size: 2.2rem; margin: 8px 0 20px;"><small>ETB</small><?= e(format_price($house['house_price'])) ?></div>

                    <div class="person" style="margin-bottom: 22px;">
                        <img src="<?= e(upload_url($house['user_image'] ?? '', 'user_profile_icon.png')) ?>" alt="" width="56" height="56">
                        <div>
                            <strong><?= e($owner_name) ?></strong>
                            <span class="muted" style="font-size: .85rem;"><?php if (!empty($house['user_online'])): ?><i class="fa-solid fa-circle accent" style="font-size: .5rem;" aria-hidden="true"></i> Online<?php else: ?>Property owner<?php endif; ?></span>
                        </div>
                    </div>

                    <div class="stack">
                        <?php if ($is_owner): ?>
                            <a class="btn" href="<?= e(app_url('php/user_page/update_' . ($for_sale ? 'buy' : 'rent') . '_house.php?house_id=' . $house_id)) ?>">Edit listing <span class="btn__icon"><i class="fa-solid fa-pen" aria-hidden="true"></i></span></a>
                        <?php elseif ($user): ?>
                            <a class="btn" href="<?= e(app_url('html/view_page/payment_page.php?house_id=' . $house_id)) ?>"><?= $for_sale ? 'Buy this home' : 'Rent this home' ?> <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></a>
                            <a class="btn btn--ghost" href="<?= e(app_url('html/view_page/chat_page.php?to_user_id=' . (int) $house['user_id'])) ?>">Message owner <span class="btn__icon"><i class="fa-solid fa-comment" aria-hidden="true"></i></span></a>
                            <a class="btn btn--ghost btn--plain" href="<?= e(app_url('html/view_page/profile_view_page.php?user_id=' . (int) $house['user_id'])) ?>">View owner profile</a>
                        <?php else: ?>
                            <a class="btn" href="<?= e(app_url('html/log_in_page.php')) ?>">Log in to buy or chat <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></a>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($user && !$is_owner): ?>
                    <div class="panel" data-reveal="right" style="--delay: .1s">
                        <h3>Rate this home</h3>
                        <?php if ($already_rated): ?>
                            <p class="muted"><i class="fa-solid fa-circle-check accent" aria-hidden="true"></i> Thanks, you've rated this home.</p>
                        <?php else: ?>
                            <form class="row row--between" action="<?= e(app_url('php/view_page/rating_recording.php?house_id=' . $house_id)) ?>" method="post"><?= csrf_field() ?>
                                <fieldset class="rating-input" style="border: 0;">
                                    <legend class="sr-only">Your rating</legend>
                                    <?php for ($i = 5; $i >= 1; $i--): ?>
                                        <input type="radio" id="rate-<?= $i ?>" name="rating" value="<?= $i ?>" required>
                                        <label for="rate-<?= $i ?>" title="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>"><i class="fa-solid fa-star" aria-hidden="true"></i><span class="sr-only"><?= $i ?> stars</span></label>
                                    <?php endfor; ?>
                                </fieldset>
                                <button class="btn btn--sm btn--plain" type="submit" name="rate">Rate</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </aside>
        </div>
    </div>

    <?php if ($related): ?>
        <section class="section">
            <div class="container">
                <div class="section-head">
                    <div data-reveal>
                        <span class="eyebrow">You may also like</span>
                        <h2 class="display display--md">Similar homes</h2>
                    </div>
                </div>
                <div class="listing-grid listing-grid--3" data-stagger>
                    <?php foreach ($related as $item) {
                        listing_card($item, ['user_name' => $item['user_name'], 'user_image' => $item['user_image']]);
                    } ?>
                </div>
            </div>
        </section>
    <?php endif; ?>
</main>
<?php
site_footer();
page_end();
