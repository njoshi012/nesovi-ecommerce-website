<?php
/**
 * Admin authentication helpers.
 * Single-admin login backed by ADMIN_USER / ADMIN_PASSWORD_HASH in config.php.
 */
require_once __DIR__ . '/functions.php';

function admin_is_logged_in(): bool {
    return !empty($_SESSION['admin_logged_in']);
}

function admin_attempt_login(string $user, string $password): bool {
    $userOk = hash_equals(ADMIN_USER, $user);
    $passOk = password_verify($password, ADMIN_PASSWORD_HASH);
    if ($userOk && $passOk) {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user'] = $user;
        return true;
    }
    return false;
}

function admin_logout(): void {
    unset($_SESSION['admin_logged_in'], $_SESSION['admin_user']);
}

/** Call at the very top of every protected admin page. */
function admin_guard(): void {
    if (!admin_is_logged_in()) {
        header('Location: /admin/login.php');
        exit;
    }
}
