<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db_connect.php';

if (empty($_SESSION['user_id']) || !filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT)) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$planId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$planId || $planId < 1) {
    http_response_code(404);
    exit('Plan not found.');
}

$planStmt = $pdo->prepare(
    "SELECT p.plan_id, p.owner_id, p.title, p.plan_date, p.created_at,
            u.username AS owner_username,
            (p.owner_id = ?) AS is_owner
     FROM plans p
     INNER JOIN users u ON u.user_id = p.owner_id
     WHERE p.plan_id = ?
       AND (
            p.owner_id = ?
            OR EXISTS (
                SELECT 1 FROM plan_members pm
                WHERE pm.plan_id = p.plan_id AND pm.user_id = ?
            )
       )"
);

$planStmt->execute([$userId, $planId, $userId, $userId]);
$plan = $planStmt->fetch();

if (!$plan) {
    http_response_code(404);
    exit('Plan not found or you do not have permission to view it.');
}

$isOwner = !empty($plan['is_owner']);

// The organiser is displayed separately; these are the other accepted members.
$membersStmt = $pdo->prepare(
    'SELECT u.user_id, u.username
     FROM plan_members pm
     INNER JOIN users u ON u.user_id = pm.user_id
     WHERE pm.plan_id = ? AND pm.user_id <> ?
     ORDER BY u.username ASC'
);

$membersStmt->execute([$planId, (int) $plan['owner_id']]);
$members = $membersStmt->fetchAll();

// Load event suggestions and the total number of votes for each one.
$optionsStmt = $pdo->prepare(
    'SELECT po.option_id, e.event_id, e.title, e.event_date, e.price,
            v.name AS venue_name, c.name AS category_name,
            (SELECT COUNT(*) FROM votes vt
             WHERE vt.plan_id = po.plan_id AND vt.option_id = po.option_id) AS vote_count
     FROM plan_options po
     INNER JOIN events e ON e.event_id = po.event_id
     INNER JOIN venues v ON v.venue_id = e.venue_id
     INNER JOIN categories c ON c.category_id = e.category_id
     WHERE po.plan_id = ?
     ORDER BY vote_count DESC, e.event_date ASC'
);

$optionsStmt->execute([$planId]);
$options = $optionsStmt->fetchAll();

$userVoteStmt = $pdo->prepare(
    'SELECT option_id FROM votes WHERE plan_id = ? AND user_id = ? LIMIT 1'
);

$userVoteStmt->execute([$planId, $userId]);
$userVoteOptionId = $userVoteStmt->fetchColumn();
$userVoteOptionId = $userVoteOptionId === false ? null : (int) $userVoteOptionId;

$totalVotes = 0;
$highestVotes = 0;
$leaders = [];

foreach ($options as $option) {
    $voteCount = (int) $option['vote_count'];
    $totalVotes += $voteCount;

    if ($voteCount > $highestVotes) {
        $highestVotes = $voteCount;
        $leaders = [$option];
    } elseif ($voteCount > 0 && $voteCount === $highestVotes) {
        $leaders[] = $option;
    }
}

$notice = $_SESSION['plan_notice'] ?? '';
unset($_SESSION['plan_notice']);

if (isset($_GET['updated']) && $_GET['updated'] === '1') {
    $notice = 'Your plan details have been updated.';
}

// Organiser-only invitation management from Session 6.
$pendingInvitations = [];
$searchResults = [];
$searchTerm = '';
$searchError = '';

if ($isOwner) {
    $pendingStmt = $pdo->prepare(
        "SELECT pi.invitation_id, pi.created_at, u.username
         FROM plan_invitations pi
         INNER JOIN users u ON u.user_id = pi.invited_user_id
         WHERE pi.plan_id = ? AND pi.status = 'pending'
         ORDER BY pi.created_at DESC"
    );

    $pendingStmt->execute([$planId]);
    $pendingInvitations = $pendingStmt->fetchAll();

    $rawSearchTerm = $_GET['search_username'] ?? '';
    $searchTerm = is_string($rawSearchTerm) ? trim($rawSearchTerm) : '';

    if ($searchTerm !== '') {
        $searchLength = function_exists('mb_strlen')
            ? mb_strlen($searchTerm, 'UTF-8')
            : strlen($searchTerm);

        if ($searchLength < 2) {
            $searchError = 'Enter at least two characters to search for a username.';
        } elseif ($searchLength > 50) {
            $searchError = 'Usernames can be no longer than 50 characters.';
        } else {
            $searchStmt = $pdo->prepare(
                "SELECT u.user_id, u.username,
                        EXISTS (
                            SELECT 1 FROM plan_members pm
                            WHERE pm.plan_id = ? AND pm.user_id = u.user_id
                        ) AS is_member,
                        EXISTS (
                            SELECT 1 FROM plan_invitations pi
                            WHERE pi.plan_id = ? AND pi.invited_user_id = u.user_id
                              AND pi.status = 'pending'
                        ) AS has_pending_invite
                 FROM users u
                 WHERE u.username LIKE ? AND u.user_id <> ?
                 ORDER BY u.username ASC
                 LIMIT 10"
            );

            $searchStmt->execute([
                $planId,
                $planId,
                $searchTerm . '%',
                $userId
            ]);

            $searchResults = $searchStmt->fetchAll();
        }
    }
}

