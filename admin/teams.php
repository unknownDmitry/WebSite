<?php
/**
 * Админ-панель: Управление командами
 * Вариант 9
 */

$pageTitle = 'Команды';
include 'includes/header.php';

$db = getDB();
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    
    if (!validateCSRFToken($csrf)) {
        setFlash('error', 'Ошибка безопасности');
        header('Location: teams.php');
        exit;
    }
    
    if (isset($_POST['save'])) {
        $data = [
            'name' => trim($_POST['name'] ?? ''),
            'city' => trim($_POST['city'] ?? ''),
            'founded_year' => $_POST['founded_year'] ? (int)$_POST['founded_year'] : null,
            'description' => trim($_POST['description'] ?? ''),
            'coach' => trim($_POST['coach'] ?? ''),
            'stadium' => trim($_POST['stadium'] ?? '')
        ];
        
        // Обработка загрузки логотипа
        $logoPath = null;
        $deleteLogo = isset($_POST['delete_logo']) && $_POST['delete_logo'] == '1';
        
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = uploadImage($_FILES['logo'], 'uploads/teams');
            if ($uploadResult['success']) {
                $logoPath = $uploadResult['path'];
            } else {
                setFlash('error', 'Ошибка загрузки логотипа: ' . $uploadResult['error']);
            }
        }
        
        // Обработка загрузки обложки
        $coverPath = null;
        $deleteCover = isset($_POST['delete_cover']) && $_POST['delete_cover'] == '1';
        
        if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = uploadImage($_FILES['cover_image'], 'uploads/teams');
            if ($uploadResult['success']) {
                $coverPath = $uploadResult['path'];
            } else {
                setFlash('error', 'Ошибка загрузки обложки: ' . $uploadResult['error']);
            }
        }
        
        if (empty($data['name'])) {
            setFlash('error', 'Название обязательно');
        } else {
            if ($id) {
                // Удаляем старые изображения если загружены новые или отмечено удаление
                if (($logoPath || $deleteLogo) && !empty($_POST['old_logo'])) {
                    deleteImage($_POST['old_logo']);
                }
                if (($coverPath || $deleteCover) && !empty($_POST['old_cover'])) {
                    deleteImage($_POST['old_cover']);
                }
                
                // Формируем SQL запрос в зависимости от загруженных файлов
                $sql = "UPDATE teams SET name = ?, city = ?, founded_year = ?, description = ?, coach = ?, stadium = ?";
                $params = [$data['name'], $data['city'], $data['founded_year'], 
                          $data['description'], $data['coach'], $data['stadium']];
                
                if ($logoPath) {
                    $sql .= ", logo = ?";
                    $params[] = $logoPath;
                } elseif ($deleteLogo) {
                    $sql .= ", logo = NULL";
                }
                
                if ($coverPath) {
                    $sql .= ", cover_image = ?";
                    $params[] = $coverPath;
                } elseif ($deleteCover) {
                    $sql .= ", cover_image = NULL";
                }
                
                $sql .= " WHERE id = ?";
                $params[] = $id;
                
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
                setFlash('success', 'Команда обновлена');
            } else {
                $stmt = $db->prepare("
                    INSERT INTO teams (name, city, founded_year, description, coach, stadium, logo, cover_image)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$data['name'], $data['city'], $data['founded_year'], 
                               $data['description'], $data['coach'], $data['stadium'], $logoPath, $coverPath]);
                setFlash('success', 'Команда добавлена');
            }
            header('Location: teams.php');
            exit;
        }
    }
    
    if (isset($_POST['delete'])) {
        $deleteId = (int)$_POST['id'];
        $stmt = $db->prepare("DELETE FROM teams WHERE id = ?");
        $stmt->execute([$deleteId]);
        setFlash('success', 'Команда удалена');
        header('Location: teams.php');
        exit;
    }
}

// Получаем данные для редактирования
$team = null;
if ($id && $action === 'edit') {
    $stmt = $db->prepare("SELECT * FROM teams WHERE id = ?");
    $stmt->execute([$id]);
    $team = $stmt->fetch();
    
    if (!$team) {
        setFlash('error', 'Команда не найдена');
        header('Location: teams.php');
        exit;
    }
}

