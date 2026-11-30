<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/note-lock.php';
require_once __DIR__ . '/../includes/note-access.php';

if (!is_logged_in()) {
    http_response_code(401);
    exit;
}

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT original_name, stored_name, mime_type, note_id FROM attachments WHERE id = ?');
$stmt->execute([$id]);
$att = $stmt->fetch();

// The user must have access to the note the file belongs to (owner or recipient)
$access = $att ? get_note_access($pdo, $att['note_id'], $_SESSION['user_id']) : null;

$path = $att ? __DIR__ . '/../uploads/' . basename($att['stored_name']) : '';
if (!$att || !$access || !is_file($path)) {
    http_response_code(404);
    exit;
}

if (!note_is_unlocked($att['note_id'], $access['lock_hash'])) {
    http_response_code(403);
    exit;
}

// Only safe image and video types are shown inline. Everything else is a download.
$inline_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'video/mp4', 'video/webm'];
$inline = in_array($att['mime_type'], $inline_types, true);

header('Content-Type: ' . ($inline ? $att['mime_type'] : 'application/octet-stream'));
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . "; filename*=UTF-8''" . rawurlencode($att['original_name']));

readfile($path);