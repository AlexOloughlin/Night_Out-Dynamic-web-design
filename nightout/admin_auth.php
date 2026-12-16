<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db_connect.php';

if (empty($_SESSION['user_id']) || !filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT)) {
    header('Location: login.php');
    exit;
}

// Always check the database, rather than trusting a role supplied by the browser.
$adminCheck = $pdo->prepare(
    'SELECT is_admin FROM users WHERE user_id = ? LIMIT 1'
);

$adminCheck->execute([(int) $_SESSION['user_id']]);

$isAdmin = (int) $adminCheck->fetchColumn() === 1;

if (!$isAdmin) {
    unset($_SESSION['is_admin']);

    http_response_code(403);

    exit('Access denied. This area is only available to Night Out administrators.');
}

$_SESSION['is_admin'] = 1;