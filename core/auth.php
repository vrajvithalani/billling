<?php
require_once __DIR__ . '/bootstrap.php';

/* Enhanced login check with security */
function isLoggedIn(): bool
{
    if (!isset($_SESSION['uid']) || !isset($_SESSION['login_time'])) {
        return false;
    }

    // Session timeout (30 minutes)
    if (time() - $_SESSION['login_time'] > 1800) {
        logout();
        return false;
    }

    // Refresh login time on activity
    $_SESSION['login_time'] = time();
    return true;
}

/* Enhanced guest requirement */
function requireGuest(): void
{
    if (isLoggedIn()) {
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Location: /vishva/public/dashboard.php');
        exit;
    }
}

/* Enhanced auth requirement */
function requireAuth(): void
{
    if (!isLoggedIn()) {
        logout(); // Clean any partial session
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Location: /vishva/web/login.php');
        exit;
    }
}

/* Enterprise logout function */
function logout(): void
{
    if (isset($_SESSION)) {
        $_SESSION = array();

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        session_destroy();
    }
}

/* Enhanced login with security logging */
function attemptLogin(PDO $pdo, string $phone, string $pass): string
{
    $stmt = $pdo->prepare('SELECT id, name, password FROM users WHERE phone = ?');
    $stmt->execute([$phone]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($pass, $user['password'])) {
        return 'Invalid credentials';
    }

    // Regenerate session ID for security
    session_regenerate_id(true);

    $_SESSION['uid'] = $user['id'];
    $_SESSION['uname'] = $user['name'];
    $_SESSION['login_time'] = time();
    $_SESSION['ip'] = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    return '';
}
