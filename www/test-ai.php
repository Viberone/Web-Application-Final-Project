<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/note-index.php';
require_login();

$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
?>
<form method="get">
    <input name="q" value="<?= htmlspecialchars($q) ?>" size="60" placeholder="Ask something about your notes">
    <button>Search</button>
</form>
<?php
if ($q !== '') {
    $index = index_user_notes($pdo, $_SESSION['user_id']);
    if (!$index['ok']) {
        echo '<p>Indexing failed: ' . htmlspecialchars($index['error']) . '</p>';
        exit;
    }
    echo '<p>Notes embedded just now: ' . (int) $index['indexed'] . '</p>';

    $query = gemini_embed([$q]);
    if (!$query['ok']) {
        echo '<p>Question failed: ' . htmlspecialchars($query['error']) . '</p>';
        exit;
    }
    echo '<p>Vector length: ' . count($query['vectors'][0]) . '</p>';

    echo '<ol>';
    foreach (find_similar_notes($pdo, $_SESSION['user_id'], $query['vectors'][0], 5) as $n) {
        echo '<li>' . htmlspecialchars($n['title'] ?: 'Untitled')
           . ' (note ' . (int) $n['id'] . ') - score ' . round($n['score'], 3) . '</li>';
    }
    echo '</ol>';
}