<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/database.php';

$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
$success = false;

// A real token is exactly 64 hex characters. Anything else is rejected without touching the database.
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    // Activate and make the token single-use in one step
    $stmt = $pdo->prepare(
        'UPDATE users SET is_activated = 1, activation_token = NULL
         WHERE activation_token = ? AND is_activated = 0'
    );
    $stmt->execute([$token]);
    $success = ($stmt->rowCount() === 1);
}

// The update above runs BEFORE the header, so the header already sees the new state
$page_title = 'Account activation';
require __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-6 text-center">
        <?php if ($success): ?>
            <div class="alert alert-success" role="status">Your account has been activated. Thank you!</div>
        <?php else: ?>
            <div class="alert alert-danger" role="alert">This activation link is invalid or has already been used.</div>
        <?php endif; ?>
        <a href="/" class="btn btn-primary">Go to my notes</a>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>