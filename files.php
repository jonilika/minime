<?php
/**
 * Files Management Page
 * Security: Authorization checks, secure file display
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/file_handler.php';

requireAuth();

$userId = getCurrentUserId();
$errors = [];

// Handle file deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_file'])) {
    if (!checkCsrf()) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        $fileId = (int) $_POST['file_id'];
        if (deleteFile($fileId, $userId)) {
            redirect('files.php', 'File deleted successfully.', 'success');
        } else {
            $errors[] = 'Failed to delete file or file not found.';
        }
    }
}

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file']) && $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE) {
    if (!checkCsrf()) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        $fileErrors = validateUploadedFile($_FILES['file']);

        if (empty($fileErrors)) {
            $fileId = saveUploadedFile($_FILES['file'], $userId);
            if ($fileId) {
                redirect('files.php', 'File uploaded successfully!', 'success');
            } else {
                $errors[] = 'Failed to save uploaded file';
            }
        } else {
            $errors = array_merge($errors, $fileErrors);
        }
    }
}

// Get user's files
$files = getUserFiles($userId);

$pageTitle = 'My Files';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="dashboard-header">
        <h1>My Files</h1>
        <p>Manage your uploaded files</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul style="margin: 0; padding-left: 20px;">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="grid grid-2">
        <!-- Upload New File -->
        <div class="card">
            <div class="card-header">
                <h2>Upload New File</h2>
            </div>
            <form method="POST" action="files.php" enctype="multipart/form-data">
                <?= csrfField() ?>
                <div class="file-input-wrapper" style="width: 100%;">
                    <label class="file-input-label">
                        <div class="icon">+</div>
                        <div>Click to select a file</div>
                        <div class="text-muted" style="font-size: 0.85rem; margin-top: 5px;">
                            Allowed: <?= implode(', ', ALLOWED_EXTENSIONS) ?>
                        </div>
                        <div class="text-muted" style="font-size: 0.85rem;">
                            Max size: <?= MAX_FILE_SIZE / 1024 / 1024 ?>MB
                        </div>
                        <input type="file" name="file" id="file" required
                               accept="<?= '.' . implode(',.', ALLOWED_EXTENSIONS) ?>">
                    </label>
                </div>
                <div id="file-name" style="margin: 10px 0; color: var(--primary);"></div>
                <button type="submit" class="btn btn-primary btn-block">Upload File</button>
            </form>
        </div>

        <!-- File Statistics -->
        <div class="card">
            <div class="card-header">
                <h2>Statistics</h2>
            </div>
            <div style="text-align: center; padding: 20px;">
                <div style="font-size: 3rem; color: var(--primary); font-weight: bold;">
                    <?= count($files) ?>
                </div>
                <div class="text-muted">Total Files</div>
                <?php
                $totalSize = array_sum(array_column($files, 'file_size'));
                ?>
                <div style="margin-top: 15px; font-size: 1.2rem; color: var(--text-dark);">
                    <?= formatFileSize($totalSize) ?>
                </div>
                <div class="text-muted">Total Size</div>
            </div>
        </div>
    </div>

    <!-- Files List -->
    <div class="card mt-3">
        <div class="card-header">
            <h2>Your Files</h2>
        </div>

        <?php if (empty($files)): ?>
            <div class="empty-state">
                <p>You haven't uploaded any files yet.</p>
                <p class="text-muted">Use the upload form above to add your first file.</p>
            </div>
        <?php else: ?>
            <?php foreach ($files as $file): ?>
                <div class="file-item">
                    <div class="file-info">
                        <div class="file-name"><?= e($file['original_name']) ?></div>
                        <div class="file-meta">
                            <?= formatFileSize($file['file_size']) ?> |
                            <?= e($file['mime_type']) ?> |
                            <?= date('M d, Y H:i', strtotime($file['created_at'])) ?>
                        </div>
                    </div>
                    <div class="file-actions">
                        <a href="download.php?id=<?= $file['id'] ?>" class="btn btn-primary btn-sm">Download</a>
                        <form method="POST" action="files.php" style="display: inline;"
                              onsubmit="return confirm('Are you sure you want to delete this file?');">
                            <?= csrfField() ?>
                            <input type="hidden" name="file_id" value="<?= $file['id'] ?>">
                            <button type="submit" name="delete_file" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
document.getElementById('file').addEventListener('change', function(e) {
    const fileName = e.target.files[0] ? e.target.files[0].name : '';
    document.getElementById('file-name').textContent = fileName ? 'Selected: ' + fileName : '';
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
