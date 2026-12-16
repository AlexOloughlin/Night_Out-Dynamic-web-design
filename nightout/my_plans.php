<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db_connect.php';

if (empty($_SESSION['user_id']) || !filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT)) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];

$notice = $_SESSION['plan_notice'] ?? '';
unset($_SESSION['plan_notice']);

$sql = "SELECT
            p.plan_id,
            p.owner_id,
            p.title,
            p.plan_date,
            p.created_at,
            u.username AS owner_username,
            (p.owner_id = ?) AS is_owner
        FROM plans p
        INNER JOIN users u ON u.user_id = p.owner_id
        WHERE p.owner_id = ?
           OR EXISTS (
                SELECT 1
                FROM plan_members pm
                WHERE pm.plan_id = p.plan_id
                  AND pm.user_id = ?
           )
        ORDER BY p.plan_date ASC, p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$userId, $userId, $userId]);
$plans = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Plans | Night Out</title>
    <link rel="stylesheet" href="css/site.css">
</head>
<body>
<?php $activePage = 'plans'; include __DIR__ . '/includes/site_header.php'; ?>

<main class="plans-shell">
    <section class="plans-intro">
        <p class="eyebrow">MAKE IT A NIGHT TO REMEMBER</p>
        <h1>Your nights.<br><span>Your plans.</span></h1>
        <p>Create a plan, pick a date and keep your group organised in one place.</p>
    </section>

    <?php if ($notice !== ''): ?>
        <div class="notice" role="status"><?= nightout_escape($notice) ?></div>
    <?php endif; ?>

    <section class="create-card" aria-labelledby="create-plan-heading">
        <div class="section-heading">
            <div>
                <p class="eyebrow">START SOMETHING</p>
                <h2 id="create-plan-heading">Create a plan</h2>
            </div>
            <span class="spark" aria-hidden="true">✳</span>
        </div>
        <form action="create_plan.php" method="post" class="plan-form">
            <input type="hidden" name="csrf_token" value="<?= nightout_escape($_SESSION['csrf_token']) ?>">
            <label for="title">Give your night a name</label>
            <input id="title" name="title" type="text" maxlength="150" placeholder="e.g. Friday Night Crew" required>

            <label for="plan_date">When are you going?</label>
            <input id="plan_date" name="plan_date" type="date" min="<?= date('Y-m-d') ?>" required>

            <button class="plan-button" type="submit">Create my plan <span aria-hidden="true">↗</span></button>
        </form>
        <p class="form-hint">You can edit the plan name and date later. Events and group voting will be added in the next sessions.</p>
    </section>

    <section class="plans-list-section" aria-labelledby="your-plans-heading">
        <div class="section-heading">
            <div>
                <p class="eyebrow">YOUR LINE-UP</p>
                <h2 id="your-plans-heading">Your plans <span class="count"><?= count($plans) ?></span></h2>
            </div>
        </div>

        <?php if (!$plans): ?>
            <div class="empty-state">
                <div class="empty-icon" aria-hidden="true">✳</div>
                <h3>No plans just yet</h3>
                <p>Create your first night out using the form above. It will appear here once saved.</p>
            </div>
        <?php else: ?>
            <div class="plan-grid">
                <?php foreach ($plans as $plan): ?>
                    <article class="plan-card">
                        <div class="plan-card-top">
                            <span class="plan-tag"><?= !empty($plan['is_owner']) ? 'YOUR PLAN' : 'JOINED PLAN' ?></span>
                            <span class="plan-date"><?= nightout_escape(date('D, j M Y', strtotime($plan['plan_date']))) ?></span>
                        </div>
                        <h3><?= nightout_escape($plan['title']) ?></h3>
                        <p class="plan-owner">Organised by <?= nightout_escape($plan['owner_username']) ?></p>
                        <a class="text-link" href="view_plan.php?id=<?= (int) $plan['plan_id'] ?>">View plan <span aria-hidden="true">↗</span></a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php include __DIR__ . '/includes/site_footer.php'; ?>
</body>
</html>
