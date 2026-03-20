<?php
/**
 * Админ-панель: Управление трансляциями
 * Вариант 9
 */

$pageTitle = 'Трансляции';
include 'includes/header.php';

$db = getDB();
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Получаем списки для форм
$competitions = $db->query("SELECT * FROM competitions ORDER BY name")->fetchAll();
$teams = $db->query("SELECT * FROM teams ORDER BY name")->fetchAll();

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    
    if (!validateCSRFToken($csrf)) {
        setFlash('error', 'Ошибка безопасности');
        header('Location: broadcasts.php');
        exit;
    }
    
    if (isset($_POST['save'])) {
        $data = [
            'competition_id' => (int)$_POST['competition_id'],
            'home_team_id' => (int)$_POST['home_team_id'],
            'away_team_id' => (int)$_POST['away_team_id'],
            'title' => trim($_POST['title'] ?? ''),
            'match_date' => $_POST['match_date'] ?? null,
            'venue' => trim($_POST['venue'] ?? ''),
            'home_score' => (int)($_POST['home_score'] ?? 0),
            'away_score' => (int)($_POST['away_score'] ?? 0),
            'status' => $_POST['status'] ?? 'upcoming'
        ];
        
        // Обработка загрузки изображения
        $imagePath = null;
        $deleteImage = isset($_POST['delete_image']) && $_POST['delete_image'] == '1';
        
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = uploadImage($_FILES['image'], 'uploads/broadcasts');
            if ($uploadResult['success']) {
                $imagePath = $uploadResult['path'];
            } else {
                setFlash('error', 'Ошибка загрузки изображения: ' . $uploadResult['error']);
            }
        }
        
        if (empty($data['title']) || !$data['competition_id'] || !$data['home_team_id'] || !$data['away_team_id']) {
            setFlash('error', 'Заполните все обязательные поля');
        } else {
            if ($id) {
                // Удаляем старое изображение если загружено новое или отмечено удаление
                if (($imagePath || $deleteImage) && !empty($_POST['old_image'])) {
                    deleteImage($_POST['old_image']);
                }
                
                if ($imagePath) {
                    $stmt = $db->prepare("
                        UPDATE broadcasts 
                        SET competition_id = ?, home_team_id = ?, away_team_id = ?, title = ?, 
                            match_date = ?, venue = ?, home_score = ?, away_score = ?, status = ?, image = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$data['competition_id'], $data['home_team_id'], $data['away_team_id'], 
                                   $data['title'], $data['match_date'], $data['venue'], $data['home_score'], 
                                   $data['away_score'], $data['status'], $imagePath, $id]);
                } elseif ($deleteImage) {
                    $stmt = $db->prepare("
                        UPDATE broadcasts 
                        SET competition_id = ?, home_team_id = ?, away_team_id = ?, title = ?, 
                            match_date = ?, venue = ?, home_score = ?, away_score = ?, status = ?, image = NULL
                        WHERE id = ?
                    ");
                    $stmt->execute([$data['competition_id'], $data['home_team_id'], $data['away_team_id'], 
                                   $data['title'], $data['match_date'], $data['venue'], $data['home_score'], 
                                   $data['away_score'], $data['status'], $id]);
                } else {
                    $stmt = $db->prepare("
                        UPDATE broadcasts 
                        SET competition_id = ?, home_team_id = ?, away_team_id = ?, title = ?, 
                            match_date = ?, venue = ?, home_score = ?, away_score = ?, status = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$data['competition_id'], $data['home_team_id'], $data['away_team_id'], 
                                   $data['title'], $data['match_date'], $data['venue'], $data['home_score'], 
                                   $data['away_score'], $data['status'], $id]);
                }
                setFlash('success', 'Трансляция обновлена');
            } else {
                $stmt = $db->prepare("
                    INSERT INTO broadcasts (competition_id, home_team_id, away_team_id, title, match_date, venue, home_score, away_score, status, image)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$data['competition_id'], $data['home_team_id'], $data['away_team_id'], 
                               $data['title'], $data['match_date'], $data['venue'], $data['home_score'], 
                               $data['away_score'], $data['status'], $imagePath]);
                $id = $db->lastInsertId();
                setFlash('success', 'Трансляция создана');
            }
            header("Location: broadcasts.php?action=events&id=$id");
            exit;
        }
    }
    
    if (isset($_POST['delete'])) {
        $deleteId = (int)$_POST['id'];
        $stmt = $db->prepare("DELETE FROM broadcasts WHERE id = ?");
        $stmt->execute([$deleteId]);
        setFlash('success', 'Трансляция удалена');
        header('Location: broadcasts.php');
        exit;
    }
    
    // Добавление события
    if (isset($_POST['add_event'])) {
        $stmt = $db->prepare("
            INSERT INTO broadcast_events (broadcast_id, minute, event_type, message)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $id,
            $_POST['minute'] !== '' ? (int)$_POST['minute'] : null,
            $_POST['event_type'],
            trim($_POST['message'])
        ]);
        setFlash('success', 'Событие добавлено');
        header("Location: broadcasts.php?action=events&id=$id");
        exit;
    }
    
    // Удаление события
    if (isset($_POST['delete_event'])) {
        $eventId = (int)$_POST['event_id'];
        $stmt = $db->prepare("DELETE FROM broadcast_events WHERE id = ?");
        $stmt->execute([$eventId]);
        setFlash('success', 'Событие удалено');
        header("Location: broadcasts.php?action=events&id=$id");
        exit;
    }
}

