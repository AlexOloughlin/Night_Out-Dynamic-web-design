<?php
require_once __DIR__ . '/../auth.php';

$activePage = $activePage ?? '';
$isLoggedIn = isset($_SESSION['user_id']);
$isAdmin = $isLoggedIn && !empty($_SESSION['is_admin']);
?>

<header class="site-header">

    <a class="site-logo" href="index.php" aria-label="Night Out home">
        NIGHT<span>OUT.</span>
    </a>

    <nav class="site-nav" aria-label="Main navigation">

        <a href="index.php" class="<?= $activePage === 'home' ? 'active' : '' ?>">
            Home
        </a>

        <a href="events.php" class="<?= $activePage === 'events' ? 'active' : '' ?>">
            Events
        </a>

        <a href="venues.php" class="<?= $activePage === 'venues' ? 'active' : '' ?>">
            Venues
        </a>

        <?php if ($isLoggedIn): ?>

            <a href="favourites.php" class="<?= $activePage === 'favourites' ? 'active' : '' ?>">
                Favourites
            </a>

            <a href="my_plans.php" class="<?= $activePage === 'plans' ? 'active' : '' ?>">
                My Plans
            </a>

            <a href="my_invitations.php" class="<?= $activePage === 'invitations' ? 'active' : '' ?>">
                Invitations
            </a>

            <a href="dashboard.php" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">
                Dashboard
            </a>

            <?php if ($isAdmin): ?>

                <a href="admin.php" class="<?= $activePage === 'admin' ? 'active' : '' ?>">
                    Admin
                </a>

            <?php endif; ?>

            <span class="nav-welcome">
                Hi, <?= nightout_escape($_SESSION['username'] ?? 'there') ?>
            </span>

            <form class="nav-logout" method="post" action="logout.php">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= nightout_escape($_SESSION['csrf_token']) ?>"
                >

                <button class="nav-logout-button" type="submit">
                    Log out
                </button>

            </form>

        <?php else: ?>

            <a href="login.php" class="<?= $activePage === 'login' ? 'active' : '' ?>">
                Log in
            </a>

            <a class="nav-register <?= $activePage === 'register' ? 'active' : '' ?>" href="register.php">
                Join Night Out
            </a>

        <?php endif; ?>

    </nav>

</header>