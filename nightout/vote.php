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
    exit('Your security token was invalid. Refresh the page and try again.');
}

$userId = (int) $_SESSION['user_id'];
$planId = filter_input(INPUT_POST, 'plan_id', FILTER_VALIDATE_INT);
$optionId = filter_input(INPUT_POST, 'option_id', FILTER_VALIDATE_INT);

if (!$planId || $planId < 1 || !$optionId || $optionId < 1) {
    http_response_code(400);
    exit('Invalid plan or event option.');
}

try {
    // The member check also satisfies the votes table's composite foreign key.
    $memberStmt = $pdo->prepare(
        'SELECT 1 FROM plan_members WHERE plan_id = ? AND user_id = ? LIMIT 1'
    );
    $memberStmt->execute([$planId, $userId]);

    if (!$memberStmt->fetchColumn()) {
        http_response_code(403);
        exit('Only members of this plan can vote.');
    }

    // An option from another plan must never be accepted.
    $optionStmt = $pdo->prepare(
        'SELECT option_id
         FROM plan_options
         WHERE plan_id = ? AND option_id = ?
         LIMIT 1'
    );
    $optionStmt->execute([$planId, $optionId]);

    if (!$optionStmt->fetchColumn()) {
        http_response_code(404);
        exit('That event option does not belong to this plan.');
    }

    // One vote per member per plan. A later vote changes their selection.
    $voteStmt = $pdo->prepare(
        'INSERT INTO votes (plan_id, user_id, option_id)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE
            option_id = VALUES(option_id),
            voted_at = CURRENT_TIMESTAMP'
    );
    $voteStmt->execute([$planId, $userId, $optionId]);

    $_SESSION['plan_notice'] = 'Your vote has been saved.';
    header('Location: view_plan.php?id=' . $planId);
    exit;

} catch (Throwable $e) {
    error_log('Night Out vote error: ' . $e->getMessage());
    $_SESSION['plan_notice'] = 'We could not save your vote. Please try again.';
    header('Location: view_plan.php?id=' . $planId);
    exit;
}