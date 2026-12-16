<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db_connect.php';

if (empty($_SESSION['user_id']) || !filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT)) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];

$notice = $_SESSION['invitation_notice'] ?? '';
unset($_SESSION['invitation_notice']);

$stmt = $pdo->prepare(
    "SELECT pi.invitation_id, pi.created_at,
            p.plan_id, p.title, p.plan_date,
            u.username AS organiser_username
     FROM plan_invitations pi
     INNER JOIN plans p ON p.plan_id = pi.plan_id
     INNER JOIN users u ON u.user_id = pi.invited_by
     WHERE pi.invited_user_id = ?
       AND pi.status = 'pending'
     ORDER BY pi.created_at DESC"
);

$stmt->execute([$userId]);
$invitations = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Invitations | Night Out</title>

    <link rel="stylesheet" href="css/site.css">
</head>

<body>

<?php $activePage = 'invitations'; include __DIR__ . '/includes/site_header.php'; ?>

<main class="plans-shell">

    <section class="plans-intro">

        <p class="eyebrow">YOU'RE ON THE LIST</p>

        <h1>Your <span>invitations.</span></h1>

        <p>
            See who's inviting you out. Accept an invitation to join the plan,
            or decline if you can't make it.
        </p>

    </section>

    <?php if ($notice !== ''): ?>

        <div class="notice" role="status">
            <?= nightout_escape($notice) ?>
        </div>

    <?php endif; ?>

    <section class="plans-list-section" aria-labelledby="invitations-heading">

        <div class="section-heading">

            <div>

                <p class="eyebrow">WAITING FOR YOUR REPLY</p>

                <h2 id="invitations-heading">
                    Pending invitations
                    <span class="count"><?= count($invitations) ?></span>
                </h2>

            </div>

        </div>

        <?php if (!$invitations): ?>

            <div class="empty-state">

                <div class="empty-icon" aria-hidden="true">✳</div>

                <h3>You're all caught up</h3>

                <p>
                    You don't have any pending plan invitations at the moment.
                    New invitations will appear here.
                </p>

            </div>

        <?php else: ?>

            <div class="plan-grid">

                <?php foreach ($invitations as $invitation): ?>

                    <article class="plan-card">

                        <div class="plan-card-top">

                            <span class="plan-tag">PLAN INVITATION</span>

                            <span class="plan-date">
                                <?= nightout_escape(date('D, j M Y', strtotime($invitation['plan_date']))) ?>
                            </span>

                        </div>

                        <h3><?= nightout_escape($invitation['title']) ?></h3>

                        <p class="plan-owner">
                            Invited by <?= nightout_escape($invitation['organiser_username']) ?>
                        </p>

                        <p class="plan-owner" style="margin-top:7px;">
                            Received <?= nightout_escape(date('j M Y', strtotime($invitation['created_at']))) ?>
                        </p>

                        <div class="actions">

                            <form method="post" action="respond_invitation.php">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= nightout_escape($_SESSION['csrf_token']) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="invitation_id"
                                    value="<?= (int) $invitation['invitation_id'] ?>"
                                >

                                <button type="submit" name="action" value="accept">
                                    Accept invitation
                                </button>

                            </form>

                            <form method="post" action="respond_invitation.php">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= nightout_escape($_SESSION['csrf_token']) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="invitation_id"
                                    value="<?= (int) $invitation['invitation_id'] ?>"
                                >

                                <button
                                    class="button-secondary"
                                    type="submit"
                                    name="action"
                                    value="decline"
                                >
                                    Decline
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