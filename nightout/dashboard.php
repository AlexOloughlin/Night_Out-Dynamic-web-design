<?php
require_once __DIR__ . '/auth.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>My Dashboard | Night Out</title><link rel="stylesheet" href="css/site.css"></head>
<body>
<?php $activePage = 'dashboard'; include __DIR__ . '/includes/site_header.php'; ?>
<main class="site-shell">
    <section class="page-intro"><p class="eyebrow">YOUR NIGHT OUT SPACE</p><h1>Welcome back,<br><span><?= nightout_escape($_SESSION['username'] ?? 'there') ?>.</span></h1><p>Your account is ready. Pick up where you left off and start organising your next Galway night out.</p></section>
    <section class="dashboard-grid">
        <article class="content-card dashboard-card"><span class="card-kicker">DISCOVER</span><h2 class="card-title">Find an event</h2><p>Browse upcoming events and filter by category, venue, date or price.</p><a class="card-link" href="events.php">Explore events ↗</a></article>
        <article class="content-card dashboard-card"><span class="card-kicker">SAVE</span><h2 class="card-title">Your favourites</h2><p>Return to the events you've saved for another time.</p><a class="card-link" href="favourites.php">View favourites ↗</a></article>
        <article class="content-card dashboard-card"><span class="card-kicker">PLAN</span><h2 class="card-title">Organise a night</h2><p>Create a plan, set a date and keep your group on the same page.</p><a class="card-link" href="my_plans.php">Open My Plans ↗</a></article>
        <article class="content-card dashboard-card"><span class="card-kicker">ACCOUNT</span><h2 class="card-title">You're signed in</h2><p>Signed in as <strong><?= nightout_escape($_SESSION['username'] ?? 'there') ?></strong>. Account ID: <?= (int)$_SESSION['user_id'] ?>.</p><p class="card-meta">Use the Log out control in the navigation when you're finished.</p></article>
    </section>
</main>
<?php include __DIR__ . '/includes/site_footer.php'; ?>
</body></html>
