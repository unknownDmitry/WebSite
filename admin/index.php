<?php
/**
 * Главная страница админ-панели
 */

$pageTitle = 'Дашборд';
require_once 'includes/header.php';

$db = getDB();

// Статистика (один запрос вместо шести)
$stats = $db->query("
    SELECT 
        (SELECT COUNT(*) FROM competitions) as competitions,
        (SELECT COUNT(*) FROM teams) as teams,
        (SELECT COUNT(*) FROM broadcasts) as broadcasts,
        (SELECT COUNT(*) FROM broadcasts WHERE status = 'live') as live,
        (SELECT COUNT(*) FROM comments) as comments,
        (SELECT COUNT(*) FROM users) as users
")->fetch();

// Последние комментарии
$recentComments = $db->query("
    SELECT c.*, u.username, b.title as broadcast_title
    FROM comments c
    JOIN users u ON c.user_id = u.id
    JOIN broadcasts b ON c.broadcast_id = b.id
    ORDER BY c.created_at DESC
    LIMIT 5
")->fetchAll();

// Последние пользователи
$recentUsers = $db->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll();

// Ближайшие матчи
$upcomingMatches = $db->query("
    SELECT b.*, ht.name as home_team, at.name as away_team, c.name as competition_name
    FROM broadcasts b
    JOIN teams ht ON b.home_team_id = ht.id
    JOIN teams at ON b.away_team_id = at.id
    JOIN competitions c ON b.competition_id = c.id
    WHERE b.status IN ('upcoming', 'live')
    ORDER BY b.status = 'live' DESC, b.match_date ASC
    LIMIT 5
")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0"><i class="bi bi-speedometer2 text-gradient me-2"></i>Дашборд</h2>
    <span class="text-muted"><?= date('d.m.Y, H:i') ?></span>
</div>

<!-- Статистика -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-2">
        <div class="stats-box">
            <i class="bi bi-trophy"></i>
            <h3><?= $stats['competitions'] ?></h3>
            <p>Турниров</p>
        </div>
    </div>
    <div class="col-6 col-lg-2">
        <div class="stats-box">
            <i class="bi bi-shield"></i>
            <h3><?= $stats['teams'] ?></h3>
            <p>Команд</p>
        </div>
    </div>
    <div class="col-6 col-lg-2">
        <div class="stats-box">
            <i class="bi bi-broadcast"></i>
            <h3><?= $stats['broadcasts'] ?></h3>
            <p>Трансляций</p>
        </div>
    </div>
    <div class="col-6 col-lg-2">
        <div class="stats-box" style="border-left: 4px solid var(--red);">
            <i class="bi bi-record-circle text-danger"></i>
            <h3><?= $stats['live'] ?></h3>
            <p>Live сейчас</p>
        </div>
    </div>
    <div class="col-6 col-lg-2">
        <div class="stats-box">
            <i class="bi bi-chat-dots"></i>
            <h3><?= $stats['comments'] ?></h3>
            <p>Комментариев</p>
        </div>
    </div>
    <div class="col-6 col-lg-2">
        <div class="stats-box">
            <i class="bi bi-people"></i>
            <h3><?= $stats['users'] ?></h3>
            <p>Пользователей</p>
        </div>
    </div>
</div>

<!-- Быстрые действия -->
<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-lightning me-2"></i>Быстрые действия
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2">
                    <a href="competitions.php?action=add" class="btn btn-primary">
                        <i class="bi bi-plus-lg me-1"></i>Добавить турнир
                    </a>
                    <a href="teams.php?action=add" class="btn btn-outline-primary">
                        <i class="bi bi-plus-lg me-1"></i>Добавить команду
                    </a>
                    <a href="broadcasts.php?action=add" class="btn btn-outline-primary">
                        <i class="bi bi-plus-lg me-1"></i>Создать трансляцию
                    </a>
                    <a href="standings.php" class="btn btn-outline-primary">
                        <i class="bi bi-table me-1"></i>Редактировать таблицы
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Ближайшие матчи -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-calendar-event me-2"></i>Ближайшие матчи</span>
                <a href="broadcasts.php" class="btn btn-sm btn-outline-primary">Все</a>
            </div>
            <div class="list-group list-group-flush">
                <?php if (empty($upcomingMatches)): ?>
                <div class="list-group-item text-center text-muted py-4">
                    <p class="mb-0">Нет предстоящих матчей</p>
                </div>
                <?php else: ?>
                    <?php foreach ($upcomingMatches as $match): ?>
                    <a href="broadcasts.php?action=edit&id=<?= $match['id'] ?>" class="list-group-item list-group-item-action">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-medium">
                                    <?= e($match['home_team']) ?> — <?= e($match['away_team']) ?>
                                </div>
                                <small class="text-muted"><?= e($match['competition_name']) ?></small>
                            </div>
                            <div class="text-end">
                                <?php if ($match['status'] === 'live'): ?>
                                <span class="live-badge">● LIVE</span>
                                <?php else: ?>
                                <small class="text-muted"><?= formatDateTime($match['match_date'], 'd.m H:i') ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Последние комментарии -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-chat-dots me-2"></i>Последние комментарии</span>
                <a href="comments.php" class="btn btn-sm btn-outline-primary">Все</a>
            </div>
            <div class="list-group list-group-flush">
                <?php if (empty($recentComments)): ?>
                <div class="list-group-item text-center text-muted py-4">
                    <p class="mb-0">Нет комментариев</p>
                </div>
                <?php else: ?>
                    <?php foreach ($recentComments as $comment): ?>
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="fw-medium"><?= e($comment['username']) ?></span>
                                <small class="text-muted ms-2"><?= formatDateTime($comment['created_at'], 'd.m H:i') ?></small>
                                <p class="mb-1 small"><?= mb_substr(e($comment['content']), 0, 80) ?>...</p>
                                <small class="text-muted"><?= e($comment['broadcast_title']) ?></small>
                            </div>
                            <a href="comments.php?action=delete&id=<?= $comment['id'] ?>" 
                               class="btn btn-sm btn-outline-danger"
                               onclick="return confirm('Удалить комментарий?')">
                                <i class="bi bi-trash"></i>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Новые пользователи -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-people me-2"></i>Новые пользователи</span>
                <a href="users.php" class="btn btn-sm btn-outline-primary">Все</a>
            </div>
            <div class="list-group list-group-flush">
                <?php foreach ($recentUsers as $user): ?>
                <div class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                        <span class="fw-medium"><?= e($user['username']) ?></span>
                        <small class="text-muted d-block"><?= e($user['email']) ?></small>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-<?= $user['role'] === 'admin' ? 'danger' : 'secondary' ?>"><?= $user['role'] ?></span>
                        <small class="text-muted d-block"><?= formatDateTime($user['created_at'], 'd.m.Y') ?></small>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Статистика по видам спорта -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-pie-chart me-2"></i>Турниры по видам спорта
            </div>
            <div class="card-body">
                <?php
                $sportStats = $db->query("
                    SELECT sport_type, COUNT(*) as count 
                    FROM competitions 
                    GROUP BY sport_type 
                    ORDER BY count DESC
                ")->fetchAll();
                
                $total = array_sum(array_column($sportStats, 'count'));
                $colors = ['#10b981', '#6366f1', '#f59e0b', '#ef4444', '#8b5cf6'];
                ?>
                <?php foreach ($sportStats as $i => $sport): ?>
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-medium"><?= e($sport['sport_type']) ?></span>
                        <span class="text-muted"><?= $sport['count'] ?></span>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar" style="width: <?= ($sport['count'] / $total) * 100 ?>%; background: <?= $colors[$i % count($colors)] ?>;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
