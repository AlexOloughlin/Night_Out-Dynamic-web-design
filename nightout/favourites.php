<?php
// Night Out - the logged-in user's saved events.
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT e.event_id, e.title, e.event_date, e.price,
            v.name AS venue_name, c.name AS category_name
     FROM favourites f
     JOIN events e ON f.event_id = e.event_id
     JOIN venues v ON e.venue_id = v.venue_id
     JOIN categories c ON e.category_id = c.category_id
     WHERE f.user_id = ?
     ORDER BY e.event_date ASC'
);
$stmt->execute([(int)$_SESSION['user_id']]);
$favourites = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>My Favourites | Night Out</title><link rel="stylesheet" href="css/site.css"></head>
<body>
<?php $activePage = 'favourites'; include __DIR__ . '/includes/site_header.php'; ?>
<main class="site-shell">
    <section class="page-intro"><p class="eyebrow">KEEP THE GOOD ONES CLOSE</p><h1>Your saved<br><span>line-up.</span></h1><p>All the events you've saved, together in one place. Come back whenever you're ready to make a plan.</p></section>
    <section aria-labelledby="favourites-heading">
        <div class="section-heading"><div><p class="eyebrow">YOUR COLLECTION</p><h2 id="favourites-heading">My favourites <span class="count"><?= count($favourites) ?></span></h2></div></div>
        <?php if (!$favourites): ?><div class="empty-state"><div class="empty-icon" aria-hidden="true">✳</div><h3>No favourites saved yet</h3><p>Explore Galway events and save the ones you want to remember.</p><a class="card-link" href="events.php">Explore events ↗</a></div><?php else: ?>
            <div class="event-grid">
            <?php foreach ($favourites as $event): ?>
                <article class="content-card event-card favourite-card">
                    <span class="card-kicker"><?= nightout_escape($event['category_name']) ?></span>
                    <h3 class="card-title"><?= nightout_escape($event['title']) ?></h3>
                    <p class="card-meta"><strong>Venue</strong> · <?= nightout_escape($event['venue_name']) ?></p>
                    <p class="card-meta"><strong>Date</strong> · <?= nightout_escape(date('D, j M Y · H:i', strtotime($event['event_date']))) ?></p>
                    <p class="price"><?= $event['price'] === null ? 'Price TBC' : ((float)$event['price'] == 0.0 ? 'Free' : '€' . number_format((float)$event['price'], 2)) ?></p>
                    <form method="post" action="favourite_action.php">
                        <input type="hidden" name="csrf_token" value="<?= nightout_escape($_SESSION['csrf_token']) ?>"><input type="hidden" name="event_id" value="<?= (int)$event['event_id'] ?>"><input type="hidden" name="action" value="remove"><input type="hidden" name="return_to" value="favourites">
                        <button type="submit" class="button-secondary">♥ Remove favourite</button>
                    </form>
                </article>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>
<?php include __DIR__ . '/includes/site_footer.php'; ?>
</body></html>
