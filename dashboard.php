<?php
/**
 * User Dashboard
 * Displays user's submissions and files overview
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/file_handler.php';

requireAuth();

$userId = getCurrentUserId();
$pdo = getDatabase();

// Get user's submissions
$stmt = $pdo->prepare("
    SELECT * FROM submissions
    WHERE user_id = :user_id
    ORDER BY created_at DESC
    LIMIT 5
");
$stmt->execute(['user_id' => $userId]);
$submissions = $stmt->fetchAll();

// Get submission count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM submissions WHERE user_id = :user_id");
$stmt->execute(['user_id' => $userId]);
$submissionCount = $stmt->fetchColumn();

// Get user's files
$files = getUserFiles($userId);
$fileCount = count($files);
$totalFileSize = array_sum(array_column($files, 'file_size'));

$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="dashboard-header">
        <h1>Welcome, <?= e(getCurrentUsername()) ?>!</h1>
        <p>Manage your data and files securely</p>
    </div>

    <!-- Statistics -->
    <div class="grid grid-2">
        <div class="card" style="text-align: center;">
            <div style="font-size: 2.5rem; color: var(--primary); font-weight: bold;">
                <?= $submissionCount ?>
            </div>
            <div class="text-muted">Submissions</div>
            <a href="submit.php" class="btn btn-primary btn-sm mt-3">Add New</a>
        </div>
        <div class="card" style="text-align: center;">
            <div style="font-size: 2.5rem; color: var(--primary); font-weight: bold;">
                <?= $fileCount ?>
            </div>
            <div class="text-muted">Files (<?= formatFileSize($totalFileSize) ?>)</div>
            <a href="files.php" class="btn btn-primary btn-sm mt-3">Manage Files</a>
        </div>
    </div>

    <!-- Recent Submissions -->
    <div class="card mt-3">
        <div class="card-header">
            <h2>Recent Submissions</h2>
        </div>

        <?php if (empty($submissions)): ?>
            <div class="empty-state">
                <p>You haven't made any submissions yet.</p>
                <a href="submit.php" class="btn btn-primary">Create Your First Submission</a>
            </div>
        <?php else: ?>
            <?php foreach ($submissions as $submission): ?>
                <div class="submission-item">
                    <div class="submission-title"><?= e($submission['title']) ?></div>
                    <div class="submission-content">
                        <?= e(substr($submission['content'], 0, 200)) ?>
                        <?= strlen($submission['content']) > 200 ? '...' : '' ?>
                    </div>
                    <div class="submission-meta">
                        <?= date('M d, Y H:i', strtotime($submission['created_at'])) ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if ($submissionCount > 5): ?>
                <div style="text-align: center; padding: 15px;">
                    <span class="text-muted">Showing 5 of <?= $submissionCount ?> submissions</span>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Recent Files -->
    <div class="card mt-3">
        <div class="card-header">
            <h2>Recent Files</h2>
        </div>

        <?php if (empty($files)): ?>
            <div class="empty-state">
                <p>You haven't uploaded any files yet.</p>
                <a href="files.php" class="btn btn-primary">Upload Your First File</a>
            </div>
        <?php else: ?>
            <?php foreach (array_slice($files, 0, 5) as $file): ?>
                <div class="file-item">
                    <div class="file-info">
                        <div class="file-name"><?= e($file['original_name']) ?></div>
                        <div class="file-meta">
                            <?= formatFileSize($file['file_size']) ?> |
                            <?= date('M d, Y', strtotime($file['created_at'])) ?>
                        </div>
                    </div>
                    <div class="file-actions">
                        <a href="download.php?id=<?= $file['id'] ?>" class="btn btn-primary btn-sm">Download</a>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if ($fileCount > 5): ?>
                <div style="text-align: center; padding: 15px;">
                    <a href="files.php" class="btn btn-secondary btn-sm">View All Files</a>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
