<?php
/* Password hashing, login/logout and access-control helpers. */
require_once __DIR__ . '/../config.php';

/**
 * Checks a password against the stored value. Accounts created before
 * passwords were hashed still hold plaintext; on a successful match those are
 * re-hashed in place, so each legacy account is upgraded on its next login.
 */
function verify_user_password(mysqli $connection, array $user, string $password): bool
{
    $stored = (string) $user['user_password'];
    $info = password_get_info($stored);

    if ($info['algo'] === null || $info['algo'] === 0) {
        if (!hash_equals($stored, $password)) {
            return false;
        }
        mysqli_execute_query(
            $connection,
            'UPDATE user_table SET user_password = ? WHERE user_id = ?',
            [password_hash($password, PASSWORD_DEFAULT), $user['user_id']]
        );
        return true;
    }

    if (!password_verify($password, $stored)) {
        return false;
    }
    if (password_needs_rehash($stored, PASSWORD_DEFAULT)) {
        mysqli_execute_query(
            $connection,
            'UPDATE user_table SET user_password = ? WHERE user_id = ?',
            [password_hash($password, PASSWORD_DEFAULT), $user['user_id']]
        );
    }
    return true;
}

/** Starts an authenticated session with a fresh session id (prevents session fixation). */
function log_user_in(int $user_id): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user_id;
}

/** Ends the session completely, including the session cookie. */
function log_user_out(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?: 'Lax',
        ]);
    }
    session_destroy();
}

/** Id of the logged-in user, or null for visitors. */
function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

/** Sends visitors to the login page and stops; returns the user id otherwise. */
function require_login(): int
{
    $user_id = current_user_id();
    if ($user_id === null) {
        header('Location: ' . app_url('html/log_in_page.php'));
        exit;
    }
    return $user_id;
}
