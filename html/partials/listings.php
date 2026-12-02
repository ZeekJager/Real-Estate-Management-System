<?php
/**
 * Shared property listing page (explore, buy, rent, featured, latest).
 * Expects $connection and $listing = [
 *   'key'     => tab key ('all', 'sale', 'rent', 'featured', 'latest'),
 *   'nav'     => main navigation key,
 *   'eyebrow' => small label, 'title' => heading, 'lead' => intro text,
 *   'type'    => 1 for sale, 0 for rent, null for both,
 *   'sort'    => default sort ('price_asc', 'price_desc', 'newest', 'rating'),
 * ]
 * Filters come from the query string: q, min_price, max_price, beds, sort.
 */
require_once __DIR__ . '/../../php/lib/view.php';

$user = current_user_row($connection);

$sorts = [
    'newest'     => ['Newest first', 'h.house_id DESC'],
    'price_asc'  => ['Price: low to high', 'h.house_price ASC'],
    'price_desc' => ['Price: high to low', 'h.house_price DESC'],
    'rating'     => ['Top rated', 'h.house_rating DESC, h.house_review_number DESC'],
];

$q = trim((string) ($_GET['q'] ?? ''));
$min_price = ($_GET['min_price'] ?? '') !== '' ? max(0, (int) $_GET['min_price']) : null;
$max_price = ($_GET['max_price'] ?? '') !== '' ? max(0, (int) $_GET['max_price']) : null;
$beds = max(0, (int) ($_GET['beds'] ?? 0));
$sort = array_key_exists($_GET['sort'] ?? '', $sorts) ? $_GET['sort'] : $listing['sort'];

$where = [];
$params = [];
if ($listing['type'] !== null) {
    $where[] = 'h.buy_or_sale = ?';
    $params[] = $listing['type'];
}
if ($q !== '') {
    $where[] = "(h.house_name LIKE CONCAT('%', ?, '%') OR h.house_location LIKE CONCAT('%', ?, '%'))";
    array_push($params, $q, $q);
}
if ($min_price !== null) {
    $where[] = 'h.house_price >= ?';
    $params[] = $min_price;
}
if ($max_price !== null) {
    $where[] = 'h.house_price <= ?';
    $params[] = $max_price;
}
if ($beds > 0) {
    $where[] = 'h.house_bedroom >= ?';
    $params[] = $beds;
}

$sql = 'SELECT h.*, u.user_name, u.user_image
          FROM house_table h
          LEFT JOIN user_table u ON u.user_id = h.user_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY ' . $sorts[$sort][1];
$houses = mysqli_fetch_all(mysqli_execute_query($connection, $sql, $params), MYSQLI_ASSOC);

$tabs = [
    'all'      => ['All', 'html/explore_page/all_property_page.php'],
    'sale'     => ['For sale', 'html/buy_page.php'],
    'rent'     => ['For rent', 'html/rent_page.php'],
    'featured' => ['Top rated', 'html/explore_page/featured_property_page.php'],
    'latest'   => ['Latest', 'html/explore_page/latest_property_page.php'],
];
$filtered = $q !== '' || $min_price !== null || $max_price !== null || $beds > 0;

page_head($listing['title']);
site_header($listing['nav'], $user, true);
?>
<main id="main">
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow" data-reveal><?= e($listing['eyebrow']) ?></span>
            <h1 class="display display--lg" style="margin-top: 14px;" data-reveal><?= e($listing['title']) ?></h1>
            <p class="lead" data-reveal><?= e($listing['lead']) ?></p>

            <form class="glass filter-bar" method="get" role="search" data-reveal style="--delay: .1s">
                <div class="field filter-bar__search">
                    <label for="q">Search</label>
                    <div class="input-icon">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Name or neighbourhood">
                        <button class="toggle" type="button" data-voice-search="q" aria-label="Search by voice" hidden><i class="fa-solid fa-microphone" aria-hidden="true"></i></button>
                    </div>
                </div>
                <div class="field">
                    <label for="min_price">Min price (ETB)</label>
                    <input id="min_price" type="number" name="min_price" min="0" step="1000" value="<?= e($min_price ?? '') ?>" placeholder="Any">
                </div>
                <div class="field">
                    <label for="max_price">Max price (ETB)</label>
                    <input id="max_price" type="number" name="max_price" min="0" step="1000" value="<?= e($max_price ?? '') ?>" placeholder="Any">
                </div>
                <div class="field">
                    <label for="beds">Bedrooms</label>
                    <select id="beds" name="beds">
                        <option value="0">Any</option>
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <option value="<?= $i ?>"<?= $beds === $i ? ' selected' : '' ?>><?= $i ?>+</option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="sort">Sort by</label>
                    <select id="sort" name="sort">
                        <?php foreach ($sorts as $value => [$label]): ?>
                            <option value="<?= e($value) ?>"<?= $value === $sort ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn filter-bar__submit" type="submit">Search <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></button>
            </form>
        </div>
    </section>

    <section class="section section--tight">
        <div class="container">
            <div class="toolbar">
                <nav class="tabs" aria-label="Property categories">
                    <?php foreach ($tabs as $key => [$label, $path]): ?>
                        <a href="<?= e(app_url($path)) ?>"<?= $key === $listing['key'] ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
                    <?php endforeach; ?>
                </nav>
                <p class="muted" aria-live="polite">
                    <?= count($houses) ?> <?= count($houses) === 1 ? 'property' : 'properties' ?>
                    <?php if ($filtered): ?> · <a class="accent" href="?">Clear filters</a><?php endif; ?>
                </p>
            </div>

            <h2 class="sr-only">Results</h2>
            <div class="listing-grid" data-stagger>
                <?php if ($houses): ?>
                    <?php foreach ($houses as $house) {
                        listing_card($house, ['user_name' => $house['user_name'], 'user_image' => $house['user_image']]);
                    } ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fa-solid fa-house-circle-xmark" aria-hidden="true"></i>
                        <p><?= $filtered ? 'No properties match those filters.' : 'No properties to display yet.' ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>
<?php
site_footer();
page_end();
