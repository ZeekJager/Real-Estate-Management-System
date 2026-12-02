<?php
/*
 * CSRF protection (synchronizer token). Every POST form includes csrf_field();
 * every handler that changes data calls verify_csrf() first, which also
 * rejects non-POST requests so state never changes on a plain link or GET.
 */

/** The current session's CSRF token, created on first use. */
function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input carrying the token; put it inside every POST form. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/** Stops the request unless it is a POST with a valid token. */
function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    $valid = $_SERVER['REQUEST_METHOD'] === 'POST'
        && is_string($sent)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $sent);

    if (!$valid) {
        http_response_code($_SERVER['REQUEST_METHOD'] === 'POST' ? 403 : 405);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Request blocked</title></head>'
           . '<body style="font-family: system-ui, sans-serif; background: #070b12; color: #eef2f6; display: grid; place-items: center; min-height: 100vh; margin: 0;">'
           . '<div style="text-align: center;"><h1>Your session expired</h1><p>Please go back, refresh the page and try again.</p>'
           . '<p><a style="color: #2fd29a;" href="javascript:history.back()">Go back</a></p></div></body></html>';
        exit;
    }
}
