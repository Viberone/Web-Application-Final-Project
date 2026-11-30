<?php
// Finds a note and works out what the given user may do with it.
// Returns the note row plus 'role' ('owner', 'edit' or 'read'), or null if the user has no access.
function get_note_access($pdo, $note_id, $user_id) {
    $stmt = $pdo->prepare(
        'SELECT n.id, n.user_id, n.title, n.content, n.lock_hash, u.display_name AS owner_name
         FROM notes n
         JOIN users u ON u.id = n.user_id
         WHERE n.id = ?'
    );
    $stmt->execute([$note_id]);
    $note = $stmt->fetch();
    if (!$note) {
        return null;
    }

    if ((int) $note['user_id'] === (int) $user_id) {
        $note['role'] = 'owner';
        return $note;
    }

    $stmt = $pdo->prepare('SELECT permission, shared_at FROM note_shares WHERE note_id = ? AND recipient_id = ?');
    $stmt->execute([$note_id, $user_id]);
    $share = $stmt->fetch();
    if (!$share) {
        return null; // same result as "does not exist", so we do not reveal that the note exists
    }

    $note['role'] = $share['permission']; // 'read' or 'edit'
    $note['shared_at'] = $share['shared_at'];
    return $note;
}