// Получаем список для отображения
$teams = $db->query("SELECT * FROM teams ORDER BY name")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="bi bi-people"></i> Команды</h1>
    <a href="?action=add" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Добавить
    </a>
</div>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- Форма добавления/редактирования -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><?= $action === 'edit' ? 'Редактирование' : 'Добавление' ?> команды</h5>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="hidden" name="old_logo" value="<?= e($team['logo'] ?? '') ?>">
            <input type="hidden" name="old_cover" value="<?= e($team['cover_image'] ?? '') ?>">
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Название *</label>
                    <input type="text" name="name" class="form-control" required
                           value="<?= e($team['name'] ?? '') ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Город</label>
                    <input type="text" name="city" class="form-control"
                           value="<?= e($team['city'] ?? '') ?>">
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Год основания</label>
                    <input type="number" name="founded_year" class="form-control" min="1800" max="2030"
                           value="<?= $team['founded_year'] ?? '' ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Тренер</label>
                    <input type="text" name="coach" class="form-control"
                           value="<?= e($team['coach'] ?? '') ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Стадион</label>
                    <input type="text" name="stadium" class="form-control"
                           value="<?= e($team['stadium'] ?? '') ?>">
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Описание</label>
                <textarea name="description" class="form-control" rows="3"><?= e($team['description'] ?? '') ?></textarea>
            </div>
            
            <!-- Загрузка изображений -->
            <div class="card bg-light mb-3">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-image me-2"></i>Изображения команды</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- Логотип -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Логотип команды</label>
                            <input type="file" name="logo" class="form-control" accept="image/*">
                            <small class="text-muted">JPG, PNG, GIF, WebP. Максимум 5MB</small>
                            <?php if (!empty($team['logo'])): ?>
                            <div class="mt-2 d-flex align-items-center gap-2">
                                <img src="<?= SITE_URL ?>/<?= e($team['logo']) ?>" 
                                     alt="Логотип" class="img-thumbnail" style="max-height: 60px;">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="delete_logo" id="delete_logo" value="1">
                                    <label class="form-check-label text-danger small" for="delete_logo">
                                        <i class="bi bi-trash"></i> Удалить
                                    </label>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Обложка -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Обложка (фон страницы)</label>
                            <input type="file" name="cover_image" class="form-control" accept="image/*">
                            <small class="text-muted">Рекомендуемый размер: 1920x400px</small>
                            <?php if (!empty($team['cover_image'])): ?>
                            <div class="mt-2 d-flex align-items-center gap-2">
                                <img src="<?= SITE_URL ?>/<?= e($team['cover_image']) ?>" 
                                     alt="Обложка" class="img-thumbnail" style="max-height: 60px; max-width: 150px;">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="delete_cover" id="delete_cover" value="1">
                                    <label class="form-check-label text-danger small" for="delete_cover">
                                        <i class="bi bi-trash"></i> Удалить
                                    </label>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <button type="submit" name="save" class="btn btn-success">
                <i class="bi bi-check"></i> Сохранить
            </button>
            <a href="teams.php" class="btn btn-secondary">Отмена</a>
        </form>
    </div>
</div>

<?php else: ?>
<!-- Список команд -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th style="width: 50px;"></th>
                        <th>Название</th>
                        <th>Город</th>
                        <th>Основана</th>
                        <th>Тренер</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($teams as $t): ?>
                    <tr>
                        <td><?= $t['id'] ?></td>
                        <td>
                            <?php if (!empty($t['logo'])): ?>
                            <img src="<?= SITE_URL ?>/<?= e($t['logo']) ?>" alt="" 
                                 class="rounded" style="width: 40px; height: 40px; object-fit: contain;">
                            <?php else: ?>
                            <div class="bg-secondary rounded d-flex align-items-center justify-content-center" 
                                 style="width: 40px; height: 40px;">
                                <i class="bi bi-shield text-white"></i>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= e($t['name']) ?></strong></td>
                        <td><?= e($t['city']) ?></td>
                        <td><?= $t['founded_year'] ?: '-' ?></td>
                        <td><?= e($t['coach']) ?: '-' ?></td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="?action=edit&id=<?= $t['id'] ?>" class="btn btn-outline-primary" title="Редактировать">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Удалить команду?')">
                                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                    <button type="submit" name="delete" class="btn btn-outline-danger" title="Удалить">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
