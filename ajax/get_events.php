<?php
/**
 * AJAX: Получение событий трансляции
 */

require_once dirname(__DIR__) . '/config.php';

header('Content-Type: application/json');

$broadcastId = (int)($_GET['broadcast_id'] ?? 0);

if (!$broadcastId) {
    echo json_encode(['success' => false, 'message' => 'ID not provided']);
    exit;
}

$db = getDB();
$stmt = $db->prepare("SELECT * FROM broadcast_events WHERE broadcast_id = ? ORDER BY minute ASC, id ASC");
$stmt->execute([$broadcastId]);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['success' => true, 'events' => $events]);
