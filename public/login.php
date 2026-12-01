<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/helpers/db.php';
require_once __DIR__ . '/../app/helpers/validation.php';

start_secure_session();

if (current_user_id() !== null) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if (!valid_email($email) || $password === '') {
            $error = 'Enter a valid email and password.';
        } else {
            $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE email = ? AND deleted_at IS NULL LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $error = 'Invalid email or password.';
            } else {
                login_user((int)$user['id']);
                header('Location: dashboard.php');
                exit;
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Sign in — HireSwipe</title>
<link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<main class="auth-shell">
<section class="auth-card">
<div class="brand">Hire<span>Swipe</span></div>
<h1>Welcome back</h1>
<p class="muted">Sign in to continue your recruitment journey.</p>
<?php if ($error): ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<form method="post" novalidate>
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
<label>Email<input type="email" name="email" autocomplete="email" required></label>
<label>Password<input type="password" name="password" autocomplete="current-password" required></label>
<button class="btn primary" type="submit">Sign in</button>
</form>
<p class="muted center">New to HireSwipe? <a href="register.php">Create an account</a></p>
</section>
</main>
</body>
</html>