// Получаем данные для редактирования
$broadcast = null;
if ($id && in_array($action, ['edit', 'events'])) {
    $stmt = $db->prepare("SELECT * FROM broadcasts WHERE id = ?");
    $stmt->execute([$id]);
    $broadcast = $stmt->fetch();
    
    if (!$broadcast) {
        setFlash('error', 'Трансляция не найдена');
        header('Location: broadcasts.php');
        exit;
    }
}

// Получаем список трансляций
$broadcasts = $db->query("
    SELECT b.*, 
           ht.name as home_team_name, 
           at.name as away_team_name,
           c.name as competition_name
    FROM broadcasts b
    JOIN teams ht ON b.home_team_id = ht.id
    JOIN teams at ON b.away_team_id = at.id
    JOIN competitions c ON b.competition_id = c.id
    ORDER BY b.match_date DESC
")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0"><i class="bi bi-broadcast text-gradient me-2"></i>Трансляции</h2>
    <a href="?action=add" class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i>Создать трансляцию
    </a>
</div>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- Форма добавления/редактирования -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><?= $action === 'edit' ? 'Редактирование' : 'Создание' ?> трансляции</h5>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="hidden" name="old_image" value="<?= e($broadcast['image'] ?? '') ?>">
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Соревнование *</label>
                    <select name="competition_id" class="form-select" required>
                        <option value="">Выберите...</option>
                        <?php foreach ($competitions as $comp): ?>
                        <option value="<?= $comp['id'] ?>" 
                                <?= ($broadcast['competition_id'] ?? '') == $comp['id'] ? 'selected' : '' ?>>
                            <?= e($comp['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Название матча *</label>
                    <input type="text" name="title" class="form-control" required
                           value="<?= e($broadcast['title'] ?? '') ?>"
                           placeholder="Например: Спартак - Зенит">
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Хозяева *</label>
                    <select name="home_team_id" class="form-select" required>
                        <option value="">Выберите...</option>
                        <?php foreach ($teams as $team): ?>
                        <option value="<?= $team['id'] ?>" 
                                <?= ($broadcast['home_team_id'] ?? '') == $team['id'] ? 'selected' : '' ?>>
                            <?= e($team['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Гости *</label>
                    <select name="away_team_id" class="form-select" required>
                        <option value="">Выберите...</option>
                        <?php foreach ($teams as $team): ?>
                        <option value="<?= $team['id'] ?>" 
                                <?= ($broadcast['away_team_id'] ?? '') == $team['id'] ? 'selected' : '' ?>>
                            <?= e($team['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Дата и время</label>
                    <input type="datetime-local" name="match_date" class="form-control"
                           value="<?= $broadcast ? date('Y-m-d\TH:i', strtotime($broadcast['match_date'])) : '' ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Место проведения</label>
                    <input type="text" name="venue" class="form-control" placeholder="Стадион"
                           value="<?= e($broadcast['venue'] ?? '') ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Статус</label>
                    <select name="status" class="form-select">
                        <option value="upcoming" <?= ($broadcast['status'] ?? '') === 'upcoming' ? 'selected' : '' ?>>Предстоит</option>
                        <option value="live" <?= ($broadcast['status'] ?? '') === 'live' ? 'selected' : '' ?>>🔴 LIVE</option>
                        <option value="finished" <?= ($broadcast['status'] ?? '') === 'finished' ? 'selected' : '' ?>>Завершен</option>
                    </select>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-2 mb-3">
                    <label class="form-label">Счёт хозяев</label>
                    <input type="number" name="home_score" class="form-control" min="0"
                           value="<?= $broadcast['home_score'] ?? 0 ?>">
                </div>
                <div class="col-md-2 mb-3">
                    <label class="form-label">Счёт гостей</label>
                    <input type="number" name="away_score" class="form-control" min="0"
                           value="<?= $broadcast['away_score'] ?? 0 ?>">
                </div>
            </div>
            
            <!-- Загрузка изображения -->
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label"><i class="bi bi-image me-1"></i>Превью матча</label>
                    <input type="file" name="image" class="form-control" accept="image/*">
                    <small class="text-muted">JPG, PNG, GIF, WebP. Максимум 5MB. Рекомендуемый размер: 800x450px</small>
                </div>
                <div class="col-md-6">
                    <?php if (!empty($broadcast['image'])): ?>
                    <label class="form-label">Текущее изображение</label>
                    <div class="d-flex align-items-center gap-3">
                        <img src="<?= SITE_URL ?>/<?= e($broadcast['image']) ?>" 
                             alt="Превью" class="img-thumbnail" style="max-height: 100px;">
                        <div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="delete_image" id="delete_image" value="1">
                                <label class="form-check-label text-danger" for="delete_image">
                                    <i class="bi bi-trash"></i> Удалить изображение
                                </label>
                            </div>
                            <small class="text-muted">Или загрузите новый для замены</small>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <button type="submit" name="save" class="btn btn-success">
                <i class="bi bi-check"></i> Сохранить
            </button>
            <a href="broadcasts.php" class="btn btn-secondary">Отмена</a>
        </form>
    </div>
</div>

<?php elseif ($action === 'events' && $broadcast): ?>
<!-- Управление событиями трансляции -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Трансляция: <?= e($broadcast['title']) ?></h5>
        <span class="badge <?= $broadcast['status'] === 'live' ? 'bg-danger' : ($broadcast['status'] === 'finished' ? 'bg-secondary' : 'bg-info') ?>">
            <?= $broadcast['status'] === 'live' ? 'LIVE' : ($broadcast['status'] === 'finished' ? 'Завершен' : 'Предстоит') ?>
        </span>
    </div>
    <div class="card-body">
        <a href="?action=edit&id=<?= $id ?>" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-pencil"></i> Редактировать матч
        </a>
        <a href="<?= SITE_URL ?>/broadcast.php?id=<?= $id ?>" class="btn btn-outline-success btn-sm" target="_blank">
            <i class="bi bi-eye"></i> Просмотр на сайте
        </a>
    </div>
</div>

<div class="row">
    <!-- Добавление события -->
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">Добавить событие</h6>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Минута</label>
                        <input type="number" name="minute" class="form-control" min="0" max="120"
                               placeholder="Оставьте пустым для системных сообщений">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Тип события</label>
                        <select name="event_type" class="form-select">
                            <option value="info">ℹ️ Информация</option>
                            <option value="goal">⚽ Гол</option>
                            <option value="card">🟨 Карточка</option>
                            <option value="substitution">🔄 Замена</option>
                            <option value="penalty">⚠️ Пенальти</option>
                            <option value="var">📺 VAR</option>
                            <option value="start">▶️ Начало</option>
                            <option value="halftime">⏸️ Перерыв</option>
                            <option value="end">🏁 Конец</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Сообщение *</label>
                        <textarea name="message" class="form-control" rows="3" required
                                  placeholder="Опишите событие..."></textarea>
                    </div>
                    
                    <button type="submit" name="add_event" class="btn btn-success w-100">
                        <i class="bi bi-plus"></i> Добавить
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Список событий -->
    <div class="col-md-8 mb-4">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">События трансляции</h6>
            </div>
            <div class="card-body">
                <?php
                $events = $db->prepare("SELECT * FROM broadcast_events WHERE broadcast_id = ? ORDER BY minute ASC, created_at ASC");
                $events->execute([$id]);
                $events = $events->fetchAll();
                ?>
                
                <?php if ($events): ?>
                <div class="list-group">
                    <?php foreach ($events as $event): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-start">
                        <div>
                            <?php if ($event['minute'] !== null): ?>
                            <span class="badge bg-primary"><?= $event['minute'] ?>'</span>
                            <?php endif; ?>
                            
                            <?php
                            $icons = [
                                'goal' => '⚽',
                                'card' => '🟨',
                                'substitution' => '🔄',
                                'start' => '▶️',
                                'end' => '🏁',
                                'halftime' => '⏸️',
                                'info' => 'ℹ️',
                                'penalty' => '⚠️',
                                'var' => '📺'
                            ];
                            echo $icons[$event['event_type']] ?? 'ℹ️';
                            ?>
                            
                            <?= e($event['message']) ?>
                        </div>
                        <form method="POST" class="ms-2" onsubmit="return confirm('Удалить событие?')">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                            <input type="hidden" name="event_id" value="<?= $event['id'] ?>">
                            <button type="submit" name="delete_event" class="btn btn-outline-danger btn-sm">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="text-muted text-center">Событий пока нет</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<!-- Список трансляций -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Матч</th>
                        <th>Соревнование</th>
                        <th>Дата</th>
                        <th>Счёт</th>
                        <th>Статус</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($broadcasts as $b): ?>
                    <tr>
                        <td><?= $b['id'] ?></td>
                        <td>
                            <strong><?= e($b['home_team_name']) ?></strong> - 
                            <strong><?= e($b['away_team_name']) ?></strong>
                        </td>
                        <td><?= e($b['competition_name']) ?></td>
                        <td><?= formatDateTime($b['match_date']) ?></td>
                        <td>
                            <span class="badge bg-dark"><?= $b['home_score'] ?> : <?= $b['away_score'] ?></span>
                        </td>
                        <td>
                            <?php if ($b['status'] === 'live'): ?>
                                <span class="live-badge">LIVE</span>
                            <?php elseif ($b['status'] === 'finished'): ?>
                                <span class="badge bg-secondary">Завершен</span>
                            <?php else: ?>
                                <span class="badge bg-info">Предстоит</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="?action=events&id=<?= $b['id'] ?>" class="btn btn-outline-success" title="События">
                                    <i class="bi bi-broadcast"></i>
                                </a>
                                <a href="?action=edit&id=<?= $b['id'] ?>" class="btn btn-outline-primary" title="Редактировать">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Удалить трансляцию?')">
                                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                    <input type="hidden" name="id" value="<?= $b['id'] ?>">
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
