<?php
// Handles saving and removing a favourite with a POST request.
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (!nightout_valid_csrf()) {
    http_response_code(403);
    exit('Invalid form submission. Refresh the page and try again.');
}

$eventId = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? '';
$returnTo = $_POST['return_to'] ?? 'events';

if ($eventId === false || $eventId === null || $eventId < 1 ||
    !is_string($action) || !in_array($action, ['save', 'remove'], true)) {
    http_response_code(400);
    exit('Invalid event or action.');
}

$userId = (int)$_SESSION['user_id'];

try {
    // Verify the selected event exists.
    $check = $pdo->prepare('SELECT event_id FROM events WHERE event_id = ?');
    $check->execute([$eventId]);
    if (!$check->fetch()) {
        http_response_code(404);
        exit('Event no longer exists.');
    }

    if ($action === 'save') {
        // Existing PRIMARY KEY (user_id,event_id) prevents duplicates.
        $stmt = $pdo->prepare('INSERT IGNORE INTO favourites (user_id, event_id) VALUES (?, ?)');
        $stmt->execute([$userId, $eventId]);
    } else {
        $stmt = $pdo->prepare('DELETE FROM favourites WHERE user_id = ? AND event_id = ?');
        $stmt->execute([$userId, $eventId]);
    }
} catch (PDOException $e) {
    error_log('Night Out favourite action: ' . $e->getMessage());
    http_response_code(500);
    exit('Could not update favourites. Please try again.');
}

// Never redirect to a URL supplied by the visitor. Only allow our two fixed pages.
if ($returnTo === 'favourites') {
    header('Location: favourites.php', true, 303);
    exit;
}

// Restore any filters when returning to events.php.
$allowedKeys = ['search', 'category', 'venue', 'date', 'max_price'];
$incomingFilters = $_POST['filters'] ?? [];
$safeFilters = [];
if (is_array($incomingFilters)) {
    foreach ($allowedKeys as $key) {
        if (isset($incomingFilters[$key]) && is_string($incomingFilters[$key])) {
            $value = trim($incomingFilters[$key]);
            if ($value !== '' && strlen($value) <= 150) {
                $safeFilters[$key] = $value;
            }
        }
    }
}

$query = http_build_query($safeFilters, '', '&', PHP_QUERY_RFC3986);
header('Location: events.php' . ($query !== '' ? '?' . $query : ''), true, 303);
exit;
