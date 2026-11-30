<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/database.php';

require_login();

$stmt = $pdo->prepare(
    'SELECT n.id, n.title, n.content, s.permission, s.shared_at, s.seen_at,
            u.display_name AS owner_name, u.email AS owner_email
     FROM note_shares s
     JOIN notes n ON n.id = s.note_id
     JOIN users u ON u.id = n.user_id
     WHERE s.recipient_id = ?
     ORDER BY s.shared_at DESC'
);
$stmt->execute([$_SESSION['user_id']]);
$shared = $stmt->fetchAll();

$page_title = 'Shared with me';
require __DIR__ . '/includes/header.php';
?>

<h2 class="mb-3">Shared with me</h2>

<?php if (!$shared): ?>
    <div class="text-center text-muted py-5">
        <p class="mb-0">Nobody has shared a note with you yet.</p>
    </div>
<?php else: ?>
    <div class="row">
        <?php foreach ($shared as $item): ?>
            <div class="col-12 col-sm-6 col-lg-4 mb-3">
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="card-title">
                            <span class="status-icon" role="img" aria-label="Shared note">👥</span>
                            <a href="/note.php?id=<?= (int) $item['id'] ?>" class="stretched-link text-dark">
                                <?= e($item['title'] !== '' ? $item['title'] : 'Untitled') ?>
                            </a>
                        </h5>
                        <p class="mb-2">
                            <?php if ($item['seen_at'] === null): ?>
                                <span class="badge badge-danger">New</span>
                            <?php endif; ?>
                            <?php if ($item['permission'] === 'edit'): ?>
                                <span class="badge badge-success">Can edit</span>
                            <?php else: ?>
                                <span class="badge badge-secondary">Read only</span>
                            <?php endif; ?>
                        </p>
                        <p class="card-text"><?= e(mb_substr($item['content'] ?? '', 0, 150)) ?></p>
                    </div>
                    <div class="card-footer small text-muted">
                        Shared by <?= e($item['owner_name']) ?> (<?= e($item['owner_email']) ?>)<br>
                        on <?= e($item['shared_at']) ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>