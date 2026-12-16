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

            $venueId = filter_input(INPUT_POST, 'venue_id', FILTER_VALIDATE_INT);

            if (!$venueId || $venueId < 1) {
                throw new RuntimeException('Select a valid venue to delete.');
            }

            $usageStmt = $pdo->prepare(
                'SELECT COUNT(*) FROM events WHERE venue_id = ?'
            );

            $usageStmt->execute([$venueId]);

            if ((int) $usageStmt->fetchColumn() > 0) {
                throw new RuntimeException(
                    'This venue is used by one or more events. Move or delete those events before deleting the venue.'
                );
            }

            $deleteStmt = $pdo->prepare(
                'DELETE FROM venues WHERE venue_id = ?'
            );

            $deleteStmt->execute([$venueId]);

            $_SESSION['admin_notice'] = $deleteStmt->rowCount() > 0
                ? 'Venue deleted.'
                : 'That venue no longer exists.';

            header('Location: admin_venues.php');
            exit;
        }

        if ($action !== 'save') {
            throw new RuntimeException('Invalid venue action.');
        }

        $venueId = filter_input(INPUT_POST, 'venue_id', FILTER_VALIDATE_INT);
        $venueId = $venueId && $venueId > 0 ? $venueId : null;

        $name = trim((string) ($_POST['name'] ?? ''));
        $location = trim((string) ($_POST['location'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));

        if ($name === '' || strlen($name) > 100) {
            throw new RuntimeException(
                'Venue name must be between 1 and 100 characters.'
            );
        }

        if ($location === '' || strlen($location) > 150) {
            throw new RuntimeException(
                'Venue location must be between 1 and 150 characters.'
            );
        }

        if (strlen($description) > 10000) {
            throw new RuntimeException('Venue description is too long.');
        }

        if ($venueId) {

            $saveStmt = $pdo->prepare(
                'UPDATE venues
                 SET name = ?, location = ?, description = ?
                 WHERE venue_id = ?'
            );

            $saveStmt->execute([
                $name,
                $location,
                $description,
                $venueId
            ]);

            $_SESSION['admin_notice'] = 'Venue updated successfully.';

        } else {

            $saveStmt = $pdo->prepare(
                'INSERT INTO venues (name, location, description)
                 VALUES (?, ?, ?)'
            );

            $saveStmt->execute([
                $name,
                $location,
                $description
            ]);

            $_SESSION['admin_notice'] = 'New venue added successfully.';
        }

        header('Location: admin_venues.php');
        exit;

    } catch (RuntimeException $e) {

        $notice = $e->getMessage();

    } catch (Throwable $e) {

        error_log('Night Out admin venue error: ' . $e->getMessage());

        $notice = 'The venue could not be saved. Check the details and try again.';
    }
}

$editVenue = null;

$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);

if ($editId && $editId > 0) {

    $editStmt = $pdo->prepare(
        'SELECT venue_id, name, location, description
         FROM venues
         WHERE venue_id = ?'
    );

    $editStmt->execute([$editId]);
    $editVenue = $editStmt->fetch();

    if (!$editVenue) {
        $notice = 'That venue could not be found.';
    }
}

$venues = $pdo->query(
    'SELECT v.venue_id, v.name, v.location, v.description,
            (SELECT COUNT(*) FROM events e
             WHERE e.venue_id = v.venue_id) AS event_count
     FROM venues v
     ORDER BY v.name'
)->fetchAll();

$formValues = $editVenue ?: [
    'venue_id' => '',
    'name' => '',
    'location' => '',
    'description' => ''
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Manage Venues | Night Out</title>

    <link rel="stylesheet" href="css/site.css">
</head>

<body>

<?php $activePage = 'admin'; include __DIR__ . '/includes/site_header.php'; ?>

<main class="site-shell">

    <a class="back-link" href="admin.php">← Back to admin dashboard</a>

    <section class="page-intro">

        <p class="eyebrow">ADMINISTRATION</p>

        <h1>Manage<br><span>venues.</span></h1>

        <p>
            Keep the places listed on Night Out accurate and up to date.
        </p>

    </section>

    <?php if ($notice !== ''): ?>
        <div class="notice" role="status">
            <?= nightout_escape($notice) ?>
        </div>
    <?php endif; ?>

    <section class="panel-card filter-panel">

        <p class="eyebrow">
            <?= $editVenue ? 'UPDATE A LOCATION' : 'ADD A LOCATION' ?>
        </p>

        <h2><?= $editVenue ? 'Edit venue' : 'Add a new venue' ?></h2>

        <form method="post" action="admin_venues.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= nightout_escape($_SESSION['csrf_token']) ?>"
            >

            <input type="hidden" name="action" value="save">

            <input
                type="hidden"
                name="venue_id"
                value="<?= (int) ($formValues['venue_id'] ?? 0) ?>"
            >

            <div class="filters-grid">

                <div>
                    <label for="name">Venue name</label>
                    <input
                        id="name"
                        name="name"
                        maxlength="100"
                        required
                        value="<?= nightout_escape($formValues['name']) ?>"
                    >
                </div>

                <div>
                    <label for="location">Location</label>
                    <input
                        id="location"
                        name="location"
                        maxlength="150"
                        required
                        value="<?= nightout_escape($formValues['location']) ?>"
                    >
                </div>

                <div style="grid-column:1/-1;">

                    <label for="description">Description</label>

                    <textarea
                        id="description"
                        name="description"
                        maxlength="10000"
                    ><?= nightout_escape($formValues['description'] ?? '') ?></textarea>

                </div>

            </div>

            <div class="form-actions">

                <button type="submit">
                    <?= $editVenue ? 'Save changes' : 'Add venue' ?>
                    <span aria-hidden="true">↗</span>
                </button>

                <?php if ($editVenue): ?>
                    <a class="button button-secondary" href="admin_venues.php">
                        Cancel
                    </a>
                <?php endif; ?>

            </div>

        </form>

    </section>

    <section class="content-section">

        <div class="result-heading">
            <p class="eyebrow">CURRENT LOCATIONS</p>
            <h2>Venues <span class="count"><?= count($venues) ?></span></h2>
        </div>

        <?php if (!$venues): ?>

            <div class="empty-state">
                <h3>No venues yet</h3>
                <p>Add your first venue using the form above.</p>
            </div>

        <?php else: ?>

            <div class="venue-grid">

                <?php foreach ($venues as $venue): ?>

                    <article class="content-card venue-card">

                        <span class="card-kicker">VENUE</span>

                        <h3 class="card-title">
                            <?= nightout_escape($venue['name']) ?>
                        </h3>

                        <p class="venue-location">
                            <?= nightout_escape($venue['location']) ?>
                        </p>

                        <p class="venue-description">
                            <?= nightout_escape($venue['description'] ?? '') ?>
                        </p>

                        <span class="venue-count">
                            <?= (int) $venue['event_count'] ?> listed event(s)
                        </span>

                        <div class="form-actions">

                            <a
                                class="button button-secondary"
                                href="admin_venues.php?edit=<?= (int) $venue['venue_id'] ?>"
                            >
                                Edit
                            </a>

                            <form
                                method="post"
                                action="admin_venues.php"
                                onsubmit="return confirm('Delete this venue?');"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= nightout_escape($_SESSION['csrf_token']) ?>"
                                >

                                <input type="hidden" name="action" value="delete">

                                <input
                                    type="hidden"
                                    name="venue_id"
                                    value="<?= (int) $venue['venue_id'] ?>"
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