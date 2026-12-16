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
$eventId = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);

if (!$planId || $planId < 1 || !$eventId || $eventId < 1) {
    http_response_code(400);
    exit('Invalid plan or event.');
}

try {
    // A user must be a member of this plan before suggesting an event.
    $memberStmt = $pdo->prepare(
        'SELECT 1 FROM plan_members WHERE plan_id = ? AND user_id = ? LIMIT 1'
    );
    $memberStmt->execute([$planId, $userId]);

    if (!$memberStmt->fetchColumn()) {
        http_response_code(403);
        exit('Only members of this plan can suggest events.');
    }

    $planStmt = $pdo->prepare('SELECT plan_date FROM plans WHERE plan_id = ?');
    $planStmt->execute([$planId]);
    $planDate = $planStmt->fetchColumn();

    if (!$planDate) {
        http_response_code(404);
        exit('Plan not found.');
    }

    // Suggestions must take place on the date selected for the plan.
    $eventStmt = $pdo->prepare(
        'SELECT event_id
         FROM events
         WHERE event_id = ?
           AND DATE(event_date) = ?
           AND event_date >= NOW()'
    );
    $eventStmt->execute([$eventId, $planDate]);

    if (!$eventStmt->fetchColumn()) {
        $_SESSION['plan_notice'] = 'That event is not available on this plan date.';
        header('Location: view_plan.php?id=' . $planId);
        exit;
    }

    // The unique key on (plan_id, event_id) prevents duplicate suggestions.
    $insertStmt = $pdo->prepare(
        'INSERT IGNORE INTO plan_options (plan_id, event_id) VALUES (?, ?)'
    );
    $insertStmt->execute([$planId, $eventId]);

    $_SESSION['plan_notice'] = $insertStmt->rowCount() > 0
        ? 'Event added to the plan suggestions.'
        : 'That event has already been suggested.';

    header('Location: view_plan.php?id=' . $planId);
    exit;

} catch (Throwable $e) {
    error_log('Night Out add plan option error: ' . $e->getMessage());
    $_SESSION['plan_notice'] = 'We could not add that event. Please try again.';
    header('Location: view_plan.php?id=' . $planId);
    exit;
}