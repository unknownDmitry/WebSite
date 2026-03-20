<?php
/**
 * Страница трансляций
 */

require_once 'config.php';
$db = getDB();
$pageTitle = 'Трансляции';

$status = $_GET['status'] ?? '';
$sport = $_GET['sport'] ?? '';

$sql = "
    SELECT b.*, 
           ht.name as home_team, ht.logo as home_logo,
           at.name as away_team, at.logo as away_logo,
           c.name as competition_name, c.sport_type
    FROM broadcasts b
    JOIN teams ht ON b.home_team_id = ht.id
    JOIN teams at ON b.away_team_id = at.id
    JOIN competitions c ON b.competition_id = c.id
    WHERE 1=1
";
$params = [];

if ($status) {
    $sql .= " AND b.status = ?";
    $params[] = $status;
}

if ($sport) {
    $sql .= " AND c.sport_type = ?";
    $params[] = $sport;
}

$sql .= " ORDER BY b.status = 'live' DESC, b.match_date DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$broadcasts = $stmt->fetchAll();

// Виды спорта для фильтра
$sports = $db->query("SELECT DISTINCT sport_type FROM competitions ORDER BY sport_type")->fetchAll(PDO::FETCH_COLUMN);

// Статистика (один запрос вместо двух)
$countStats = $db->query("
    SELECT 
        SUM(status = 'live') as live,
        SUM(status = 'upcoming') as upcoming
    FROM broadcasts
")->fetch();
$liveCount = $countStats['live'] ?? 0;
$upcomingCount = $countStats['upcoming'] ?? 0;

include 'includes/header.php';
?>

<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Главная</a></li>
        <li class="breadcrumb-item active">Трансляции</li>
    </ol>
</nav>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0"><i class="bi bi-broadcast text-gradient me-2"></i>Трансляции</h2>
    <div class="d-flex gap-2">
        <?php if ($liveCount > 0): ?>
        <span class="badge bg-danger fs-6">
            ● <?= $liveCount ?> Live
        </span>
        <?php endif; ?>
        <span class="badge bg-primary fs-6"><?= $upcomingCount ?> скоро</span>
    </div>
</div>

<!-- Фильтры -->
<div class="card mb-4">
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
                    <option value="">Все матчи</option>
                    <option value="live" <?= $status === 'live' ? 'selected' : '' ?>>🔴 Live</option>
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

<!-- Быстрые фильтры -->
<div class="mb-4 d-flex flex-wrap gap-2">
    <a href="broadcasts.php" class="btn <?= !$status ? 'btn-primary' : 'btn-outline-primary' ?> btn-sm">Все</a>
    <a href="?status=live" class="btn <?= $status === 'live' ? 'btn-danger' : 'btn-outline-danger' ?> btn-sm">🔴 Live</a>
    <a href="?status=upcoming" class="btn <?= $status === 'upcoming' ? 'btn-primary' : 'btn-outline-primary' ?> btn-sm">Предстоящие</a>
    <a href="?status=finished" class="btn <?= $status === 'finished' ? 'btn-primary' : 'btn-outline-primary' ?> btn-sm">Завершённые</a>
</div>

<!-- Список -->
<div class="row g-4">
    <?php if (empty($broadcasts)): ?>
    <div class="col-12">
        <div class="alert alert-info">
            <i class="bi bi-info-circle me-2"></i>Трансляции не найдены
        </div>
    </div>
    <?php else: ?>
        <?php foreach ($broadcasts as $i => $match): ?>
        <div class="col-md-6 col-lg-4">
            <div class="card broadcast-card <?= $match['status'] === 'live' ? 'live' : '' ?> h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="sport-badge <?= strtolower($match['sport_type']) === 'футбол' ? 'football' : (strtolower($match['sport_type']) === 'хоккей' ? 'hockey' : (strtolower($match['sport_type']) === 'баскетбол' ? 'basketball' : 'volleyball')) ?>">
                            <?php
                            $icons = ['Футбол' => '⚽', 'Хоккей' => '🏒', 'Баскетбол' => '🏀', 'Волейбол' => '🏐'];
                            echo ($icons[$match['sport_type']] ?? '🏆') . ' ' . e($match['sport_type']);
                            ?>
                        </span>
                        <?php if ($match['status'] === 'live'): ?>
                            <span class="live-badge">● LIVE</span>
                        <?php elseif ($match['status'] === 'finished'): ?>
                            <span class="badge bg-dark">Завершён</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Скоро</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="text-center mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="text-center flex-fill">
                                <?php 
                                $homeLogo = $match['home_logo'] ?? null;
                                if ($homeLogo && file_exists(__DIR__ . '/' . $homeLogo)): 
                                ?>
                                <div class="team-logo mx-auto mb-2" style="width: 50px; height: 50px; background: transparent; box-shadow: none; padding: 5px;">
                                    <img src="<?= e($homeLogo) ?>" alt="<?= e($match['home_team']) ?>" style="width: 100%; height: 100%; object-fit: contain;">
                                </div>
                                <?php else: ?>
                                <div class="team-logo mx-auto mb-2" style="width: 50px; height: 50px; font-size: 1.25rem;">
                                    <i class="bi bi-shield-fill"></i>
                                </div>
                                <?php endif; ?>
                                <div class="fw-bold small"><?= e($match['home_team']) ?></div>
                            </div>
                            
                            <div class="px-3">
                                <?php if ($match['status'] === 'finished' || $match['status'] === 'live'): ?>
                                <div class="score-display" style="font-size: 1.5rem;"><?= $match['home_score'] ?> : <?= $match['away_score'] ?></div>
                                <?php else: ?>
                                <div class="text-muted small"><?= formatDateTime($match['match_date'], 'd.m H:i') ?></div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="text-center flex-fill">
                                <?php 
                                $awayLogo = $match['away_logo'] ?? null;
                                if ($awayLogo && file_exists(__DIR__ . '/' . $awayLogo)): 
                                ?>
                                <div class="team-logo mx-auto mb-2" style="width: 50px; height: 50px; background: transparent; box-shadow: none; padding: 5px;">
                                    <img src="<?= e($awayLogo) ?>" alt="<?= e($match['away_team']) ?>" style="width: 100%; height: 100%; object-fit: contain;">
                                </div>
                                <?php else: ?>
                                <div class="team-logo mx-auto mb-2" style="width: 50px; height: 50px; font-size: 1.25rem;">
                                    <i class="bi bi-shield-fill"></i>
                                </div>
                                <?php endif; ?>
                                <div class="fw-bold small"><?= e($match['away_team']) ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center mb-3">
                        <small class="text-muted"><?= e($match['competition_name']) ?></small>
                        <?php if ($match['venue']): ?>
                        <br><small class="text-muted"><i class="bi bi-geo-alt"></i> <?= e($match['venue']) ?></small>
                        <?php endif; ?>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="views-count">
                            <i class="bi bi-eye"></i> <?= number_format($match['views_count']) ?>
                        </span>
                        <a href="broadcast.php?id=<?= $match['id'] ?>" class="btn btn-<?= $match['status'] === 'live' ? 'danger' : 'primary' ?> btn-sm">
                            <?= $match['status'] === 'live' ? '🔴 Смотреть' : 'Подробнее' ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
