<?php
/**
 * Админ-панель: Управление пользователями
 * Вариант 9
 */

$pageTitle = 'Пользователи';
include 'includes/header.php';

$db = getDB();

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    
    if (!validateCSRFToken($csrf)) {
        setFlash('error', 'Ошибка безопасности');
        header('Location: users.php');
        exit;
    }
    
    // Смена роли
    if (isset($_POST['change_role'])) {
        $userId = (int)$_POST['user_id'];
        $newRole = $_POST['new_role'] === 'admin' ? 'admin' : 'user';
        
        // Нельзя изменить свою роль
        if ($userId == $_SESSION['user_id']) {
            setFlash('error', 'Нельзя изменить свою роль');
        } else {
            $stmt = $db->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->execute([$newRole, $userId]);
            setFlash('success', 'Роль пользователя изменена');
        }
        header('Location: users.php');
        exit;
    }
    
    // Удаление пользователя
    if (isset($_POST['delete'])) {
        $userId = (int)$_POST['user_id'];
        
        // Нельзя удалить себя
        if ($userId == $_SESSION['user_id']) {
            setFlash('error', 'Нельзя удалить свой аккаунт');
        } else {
            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            setFlash('success', 'Пользователь удален');
        }
        header('Location: users.php');
        exit;
    }
}

// Получаем список пользователей
$users = $db->query("
    SELECT u.*, 
           (SELECT COUNT(*) FROM comments WHERE user_id = u.id) as comment_count
    FROM users u 
    ORDER BY u.created_at DESC
")->fetchAll();
?>

<h1 class="mb-4"><i class="bi bi-person-gear"></i> Пользователи</h1>

<div class="card">
    <div class="card-header">
        <span>Всего пользователей: <?= count($users) ?></span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Имя</th>
                        <th>Email</th>
                        <th>Роль</th>
                        <th>Комментариев</th>
                        <th>Дата регистрации</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= $user['id'] ?></td>
                        <td>
                            <strong><?= e($user['username']) ?></strong>
                            <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                <span class="badge bg-info">Вы</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($user['email']) ?></td>
                        <td>
                            <span class="badge <?= $user['role'] === 'admin' ? 'bg-danger' : 'bg-secondary' ?>">
                                <?= $user['role'] === 'admin' ? 'Администратор' : 'Пользователь' ?>
                            </span>
                        </td>
                        <td>
                            <a href="comments.php?user_id=<?= $user['id'] ?>">
                                <?= $user['comment_count'] ?>
                            </a>
                        </td>
                        <td><?= formatDateTime($user['created_at']) ?></td>
                        <td>
                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                            <div class="btn-group btn-group-sm">
                                <!-- Смена роли -->
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                    <input type="hidden" name="new_role" value="<?= $user['role'] === 'admin' ? 'user' : 'admin' ?>">
                                    <button type="submit" name="change_role" 
                                            class="btn btn-outline-<?= $user['role'] === 'admin' ? 'secondary' : 'warning' ?>"
                                            title="<?= $user['role'] === 'admin' ? 'Сделать пользователем' : 'Сделать админом' ?>">
                                        <i class="bi bi-<?= $user['role'] === 'admin' ? 'person' : 'person-gear' ?>"></i>
                                    </button>
                                </form>
                                
                                <!-- Удаление -->
                                <form method="POST" class="d-inline" 
                                      onsubmit="return confirm('Удалить пользователя <?= e($user['username']) ?>? Все его комментарии также будут удалены.')">
                                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                    <button type="submit" name="delete" class="btn btn-outline-danger" title="Удалить">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                            <?php else: ?>
                            <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
