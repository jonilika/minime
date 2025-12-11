<?php
/**
 * Application Entry Point
 * Redirects to dashboard if logged in, otherwise to login
 */

require_once __DIR__ . '/includes/security.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
} else {
    header('Location: login.php');
}
exit;
