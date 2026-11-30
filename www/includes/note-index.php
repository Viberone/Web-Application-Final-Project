<?php
require_once __DIR__ . '/gemini.php';

// The text we embed for one note: its title plus the start of its content.
function note_embedding_text($title, $content) {
    $title = trim($title ?? '');
    $content = trim($content ?? '');
    if ($title === '' && $content === '') {
        return '';
    }
    return 'Title: ' . $title . "\n\n" . mb_substr($content, 0, 4000);
}

// A vector is stored as text: the numbers packed into bytes, then base64-encoded.
function vector_to_text($vector) {
    return base64_encode(pack('g*', ...$vector));
}

function text_to_vector($text) {
    return array_values(unpack('g*', base64_decode($text)));
}

// How similar two vectors are: 1 = same direction (very similar), 0 = unrelated.
function cosine_similarity($a, $b) {
    $dot = 0.0;
    $norm_a = 0.0;
    $norm_b = 0.0;
    $n = min(count($a), count($b));
    for ($i = 0; $i < $n; $i++) {
        $dot += $a[$i] * $b[$i];
        $norm_a += $a[$i] * $a[$i];
        $norm_b += $b[$i] * $b[$i];
    }
    if ($norm_a <= 0 || $norm_b <= 0) {
        return 0.0;
    }
    return $dot / (sqrt($norm_a) * sqrt($norm_b));
}

// Makes sure every unlocked note of the user has an up-to-date embedding.
// Only new or changed notes are sent to the AI service.
function index_user_notes($pdo, $user_id) {
    $stmt = $pdo->prepare(
        'SELECT n.id, n.title, n.content, e.content_hash
         FROM notes n
         LEFT JOIN note_embeddings e ON e.note_id = n.id
         WHERE n.user_id = ? AND n.lock_hash IS NULL'
    );
    $stmt->execute([$user_id]);

    $todo = [];
    foreach ($stmt->fetchAll() as $row) {
        $text = note_embedding_text($row['title'], $row['content']);
        if ($text === '') {
            continue; // an empty note has nothing to embed
        }
        $hash = sha1($text);
        if ($row['content_hash'] !== $hash) {
            $todo[] = ['id' => (int) $row['id'], 'hash' => $hash, 'text' => $text];
        }
    }

    // Send the notes in groups of 20 so a single request does not get too big
    foreach (array_chunk($todo, 20) as $group) {
        $result = gemini_embed(array_column($group, 'text'));
        if (!$result['ok']) {
            return $result;
        }
        $save = $pdo->prepare('REPLACE INTO note_embeddings (note_id, content_hash, embedding) VALUES (?, ?, ?)');
        foreach ($group as $i => $item) {
            $save->execute([$item['id'], $item['hash'], vector_to_text($result['vectors'][$i])]);
        }
    }

    return ['ok' => true, 'indexed' => count($todo)];
}

// Returns the user's unlocked notes ranked by similarity to the question vector.
function find_similar_notes($pdo, $user_id, $query_vector, $limit = 5) {
    $stmt = $pdo->prepare(
        'SELECT n.id, n.title, n.content, e.embedding
         FROM notes n
         JOIN note_embeddings e ON e.note_id = n.id
         WHERE n.user_id = ? AND n.lock_hash IS NULL'
    );
    $stmt->execute([$user_id]);

    $ranked = [];
    foreach ($stmt->fetchAll() as $row) {
        $ranked[] = [
            'id'      => (int) $row['id'],
            'title'   => $row['title'],
            'content' => $row['content'],
            'score'   => cosine_similarity($query_vector, text_to_vector($row['embedding'])),
        ];
    }

    usort($ranked, function ($a, $b) {
        return $b['score'] <=> $a['score'];
    });

    return array_slice($ranked, 0, $limit);
}