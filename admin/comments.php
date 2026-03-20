<?php
/**
 * Админ-панель: Управление комментариями
 * Вариант 9
 */

$pageTitle = 'Комментарии';
include 'includes/header.php';

$db = getDB();

// Удаление комментария
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $csrf = $_POST['csrf_token'] ?? '';
    
    if (validateCSRFToken($csrf)) {
        $id = (int)$_POST['id'];
        $stmt = $db->prepare("DELETE FROM comments WHERE id = ?");
        $stmt->execute([$id]);
        setFlash('success', 'Комментарий удален');
    }
    header('Location: comments.php');
    exit;
}

// Фильтры
$broadcastId = isset($_GET['broadcast_id']) ? (int)$_GET['broadcast_id'] : 0;
$userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

// Получаем списки для фильтров
$broadcasts = $db->query("
    SELECT b.id, b.title FROM broadcasts b ORDER BY b.match_date DESC
")->fetchAll();

$users = $db->query("SELECT id, username FROM users ORDER BY username")->fetchAll();

// Формируем запрос
$where = [];
$params = [];

if ($broadcastId) {
    $where[] = "c.broadcast_id = ?";
    $params[] = $broadcastId;
}

if ($userId) {
    $where[] = "c.user_id = ?";
    $params[] = $userId;
}

$sql = "
    SELECT c.*, u.username, b.title as broadcast_title
    FROM comments c
    JOIN users u ON c.user_id = u.id
    JOIN broadcasts b ON c.broadcast_id = b.id
";

if ($where) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY c.created_at DESC LIMIT 100";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$comments = $stmt->fetchAll();
?>

<h1 class="mb-4"><i class="bi bi-chat-dots"></i> Комментарии</h1>

<!-- Фильтры -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-5">
                <label class="form-label">Трансляция</label>
                <select name="broadcast_id" class="form-select">
                    <option value="">Все трансляции</option>
                    <?php foreach ($broadcasts as $b): ?>
                    <option value="<?= $b['id'] ?>" <?= $broadcastId == $b['id'] ? 'selected' : '' ?>>
                        <?= e($b['title']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Пользователь</label>
                <select name="user_id" class="form-select">
                    <option value="">Все пользователи</option>
                    <?php foreach ($users as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= $userId == $u['id'] ? 'selected' : '' ?>>
                        <?= e($u['username']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2">
                    <i class="bi bi-search"></i> Фильтровать
                </button>
                <a href="comments.php" class="btn btn-outline-secondary">
                    <i class="bi bi-x"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Список комментариев -->
<div class="card">
    <div class="card-header">
        <span>Найдено: <?= count($comments) ?> комментариев</span>
    </div>
    <div class="card-body">
        <?php if ($comments): ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Пользователь</th>
                        <th>Трансляция</th>
                        <th>Комментарий</th>
                        <th>Дата</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($comments as $c): ?>
                    <tr>
                        <td><?= $c['id'] ?></td>
                        <td>
                            <a href="?user_id=<?= $c['user_id'] ?>"><?= e($c['username']) ?></a>
                        </td>
                        <td>
                            <a href="?broadcast_id=<?= $c['broadcast_id'] ?>">
                                <?= mb_substr(e($c['broadcast_title']), 0, 30) ?>...
                            </a>
                        </td>
                        <td><?= mb_substr(e($c['content']), 0, 100) ?>...</td>
                        <td><?= formatDateTime($c['created_at']) ?></td>
                        <td>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Удалить комментарий?')">
                                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                <button type="submit" name="delete" class="btn btn-outline-danger btn-sm">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="text-muted text-center">Комментариев не найдено</p>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
