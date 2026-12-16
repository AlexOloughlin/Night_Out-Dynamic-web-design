<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db_connect.php';

$venues = $pdo->query(
    'SELECT v.venue_id, v.name, v.location, v.description, COUNT(e.event_id) AS event_count
     FROM venues v
     LEFT JOIN events e ON e.venue_id = v.venue_id
     GROUP BY v.venue_id, v.name, v.location, v.description
     ORDER BY v.name'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Venues | Night Out</title>
    <link rel="stylesheet" href="css/site.css">
</head>
<body>
<?php $activePage = 'venues'; include __DIR__ . '/includes/site_header.php'; ?>
<main class="site-shell">
    <section class="page-intro">
        <p class="eyebrow">KNOW THE PLACE</p>
        <h1>Find your<br><span>kind of night.</span></h1>
        <p>Explore the Galway venues in Night Out and discover where your next night could take you.</p>
    </section>
    <section aria-labelledby="venues-heading">
        <div class="section-heading">
            <div><p class="eyebrow">THE LOCAL LINE-UP</p><h2 id="venues-heading">Galway venues <span class="count"><?= count($venues) ?></span></h2></div>
        </div>
        <?php if (!$venues): ?>
            <div class="empty-state"><h3>No venues added yet</h3><p>Venues will appear here when they are added to the Night Out database.</p></div>
        <?php else: ?>
            <div class="venue-grid">
                <?php foreach ($venues as $venue): ?>
                    <article class="content-card venue-card">
                        <span class="card-kicker">GALWAY VENUE</span>
                        <h3 class="card-title"><?= nightout_escape($venue['name']) ?></h3>
                        <p class="venue-location"><?= nightout_escape($venue['location']) ?></p>
                        <p class="venue-description"><?= nightout_escape($venue['description'] ?? 'A Galway nightlife venue.') ?></p>
                        <span class="venue-count"><?= (int)$venue['event_count'] ?> <?= (int)$venue['event_count'] === 1 ? 'listed event' : 'listed events' ?></span>
                        <a class="card-link" href="events.php?venue=<?= (int)$venue['venue_id'] ?>">See events here ↗</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>
<?php include __DIR__ . '/includes/site_footer.php'; ?>
</body>
</html>
