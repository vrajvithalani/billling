<?php
require_once '../core/auth.php';
requireGuest();

// Add security headers
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = attemptLogin(
        $GLOBALS['pdo'],
        trim($_POST['phone'] ?? ''),
        $_POST['password']   ?? ''
    );
    if (!$error) {
        header('Location: /vishva/public/dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <title>Sign In – Dr Vishva Invoice</title>
    <link rel="stylesheet" href="../public/assets/css/login.css">
</head>

<body>
    <main class="login-container">
        <article class="login-card">
            <header class="brand">
                <svg width="48" height="48" viewBox="0 0 24 24">
                    <path d="M12 2c1.1 0 2 .9 2 2s-.9 2-2 2-2-.9-2-2 .9-2 2-2zM21 9V7l-6-3.5a2 2 0 0 0-1.8 0L6 7v2h1v7a2 2 0 0 0 2 2V12a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v8a2 2 0 0 0 2-2V9h4Z" fill="currentColor" />
                </svg>
                <h1>Dr Vishva Invoice System</h1>
                <p>Welcome back</p>
            </header>

            <?php if ($error): ?>
                <p class="msg err"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <form method="POST" class="login-form">
                <input name="phone" type="tel" placeholder="Phone number"
                    value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
                <input name="password" type="password" placeholder="Password" required>
                <button class="btn">Sign in</button>
            </form>
        </article>
    </main>

    <script>
        // Clear any cached data on login page
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
    </script>
</body>

</html>