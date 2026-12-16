<?php
require_once __DIR__ . '/admin_auth.php';

$counts = [
    'users' => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'events' => (int) $pdo->query('SELECT COUNT(*) FROM events')->fetchColumn(),
    'venues' => (int) $pdo->query('SELECT COUNT(*) FROM venues')->fetchColumn(),
    'plans' => (int) $pdo->query('SELECT COUNT(*) FROM plans')->fetchColumn(),
    'pending' => (int) $pdo->query(
        "SELECT COUNT(*) FROM plan_invitations WHERE status = 'pending'"
    )->fetchColumn(),
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Admin Dashboard | Night Out</title>

    <link rel="stylesheet" href="css/site.css">
</head>

<body>

<?php $activePage = 'admin'; include __DIR__ . '/includes/site_header.php'; ?>

<main class="site-shell">

    <section class="page-intro">

        <p class="eyebrow">NIGHT OUT CONTROL ROOM</p>

        <h1>Admin<br><span>dashboard.</span></h1>

        <p>
            Manage the events and venues that appear across Night Out.
            Changes made here are reflected throughout the website.
        </p>

    </section>

    <section class="dashboard-grid" aria-label="Website statistics">

        <article class="content-card dashboard-card">
            <span class="card-kicker">COMMUNITY</span>
            <h2 class="card-title"><?= $counts['users'] ?></h2>
            <p>Registered users</p>
        </article>

        <article class="content-card dashboard-card">
            <span class="card-kicker">WHAT'S ON</span>
            <h2 class="card-title"><?= $counts['events'] ?></h2>
            <p>Listed events</p>
        </article>

        <article class="content-card dashboard-card">
            <span class="card-kicker">LOCATIONS</span>
            <h2 class="card-title"><?= $counts['venues'] ?></h2>
            <p>Listed venues</p>
        </article>

        <article class="content-card dashboard-card">
            <span class="card-kicker">PLANNING</span>
            <h2 class="card-title"><?= $counts['plans'] ?></h2>
            <p>Created plans</p>
        </article>

        <article class="content-card dashboard-card">
            <span class="card-kicker">INVITATIONS</span>
            <h2 class="card-title"><?= $counts['pending'] ?></h2>
            <p>Pending invitations</p>
        </article>

    </section>

    <section class="content-section">

        <div class="section-heading">
            <div>
                <p class="eyebrow">MANAGE THE LISTINGS</p>
                <h2>Website content</h2>
            </div>
        </div>

        <div class="dashboard-grid">

            <article class="content-card dashboard-card">

                <span class="card-kicker">EVENT MANAGEMENT</span>

                <h2 class="card-title">Events</h2>

                <p>
                    Add new events, update event details and remove
                    listings that are no longer needed.
                </p>

                <a class="card-link" href="admin_events.php">
                    Manage events ↗
                </a>

            </article>

            <article class="content-card dashboard-card">

                <span class="card-kicker">VENUE MANAGEMENT</span>

                <h2 class="card-title">Venues</h2>

                <p>
                    Add venues, edit their details and keep
                    the location directory up to date.
                </p>

                <a class="card-link" href="admin_venues.php">
                    Manage venues ↗
                </a>

            </article>

        </div>

    </section>

</main>

<?php include __DIR__ . '/includes/site_footer.php'; ?>

</body>
</html>