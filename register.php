<?php
/**
 * User Registration
 * Security: Password hashing, CSRF protection, input validation
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/security.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$errors = [];
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF validation
    if (!checkCsrf()) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        // Validate username
        if (empty($username)) {
            $errors[] = 'Username is required';
        } elseif (!validateUsername($username)) {
            $errors[] = 'Username must be 3-20 characters (letters, numbers, underscore only)';
        }

        // Validate email
        if (empty($email)) {
            $errors[] = 'Email is required';
        } elseif (!validateEmail($email)) {
            $errors[] = 'Invalid email format';
        }

        // Validate password
        if (empty($password)) {
            $errors[] = 'Password is required';
        } elseif (!validatePasswordStrength($password)) {
            $errors[] = 'Password must be at least 8 characters with uppercase, lowercase, and number';
        }

        // Confirm password
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match';
        }

        // Check if username or email already exists
        if (empty($errors)) {
            $pdo = getDatabase();

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = :username OR email = :email");
            $stmt->execute(['username' => $username, 'email' => $email]);

            if ($stmt->fetchColumn() > 0) {
                $errors[] = 'Username or email already exists';
            }
        }

        // Create user
        if (empty($errors)) {
            $pdo = getDatabase();
            $passwordHash = hashPassword($password);

            $stmt = $pdo->prepare("
                INSERT INTO users (username, email, password_hash)
                VALUES (:username, :email, :password_hash)
            ");

            try {
                $stmt->execute([
                    'username' => $username,
                    'email' => $email,
                    'password_hash' => $passwordHash
                ]);

                redirect('login.php', 'Registration successful! Please login.', 'success');
            } catch (PDOException $e) {
                $errors[] = 'Registration failed. Please try again.';
            }
        }
    }
}

$pageTitle = 'Register';
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-container">
    <div class="auth-card card">
        <div class="card-header">
            <h2>Create Account</h2>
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

        <form method="POST" action="register.php">
            <?= csrfField() ?>

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" class="form-control"
                       value="<?= e($username) ?>" required
                       pattern="[a-zA-Z0-9_]{3,20}"
                       title="3-20 characters, letters, numbers, and underscore only">
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?= e($email) ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control"
                       required minlength="8"
                       title="At least 8 characters with uppercase, lowercase, and number">
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password"
                       class="form-control" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Register</button>
        </form>

        <div class="auth-footer">
            Already have an account? <a href="login.php">Login here</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
