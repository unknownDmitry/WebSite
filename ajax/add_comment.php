<?php
/**
 * AJAX: Добавление комментария
 */

require_once dirname(__DIR__) . '/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Необходимо авторизоваться']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid method']);
    exit;
}

$csrf = $_POST['csrf_token'] ?? '';
if (!validateCSRFToken($csrf)) {
    echo json_encode(['success' => false, 'message' => 'Ошибка безопасности']);
    exit;
}

$broadcastId = (int)($_POST['broadcast_id'] ?? 0);
$content = trim($_POST['content'] ?? '');

if (!$broadcastId || empty($content)) {
    echo json_encode(['success' => false, 'message' => 'Заполните поле комментария']);
    exit;
}

if (mb_strlen($content) > 500) {
    echo json_encode(['success' => false, 'message' => 'Комментарий слишком длинный']);
    exit;
}

$db = getDB();

// Проверяем существование трансляции
$stmt = $db->prepare("SELECT id FROM broadcasts WHERE id = ?");
$stmt->execute([$broadcastId]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Трансляция не найдена']);
    exit;
}

// Добавляем комментарий
$stmt = $db->prepare("INSERT INTO comments (user_id, broadcast_id, content) VALUES (?, ?, ?)");
$stmt->execute([$_SESSION['user_id'], $broadcastId, $content]);

echo json_encode([
    'success' => true, 
    'message' => 'Комментарий добавлен',
    'comment' => [
        'id' => $db->lastInsertId(),
        'username' => $_SESSION['username'],
        'content' => $content,
        'created_at' => date('Y-m-d H:i:s')
    ]
]);
