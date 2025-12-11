<?php
/**
 * Data Submission Page
 * Security: CSRF protection, input validation, file sanitization
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/file_handler.php';

requireAuth();

$errors = [];
$success = false;
$title = '';
$content = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF validation
    if (!checkCsrf()) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $userId = getCurrentUserId();

        // Validate text submission
        if (empty($title)) {
            $errors[] = 'Title is required';
        } elseif (strlen($title) > 255) {
            $errors[] = 'Title must be less than 255 characters';
        }

        if (empty($content)) {
            $errors[] = 'Content is required';
        } elseif (strlen($content) > 10000) {
            $errors[] = 'Content must be less than 10000 characters';
        }

        // Save text submission
        if (empty($errors)) {
            $pdo = getDatabase();

            $stmt = $pdo->prepare("
                INSERT INTO submissions (user_id, title, content)
                VALUES (:user_id, :title, :content)
            ");

            try {
                $stmt->execute([
                    'user_id' => $userId,
                    'title' => $title,
                    'content' => $content
                ]);

                $success = true;
                $title = '';
                $content = '';
                $_SESSION['flash_message'] = 'Submission saved successfully!';
                $_SESSION['flash_type'] = 'success';
            } catch (PDOException $e) {
                $errors[] = 'Failed to save submission. Please try again.';
            }
        }

        // Handle file upload if provided
        if (isset($_FILES['file']) && $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $fileErrors = validateUploadedFile($_FILES['file']);

            if (empty($fileErrors)) {
                $fileId = saveUploadedFile($_FILES['file'], $userId);
                if ($fileId) {
                    $_SESSION['flash_message'] = 'Submission and file saved successfully!';
                    $_SESSION['flash_type'] = 'success';
                } else {
                    $errors[] = 'Failed to save uploaded file';
                }
            } else {
                $errors = array_merge($errors, $fileErrors);
            }
        }
    }
}

$pageTitle = 'Submit Data';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="dashboard-header">
        <h1>Submit Data</h1>
        <p>Add new content and optionally upload a file</p>
    </div>

    <div class="card">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul style="margin: 0; padding-left: 20px;">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="submit.php" enctype="multipart/form-data">
            <?= csrfField() ?>

            <div class="form-group">
                <label for="title">Title</label>
                <input type="text" id="title" name="title" class="form-control"
                       value="<?= e($title) ?>" required maxlength="255"
                       placeholder="Enter a title for your submission">
            </div>

            <div class="form-group">
                <label for="content">Content</label>
                <textarea id="content" name="content" class="form-control"
                          required maxlength="10000"
                          placeholder="Enter your content here..."><?= e($content) ?></textarea>
            </div>

            <div class="form-group">
                <label>Attach File (Optional)</label>
                <div class="file-input-wrapper">
                    <label class="file-input-label">
                        <div class="icon">+</div>
                        <div>Click to select a file</div>
                        <div class="text-muted" style="font-size: 0.85rem; margin-top: 5px;">
                            Allowed: <?= implode(', ', ALLOWED_EXTENSIONS) ?> (max <?= MAX_FILE_SIZE / 1024 / 1024 ?>MB)
                        </div>
                        <input type="file" name="file" id="file" accept="<?= '.' . implode(',.', ALLOWED_EXTENSIONS) ?>">
                    </label>
                </div>
                <div id="file-name" style="margin-top: 10px; color: var(--primary);"></div>
            </div>

            <button type="submit" class="btn btn-primary">Submit</button>
            <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<script>
document.getElementById('file').addEventListener('change', function(e) {
    const fileName = e.target.files[0] ? e.target.files[0].name : '';
    document.getElementById('file-name').textContent = fileName ? 'Selected: ' + fileName : '';
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
