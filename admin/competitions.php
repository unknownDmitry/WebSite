<?php
/**
 * Админ-панель: Управление соревнованиями
 * Вариант 9
 */

$pageTitle = 'Соревнования';
include 'includes/header.php';

$db = getDB();
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    
    if (!validateCSRFToken($csrf)) {
        setFlash('error', 'Ошибка безопасности');
        header('Location: competitions.php');
        exit;
    }
    
    if (isset($_POST['save'])) {
        $data = [
            'name' => trim($_POST['name'] ?? ''),
            'sport_type' => trim($_POST['sport_type'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'start_date' => $_POST['start_date'] ?? null,
            'end_date' => $_POST['end_date'] ?? null,
            'status' => $_POST['status'] ?? 'upcoming'
        ];
        
        // Обработка загрузки логотипа
        $logoPath = null;
        $deleteLogo = isset($_POST['delete_logo']) && $_POST['delete_logo'] == '1';
        
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = uploadImage($_FILES['logo'], 'uploads/competitions');
            if ($uploadResult['success']) {
                $logoPath = $uploadResult['path'];
            } else {
                setFlash('error', 'Ошибка загрузки логотипа: ' . $uploadResult['error']);
            }
        }
        
        if (empty($data['name'])) {
            setFlash('error', 'Название обязательно');
        } else {
            if ($id) {
                // Удаляем старый логотип если загружен новый или отмечено удаление
                if (($logoPath || $deleteLogo) && !empty($_POST['old_logo'])) {
                    deleteImage($_POST['old_logo']);
                }
                
                if ($logoPath) {
                    $stmt = $db->prepare("
                        UPDATE competitions 
                        SET name = ?, sport_type = ?, description = ?, start_date = ?, end_date = ?, status = ?, logo = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$data['name'], $data['sport_type'], $data['description'], 
                                   $data['start_date'], $data['end_date'], $data['status'], $logoPath, $id]);
                } elseif ($deleteLogo) {
                    $stmt = $db->prepare("
                        UPDATE competitions 
                        SET name = ?, sport_type = ?, description = ?, start_date = ?, end_date = ?, status = ?, logo = NULL
                        WHERE id = ?
                    ");
                    $stmt->execute([$data['name'], $data['sport_type'], $data['description'], 
                                   $data['start_date'], $data['end_date'], $data['status'], $id]);
                } else {
                    $stmt = $db->prepare("
                        UPDATE competitions 
                        SET name = ?, sport_type = ?, description = ?, start_date = ?, end_date = ?, status = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$data['name'], $data['sport_type'], $data['description'], 
                                   $data['start_date'], $data['end_date'], $data['status'], $id]);
                }
                setFlash('success', 'Соревнование обновлено');
            } else {
                $stmt = $db->prepare("
                    INSERT INTO competitions (name, sport_type, description, start_date, end_date, status, logo)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$data['name'], $data['sport_type'], $data['description'], 
                               $data['start_date'], $data['end_date'], $data['status'], $logoPath]);
                setFlash('success', 'Соревнование добавлено');
            }
            header('Location: competitions.php');
            exit;
        }
    }
    
    if (isset($_POST['delete'])) {
        $deleteId = (int)$_POST['id'];
        $stmt = $db->prepare("DELETE FROM competitions WHERE id = ?");
        $stmt->execute([$deleteId]);
        setFlash('success', 'Соревнование удалено');
        header('Location: competitions.php');
        exit;
    }
    
    // Управление командами соревнования
    if (isset($_POST['save_teams'])) {
        $teamIds = $_POST['team_ids'] ?? [];
        
        // Удаляем старые связи
        $stmt = $db->prepare("DELETE FROM competition_teams WHERE competition_id = ?");
        $stmt->execute([$id]);
        
        // Добавляем новые
        if ($teamIds) {
            $stmt = $db->prepare("INSERT INTO competition_teams (competition_id, team_id) VALUES (?, ?)");
            foreach ($teamIds as $teamId) {
                $stmt->execute([$id, (int)$teamId]);
            }
        }
        
        setFlash('success', 'Команды обновлены');
        header("Location: competitions.php?action=teams&id=$id");
        exit;
    }
}

// Получаем данные для редактирования
$competition = null;
if ($id && in_array($action, ['edit', 'teams'])) {
    $stmt = $db->prepare("SELECT * FROM competitions WHERE id = ?");
    $stmt->execute([$id]);
    $competition = $stmt->fetch();
    
    if (!$competition) {
        setFlash('error', 'Соревнование не найдено');
        header('Location: competitions.php');
        exit;
    }
}

// Получаем список для отображения
$competitions = $db->query("SELECT * FROM competitions ORDER BY start_date DESC")->fetchAll();
$allTeams = $db->query("SELECT * FROM teams ORDER BY name")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="bi bi-calendar-event"></i> Соревнования</h1>
    <a href="?action=add" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Добавить
    </a>
