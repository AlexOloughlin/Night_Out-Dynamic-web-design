<?php
require_once __DIR__ . '/admin_auth.php';

$notice = $_SESSION['admin_notice'] ?? '';
unset($_SESSION['admin_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!nightout_valid_csrf()) {
        http_response_code(403);
        exit('Your security token was invalid. Refresh the page and try again.');
    }

    $action = $_POST['action'] ?? '';

    try {

        if ($action === 'delete') {

            $eventId = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);

            if (!$eventId || $eventId < 1) {
                throw new RuntimeException('Select a valid event to delete.');
            }

            $linkedStmt = $pdo->prepare(
                'SELECT COUNT(*) FROM plan_options WHERE event_id = ?'
            );

            $linkedStmt->execute([$eventId]);

            if ((int) $linkedStmt->fetchColumn() > 0) {
                throw new RuntimeException(
                    'This event is already suggested in a plan, so it cannot be deleted. Edit it instead.'
                );
            }

            $deleteStmt = $pdo->prepare(
                'DELETE FROM events WHERE event_id = ?'
            );

            $deleteStmt->execute([$eventId]);

            $_SESSION['admin_notice'] = $deleteStmt->rowCount() > 0
                ? 'Event deleted.'
                : 'That event no longer exists.';

            header('Location: admin_events.php');
            exit;
        }

        if ($action !== 'save') {
            throw new RuntimeException('Invalid event action.');
        }

        $eventId = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);
        $eventId = $eventId && $eventId > 0 ? $eventId : null;

        $title = trim((string) ($_POST['title'] ?? ''));
        $eventDateRaw = trim((string) ($_POST['event_date'] ?? ''));
        $price = trim((string) ($_POST['price'] ?? ''));

        $venueId = filter_input(INPUT_POST, 'venue_id', FILTER_VALIDATE_INT);
        $categoryId = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);

        $titleLength = function_exists('mb_strlen')
            ? mb_strlen($title, 'UTF-8')
            : strlen($title);

        if ($title === '' || $titleLength > 150) {
            throw new RuntimeException(
                'Event title must be between 1 and 150 characters.'
            );
        }

        $dateObject = DateTimeImmutable::createFromFormat(
            'Y-m-d\TH:i',
            $eventDateRaw
        );

        if (!$dateObject || $dateObject->format('Y-m-d\TH:i') !== $eventDateRaw) {
            throw new RuntimeException('Enter a valid event date and time.');
        }

        if (
            !preg_match('/^\d{1,4}(?:\.\d{1,2})?$/', $price)
            || (float) $price > 9999.99
        ) {
            throw new RuntimeException(
                'Enter a valid price between €0 and €9,999.99.'
            );
        }

        if (
            !$venueId || $venueId < 1
            || !$categoryId || $categoryId < 1
        ) {
            throw new RuntimeException('Choose a valid venue and category.');
        }

        $venueCheck = $pdo->prepare(
            'SELECT 1 FROM venues WHERE venue_id = ?'
        );

        $venueCheck->execute([$venueId]);

        $categoryCheck = $pdo->prepare(
            'SELECT 1 FROM categories WHERE category_id = ?'
        );

        $categoryCheck->execute([$categoryId]);

        if (!$venueCheck->fetchColumn() || !$categoryCheck->fetchColumn()) {
            throw new RuntimeException(
                'The selected venue or category could not be found.'
            );
        }

        $eventDate = $dateObject->format('Y-m-d H:i:s');

        if ($eventId) {

            $saveStmt = $pdo->prepare(
                'UPDATE events
                 SET title = ?, event_date = ?, price = ?,
                     venue_id = ?, category_id = ?
                 WHERE event_id = ?'
            );

            $saveStmt->execute([
                $title,
                $eventDate,
                $price,
                $venueId,
                $categoryId,
                $eventId
            ]);

            $_SESSION['admin_notice'] = 'Event updated successfully.';

        } else {

            $saveStmt = $pdo->prepare(
                'INSERT INTO events
                    (title, event_date, price, venue_id, category_id)
                 VALUES (?, ?, ?, ?, ?)'
            );

            $saveStmt->execute([
                $title,
                $eventDate,
                $price,
                $venueId,
                $categoryId
            ]);

            $_SESSION['admin_notice'] = 'New event added successfully.';
        }

        header('Location: admin_events.php');
        exit;

    } catch (RuntimeException $e) {

        $notice = $e->getMessage();

    } catch (Throwable $e) {

        error_log('Night Out admin event error: ' . $e->getMessage());

        $notice = 'The event could not be saved. Check the details and try again.';
    }
}

$venues = $pdo->query(
    'SELECT venue_id, name FROM venues ORDER BY name'
)->fetchAll();

$categories = $pdo->query(
    'SELECT category_id, name FROM categories ORDER BY name'
)->fetchAll();

$editEvent = null;

$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);

if ($editId && $editId > 0) {

    $editStmt = $pdo->prepare(
        "SELECT event_id, title,
                DATE_FORMAT(event_date, '%Y-%m-%dT%H:%i') AS event_date,
                price, venue_id, category_id
         FROM events
         WHERE event_id = ?"
    );

    $editStmt->execute([$editId]);
    $editEvent = $editStmt->fetch();

    if (!$editEvent) {
        $notice = 'That event could not be found.';
    }
}

