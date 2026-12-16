<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db_connect.php';

if (empty($_SESSION['user_id']) || !filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT)) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: my_invitations.php');
    exit;
}

if (!nightout_valid_csrf()) {
    http_response_code(403);
    exit('Your security token was invalid. Please go back, refresh the page and try again.');
}

$userId = (int) $_SESSION['user_id'];
$invitationId = filter_input(INPUT_POST, 'invitation_id', FILTER_VALIDATE_INT);
$rawAction = $_POST['action'] ?? '';
$action = is_string($rawAction) ? $rawAction : '';

if (!$invitationId || $invitationId < 1 || !in_array($action, ['accept', 'decline'], true)) {
    $_SESSION['invitation_notice'] = 'That invitation could not be processed.';
    header('Location: my_invitations.php');
    exit;
}

try {
    $pdo->beginTransaction();

    // The invitation can only be answered by the account it was sent to.
    $invitationStmt = $pdo->prepare(
        "SELECT invitation_id, plan_id
         FROM plan_invitations
         WHERE invitation_id = ?
           AND invited_user_id = ?
           AND status = 'pending'
         FOR UPDATE"
    );

    $invitationStmt->execute([$invitationId, $userId]);
    $invitation = $invitationStmt->fetch();

    if (!$invitation) {
        $pdo->rollBack();

        $_SESSION['invitation_notice'] = 'That invitation is no longer available.';
        header('Location: my_invitations.php');
        exit;
    }

    if ($action === 'accept') {

        // The composite primary key on plan_members prevents duplicate memberships.
        $memberStmt = $pdo->prepare(
            'INSERT IGNORE INTO plan_members (plan_id, user_id) VALUES (?, ?)'
        );

        $memberStmt->execute([(int) $invitation['plan_id'], $userId]);

        $statusStmt = $pdo->prepare(
            "UPDATE plan_invitations
             SET status = 'accepted', responded_at = CURRENT_TIMESTAMP
             WHERE invitation_id = ? AND invited_user_id = ? AND status = 'pending'"
        );

        $statusStmt->execute([$invitationId, $userId]);

        $pdo->commit();

        $_SESSION['invitation_notice'] = 'Invitation accepted. You are now a member of the plan.';

    } else {

        $statusStmt = $pdo->prepare(
            "UPDATE plan_invitations
             SET status = 'declined', responded_at = CURRENT_TIMESTAMP
             WHERE invitation_id = ? AND invited_user_id = ? AND status = 'pending'"
        );

        $statusStmt->execute([$invitationId, $userId]);

        $pdo->commit();

        $_SESSION['invitation_notice'] = 'Invitation declined.';
    }

    header('Location: my_invitations.php');
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Night Out respond invitation error: ' . $e->getMessage());

    $_SESSION['invitation_notice'] = 'We could not update that invitation. Please try again.';
    header('Location: my_invitations.php');
    exit;
}