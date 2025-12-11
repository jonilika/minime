<?php
/**
 * User Logout
 * Security: Proper session destruction
 */

require_once __DIR__ . '/includes/security.php';

destroyUserSession();
redirect('login.php', 'You have been logged out.', 'info');
