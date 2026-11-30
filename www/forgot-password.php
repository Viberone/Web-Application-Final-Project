<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/mailer.php';

$sent = false;
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $pdo->prepare('SELECT id, display_name FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Only the newest link works: remove any older ones for this user
            $stmt = $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?');
            $stmt->execute([$user['id']]);

            $token = bin2hex(random_bytes(32));

            // We store only a hash of the token. The real token exists only in the email.
            // DATE_ADD(NOW(), ...) uses the database clock, so PHP and MySQL time zones cannot disagree.
            $stmt = $pdo->prepare(
                'INSERT INTO password_resets (user_id, token_hash, expires_at)
                 VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))'
            );
            $stmt->execute([$user['id'], hash('sha256', $token)]);

            $link = app_url('/reset-password.php?token=' . $token);
            send_mail(
                $email,
                'Reset your password',
                "Hello {$user['display_name']},\n\nWe received a request to reset your password. Open this link to choose a new one (it is valid for 1 hour):\n$link\n\nIf you did not ask for this, you can ignore this email. Your password will not change."
            );
        }

        // The same answer whether or not the email exists
        $sent = true;
    }
}

$page_title = 'Forgot password';
require __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-5">
        <h2 class="mb-4">Forgot your password?</h2>

        <?php if ($sent): ?>
            <div class="alert alert-success" role="status">
                If an account exists for that email address, we have sent a link to reset the password. Please check your inbox (and the spam folder).
            </div>
            <a href="/login.php">&larr; Back to log in</a>
        <?php else: ?>
            <p class="text-muted">Enter your email address and we will send you a link to choose a new password.</p>

            <form method="post" action="/forgot-password.php" novalidate>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" class="form-control <?= $error !== '' ? 'is-invalid' : '' ?>"
                        id="email" name="email" value="<?= e($email) ?>" required>
                    <div class="invalid-feedback"><?= e($error) ?></div>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Send reset link</button>
            </form>

            <p class="mt-3 text-center"><a href="/login.php">&larr; Back to log in</a></p>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>