// Members can search for events happening on the date of this plan.
$eventSearchRaw = $_GET['event_search'] ?? '';
$eventSearch = is_string($eventSearchRaw) ? trim($eventSearchRaw) : '';
$eventSearchError = '';
$availableEvents = [];

if (strlen($eventSearch) > 100) {
    $eventSearchError = 'Event search must be 100 characters or fewer.';
    $eventSearch = substr($eventSearch, 0, 100);
}

$eventSql =
    'SELECT e.event_id, e.title, e.event_date, e.price,
            v.name AS venue_name, c.name AS category_name
     FROM events e
     INNER JOIN venues v ON v.venue_id = e.venue_id
     INNER JOIN categories c ON c.category_id = e.category_id
     WHERE DATE(e.event_date) = ?
       AND e.event_date >= NOW()
       AND NOT EXISTS (
            SELECT 1 FROM plan_options po
            WHERE po.plan_id = ? AND po.event_id = e.event_id
       )';

$eventParams = [$plan['plan_date'], $planId];

if ($eventSearch !== '') {
    $eventSql .= ' AND e.title LIKE ?';
    $eventParams[] = '%' . $eventSearch . '%';
}

$eventSql .= ' ORDER BY e.event_date ASC LIMIT 12';

$availableStmt = $pdo->prepare($eventSql);
$availableStmt->execute($eventParams);
$availableEvents = $availableStmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= nightout_escape($plan['title']) ?> | Night Out</title>
    <link rel="stylesheet" href="css/site.css">
</head>

<body>

<?php $activePage = 'plans'; include __DIR__ . '/includes/site_header.php'; ?>

