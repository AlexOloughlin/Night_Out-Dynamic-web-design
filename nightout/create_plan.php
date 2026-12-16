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
$title = trim($_POST['title'] ?? '');
$planDate = trim($_POST['plan_date'] ?? '');

$titleLength = function_exists('mb_strlen') ? mb_strlen($title, 'UTF-8') : strlen($title);
$dateObject = DateTime::createFromFormat('!Y-m-d', $planDate);
$dateIsValid = $dateObject && $dateObject->format('Y-m-d') === $planDate;

if ($title === '' || $titleLength > 150) {
    $_SESSION['plan_notice'] = 'Please enter a plan name between 1 and 150 characters.';
    header('Location: my_plans.php');
    exit;
}

if (!$dateIsValid || $planDate < date('Y-m-d')) {
    $_SESSION['plan_notice'] = 'Please choose a valid date today or in the future.';
    header('Location: my_plans.php');
    exit;
}

try {
    $pdo->beginTransaction();

    $insertPlan = $pdo->prepare(
        'INSERT INTO plans (owner_id, title, plan_date) VALUES (?, ?, ?)'
    );
    $insertPlan->execute([$userId, $title, $planDate]);
    $planId = (int) $pdo->lastInsertId();

    // Add the creator as a plan member as well as recording them as the owner.
    $addOwner = $pdo->prepare(
        'INSERT INTO plan_members (plan_id, user_id) VALUES (?, ?)'
    );
    $addOwner->execute([$planId, $userId]);

    $pdo->commit();

    $_SESSION['plan_notice'] = 'Your plan has been created successfully.';
    header('Location: view_plan.php?id=' . $planId);
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Night Out create plan error: ' . $e->getMessage());
    $_SESSION['plan_notice'] = 'We could not create your plan. Please try again.';
    header('Location: my_plans.php');
    exit;
}
