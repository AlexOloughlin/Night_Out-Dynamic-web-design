<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db_connect.php';

if (empty($_SESSION['user_id']) || !filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT)) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: my_plans.php');
    exit;
}

if (!nightout_valid_csrf()) {
    http_response_code(403);
    exit('Your security token was invalid. Please go back, refresh the page and try again.');
}

$userId = (int) $_SESSION['user_id'];
$planId = filter_input(INPUT_POST, 'plan_id', FILTER_VALIDATE_INT);
$rawUsername = $_POST['username'] ?? '';
$targetUsername = is_string($rawUsername) ? trim($rawUsername) : '';

if (!$planId || $planId < 1) {
    $_SESSION['plan_notice'] = 'We could not find that plan.';
    header('Location: my_plans.php');
    exit;
}

if ($targetUsername === '' || strlen($targetUsername) > 50) {
    $_SESSION['plan_notice'] = 'Enter a valid username to send an invitation.';
    header('Location: view_plan.php?id=' . $planId);
    exit;
}

try {
    $pdo->beginTransaction();

    // Only the owner of this plan can invite people.
    $ownerStmt = $pdo->prepare(
        'SELECT plan_id FROM plans WHERE plan_id = ? AND owner_id = ? FOR UPDATE'
    );
    $ownerStmt->execute([$planId, $userId]);

    if (!$ownerStmt->fetch()) {
        $pdo->rollBack();
        http_response_code(403);
        exit('Only the plan organiser can send invitations.');
    }

    $userStmt = $pdo->prepare(
        'SELECT user_id, username FROM users WHERE username = ? LIMIT 1'
    );
    $userStmt->execute([$targetUsername]);
    $targetUser = $userStmt->fetch();

    if (!$targetUser) {
        $pdo->rollBack();
        $_SESSION['plan_notice'] = 'No account was found with that username.';
        header('Location: view_plan.php?id=' . $planId);
        exit;
    }

    $targetUserId = (int) $targetUser['user_id'];

    if ($targetUserId === $userId) {
        $pdo->rollBack();
        $_SESSION['plan_notice'] = 'You are already the organiser of this plan.';
        header('Location: view_plan.php?id=' . $planId);
        exit;
    }

    $memberStmt = $pdo->prepare(
        'SELECT 1 FROM plan_members WHERE plan_id = ? AND user_id = ? LIMIT 1'
    );
    $memberStmt->execute([$planId, $targetUserId]);

    if ($memberStmt->fetchColumn()) {
        $pdo->rollBack();
        $_SESSION['plan_notice'] = $targetUser['username'] . ' is already a member of this plan.';
        header('Location: view_plan.php?id=' . $planId);
        exit;
    }

    $existingStmt = $pdo->prepare(
        'SELECT invitation_id, status
         FROM plan_invitations
         WHERE plan_id = ? AND invited_user_id = ?
         FOR UPDATE'
    );
    $existingStmt->execute([$planId, $targetUserId]);
    $existingInvitation = $existingStmt->fetch();

    if ($existingInvitation && $existingInvitation['status'] === 'pending') {
        $pdo->rollBack();
        $_SESSION['plan_notice'] = 'An invitation has already been sent to ' . $targetUser['username'] . '.';
        header('Location: view_plan.php?id=' . $planId);
        exit;
    }

    if ($existingInvitation && $existingInvitation['status'] === 'accepted') {
        // Repair a missing membership record if an older or interrupted request left one behind.
        $repairStmt = $pdo->prepare(
            'INSERT IGNORE INTO plan_members (plan_id, user_id) VALUES (?, ?)'
        );
        $repairStmt->execute([$planId, $targetUserId]);

        $pdo->commit();

        $_SESSION['plan_notice'] = $targetUser['username'] . ' has already accepted this invitation.';
        header('Location: view_plan.php?id=' . $planId);
        exit;
    }

    if ($existingInvitation) {
        // Allow the organiser to invite the same person again after a declined invitation.
        $updateStmt = $pdo->prepare(
            "UPDATE plan_invitations
             SET invited_by = ?, status = 'pending', created_at = CURRENT_TIMESTAMP, responded_at = NULL
             WHERE invitation_id = ?"
        );
        $updateStmt->execute([$userId, $existingInvitation['invitation_id']]);

    } else {
        $insertStmt = $pdo->prepare(
            "INSERT INTO plan_invitations (plan_id, invited_user_id, invited_by, status)
             VALUES (?, ?, ?, 'pending')"
        );
        $insertStmt->execute([$planId, $targetUserId, $userId]);
    }

    $pdo->commit();

    $_SESSION['plan_notice'] = 'Invitation sent to ' . $targetUser['username'] . '.';
    header('Location: view_plan.php?id=' . $planId);
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Night Out send invitation error: ' . $e->getMessage());

    $_SESSION['plan_notice'] = 'We could not send that invitation. Please try again.';
    header('Location: view_plan.php?id=' . $planId);
    exit;
}