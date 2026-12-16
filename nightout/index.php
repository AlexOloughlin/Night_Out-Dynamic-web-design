<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Night Out | Discover Galway After Dark</title>
    <link rel="stylesheet" href="css/site.css">
</head>
<body>
<?php $activePage = 'home'; include __DIR__ . '/includes/site_header.php'; ?>
<main class="site-shell">
    <section class="home-hero">
        <div>
            <p class="eyebrow">GALWAY STARTS AFTER DARK</p>
            <h1>Your night.<br><span>Reimagined.</span></h1>
            <p class="home-hero-copy">Find something happening, save the events you love and bring your friends together. Less scrolling through group chats. More getting out there.</p>
            <div class="home-actions">
                <a class="button" href="events.php">Explore events <span aria-hidden="true">↗</span></a>
                <a class="button button-secondary" href="venues.php">Discover venues</a>
            </div>
        </div>
        <div class="home-art" aria-hidden="true">
            <div class="home-orbit"></div>
            <div class="home-orbit-mark">✳</div>
        </div>
    </section>

    <section class="content-section">
        <div class="section-heading">
            <div><p class="eyebrow">MAKE THE MOST OF TONIGHT</p><h2>One place. Better plans.</h2></div>
        </div>
        <div class="card-grid">
            <article class="feature-card"><span class="card-kicker">01 / DISCOVER</span><h3>Find your scene</h3><p>Browse Galway events and venues to find something that suits your mood and budget.</p><a class="card-link" href="events.php">Explore events ↗</a></article>
            <article class="feature-card"><span class="card-kicker">02 / SAVE</span><h3>Keep your favourites</h3><p>Save events you want to come back to and keep your shortlist in one place.</p><a class="card-link" href="favourites.php">My favourites ↗</a></article>
            <article class="feature-card"><span class="card-kicker">03 / PLAN</span><h3>Bring everyone together</h3><p>Create a night-out plan and organise the details with your group.</p><a class="card-link" href="my_plans.php">Plan your night ↗</a></article>
        </div>
    </section>
</main>
<?php include __DIR__ . '/includes/site_footer.php'; ?>
</body>
</html>
