<?php
// Night Out - Event search, favourites and a non-sensitive remembered category preference.

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db_connect.php';

function event_filter(string $key): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

$categories = $pdo->query(
    'SELECT category_id, name FROM categories ORDER BY name'
)->fetchAll(PDO::FETCH_ASSOC);

$venues = $pdo->query(
    'SELECT venue_id, name FROM venues ORDER BY name'
)->fetchAll(PDO::FETCH_ASSOC);

$categoryIds = array_map(
    'intval',
    array_column($categories, 'category_id')
);

$cookieName = 'nightout_preferred_category';

$scriptDirectory = str_replace(
    '\\',
    '/',
    dirname($_SERVER['SCRIPT_NAME'] ?? '/')
);

$cookiePath = rtrim($scriptDirectory, '/') . '/';

if ($cookiePath === '//') {
    $cookiePath = '/';
}

$cookieSecure = !empty($_SERVER['HTTPS'])
    && $_SERVER['HTTPS'] !== 'off';

$cookieOptions = [
    'expires' => time() + (30 * 24 * 60 * 60),
    'path' => $cookiePath,
    'secure' => $cookieSecure,
    'httponly' => true,
    'samesite' => 'Lax',
];

// The preference contains only a category ID, never a password or personal account data.
if (
    isset($_GET['forget_category'])
    && $_GET['forget_category'] === '1'
) {

    setcookie($cookieName, '', [
        'expires' => time() - 3600,
        'path' => $cookiePath,
        'secure' => $cookieSecure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    unset($_COOKIE[$cookieName]);

} elseif (array_key_exists('remember_category', $_GET)) {

    $rememberChoice = is_string($_GET['remember_category'])
        ? $_GET['remember_category']
        : '0';

    $requestedCategory = event_filter('category');

    if (
        $rememberChoice === '1'
        && ctype_digit($requestedCategory)
        && in_array((int) $requestedCategory, $categoryIds, true)
    ) {

        $cookieOptions['value'] = (string) (int) $requestedCategory;

        setcookie(
            $cookieName,
            $cookieOptions['value'],
            $cookieOptions
        );

        $_COOKIE[$cookieName] = $cookieOptions['value'];

    } else {

        setcookie($cookieName, '', [
            'expires' => time() - 3600,
            'path' => $cookiePath,
            'secure' => $cookieSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        unset($_COOKIE[$cookieName]);
    }
}

$search = event_filter('search');
$category = event_filter('category');
$venue = event_filter('venue');
$date = event_filter('date');
$maxPrice = event_filter('max_price');

// Use the saved category only when the visitor has not explicitly supplied a category filter.
if (
    !array_key_exists('category', $_GET)
    && isset($_COOKIE[$cookieName])
    && is_string($_COOKIE[$cookieName])
    && ctype_digit($_COOKIE[$cookieName])
    && in_array((int) $_COOKIE[$cookieName], $categoryIds, true)
) {
    $category = (string) (int) $_COOKIE[$cookieName];
}

$rememberChecked = isset($_COOKIE[$cookieName])
    && $category !== ''
    && (string) $_COOKIE[$cookieName] === $category;

if (
    isset($_GET['remember_category'])
    && $_GET['remember_category'] === '1'
) {
    $rememberChecked = true;
}

$errors = [];

$sql = 'SELECT e.event_id, e.title, e.event_date, e.price,
               v.name AS venue_name, c.name AS category_name
        FROM events e
        JOIN venues v ON e.venue_id = v.venue_id
        JOIN categories c ON e.category_id = c.category_id';

$conditions = [];
$params = [];

if ($search !== '') {

    if (strlen($search) > 150) {

        $errors[] = 'Search term is too long.';

    } else {

        $conditions[] = 'e.title LIKE :search';
        $params['search'] = '%' . $search . '%';
    }
}

if ($category !== '') {

    if (ctype_digit($category) && (int) $category > 0) {

        $conditions[] = 'e.category_id = :category';
        $params['category'] = (int) $category;

    } else {

        $errors[] = 'Select a valid category.';
    }
}

if ($venue !== '') {

    if (ctype_digit($venue) && (int) $venue > 0) {

        $conditions[] = 'e.venue_id = :venue';
        $params['venue'] = (int) $venue;

    } else {

        $errors[] = 'Select a valid venue.';
    }
}

if ($date !== '') {

    $validDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    if ($validDate && $validDate->format('Y-m-d') === $date) {

        $conditions[] = 'e.event_date >= :date_start AND e.event_date < :date_end';

        $params['date_start'] = $date . ' 00:00:00';

        $params['date_end'] = $validDate
            ->modify('+1 day')
            ->format('Y-m-d 00:00:00');

    } else {

        $errors[] = 'Select a valid date.';
    }
}

if ($maxPrice !== '') {

    if (preg_match('/^\d{1,4}(?:\.\d{1,2})?$/', $maxPrice)) {

        $conditions[] = 'e.price <= :max_price';
        $params['max_price'] = $maxPrice;

    } else {

        $errors[] = 'Enter a valid price (0 to 9999.99).';
    }
}

if ($conditions) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}

$sql .= ' ORDER BY e.event_date ASC';

$events = [];

if (!$errors) {

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Only the logged-in user's saved events are loaded.
$savedEventIds = [];

$loggedIn = isset($_SESSION['user_id']);

if ($loggedIn) {

    $stmt = $pdo->prepare(
        'SELECT event_id FROM favourites WHERE user_id = ?'
    );

    $stmt->execute([(int) $_SESSION['user_id']]);

    $savedEventIds = array_fill_keys(
        $stmt->fetchAll(PDO::FETCH_COLUMN),
        true
    );
}

// Keep the selected filters when the user saves/removes a favourite.
$filterValues = [
    'search' => $search,
    'category' => $category,
    'venue' => $venue,
    'date' => $date,
    'max_price' => $maxPrice,
];
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Explore Events | Night Out</title>

    <link rel="stylesheet" href="css/site.css">

</head>

<body>

<?php $activePage = 'events'; include __DIR__ . '/includes/site_header.php'; ?>

<main class="site-shell">

    <section class="page-intro">

        <p class="eyebrow">WHAT'S HAPPENING IN GALWAY</p>

        <h1>Find your<br><span>next night out.</span></h1>

        <p>
            Search, filter and save events for your next night out.
            Find something that fits your plans, your people and your budget.
        </p>

    </section>

    <section class="panel-card filter-panel" aria-labelledby="filter-heading">

        <p class="eyebrow">NARROW IT DOWN</p>

        <h2 id="filter-heading">Find events</h2>

        <form action="events.php" method="get">

            <div class="filters-grid">

                <div>

                    <label for="search">Event name</label>

                    <input
                        id="search"
                        name="search"
                        type="search"
                        maxlength="150"
                        placeholder="Search events..."
                        value="<?= nightout_escape($search) ?>"
                    >

                </div>

                <div>

                    <label for="category">Category</label>

                    <select id="category" name="category">

                        <option value="">All categories</option>

                        <?php foreach ($categories as $cat): ?>

                            <option
                                value="<?= (int) $cat['category_id'] ?>"
                                <?= $category === (string) $cat['category_id'] ? 'selected' : '' ?>
                            >
                                <?= nightout_escape($cat['name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div>

                    <label for="venue">Venue</label>

                    <select id="venue" name="venue">

                        <option value="">All venues</option>

                        <?php foreach ($venues as $v): ?>

                            <option
                                value="<?= (int) $v['venue_id'] ?>"
                                <?= $venue === (string) $v['venue_id'] ? 'selected' : '' ?>
                            >
                                <?= nightout_escape($v['name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div>

                    <label for="date">Event date</label>

                    <input
                        id="date"
                        name="date"
                        type="date"
                        value="<?= nightout_escape($date) ?>"
                    >

                </div>

                <div>

                    <label for="max_price">Maximum price (€)</label>

                    <input
                        id="max_price"
                        name="max_price"
                        type="number"
                        min="0"
                        max="9999.99"
                        step="0.01"
                        placeholder="e.g. 15"
                        value="<?= nightout_escape($maxPrice) ?>"
                    >

                </div>

            </div>

            <div style="margin-top:18px;display:flex;align-items:center;gap:10px;flex-wrap:wrap;">

                <input type="hidden" name="remember_category" value="0">

                <label
                    for="remember_category"
                    style="display:inline-flex;align-items:center;gap:9px;margin:0;"
                >

                    <input
                        id="remember_category"
                        type="checkbox"
                        name="remember_category"
                        value="1"
                        <?= $rememberChecked ? 'checked' : '' ?>
                    >

                    Remember this category on this device for 30 days

                </label>

            </div>

            <div class="form-actions">

                <button type="submit">
                    Apply filters <span aria-hidden="true">↗</span>
                </button>

                <a href="events.php?forget_category=1" class="button button-secondary">
                    Clear filters
                </a>

            </div>

        </form>

        <p class="form-hint">
            Only your preferred event category is stored in a browser cookie.
            Passwords and account details are never stored in cookies.
        </p>

    </section>

    <section class="content-section" aria-labelledby="result-heading">

        <div class="result-heading">

            <p class="eyebrow">YOUR SHORTLIST STARTS HERE</p>

            <h2 id="result-heading">
                Results <span class="count"><?= count($events) ?></span>
            </h2>

        </div>

        <?php foreach ($errors as $error): ?>

            <p class="notice error-notice" role="alert">
                <?= nightout_escape($error) ?>
            </p>

        <?php endforeach; ?>

        <?php if (!$errors && !$events): ?>

            <div class="empty-state">
                <h3>No events found</h3>
                <p>
                    No events match those filters.
                    Try changing your search or clearing some filters.
                </p>
            </div>

        <?php endif; ?>

        <div class="event-grid">

            <?php foreach ($events as $event): ?>

                <?php $isSaved = isset($savedEventIds[(int) $event['event_id']]); ?>

                <article class="content-card event-card">

                    <span class="card-kicker">
                        <?= nightout_escape($event['category_name']) ?>
                    </span>

                    <h3 class="card-title">
                        <?= nightout_escape($event['title']) ?>
                    </h3>

                    <p class="card-meta">
                        <strong>Venue</strong> · <?= nightout_escape($event['venue_name']) ?>
                    </p>

                    <p class="card-meta">
                        <strong>Date</strong> ·
                        <?= nightout_escape(date('D, j M Y · H:i', strtotime($event['event_date']))) ?>
                    </p>

                    <p class="price">
                        <?= $event['price'] === null
                            ? 'Price TBC'
                            : ((float) $event['price'] == 0.0
                                ? 'Free'
                                : '€' . number_format((float) $event['price'], 2))
                        ?>
                    </p>

                    <?php if ($loggedIn): ?>

                        <form method="post" action="favourite_action.php">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= nightout_escape($_SESSION['csrf_token']) ?>"
                            >

                            <input
                                type="hidden"
                                name="event_id"
                                value="<?= (int) $event['event_id'] ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="<?= $isSaved ? 'remove' : 'save' ?>"
                            >

                            <input type="hidden" name="return_to" value="events">

                            <?php foreach ($filterValues as $name => $value): ?>

                                <input
                                    type="hidden"
                                    name="filters[<?= nightout_escape($name) ?>]"
                                    value="<?= nightout_escape($value) ?>"
                                >

                            <?php endforeach; ?>

                            <button
                                type="submit"
                                class="<?= $isSaved ? 'button-secondary' : '' ?>"
                            >
                                <?= $isSaved ? '♥ Remove favourite' : '♡ Save favourite' ?>
                            </button>

                        </form>

                    <?php else: ?>

                        <a class="card-link" href="login.php">
                            Log in to save this event ↗
                        </a>

                    <?php endif; ?>

                </article>

            <?php endforeach; ?>

        </div>

    </section>

</main>

<?php include __DIR__ . '/includes/site_footer.php'; ?>

</body>
</html>