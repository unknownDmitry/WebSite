<?php

require_once 'config.php';
$db = getDB();
$pageTitle = 'Главная';

// Статистика (один запрос вместо четырёх)
$stats = $db->query("
    SELECT 
        (SELECT COUNT(*) FROM competitions) as competitions,
        (SELECT COUNT(*) FROM teams) as teams,
        (SELECT COUNT(*) FROM broadcasts) as broadcasts,
        (SELECT COUNT(*) FROM users WHERE role = 'user') as users
")->fetch();

// Активные соревнования по видам спорта
$competitions = $db->query("SELECT * FROM competitions WHERE status = 'active' ORDER BY sport_type, start_date DESC LIMIT 6")->fetchAll();

// Live и предстоящие трансляции
$upcomingBroadcasts = $db->query("
    SELECT b.*, ht.name as home_team_name, ht.logo as home_logo,
           at.name as away_team_name, at.logo as away_logo,
           c.name as competition_name, c.sport_type
    FROM broadcasts b
    JOIN teams ht ON b.home_team_id = ht.id
    JOIN teams at ON b.away_team_id = at.id
    JOIN competitions c ON b.competition_id = c.id
    WHERE b.status IN ('upcoming', 'live')
    ORDER BY b.status = 'live' DESC, b.match_date ASC
    LIMIT 6
")->fetchAll();

// Последние результаты
$recentResults = $db->query("
    SELECT b.*, ht.name as home_team_name, ht.logo as home_logo,
           at.name as away_team_name, at.logo as away_logo,
           c.name as competition_name, c.sport_type, b.views_count
    FROM broadcasts b
    JOIN teams ht ON b.home_team_id = ht.id
    JOIN teams at ON b.away_team_id = at.id
    JOIN competitions c ON b.competition_id = c.id
    WHERE b.status = 'finished'
    ORDER BY b.match_date DESC
    LIMIT 6
")->fetchAll();

// Популярные команды
$popularTeams = $db->query("SELECT * FROM teams ORDER BY RAND() LIMIT 4")->fetchAll();

include 'includes/header.php';
?>

<!-- Hero -->
<div class="hero text-center">
    <div class="position-relative">
        <h1>🏆 <?= SITE_NAME ?></h1>
        <p class="lead mb-4">Все виды спорта в одном месте. Трансляции, результаты, статистика.</p>
        
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <div class="search-box position-relative">
                    <div class="input-group">
                        <input type="text" id="search-input" class="form-control form-control-lg" placeholder="Найти команду, турнир или матч...">
                        <button class="btn btn-primary px-4" type="button"><i class="bi bi-search"></i></button>
                    </div>
                    <div id="search-results" class="dropdown-menu w-100" style="display: none;"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Статистика -->
<div class="row mb-5 g-3">
    <div class="col-6 col-lg-3">
        <div class="stats-box">
            <i class="bi bi-trophy"></i>
            <h3><?= $stats['competitions'] ?></h3>
            <p>Турниров</p>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stats-box">
            <i class="bi bi-shield"></i>
            <h3><?= $stats['teams'] ?></h3>
            <p>Команд</p>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stats-box">
            <i class="bi bi-broadcast"></i>
            <h3><?= $stats['broadcasts'] ?></h3>
            <p>Трансляций</p>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stats-box">
            <i class="bi bi-people"></i>
            <h3><?= $stats['users'] ?></h3>
            <p>Болельщиков</p>
        </div>
    </div>
</div>

<!-- Live и предстоящие -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">🔴 Live и ближайшие матчи</h4>
    <a href="broadcasts.php" class="btn btn-outline-primary btn-sm">Все трансляции</a>
</div>

<div class="row g-4 mb-5">
    <?php foreach ($upcomingBroadcasts as $match): ?>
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
                                <img src="<?= e($homeLogo) ?>" alt="<?= e($match['home_team_name']) ?>" style="width: 100%; height: 100%; object-fit: contain;">
                            </div>
                            <?php else: ?>
                            <div class="team-logo mx-auto mb-2" style="width: 50px; height: 50px; font-size: 1.25rem;">
                                <i class="bi bi-shield-fill"></i>
                            </div>
                            <?php endif; ?>
                            <div class="fw-bold small"><?= e($match['home_team_name']) ?></div>
                        </div>
                        
                        <div class="px-3">
                            <?php if ($match['status'] === 'live'): ?>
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
                                <img src="<?= e($awayLogo) ?>" alt="<?= e($match['away_team_name']) ?>" style="width: 100%; height: 100%; object-fit: contain;">
                            </div>
                            <?php else: ?>
                            <div class="team-logo mx-auto mb-2" style="width: 50px; height: 50px; font-size: 1.25rem;">
                                <i class="bi bi-shield-fill"></i>
                            </div>
                            <?php endif; ?>
                            <div class="fw-bold small"><?= e($match['away_team_name']) ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="text-center">
                    <small class="text-muted d-block mb-2"><?= e($match['competition_name']) ?></small>
                    <a href="broadcast.php?id=<?= $match['id'] ?>" class="btn btn-primary btn-sm w-100">
                        <?= $match['status'] === 'live' ? '🔴 Смотреть' : 'Подробнее' ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Последние результаты -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">✅ Последние результаты</h4>
    <a href="broadcasts.php?status=finished" class="btn btn-outline-primary btn-sm">Все результаты</a>
</div>

<div class="row g-4 mb-5">
    <?php foreach ($recentResults as $match): ?>
    <div class="col-md-6 col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="sport-badge <?= strtolower($match['sport_type']) === 'футбол' ? 'football' : (strtolower($match['sport_type']) === 'хоккей' ? 'hockey' : (strtolower($match['sport_type']) === 'баскетбол' ? 'basketball' : 'volleyball')) ?>">
                        <?php
                        echo ($icons[$match['sport_type']] ?? '🏆') . ' ' . e($match['sport_type']);
                        ?>
                    </span>
                    <span class="views-count">
                        <i class="bi bi-eye"></i> <?= number_format($match['views_count']) ?>
                    </span>
                </div>
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="text-center flex-fill">
                        <strong><?= e($match['home_team_name']) ?></strong>
                    </div>
                    <div class="px-3">
                        <span class="badge bg-dark fs-6"><?= $match['home_score'] ?> : <?= $match['away_score'] ?></span>
                    </div>
                    <div class="text-center flex-fill">
                        <strong><?= e($match['away_team_name']) ?></strong>
                    </div>
                </div>
                
                <div class="text-center">
                    <small class="text-muted d-block mb-2"><?= e($match['competition_name']) ?> • <?= formatDate($match['match_date']) ?></small>
                    <a href="broadcast.php?id=<?= $match['id'] ?>" class="btn btn-outline-primary btn-sm">Обзор матча</a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Турниры по видам спорта -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">🏆 Активные турниры</h4>
    <a href="competitions.php" class="btn btn-outline-primary btn-sm">Все турниры</a>
</div>

<div class="row g-4 mb-5">
    <?php foreach ($competitions as $comp): ?>
    <div class="col-md-6 col-lg-4">
        <div class="card h-100">
            <?php 
            $cardImage = $comp['cover_image'] ?? $comp['logo'] ?? null;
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
                <span class="sport-badge <?= strtolower($comp['sport_type']) === 'футбол' ? 'football' : (strtolower($comp['sport_type']) === 'хоккей' ? 'hockey' : (strtolower($comp['sport_type']) === 'баскетбол' ? 'basketball' : 'volleyball')) ?> mb-2">
                    <?= e($comp['sport_type']) ?>
                </span>
                <h5 class="card-title mt-2"><?= e($comp['name']) ?></h5>
                <p class="card-text text-muted small"><?= mb_substr(e($comp['description']), 0, 100) ?>...</p>
            </div>
            <div class="card-footer bg-transparent border-0">
                <a href="competition.php?id=<?= $comp['id'] ?>" class="btn btn-primary btn-sm me-1">Подробнее</a>
                <a href="standings.php?competition_id=<?= $comp['id'] ?>" class="btn btn-outline-primary btn-sm">Таблица</a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Популярные команды -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">⭐ Популярные команды</h4>
    <a href="teams.php" class="btn btn-outline-primary btn-sm">Все команды</a>
</div>

<div class="row g-4">
    <?php foreach ($popularTeams as $team): ?>
    <div class="col-md-6 col-lg-3">
        <div class="card text-center h-100">
            <div class="card-body">
                <?php 
                $teamLogo = $team['logo'] ?? null;
                if ($teamLogo && file_exists(__DIR__ . '/' . $teamLogo)): 
                ?>
                <div class="team-logo mx-auto mb-3" style="background: transparent; box-shadow: none; padding: 10px;">
                    <img src="<?= e($teamLogo) ?>" alt="<?= e($team['name']) ?>" style="width: 100%; height: 100%; object-fit: contain;">
                </div>
                <?php else: ?>
                <div class="team-logo mx-auto mb-3">
                    <i class="bi bi-shield-fill"></i>
                </div>
                <?php endif; ?>
                <h5 class="card-title"><?= e($team['name']) ?></h5>
                <p class="text-muted small mb-0"><?= e($team['city']) ?>, <?= e($team['country']) ?></p>
                <?php if ($team['founded_year']): ?>
                <p class="text-muted small">Основан в <?= $team['founded_year'] ?></p>
                <?php endif; ?>
            </div>
            <div class="card-footer bg-transparent border-0">
                <a href="team.php?id=<?= $team['id'] ?>" class="btn btn-outline-primary btn-sm w-100">Профиль команды</a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php include 'includes/footer.php'; ?>
