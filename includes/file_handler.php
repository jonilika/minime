<?php
/**
 * File Upload and Download Handler
 * Implements secure file handling with sanitization and access control
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/security.php';

/**
 * Validate uploaded file
 */
function validateUploadedFile(array $file): array {
    $errors = [];

    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = getUploadErrorMessage($file['error']);
        return $errors;
    }

    // Check file size
    if ($file['size'] > MAX_FILE_SIZE) {
        $errors[] = 'File size exceeds maximum allowed size (' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB)';
    }

    // Check extension
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ALLOWED_EXTENSIONS)) {
        $errors[] = 'File extension not allowed. Allowed: ' . implode(', ', ALLOWED_EXTENSIONS);
    }

    // Check MIME type using finfo (more reliable than $_FILES['type'])
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    if (!in_array($mimeType, ALLOWED_MIME_TYPES)) {
        $errors[] = 'File type not allowed';
    }

    // Additional security: check for PHP code in file
    $content = file_get_contents($file['tmp_name']);
    if (preg_match('/<\?php|<\?=/i', $content)) {
        $errors[] = 'File contains potentially malicious content';
    }

    return $errors;
}

/**
 * Get upload error message
 */
function getUploadErrorMessage(int $errorCode): string {
    $messages = [
        UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize directive',
        UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE directive',
        UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
        UPLOAD_ERR_EXTENSION => 'Upload stopped by extension',
    ];
    return $messages[$errorCode] ?? 'Unknown upload error';
}

/**
 * Generate secure filename
 */
function generateSecureFilename(string $originalName): string {
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    return bin2hex(random_bytes(16)) . '.' . $extension;
}

/**
 * Save uploaded file
 */
function saveUploadedFile(array $file, int $userId): ?int {
    $pdo = getDatabase();

    // Create upload directory if not exists
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    // Create user-specific directory
    $userDir = UPLOAD_DIR . $userId . '/';
    if (!is_dir($userDir)) {
        mkdir($userDir, 0755, true);
    }

    // Generate secure filename
    $storedName = generateSecureFilename($file['name']);
    $destination = $userDir . $storedName;

    // Get MIME type
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);

    // Move file
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return null;
    }

    // Store in database
    $stmt = $pdo->prepare("
        INSERT INTO files (user_id, original_name, stored_name, mime_type, file_size)
        VALUES (:user_id, :original_name, :stored_name, :mime_type, :file_size)
    ");

    $stmt->execute([
        'user_id' => $userId,
        'original_name' => $file['name'],
        'stored_name' => $storedName,
        'mime_type' => $mimeType,
        'file_size' => $file['size']
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Get file by ID with authorization check
 */
function getFileById(int $fileId, int $userId): ?array {
    $pdo = getDatabase();

    $stmt = $pdo->prepare("
        SELECT * FROM files
        WHERE id = :id AND user_id = :user_id
    ");
    $stmt->execute(['id' => $fileId, 'user_id' => $userId]);

    $file = $stmt->fetch();
    return $file ?: null;
}

/**
 * Get all files for user
 */
function getUserFiles(int $userId): array {
    $pdo = getDatabase();

    $stmt = $pdo->prepare("
        SELECT * FROM files
        WHERE user_id = :user_id
        ORDER BY created_at DESC
    ");
    $stmt->execute(['user_id' => $userId]);

    return $stmt->fetchAll();
}

/**
 * Delete file with authorization check
 */
function deleteFile(int $fileId, int $userId): bool {
    $file = getFileById($fileId, $userId);
    if (!$file) {
        return false;
    }

    $pdo = getDatabase();
    $filePath = UPLOAD_DIR . $userId . '/' . $file['stored_name'];

    // Delete from filesystem
    if (file_exists($filePath)) {
        unlink($filePath);
    }

    // Delete from database
    $stmt = $pdo->prepare("DELETE FROM files WHERE id = :id AND user_id = :user_id");
    return $stmt->execute(['id' => $fileId, 'user_id' => $userId]);
}

/**
 * Serve file for download with proper headers
 */
function serveFileDownload(array $file, int $userId): void {
    $filePath = UPLOAD_DIR . $userId . '/' . $file['stored_name'];

    if (!file_exists($filePath)) {
        http_response_code(404);
        exit('File not found');
    }

    // Prevent directory traversal
    $realPath = realpath($filePath);
    $uploadDir = realpath(UPLOAD_DIR);
    if (strpos($realPath, $uploadDir) !== 0) {
        http_response_code(403);
        exit('Access denied');
    }

    // Clear output buffer
    if (ob_get_level()) {
        ob_end_clean();
    }

    // Set headers for download
    header('Content-Type: ' . $file['mime_type']);
    header('Content-Disposition: attachment; filename="' . basename($file['original_name']) . '"');
    header('Content-Length: ' . filesize($filePath));
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('X-Content-Type-Options: nosniff');

    readfile($filePath);
    exit;
}

/**
 * Format file size for display
 */
function formatFileSize(int $bytes): string {
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, 2) . ' ' . $units[$i];
}
