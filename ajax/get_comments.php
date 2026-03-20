<?php
/**
 * AJAX: Получение комментариев
 */

require_once dirname(__DIR__) . '/config.php';

header('Content-Type: application/json');

$broadcastId = (int)($_GET['broadcast_id'] ?? 0);

if (!$broadcastId) {
    echo json_encode(['success' => false, 'message' => 'ID not provided']);
    exit;
}

$db = getDB();
$stmt = $db->prepare("
    SELECT c.*, u.username 
    FROM comments c 
    JOIN users u ON c.user_id = u.id 
    WHERE c.broadcast_id = ? 
    ORDER BY c.created_at DESC 
    LIMIT 50
");
$stmt->execute([$broadcastId]);
$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['success' => true, 'comments' => $comments]);
