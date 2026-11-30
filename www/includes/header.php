<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/preferences.php';

if (!isset($page_title)) {
    $page_title = 'Notes';
}

// The user's preferences become CSS classes on <body>
$body_classes = '';
$unseen_shares = 0; // notes shared with the user that they have not opened yet
$unverified = false;
if (is_logged_in()) {
    $prefs = get_preferences($pdo, $_SESSION['user_id']);
    $body_classes = 'font-' . $prefs['font_size'] . ' note-' . $prefs['note_color'] . ' theme-' . $prefs['theme'];

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM note_shares WHERE recipient_id = ? AND seen_at IS NULL');
    $stmt->execute([$_SESSION['user_id']]);
    $unseen_shares = (int) $stmt->fetchColumn();
    
    $stmt = $pdo->prepare('SELECT is_activated FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $activated = $stmt->fetchColumn();
    $unverified = ($activated !== false && (int) $activated === 0);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> - Notes</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="/style.css">
</head>

<body class="<?= e($body_classes) ?>">
    <nav class="navbar navbar-expand-md navbar-dark bg-primary">
        <a class="navbar-brand" href="/">Notes</a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#mainNav"
            aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ml-auto">
                <?php if (is_logged_in()): ?>
                    <li class="nav-item"><a class="nav-link" href="/test-ai.php">Ask AI</a></li>
                    <li class="nav-item">
                        <a class="nav-link" href="/shared.php">Shared with me<?php if ($unseen_shares > 0): ?> <span class="badge badge-danger"><?= (int) $unseen_shares ?></span><?php endif; ?></a>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="/labels.php">Labels</a></li>
                    <li class="nav-item"><a class="nav-link" href="/profile.php">Profile</a></li>
                    <li class="nav-item"><a class="nav-link" href="/preferences.php">Preferences</a></li>
                    <li class="nav-item">
                        <span class="navbar-text mr-md-3"><?= e($_SESSION['display_name'] ?? '') ?></span>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="/logout.php">Log out</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="/login.php">Log in</a></li>
                    <li class="nav-item"><a class="nav-link" href="/register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <?php if ($unverified): ?>
        <div class="alert alert-warning text-center rounded-0 mb-0" role="status">
            <strong>Your account is not activated yet.</strong>
            Please check your email and click the activation link.
        </div>
    <?php endif; ?>

    <main class="container my-4">