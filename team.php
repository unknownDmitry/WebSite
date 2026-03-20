<?php
/**
 * Страница команды
 */

require_once 'config.php';
$db = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('teams.php');

$stmt = $db->prepare("SELECT * FROM teams WHERE id = ?");
$stmt->execute([$id]);
$team = $stmt->fetch();

if (!$team) redirect('teams.php');

// Соревнования команды
$competitions = $db->prepare("
    SELECT c.* 
    FROM competitions c
    JOIN competition_teams ct ON c.id = ct.competition_id
    WHERE ct.team_id = ?
    ORDER BY c.status = 'active' DESC, c.start_date DESC
");
$competitions->execute([$id]);
$teamCompetitions = $competitions->fetchAll();

// Позиции в турнирных таблицах
$standings = $db->prepare("
    SELECT s.*, c.name as competition_name, c.sport_type
    FROM standings s
    JOIN competitions c ON s.competition_id = c.id
    WHERE s.team_id = ?
    ORDER BY c.status = 'active' DESC
");
$standings->execute([$id]);
$teamStandings = $standings->fetchAll();

// Последние матчи
$matches = $db->prepare("
    SELECT b.*, ht.name as home_team, at.name as away_team, c.name as competition_name
    FROM broadcasts b
    JOIN teams ht ON b.home_team_id = ht.id
    JOIN teams at ON b.away_team_id = at.id
    JOIN competitions c ON b.competition_id = c.id
    WHERE (b.home_team_id = ? OR b.away_team_id = ?)
    ORDER BY b.match_date DESC
    LIMIT 10
");
$matches->execute([$id, $id]);
$teamMatches = $matches->fetchAll();

$pageTitle = $team['name'];
include 'includes/header.php';
?>

<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Главная</a></li>
        <li class="breadcrumb-item"><a href="teams.php">Команды</a></li>
        <li class="breadcrumb-item active"><?= e($team['name']) ?></li>
    </ol>
</nav>

<!-- Шапка команды -->
<div class="team-header">
    <div class="row align-items-center">
        <div class="col-md-3 text-center text-md-start mb-3 mb-md-0">
            <?php 
            $logoPath = $team['logo'] ?? null;
            if ($logoPath && file_exists(__DIR__ . '/' . $logoPath)): 
            ?>
            <div class="team-logo mx-auto mx-md-0" style="background: transparent; box-shadow: none; padding: 10px;">
                <img src="<?= e($logoPath) ?>" alt="<?= e($team['name']) ?>" style="width: 100%; height: 100%; object-fit: contain;">
            </div>
            <?php else: ?>
            <div class="team-logo mx-auto mx-md-0">
                <i class="bi bi-shield-fill"></i>
            </div>
            <?php endif; ?>
        </div>
        <div class="col-md-9">
            <h1 class="mb-2"><?= e($team['name']) ?></h1>
            <p class="mb-3 opacity-75">
                <i class="bi bi-geo-alt me-1"></i><?= e($team['city']) ?>, <?= e($team['country']) ?>
                <?php if ($team['founded_year']): ?>
                <span class="ms-3"><i class="bi bi-calendar3 me-1"></i>Основан в <?= $team['founded_year'] ?></span>
                <?php endif; ?>
            </p>
            <?php if ($team['coach']): ?>
            <p class="mb-0"><i class="bi bi-person me-1"></i>Главный тренер: <strong><?= e($team['coach']) ?></strong></p>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Основная информация -->
    <div class="col-lg-8">
        <!-- О команде -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="bi bi-info-circle me-2"></i>О команде
            </div>
            <div class="card-body">
                <!-- Место для фото команды -->
                <?php 
                $coverImage = $team['cover_image'] ?? null;
                if ($coverImage && file_exists(__DIR__ . '/' . $coverImage)): 
                ?>
                <div class="image-placeholder mb-4" style="padding: 0; background: transparent;">
                    <img src="<?= e($coverImage) ?>" alt="<?= e($team['name']) ?>" style="width: 100%; height: 100%; object-fit: cover; border-radius: 12px;">
                </div>
                <?php else: ?>
                <div class="image-placeholder mb-4">
                    <i class="bi bi-people"></i>
                </div>
                <?php endif; ?>
                
                <?php if ($team['description']): ?>
                <p class="mb-0"><?= nl2br(e($team['description'])) ?></p>
                <?php else: ?>
                <p class="text-muted mb-0">Описание команды пока не добавлено.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Последние матчи -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="bi bi-calendar-event me-2"></i>Последние матчи
            </div>
            <div class="card-body p-0">
                <?php if (empty($teamMatches)): ?>
                <div class="text-center text-muted py-4">
                    <p class="mb-0">Матчей пока нет</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Дата</th>
                                <th>Турнир</th>
                                <th>Матч</th>
                                <th class="text-center">Счёт</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($teamMatches as $match): ?>
                            <tr>
                                <td><?= formatDate($match['match_date']) ?></td>
                                <td><small class="text-muted"><?= e($match['competition_name']) ?></small></td>
                                <td>
                                    <span class="<?= $match['home_team_id'] == $id ? 'fw-bold' : '' ?>"><?= e($match['home_team']) ?></span>
                                    —
                                    <span class="<?= $match['away_team_id'] == $id ? 'fw-bold' : '' ?>"><?= e($match['away_team']) ?></span>
                                </td>
                                <td class="text-center">
                                    <?php if ($match['status'] === 'finished'): ?>
                                    <span class="badge bg-dark"><?= $match['home_score'] ?>:<?= $match['away_score'] ?></span>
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
                    <small class="text-muted d-block">Город</small>
                    <span class="fw-medium"><?= e($team['city']) ?></span>
                </div>
                <div class="mb-3">
                    <small class="text-muted d-block">Страна</small>
                    <span class="fw-medium"><?= e($team['country']) ?></span>
                </div>
                <?php if ($team['founded_year']): ?>
                <div class="mb-3">
                    <small class="text-muted d-block">Год основания</small>
                    <span class="fw-medium"><?= $team['founded_year'] ?></span>
                </div>
                <?php endif; ?>
                <?php if ($team['coach']): ?>
                <div class="mb-3">
                    <small class="text-muted d-block">Главный тренер</small>
                    <span class="fw-medium"><?= e($team['coach']) ?></span>
                </div>
                <?php endif; ?>
                <?php if ($team['stadium']): ?>
                <div class="mb-3">
                    <small class="text-muted d-block">Стадион</small>
                    <span class="fw-medium"><?= e($team['stadium']) ?></span>
                </div>
                <?php endif; ?>
                <?php if ($team['website']): ?>
                <div>
                    <small class="text-muted d-block">Сайт</small>
                    <a href="<?= e($team['website']) ?>" target="_blank" class="fw-medium"><?= e($team['website']) ?></a>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Позиции в турнирах -->
        <?php if (!empty($teamStandings)): ?>
        <div class="card mb-4">
            <div class="card-header">
                <i class="bi bi-bar-chart me-2"></i>Позиции в турнирах
            </div>
            <div class="list-group list-group-flush">
                <?php foreach ($teamStandings as $standing): ?>
                <div class="list-group-item">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-medium"><?= e($standing['competition_name']) ?></div>
                            <small class="text-muted"><?= $standing['played'] ?> игр • <?= $standing['points'] ?> очков</small>
                        </div>
                        <span class="badge bg-primary fs-6">#<?= $standing['position'] ?: '—' ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Турниры -->
        <?php if (!empty($teamCompetitions)): ?>
        <div class="card">
            <div class="card-header">
                <i class="bi bi-trophy me-2"></i>Участие в турнирах
            </div>
            <div class="list-group list-group-flush">
                <?php foreach ($teamCompetitions as $comp): ?>
                <a href="competition.php?id=<?= $comp['id'] ?>" class="list-group-item list-group-item-action">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-medium"><?= e($comp['name']) ?></div>
                            <small class="text-muted"><?= e($comp['sport_type']) ?></small>
                        </div>
                        <?php if ($comp['status'] === 'active'): ?>
                        <span class="badge bg-success">Активный</span>
                        <?php endif; ?>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
