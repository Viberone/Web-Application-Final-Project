<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/database.php';

// The token comes from the link (GET) and is sent back in a hidden field (POST)
$token = '';
if (is_string($_POST['token'] ?? null)) {
    $token = $_POST['token'];
} elseif (is_string($_GET['token'] ?? null)) {
    $token = $_GET['token'];
}

// Is the link valid? It must look right, be known, and not be expired.
$reset = null;
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $stmt = $pdo->prepare('SELECT id, user_id FROM password_resets WHERE token_hash = ? AND expires_at > NOW()');
    $stmt->execute([hash('sha256', $token)]);
    $reset = $stmt->fetch();
}

$errors = [];

if ($reset && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';

    if (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors['password_confirm'] = 'The two passwords do not match.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($password, PASSWORD_BCRYPT), $reset['user_id']]);

        // The link is single-use: remove all reset links of this user
        $stmt = $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?');
        $stmt->execute([$reset['user_id']]);

        // The user must log in manually, so clear any current login in this browser
        $_SESSION = [];
        session_regenerate_id(true);

        header('Location: /login.php?reset=1');
        exit;
    }
}

$page_title = 'Reset password';
require __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-5">
        <h2 class="mb-4">Choose a new password</h2>

        <?php if (!$reset): ?>
            <div class="alert alert-danger" role="alert">
                This reset link is invalid or has expired.
            </div>
            <a href="/forgot-password.php" class="btn btn-primary">Request a new link</a>
        <?php else: ?>
            <form method="post" action="/reset-password.php" novalidate>
                <input type="hidden" name="token" value="<?= e($token) ?>">

                <div class="form-group">
                    <label for="password">New password</label>
                    <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                        id="password" name="password" autocomplete="new-password" required>
                    <div class="invalid-feedback"><?= e($errors['password'] ?? '') ?></div>
                </div>

                <div class="form-group">
                    <label for="password_confirm">Confirm new password</label>
                    <input type="password" class="form-control <?= isset($errors['password_confirm']) ? 'is-invalid' : '' ?>"
                        id="password_confirm" name="password_confirm" autocomplete="new-password" required>
                    <div class="invalid-feedback"><?= e($errors['password_confirm'] ?? '') ?></div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Reset password</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>