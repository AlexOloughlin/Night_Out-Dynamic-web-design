<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db_connect.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $identifier = trim((string) ($_POST['identifier'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!nightout_valid_csrf()) {

        $error = 'Your form expired. Refresh the page and try again.';

    } elseif ($identifier === '' || $password === '') {

        $error = 'Enter your username/email and password.';

    } else {

        try {

            $stmt = $pdo->prepare(
                'SELECT user_id, username, password_hash, is_admin
                 FROM users
                 WHERE email = ? OR username = ?
                 LIMIT 1'
            );

            $stmt->execute([$identifier, $identifier]);

            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {

                // Regenerate the session ID after authentication to prevent session fixation.
                session_regenerate_id(true);

                $_SESSION['user_id'] = (int) $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['is_admin'] = (int) $user['is_admin'] === 1;

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: dashboard.php');
                exit;
            }

            $error = 'Incorrect username/email or password.';

        } catch (PDOException $e) {

            error_log('Night Out login error: ' . $e->getMessage());

            $error = 'Login is temporarily unavailable. Check WAMP/MySQL.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Login | Night Out</title>

    <link rel="stylesheet" href="css/site.css">
</head>

<body>

<?php $activePage = 'login'; include __DIR__ . '/includes/site_header.php'; ?>

<main class="auth-shell">

    <section class="auth-card">

        <p class="eyebrow">GOOD TO SEE YOU AGAIN</p>

        <h1>Welcome<br><span class="text-lime">back.</span></h1>

        <p>Log in to save events, organise plans and get your group together.</p>

        <?php if (isset($_GET['registered']) && $_GET['registered'] === '1'): ?>
            <div class="notice" role="status">
                Account created. Log in using the password you just registered.
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['loggedout']) && $_GET['loggedout'] === '1'): ?>
            <div class="notice" role="status">
                You've been logged out successfully.
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="notice error-notice" role="alert">
                <?= nightout_escape($error) ?>
            </div>
        <?php endif; ?>

        <form class="auth-form" method="post" action="login.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= nightout_escape($_SESSION['csrf_token']) ?>"
            >

            <label for="identifier">Email or username</label>

            <input
                id="identifier"
                name="identifier"
                autocomplete="username"
                value="<?= nightout_escape($identifier) ?>"
                required
            >

            <label for="password">Password</label>

            <input
                id="password"
                name="password"
                type="password"
                autocomplete="current-password"
                required
            >

            <button type="submit">
                Log in <span aria-hidden="true">↗</span>
            </button>

        </form>

        <div class="auth-links">
            <span>New here? <a href="register.php">Create an account</a></span>
            <a href="index.php">Back to home</a>
        </div>

    </section>

</main>

<?php include __DIR__ . '/includes/site_footer.php'; ?>

</body>
</html>