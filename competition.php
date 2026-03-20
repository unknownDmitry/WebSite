<?php
/**
 * Страница соревнования
 */

require_once 'config.php';
$db = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('competitions.php');

$stmt = $db->prepare("SELECT * FROM competitions WHERE id = ?");
$stmt->execute([$id]);
$competition = $stmt->fetch();

if (!$competition) redirect('competitions.php');

// Команды турнира
$teams = $db->prepare("
    SELECT t.* 
    FROM teams t
    JOIN competition_teams ct ON t.id = ct.team_id
    WHERE ct.competition_id = ?
    ORDER BY t.name
");
$teams->execute([$id]);
$teamsList = $teams->fetchAll();

// Матчи турнира
$matches = $db->prepare("
    SELECT b.*, ht.name as home_team, at.name as away_team
    FROM broadcasts b
    JOIN teams ht ON b.home_team_id = ht.id
    JOIN teams at ON b.away_team_id = at.id
    WHERE b.competition_id = ?
    ORDER BY b.match_date DESC
");
$matches->execute([$id]);
$matchesList = $matches->fetchAll();

// Топ таблицы
$standings = $db->prepare("
    SELECT s.*, t.name as team_name
    FROM standings s
    JOIN teams t ON s.team_id = t.id
    WHERE s.competition_id = ?
    ORDER BY s.points DESC, (s.goals_for - s.goals_against) DESC
    LIMIT 5
");
$standings->execute([$id]);
$standingsList = $standings->fetchAll();

$pageTitle = $competition['name'];
include 'includes/header.php';
?>

<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Главная</a></li>
        <li class="breadcrumb-item"><a href="competitions.php">Турниры</a></li>
        <li class="breadcrumb-item active"><?= e($competition['name']) ?></li>
    </ol>
</nav>

<!-- Шапка турнира -->
<div class="team-header" style="background: linear-gradient(135deg, #1e293b 0%, #334155 100%);">
    <div class="row align-items-center">
        <div class="col-md-2 text-center text-md-start mb-3 mb-md-0">
            <?php if ($competition['logo'] && file_exists(__DIR__ . '/' . $competition['logo'])): ?>
            <img src="<?= e($competition['logo']) ?>" alt="<?= e($competition['name']) ?>" style="width: 120px; height: 120px; object-fit: cover; border-radius: 50%; background: rgba(255,255,255,0.1); padding: 10px;">
            <?php else: ?>
            <div class="team-logo mx-auto mx-md-0" style="background: rgba(255,255,255,0.1);">
                <i class="bi bi-trophy"></i>
            </div>
            <?php endif; ?>
        </div>
        <div class="col-md-10">
            <span class="sport-badge <?= strtolower($competition['sport_type']) === 'футбол' ? 'football' : (strtolower($competition['sport_type']) === 'хоккей' ? 'hockey' : (strtolower($competition['sport_type']) === 'баскетбол' ? 'basketball' : 'volleyball')) ?> mb-3">
                <?php
                $icons = ['Футбол' => '⚽', 'Хоккей' => '🏒', 'Баскетбол' => '🏀', 'Волейбол' => '🏐', 'Биатлон' => '🎿', 'Теннис' => '🎾'];
                echo ($icons[$competition['sport_type']] ?? '🏆') . ' ' . e($competition['sport_type']);
                ?>
            </span>
            
            <h1 class="mb-2"><?= e($competition['name']) ?></h1>
            
            <p class="mb-3 opacity-75">
                <i class="bi bi-calendar3 me-1"></i>
                <?= formatDate($competition['start_date']) ?> — <?= formatDate($competition['end_date']) ?>
                
                <?php if ($competition['status'] === 'active'): ?>
                <span class="badge bg-success ms-2">Активный</span>
                <?php elseif ($competition['status'] === 'upcoming'): ?>
                <span class="badge bg-secondary ms-2">Скоро</span>
                <?php else: ?>
                <span class="badge bg-dark ms-2">Завершён</span>
                <?php endif; ?>
            </p>
            
            <div class="d-flex gap-2">
                <a href="standings.php?competition_id=<?= $id ?>" class="btn btn-primary btn-sm">
                    <i class="bi bi-table me-1"></i>Турнирная таблица
                </a>
                <a href="broadcasts.php?competition_id=<?= $id ?>" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-broadcast me-1"></i>Матчи
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Основной контент -->
    <div class="col-lg-8">
        <!-- Описание -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="bi bi-info-circle me-2"></i>О турнире
            </div>
            <div class="card-body">
                <!-- Место для фото -->
                <?php 
                $descriptionImage = $competition['cover_image'] ?? null;
                if ($descriptionImage && file_exists(__DIR__ . '/' . $descriptionImage)): 
                ?>
                <div class="image-placeholder mb-4" style="padding: 0; background: transparent;">
                    <img src="<?= e($descriptionImage) ?>" alt="<?= e($competition['name']) ?>" style="width: 100%; height: 100%; object-fit: cover; border-radius: 12px;">
                </div>
                <?php else: ?>
                <div class="image-placeholder mb-4">
                    <i class="bi bi-trophy"></i>
                </div>
                <?php endif; ?>
                
                <?php if ($competition['description']): ?>
                <p class="mb-0"><?= nl2br(e($competition['description'])) ?></p>
                <?php else: ?>
                <p class="text-muted mb-0">Описание турнира пока не добавлено.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Команды -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-shield me-2"></i>Участники</span>
                <span class="badge bg-primary"><?= count($teamsList) ?></span>
            </div>
            <div class="card-body">
                <?php if (empty($teamsList)): ?>
                <p class="text-muted mb-0">Команды пока не добавлены</p>
                <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($teamsList as $team): ?>
                    <div class="col-6 col-md-4 col-lg-3 d-flex">
                        <a href="team.php?id=<?= $team['id'] ?>" class="text-decoration-none w-100 d-flex flex-column">
                            <div class="text-center p-3 rounded bg-light d-flex flex-column" style="transition: all 0.3s ease; flex: 1;">
                                <?php 
                                $teamLogo = $team['logo'] ?? null;
                                if ($teamLogo && file_exists(__DIR__ . '/' . $teamLogo)): 
                                ?>
                                <div class="team-logo mx-auto mb-2" style="width: 50px; height: 50px; background: transparent; box-shadow: none; padding: 5px;">
                                    <img src="<?= e($teamLogo) ?>" alt="<?= e($team['name']) ?>" style="width: 100%; height: 100%; object-fit: contain;">
                                </div>
                                <?php else: ?>
                                <div class="team-logo mx-auto mb-2" style="width: 50px; height: 50px; font-size: 1.25rem;">
                                    <i class="bi bi-shield-fill"></i>
                                </div>
                                <?php endif; ?>
                                <div class="fw-medium text-dark small flex-grow-1 d-flex align-items-center justify-content-center" style="min-height: 2.5rem;">
                                    <?= e($team['name']) ?>
                                </div>
                                <small class="text-muted"><?= e($team['city']) ?></small>
                            </div>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Матчи -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-calendar-event me-2"></i>Матчи</span>
                <span class="badge bg-primary"><?= count($matchesList) ?></span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($matchesList)): ?>
                <div class="text-center text-muted py-4">
                    <p class="mb-0">Матчи пока не запланированы</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Дата</th>
                                <th>Матч</th>
                                <th class="text-center">Счёт</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($matchesList as $match): ?>
                            <tr>
                                <td class="text-nowrap">
                                    <?= formatDate($match['match_date']) ?>
                                    <br><small class="text-muted"><?= formatDateTime($match['match_date'], 'H:i') ?></small>
                                </td>
                                <td>
                                    <strong><?= e($match['home_team']) ?></strong>
                                    <span class="text-muted mx-1">—</span>
                                    <strong><?= e($match['away_team']) ?></strong>
                                </td>
                                <td class="text-center">
                                    <?php if ($match['status'] === 'finished'): ?>
                                    <span class="badge bg-dark fs-6"><?= $match['home_score'] ?>:<?= $match['away_score'] ?></span>
                                    <?php elseif ($match['status'] === 'live'): ?>
                                    <span class="live-badge">● LIVE</span>
                                    <?php else: ?>
                                    <span class="badge bg-secondary">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="broadcast.php?id=<?= $match['id'] ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-play"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Боковая панель -->
    <div class="col-lg-4">
        <!-- Информация -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="bi bi-card-text me-2"></i>Информация
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <small class="text-muted d-block">Вид спорта</small>
                    <span class="fw-medium"><?= e($competition['sport_type']) ?></span>
                </div>
                <div class="mb-3">
                    <small class="text-muted d-block">Начало</small>
                    <span class="fw-medium"><?= formatDate($competition['start_date']) ?></span>
                </div>
                <div class="mb-3">
                    <small class="text-muted d-block">Окончание</small>
                    <span class="fw-medium"><?= formatDate($competition['end_date']) ?></span>
                </div>
                <div class="mb-3">
                    <small class="text-muted d-block">Команд</small>
                    <span class="fw-medium"><?= count($teamsList) ?></span>
                </div>
                <div>
                    <small class="text-muted d-block">Матчей</small>
                    <span class="fw-medium"><?= count($matchesList) ?></span>
                </div>
            </div>
        </div>
        
        <!-- Топ таблицы -->
        <?php if (!empty($standingsList)): ?>
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-bar-chart me-2"></i>Топ-5</span>
                <a href="standings.php?competition_id=<?= $id ?>" class="btn btn-sm btn-outline-primary">Полная таблица</a>
            </div>
            <div class="list-group list-group-flush">
                <?php foreach ($standingsList as $i => $row): ?>
                <div class="list-group-item d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <span class="badge bg-<?= $i < 3 ? ($i === 0 ? 'success' : ($i === 1 ? 'primary' : 'warning')) : 'secondary' ?> me-2"><?= $i + 1 ?></span>
                        <span class="fw-medium"><?= e($row['team_name']) ?></span>
                    </div>
                    <span class="fw-bold"><?= $row['points'] ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
