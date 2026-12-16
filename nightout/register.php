<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db_connect.php';

$errors = [];
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (!nightout_valid_csrf()) {
        $errors[] = 'Your form expired. Refresh the page and try again.';
    }
    if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
        $errors[] = 'Username must be 3–50 characters: letters, numbers or underscores.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $errors[] = 'Enter a valid email address (up to 100 characters).';
    }
    if (strlen($password) < 8 || strlen($password) > 72) {
        $errors[] = 'Password must be between 8 and 72 bytes long.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The passwords do not match.';
    }

    if (!$errors) {
        try {
            $check = $pdo->prepare('SELECT user_id FROM users WHERE username = ? OR email = ? LIMIT 1');
            $check->execute([$username, $email]);
            if ($check->fetch()) {
                $errors[] = 'That username or email is already registered.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $insert = $pdo->prepare(
                    'INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)'
                );
                $insert->execute([$username, $email, $hash]);
                header('Location: login.php?registered=1');
                exit;
            }
        } catch (PDOException $e) {
            error_log('Night Out registration error: ' . $e->getMessage());
            $errors[] = 'Could not create your account. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Register | Night Out</title><link rel="stylesheet" href="css/site.css"></head>
<body>
<?php $activePage = 'register'; include __DIR__ . '/includes/site_header.php'; ?>
<main class="auth-shell"><section class="auth-card">
    <p class="eyebrow">YOUR NEXT NIGHT STARTS HERE</p><h1>Join the<br><span class="text-lime">line-up.</span></h1><p>Create an account to save events and start planning nights out with your friends.</p>
    <?php foreach ($errors as $error): ?><div class="notice error-notice" role="alert"><?= nightout_escape($error) ?></div><?php endforeach; ?>
    <form class="auth-form" method="post" action="register.php">
        <input type="hidden" name="csrf_token" value="<?= nightout_escape($_SESSION['csrf_token']) ?>">
        <label for="username">Username</label><input id="username" name="username" autocomplete="username" value="<?= nightout_escape($username) ?>" required minlength="3" maxlength="50">
        <label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" value="<?= nightout_escape($email) ?>" required maxlength="100">
        <label for="password">Password</label><input id="password" name="password" type="password" autocomplete="new-password" required minlength="8">
        <label for="confirm_password">Confirm password</label><input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required minlength="8">
        <button type="submit">Create account <span aria-hidden="true">↗</span></button>
    </form>
    <div class="auth-links"><span>Already registered? <a href="login.php">Log in</a></span><a href="index.php">Back to home</a></div>
</section></main>
<?php include __DIR__ . '/includes/site_footer.php'; ?>
</body></html>
