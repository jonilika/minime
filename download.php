<?php
/**
 * Secure File Download
 * Security: Authorization check - only file owner can download
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/file_handler.php';

requireAuth();

$fileId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$userId = getCurrentUserId();

if ($fileId <= 0) {
    redirect('files.php', 'Invalid file request.', 'error');
}

// Get file with authorization check
// This function ensures the file belongs to the current user
$file = getFileById($fileId, $userId);

if (!$file) {
    // Log potential unauthorized access attempt
    error_log("Unauthorized file access attempt: User {$userId} tried to access file {$fileId}");
    redirect('files.php', 'File not found or access denied.', 'error');
}

// Serve the file
serveFileDownload($file, $userId);
