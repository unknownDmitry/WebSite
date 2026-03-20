<?php
/**
 * Страница соревнований
 */

require_once 'config.php';
$db = getDB();
$pageTitle = 'Турниры';

$status = $_GET['status'] ?? '';
$sport = $_GET['sport'] ?? '';

$sql = "SELECT c.*, 
        (SELECT COUNT(*) FROM competition_teams WHERE competition_id = c.id) as teams_count,
        (SELECT COUNT(*) FROM broadcasts WHERE competition_id = c.id) as matches_count
        FROM competitions c WHERE 1=1";
$params = [];

if ($status) {
    $sql .= " AND c.status = ?";
    $params[] = $status;
}

if ($sport) {
    $sql .= " AND c.sport_type = ?";
    $params[] = $sport;
}

$sql .= " ORDER BY c.status = 'active' DESC, c.start_date DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$competitions = $stmt->fetchAll();

// Виды спорта для фильтра
$sports = $db->query("SELECT DISTINCT sport_type FROM competitions ORDER BY sport_type")->fetchAll(PDO::FETCH_COLUMN);

include 'includes/header.php';
?>

<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Главная</a></li>
        <li class="breadcrumb-item active">Турниры</li>
    </ol>
</nav>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0"><i class="bi bi-trophy text-gradient me-2"></i>Турниры</h2>
    <span class="badge bg-primary fs-6"><?= count($competitions) ?> турниров</span>
</div>

<!-- Фильтры -->
<div class="card card-static mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Вид спорта</label>
                <select name="sport" class="form-select">
                    <option value="">Все виды спорта</option>
                    <?php foreach ($sports as $s): ?>
                    <option value="<?= e($s) ?>" <?= $sport === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Статус</label>
                <select name="status" class="form-select">
                    <option value="">Все статусы</option>
                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Активные</option>
                    <option value="upcoming" <?= $status === 'upcoming' ? 'selected' : '' ?>>Предстоящие</option>
                    <option value="finished" <?= $status === 'finished' ? 'selected' : '' ?>>Завершённые</option>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary w-100">Применить</button>
            </div>
        </form>
    </div>
</div>

<!-- Быстрые фильтры по спорту -->
<div class="mb-4 d-flex flex-wrap gap-2">
    <a href="competitions.php" class="btn <?= !$sport ? 'btn-primary' : 'btn-outline-primary' ?> btn-sm">
        Все
    </a>
    <?php foreach ($sports as $s): ?>
    <a href="?sport=<?= urlencode($s) ?>" class="btn <?= $sport === $s ? 'btn-primary' : 'btn-outline-primary' ?> btn-sm">
        <?php
        $icons = ['Футбол' => '⚽', 'Хоккей' => '🏒', 'Баскетбол' => '🏀', 'Волейбол' => '🏐', 'Биатлон' => '🎿', 'Теннис' => '🎾'];
        echo ($icons[$s] ?? '🏆') . ' ' . e($s);
        ?>
    </a>
    <?php endforeach; ?>
</div>

<!-- Список -->
<div class="row g-4">
    <?php if (empty($competitions)): ?>
    <div class="col-12">
        <div class="alert alert-info">
            <i class="bi bi-info-circle me-2"></i>Турниры не найдены
        </div>
    </div>
    <?php else: ?>
        <?php foreach ($competitions as $i => $comp): ?>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100">
                <!-- Место для картинки турнира -->
                <?php 
                $cardImage = $comp['cover_image'] ?? $comp['logo'];
                if ($cardImage && file_exists(__DIR__ . '/' . $cardImage)): 
                ?>
                <div class="image-placeholder" style="padding: 0; background: transparent;">
                    <img src="<?= e($cardImage) ?>" alt="<?= e($comp['name']) ?>" style="width: 100%; height: 100%; object-fit: cover; border-radius: 12px;">
                </div>
                <?php else: ?>
                <div class="image-placeholder">
                    <i class="bi bi-trophy"></i>
                </div>
                <?php endif; ?>
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="sport-badge <?= strtolower($comp['sport_type']) === 'футбол' ? 'football' : (strtolower($comp['sport_type']) === 'хоккей' ? 'hockey' : (strtolower($comp['sport_type']) === 'баскетбол' ? 'basketball' : 'volleyball')) ?>">
                            <?php
                            $icons = ['Футбол' => '⚽', 'Хоккей' => '🏒', 'Баскетбол' => '🏀', 'Волейбол' => '🏐', 'Биатлон' => '🎿', 'Теннис' => '🎾'];
                            echo ($icons[$comp['sport_type']] ?? '🏆') . ' ' . e($comp['sport_type']);
                            ?>
                        </span>
                        <?php if ($comp['status'] === 'active'): ?>
                        <span class="badge bg-success">Активный</span>
                        <?php elseif ($comp['status'] === 'upcoming'): ?>
                        <span class="badge bg-secondary">Скоро</span>
                        <?php else: ?>
                        <span class="badge bg-dark">Завершён</span>
                        <?php endif; ?>
                    </div>
                    
                    <h5 class="card-title"><?= e($comp['name']) ?></h5>
                    
                    <?php if ($comp['description']): ?>
                    <p class="card-text text-muted small"><?= mb_substr(e($comp['description']), 0, 120) ?>...</p>
                    <?php endif; ?>
                    
                    <div class="d-flex gap-3 text-muted small mb-3">
                        <span><i class="bi bi-shield me-1"></i><?= $comp['teams_count'] ?> команд</span>
                        <span><i class="bi bi-broadcast me-1"></i><?= $comp['matches_count'] ?> матчей</span>
                    </div>
                    
                    <div class="text-muted small">
                        <i class="bi bi-calendar3 me-1"></i>
                        <?= formatDate($comp['start_date']) ?> — <?= formatDate($comp['end_date']) ?>
                    </div>
                </div>
                <div class="card-footer bg-transparent border-0">
                    <div class="d-flex gap-2">
                        <a href="competition.php?id=<?= $comp['id'] ?>" class="btn btn-primary btn-sm flex-fill">Подробнее</a>
                        <a href="standings.php?competition_id=<?= $comp['id'] ?>" class="btn btn-outline-primary btn-sm flex-fill">Таблица</a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