</div>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- Форма добавления/редактирования -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><?= $action === 'edit' ? 'Редактирование' : 'Добавление' ?> соревнования</h5>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="hidden" name="old_logo" value="<?= e($competition['logo'] ?? '') ?>">
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Название *</label>
                    <input type="text" name="name" class="form-control" required
                           value="<?= e($competition['name'] ?? '') ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Вид спорта</label>
                    <input type="text" name="sport_type" class="form-control"
                           value="<?= e($competition['sport_type'] ?? '') ?>"
                           placeholder="Например: Футбол, Хоккей">
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Описание</label>
                <textarea name="description" class="form-control" rows="3"><?= e($competition['description'] ?? '') ?></textarea>
            </div>
            
            <!-- Загрузка логотипа -->
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Логотип соревнования</label>
                    <input type="file" name="logo" class="form-control" accept="image/*">
                    <small class="text-muted">JPG, PNG, GIF, WebP. Максимум 5MB</small>
                </div>
                <div class="col-md-6">
                    <?php if (!empty($competition['logo'])): ?>
                    <label class="form-label">Текущий логотип</label>
                    <div class="d-flex align-items-center gap-3">
                        <img src="<?= SITE_URL ?>/<?= e($competition['logo']) ?>" 
                             alt="Логотип" class="img-thumbnail" style="max-height: 80px;">
                        <div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="delete_logo" id="delete_logo" value="1">
                                <label class="form-check-label text-danger" for="delete_logo">
                                    <i class="bi bi-trash"></i> Удалить логотип
                                </label>
                            </div>
                            <small class="text-muted">Или загрузите новый для замены</small>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Дата начала</label>
                    <input type="date" name="start_date" class="form-control"
                           value="<?= $competition['start_date'] ?? '' ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Дата окончания</label>
                    <input type="date" name="end_date" class="form-control"
                           value="<?= $competition['end_date'] ?? '' ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Статус</label>
                    <select name="status" class="form-select">
                        <option value="upcoming" <?= ($competition['status'] ?? '') === 'upcoming' ? 'selected' : '' ?>>Предстоящее</option>
                        <option value="active" <?= ($competition['status'] ?? '') === 'active' ? 'selected' : '' ?>>Активное</option>
                        <option value="finished" <?= ($competition['status'] ?? '') === 'finished' ? 'selected' : '' ?>>Завершено</option>
                    </select>
                </div>
            </div>
            
            <button type="submit" name="save" class="btn btn-success">
                <i class="bi bi-check"></i> Сохранить
            </button>
            <a href="competitions.php" class="btn btn-secondary">Отмена</a>
        </form>
    </div>
</div>

<?php elseif ($action === 'teams' && $competition): ?>
<!-- Управление командами соревнования -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Команды соревнования: <?= e($competition['name']) ?></h5>
    </div>
    <div class="card-body">
        <?php
        $currentTeams = $db->prepare("SELECT team_id FROM competition_teams WHERE competition_id = ?");
        $currentTeams->execute([$id]);
        $currentTeamIds = $currentTeams->fetchAll(PDO::FETCH_COLUMN);
        ?>
        
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            
            <div class="mb-3">
                <label class="form-label">Выберите команды-участники:</label>
                <div class="row">
                    <?php foreach ($allTeams as $team): ?>
                    <div class="col-md-4 mb-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="team_ids[]" 
                                   value="<?= $team['id'] ?>" id="team_<?= $team['id'] ?>"
                                   <?= in_array($team['id'], $currentTeamIds) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="team_<?= $team['id'] ?>">
                                <?= e($team['name']) ?> (<?= e($team['city']) ?>)
                            </label>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <button type="submit" name="save_teams" class="btn btn-success">
                <i class="bi bi-check"></i> Сохранить
            </button>
            <a href="competitions.php" class="btn btn-secondary">Назад</a>
        </form>
    </div>
</div>

<?php else: ?>
<!-- Список соревнований -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th style="width: 50px;"></th>
                        <th>Название</th>
                        <th>Вид спорта</th>
                        <th>Даты</th>
                        <th>Статус</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($competitions as $comp): ?>
                    <tr>
                        <td><?= $comp['id'] ?></td>
                        <td>
                            <?php if (!empty($comp['logo'])): ?>
                            <img src="<?= SITE_URL ?>/<?= e($comp['logo']) ?>" alt="" 
                                 class="rounded" style="width: 40px; height: 40px; object-fit: contain;">
                            <?php else: ?>
                            <div class="bg-secondary rounded d-flex align-items-center justify-content-center" 
                                 style="width: 40px; height: 40px;">
                                <i class="bi bi-trophy text-white"></i>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= e($comp['name']) ?></strong></td>
                        <td><?= e($comp['sport_type']) ?></td>
                        <td>
                            <?= formatDate($comp['start_date']) ?> - 
                            <?= formatDate($comp['end_date']) ?>
                        </td>
                        <td>
                            <?php
                            $statusClass = ['upcoming' => 'warning', 'active' => 'success', 'finished' => 'secondary'];
                            $statusText = ['upcoming' => 'Предстоящее', 'active' => 'Активное', 'finished' => 'Завершено'];
                            ?>
                            <span class="badge bg-<?= $statusClass[$comp['status']] ?>">
                                <?= $statusText[$comp['status']] ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="?action=edit&id=<?= $comp['id'] ?>" class="btn btn-outline-primary" title="Редактировать">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="?action=teams&id=<?= $comp['id'] ?>" class="btn btn-outline-success" title="Команды">
                                    <i class="bi bi-people"></i>
                                </a>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Удалить соревнование?')">
                                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                    <input type="hidden" name="id" value="<?= $comp['id'] ?>">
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
