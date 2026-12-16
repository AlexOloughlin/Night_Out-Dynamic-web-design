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

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!nightout_valid_csrf()) {
        http_response_code(403);
        exit('Your security token was invalid. Please go back, refresh the page and try again.');
    }

    $title = trim($_POST['title'] ?? '');
    $planDate = trim($_POST['plan_date'] ?? '');
    $titleLength = function_exists('mb_strlen') ? mb_strlen($title, 'UTF-8') : strlen($title);
    $dateObject = DateTime::createFromFormat('!Y-m-d', $planDate);
    $dateIsValid = $dateObject && $dateObject->format('Y-m-d') === $planDate;

    if ($title === '' || $titleLength > 150) {
        $error = 'Please enter a plan name between 1 and 150 characters.';
    } elseif (!$dateIsValid || $planDate < date('Y-m-d')) {
        $error = 'Please choose a valid date today or in the future.';
    } else {
        $updateStmt = $pdo->prepare(
            'UPDATE plans SET title = ?, plan_date = ? WHERE plan_id = ? AND owner_id = ?'
        );
        $updateStmt->execute([$title, $planDate, $planId, $userId]);
        header('Location: view_plan.php?id=' . $planId . '&updated=1');
        exit;
    }
}

$planStmt = $pdo->prepare(
    'SELECT plan_id, title, plan_date FROM plans WHERE plan_id = ? AND owner_id = ?'
);
$planStmt->execute([$planId, $userId]);
$plan = $planStmt->fetch();

if (!$plan) {
    http_response_code(404);
    exit('Plan not found or you are not the owner.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Plan | Night Out</title>
    <link rel="stylesheet" href="css/site.css">
</head>
<body>
<?php $activePage = 'plans'; include __DIR__ . '/includes/site_header.php'; ?>

<main class="plans-shell edit-shell">
    <a class="back-link" href="view_plan.php?id=<?= (int) $plan['plan_id'] ?>">← Back to plan</a>
    <section class="create-card">
        <p class="eyebrow">MAKE A CHANGE</p>
        <h1>Edit your plan</h1>
        <?php if ($error !== ''): ?>
            <div class="notice error-notice" role="alert"><?= nightout_escape($error) ?></div>
        <?php endif; ?>
        <form method="post" class="plan-form">
            <input type="hidden" name="csrf_token" value="<?= nightout_escape($_SESSION['csrf_token']) ?>">
            <label for="title">Plan name</label>
            <input id="title" name="title" type="text" maxlength="150" value="<?= nightout_escape($_POST['title'] ?? $plan['title']) ?>" required>

            <label for="plan_date">Date</label>
            <input id="plan_date" name="plan_date" type="date" min="<?= date('Y-m-d') ?>" value="<?= nightout_escape($_POST['plan_date'] ?? $plan['plan_date']) ?>" required>

            <button class="plan-button" type="submit">Save changes <span aria-hidden="true">↗</span></button>
        </form>
    </section>
</main>
<?php include __DIR__ . '/includes/site_footer.php'; ?>
</body>
</html>