$events = $pdo->query(
    'SELECT e.event_id, e.title, e.event_date, e.price,
            v.name AS venue_name, c.name AS category_name,
            (SELECT COUNT(*) FROM plan_options po
             WHERE po.event_id = e.event_id) AS plan_usage
     FROM events e
     INNER JOIN venues v ON v.venue_id = e.venue_id
     INNER JOIN categories c ON c.category_id = e.category_id
     ORDER BY e.event_date DESC'
)->fetchAll();

$formValues = $editEvent ?: [
    'event_id' => '',
    'title' => '',
    'event_date' => '',
    'price' => '0.00',
    'venue_id' => '',
    'category_id' => ''
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Manage Events | Night Out</title>

    <link rel="stylesheet" href="css/site.css">
</head>

<body>

<?php $activePage = 'admin'; include __DIR__ . '/includes/site_header.php'; ?>

<main class="site-shell">

    <a class="back-link" href="admin.php">← Back to admin dashboard</a>

    <section class="page-intro">

        <p class="eyebrow">ADMINISTRATION</p>

        <h1>Manage<br><span>events.</span></h1>

        <p>
            Add new events or update the information shown on the public Events page.
        </p>

    </section>

    <?php if ($notice !== ''): ?>
        <div class="notice" role="status">
            <?= nightout_escape($notice) ?>
        </div>
    <?php endif; ?>

    <section class="panel-card filter-panel">

        <p class="eyebrow">
            <?= $editEvent ? 'UPDATE A LISTING' : 'ADD TO THE LINE-UP' ?>
        </p>

        <h2><?= $editEvent ? 'Edit event' : 'Add a new event' ?></h2>

        <?php if (!$venues || !$categories): ?>

            <div class="notice error-notice">
                Add at least one venue and category before creating an event.
            </div>

        <?php else: ?>

            <form method="post" action="admin_events.php">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= nightout_escape($_SESSION['csrf_token']) ?>"
                >

                <input type="hidden" name="action" value="save">

                <input
                    type="hidden"
                    name="event_id"
                    value="<?= (int) ($formValues['event_id'] ?? 0) ?>"
                >

                <div class="filters-grid">

                    <div>
                        <label for="title">Event title</label>
                        <input
                            id="title"
                            name="title"
                            maxlength="150"
                            required
                            value="<?= nightout_escape($formValues['title']) ?>"
                        >
                    </div>

                    <div>
                        <label for="event_date">Date and time</label>
                        <input
                            id="event_date"
                            name="event_date"
                            type="datetime-local"
                            required
                            value="<?= nightout_escape($formValues['event_date']) ?>"
                        >
                    </div>

                    <div>
                        <label for="price">Price (€)</label>
                        <input
                            id="price"
                            name="price"
                            type="number"
                            min="0"
                            max="9999.99"
                            step="0.01"
                            required
                            value="<?= nightout_escape($formValues['price']) ?>"
                        >
                    </div>

                    <div>
                        <label for="venue_id">Venue</label>
                        <select id="venue_id" name="venue_id" required>
                            <option value="">Choose a venue</option>

                            <?php foreach ($venues as $venue): ?>

                                <option
                                    value="<?= (int) $venue['venue_id'] ?>"
                                    <?= (string) $formValues['venue_id'] === (string) $venue['venue_id'] ? 'selected' : '' ?>
                                >
                                    <?= nightout_escape($venue['name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div>
                        <label for="category_id">Category</label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Choose a category</option>

                            <?php foreach ($categories as $category): ?>

                                <option
                                    value="<?= (int) $category['category_id'] ?>"
                                    <?= (string) $formValues['category_id'] === (string) $category['category_id'] ? 'selected' : '' ?>
                                >
                                    <?= nightout_escape($category['name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                </div>

                <div class="form-actions">

                    <button type="submit">
                        <?= $editEvent ? 'Save changes' : 'Add event' ?>
                        <span aria-hidden="true">↗</span>
                    </button>

                    <?php if ($editEvent): ?>
                        <a class="button button-secondary" href="admin_events.php">
                            Cancel
                        </a>
                    <?php endif; ?>

                </div>

            </form>

        <?php endif; ?>

    </section>

    <section class="content-section">

        <div class="result-heading">
            <p class="eyebrow">CURRENT LISTINGS</p>
            <h2>Events <span class="count"><?= count($events) ?></span></h2>
        </div>

        <?php if (!$events): ?>

            <div class="empty-state">
                <h3>No events yet</h3>
                <p>Add your first event using the form above.</p>
            </div>

        <?php else: ?>

            <div class="event-grid">

                <?php foreach ($events as $event): ?>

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

                        <p class="card-meta">
                            Used in <?= (int) $event['plan_usage'] ?> plan suggestion(s).
                        </p>

                        <div class="form-actions">

                            <a
                                class="button button-secondary"
                                href="admin_events.php?edit=<?= (int) $event['event_id'] ?>"
                            >
                                Edit
                            </a>

                            <form
                                method="post"
                                action="admin_events.php"
                                onsubmit="return confirm('Delete this event?');"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= nightout_escape($_SESSION['csrf_token']) ?>"
                                >

                                <input type="hidden" name="action" value="delete">

                                <input
                                    type="hidden"
                                    name="event_id"
                                    value="<?= (int) $event['event_id'] ?>"
                                >

                                <button class="button-secondary" type="submit">
                                    Delete
                                </button>

                            </form>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

</main>

<?php include __DIR__ . '/includes/site_footer.php'; ?>

</body>
</html>