<main class="plans-shell detail-shell">

    <a class="back-link" href="my_plans.php">← Back to my plans</a>

    <?php if ($notice !== ''): ?>
        <div class="notice" role="status">
            <?= nightout_escape($notice) ?>
        </div>
    <?php endif; ?>

    <!-- PLAN DETAILS -->

    <section class="detail-card">

        <p class="eyebrow">THE NIGHT IS TAKING SHAPE</p>

        <span class="plan-tag">
            <?= $isOwner ? 'YOUR PLAN' : 'JOINED PLAN' ?>
        </span>

        <h1><?= nightout_escape($plan['title']) ?></h1>

        <div class="detail-meta">

            <div>
                <span>DATE</span>
                <strong>
                    <?= nightout_escape(date('l, j F Y', strtotime($plan['plan_date']))) ?>
                </strong>
            </div>

            <div>
                <span>ORGANISER</span>
                <strong><?= nightout_escape($plan['owner_username']) ?></strong>
            </div>

            <div>
                <span>MEMBERS</span>
                <strong><?= count($members) + 1 ?></strong>
            </div>

        </div>

        <?php if ($isOwner): ?>
            <a class="plan-button inline-button" href="edit_plan.php?id=<?= (int) $plan['plan_id'] ?>">
                Edit plan details <span aria-hidden="true">↗</span>
            </a>
        <?php endif; ?>

    </section>

    <!-- INVITATIONS: SESSION 6 -->

    <?php if ($isOwner): ?>

        <section class="options-section">

            <div class="create-card">

                <div class="section-heading">
                    <div>
                        <p class="eyebrow">GET THE GROUP TOGETHER</p>
                        <h2>Invite people</h2>
                    </div>
                    <span class="spark" aria-hidden="true">✳</span>
                </div>

                <p class="muted">
                    Search for someone's Night Out username.
                    They'll receive an invitation and can accept or decline it.
                </p>

                <form method="get" action="view_plan.php" class="plan-form">

                    <input type="hidden" name="id" value="<?= (int) $planId ?>">

                    <label for="search_username">Search by username</label>

                    <input
                        id="search_username"
                        name="search_username"
                        type="text"
                        maxlength="50"
                        minlength="2"
                        value="<?= nightout_escape($searchTerm) ?>"
                        placeholder="Start typing a username"
                        required
                    >

                    <button class="plan-button" type="submit">
                        Search users <span aria-hidden="true">↗</span>
                    </button>

                </form>

                <?php if ($searchError !== ''): ?>

                    <div class="notice error-notice" role="alert" style="margin-top:18px;">
                        <?= nightout_escape($searchError) ?>
                    </div>

                <?php elseif ($searchTerm !== ''): ?>

                    <div style="margin-top:24px;">

                        <h3>Search results</h3>

                        <?php if (!$searchResults): ?>

                            <div class="empty-state compact-empty">
                                <p>
                                    No users found starting with
                                    "<?= nightout_escape($searchTerm) ?>".
                                    Check the spelling and try again.
                                </p>
                            </div>

                        <?php else: ?>

                            <div class="plan-grid">

                                <?php foreach ($searchResults as $result): ?>

                                    <article class="plan-card">

                                        <span class="plan-tag">NIGHT OUT MEMBER</span>

                                        <h3><?= nightout_escape($result['username']) ?></h3>

                                        <?php if (!empty($result['is_member'])): ?>

                                            <p class="plan-owner">Already a member of this plan.</p>

                                        <?php elseif (!empty($result['has_pending_invite'])): ?>

                                            <p class="plan-owner">Invitation already sent — awaiting a reply.</p>

                                        <?php else: ?>

                                            <p class="plan-owner">Not yet part of this plan.</p>

                                            <form method="post" action="send_invitation.php" class="actions">

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= nightout_escape($_SESSION['csrf_token']) ?>"
                                                >

                                                <input type="hidden" name="plan_id" value="<?= (int) $planId ?>">

                                                <input
                                                    type="hidden"
                                                    name="username"
                                                    value="<?= nightout_escape($result['username']) ?>"
                                                >

                                                <button type="submit">Send invitation</button>

                                            </form>

                                        <?php endif; ?>

                                    </article>

                                <?php endforeach; ?>

                            </div>

                        <?php endif; ?>

                    </div>

                <?php endif; ?>

            </div>

        </section>

        <section class="options-section">

            <div class="section-heading">
                <div>
                    <p class="eyebrow">WAITING FOR A REPLY</p>
                    <h2>
                        Pending invitations
                        <span class="count"><?= count($pendingInvitations) ?></span>
                    </h2>
                </div>
            </div>

            <?php if (!$pendingInvitations): ?>

                <div class="empty-state compact-empty">
                    <p>No invitations are waiting for a response.</p>
                </div>

            <?php else: ?>

                <div class="plan-grid">

                    <?php foreach ($pendingInvitations as $pending): ?>

                        <article class="plan-card">

                            <span class="plan-tag">INVITATION SENT</span>

                            <h3><?= nightout_escape($pending['username']) ?></h3>

                            <p class="plan-owner">
                                Sent <?= nightout_escape(date('j M Y', strtotime($pending['created_at']))) ?>
                                · Awaiting response
                            </p>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    <?php endif; ?>

    <!-- PLAN MEMBERS -->

    <section class="options-section">

        <div class="section-heading">
            <div>
                <p class="eyebrow">THE PEOPLE COMING ALONG</p>
                <h2>
                    Plan members
                    <span class="count"><?= count($members) + 1 ?></span>
                </h2>
            </div>
        </div>

        <div class="plan-grid">

            <article class="plan-card">
                <span class="plan-tag">ORGANISER</span>
                <h3><?= nightout_escape($plan['owner_username']) ?></h3>
                <p class="plan-owner">Created this plan</p>
            </article>

            <?php foreach ($members as $member): ?>

                <article class="plan-card">
                    <span class="plan-tag">MEMBER</span>
                    <h3><?= nightout_escape($member['username']) ?></h3>
                    <p class="plan-owner">Accepted invitation</p>
                </article>

            <?php endforeach; ?>

        </div>

    </section>

    <!-- EVENT SUGGESTIONS -->

    <section class="options-section">

        <div class="create-card">

            <div class="section-heading">
                <div>
                    <p class="eyebrow">BUILD THE SHORTLIST</p>
                    <h2>Suggest an event</h2>
                </div>
                <span class="spark" aria-hidden="true">✳</span>
            </div>

            <p class="muted">
                Find events happening on
                <?= nightout_escape(date('j F Y', strtotime($plan['plan_date']))) ?>.
                Every plan member can suggest an event.
            </p>

            <form method="get" action="view_plan.php" class="plan-form">

                <input type="hidden" name="id" value="<?= (int) $planId ?>">

                <label for="event_search">Search event title</label>

                <input
                    id="event_search"
                    name="event_search"
                    type="search"
                    maxlength="100"
                    value="<?= nightout_escape($eventSearch) ?>"
                    placeholder="Search events for this date"
                >

                <button class="plan-button" type="submit">
                    Find events <span aria-hidden="true">↗</span>
                </button>

            </form>

            <?php if ($eventSearchError !== ''): ?>
                <div class="notice error-notice" role="alert" style="margin-top:18px;">
                    <?= nightout_escape($eventSearchError) ?>
                </div>
            <?php endif; ?>

            <?php if (!$availableEvents): ?>

                <div class="empty-state compact-empty" style="margin-top:22px;">

                    <h3>No matching events available</h3>

                    <p>
                        There are no un-suggested events matching this plan date and search.
                        Try another search, or check the Events page for available listings.
                    </p>

                </div>

            <?php else: ?>

                <div class="plan-grid" style="margin-top:22px;">

                    <?php foreach ($availableEvents as $event): ?>

                        <article class="plan-card">

                            <span class="plan-tag">
                                <?= nightout_escape($event['category_name']) ?>
                            </span>

                            <h3><?= nightout_escape($event['title']) ?></h3>

                            <p class="plan-owner">
                                <?= nightout_escape($event['venue_name']) ?>
                            </p>

                            <p class="plan-owner">
                                <?= nightout_escape(date('D, j M · H:i', strtotime($event['event_date']))) ?>
                            </p>

                            <p class="event-price">
                                <?= $event['price'] === null
                                    ? 'Price TBC'
                                    : ((float) $event['price'] == 0.0
                                        ? 'Free'
                                        : '€' . number_format((float) $event['price'], 2))
                                ?>
                            </p>

                            <form method="post" action="add_plan_option.php" class="actions">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= nightout_escape($_SESSION['csrf_token']) ?>"
                                >

                                <input type="hidden" name="plan_id" value="<?= (int) $planId ?>">

                                <input
                                    type="hidden"
                                    name="event_id"
                                    value="<?= (int) $event['event_id'] ?>"
                                >

                                <button type="submit">Add to plan</button>

                            </form>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>

    </section>

    <!-- GROUP VOTING -->

    <section class="options-section">

        <div class="section-heading">
            <div>
                <p class="eyebrow">MAKE THE GROUP DECISION</p>
                <h2>
                    Group voting
                    <span class="count"><?= $totalVotes ?></span>
                </h2>
            </div>
        </div>

        <?php if (!$options): ?>

            <div class="empty-state compact-empty">
                <h3>No event suggestions yet</h3>
                <p>Suggest an event above to give the group something to vote on.</p>
            </div>

        <?php else: ?>

            <?php if ($highestVotes > 0 && count($leaders) === 1): ?>

                <div class="notice" role="status">
                    Current favourite:
                    <strong><?= nightout_escape($leaders[0]['title']) ?></strong>
                    with <?= $highestVotes ?> vote<?= $highestVotes === 1 ? '' : 's' ?>.
                </div>

            <?php elseif ($highestVotes > 0 && count($leaders) > 1): ?>

                <div class="notice" role="status">
                    It's currently a tie between <?= count($leaders) ?> events,
                    each with <?= $highestVotes ?> vote<?= $highestVotes === 1 ? '' : 's' ?>.
                </div>

            <?php else: ?>

                <div class="notice" role="status">
                    No votes have been cast yet. Be the first to choose an event.
                </div>

            <?php endif; ?>

            <div class="plan-grid">

                <?php foreach ($options as $option): ?>

                    <article class="plan-card">

                        <span class="plan-tag">
                            <?= nightout_escape($option['category_name']) ?>
                            · <?= (int) $option['vote_count'] ?>
                            vote<?= (int) $option['vote_count'] === 1 ? '' : 's' ?>
                        </span>

                        <h3><?= nightout_escape($option['title']) ?></h3>

                        <p class="plan-owner">
                            <?= nightout_escape($option['venue_name']) ?>
                        </p>

                        <p class="plan-owner">
                            <?= nightout_escape(date('D, j M Y · H:i', strtotime($option['event_date']))) ?>
                        </p>

                        <p class="event-price">
                            <?= $option['price'] === null
                                ? 'Price TBC'
                                : ((float) $option['price'] == 0.0
                                    ? 'Free'
                                    : '€' . number_format((float) $option['price'], 2))
                            ?>
                        </p>

                        <?php if ($userVoteOptionId === (int) $option['option_id']): ?>

                            <p class="plan-owner" style="margin-top:14px;color:var(--no-lime);font-weight:800;">
                                ✓ Your current vote
                            </p>

                        <?php else: ?>

                            <form method="post" action="vote.php" class="actions">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= nightout_escape($_SESSION['csrf_token']) ?>"
                                >

                                <input type="hidden" name="plan_id" value="<?= (int) $planId ?>">

                                <input
                                    type="hidden"
                                    name="option_id"
                                    value="<?= (int) $option['option_id'] ?>"
                                >

                                <button type="submit">
                                    <?= $userVoteOptionId === null
                                        ? 'Vote for this event'
                                        : 'Change my vote'
                                    ?>
                                </button>

                            </form>

                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

</main>

<?php include __DIR__ . '/includes/site_footer.php'; ?>

</body>
</html>