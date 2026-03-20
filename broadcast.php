<?php
/**
 * Страница трансляции
 */

require_once 'config.php';
$db = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('broadcasts.php');

// Получаем данные трансляции
$stmt = $db->prepare("
    SELECT b.*, 
           ht.name as home_team, ht.logo as home_logo, ht.city as home_city,
           at.name as away_team, at.logo as away_logo, at.city as away_city,
           c.name as competition_name, c.sport_type
    FROM broadcasts b
    JOIN teams ht ON b.home_team_id = ht.id
    JOIN teams at ON b.away_team_id = at.id
    JOIN competitions c ON b.competition_id = c.id
    WHERE b.id = ?
");
$stmt->execute([$id]);
$broadcast = $stmt->fetch();

if (!$broadcast) redirect('broadcasts.php');

// Увеличиваем просмотры
$db->prepare("UPDATE broadcasts SET views_count = views_count + 1 WHERE id = ?")->execute([$id]);

// События
$events = $db->prepare("SELECT * FROM broadcast_events WHERE broadcast_id = ? ORDER BY minute ASC, id ASC");
$events->execute([$id]);
$eventsList = $events->fetchAll();

// Комментарии
$comments = $db->prepare("
    SELECT c.*, u.username
    FROM comments c
    JOIN users u ON c.user_id = u.id
    WHERE c.broadcast_id = ?
    ORDER BY c.created_at DESC
    LIMIT 50
");
$comments->execute([$id]);
$commentsList = $comments->fetchAll();

// Количество комментариев
$commentsCount = $db->prepare("SELECT COUNT(*) FROM comments WHERE broadcast_id = ?");
$commentsCount->execute([$id]);
$totalComments = $commentsCount->fetchColumn();

$pageTitle = $broadcast['title'];
include 'includes/header.php';
?>

<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Главная</a></li>
        <li class="breadcrumb-item"><a href="broadcasts.php">Трансляции</a></li>
        <li class="breadcrumb-item active"><?= e($broadcast['title']) ?></li>
    </ol>
</nav>

<!-- Шапка матча -->
<div class="card mb-4 <?= $broadcast['status'] === 'live' ? 'broadcast-card live' : '' ?>">
    <div class="card-body py-4">
        <div class="text-center mb-3">
            <span class="sport-badge <?= strtolower($broadcast['sport_type']) === 'футбол' ? 'football' : (strtolower($broadcast['sport_type']) === 'хоккей' ? 'hockey' : (strtolower($broadcast['sport_type']) === 'баскетбол' ? 'basketball' : 'volleyball')) ?>">
                <?php
                $icons = ['Футбол' => '⚽', 'Хоккей' => '🏒', 'Баскетбол' => '🏀', 'Волейбол' => '🏐'];
                echo ($icons[$broadcast['sport_type']] ?? '🏆') . ' ' . e($broadcast['sport_type']);
                ?>
            </span>
            <span class="badge bg-secondary ms-2"><?= e($broadcast['competition_name']) ?></span>
            <?php if ($broadcast['status'] === 'live'): ?>
            <span class="live-badge ms-2">● LIVE</span>
            <?php endif; ?>
        </div>

        <div class="team-vs py-4">
            <div class="team">
                <?php 
                $homeLogo = $broadcast['home_logo'] ?? null;
                if ($homeLogo && file_exists(__DIR__ . '/' . $homeLogo)): 
                ?>
                <div class="team-logo" style="background: transparent; box-shadow: none; padding: 10px;">
                    <img src="<?= e($homeLogo) ?>" alt="<?= e($broadcast['home_team']) ?>" style="width: 100%; height: 100%; object-fit: contain;">
                </div>
                <?php else: ?>
                <div class="team-logo">
                    <i class="bi bi-shield-fill"></i>
                </div>
                <?php endif; ?>
                <h4 class="mb-1"><?= e($broadcast['home_team']) ?></h4>
                <small class="text-muted"><?= e($broadcast['home_city']) ?></small>
            </div>
            
            <div class="text-center px-3">
                <div class="score-display"><?= $broadcast['home_score'] ?> : <?= $broadcast['away_score'] ?></div>
                <small class="text-muted d-block mt-2">
                    <?php if ($broadcast['status'] === 'live'): ?>
                        <span class="text-danger fw-bold">В прямом эфире</span>
                    <?php elseif ($broadcast['status'] === 'finished'): ?>
                        Завершён
                    <?php else: ?>
                        <?= formatDateTime($broadcast['match_date']) ?>
                    <?php endif; ?>
                </small>
            </div>
            
            <div class="team">
                <?php 
                $awayLogo = $broadcast['away_logo'] ?? null;
                if ($awayLogo && file_exists(__DIR__ . '/' . $awayLogo)): 
                ?>
                <div class="team-logo" style="background: transparent; box-shadow: none; padding: 10px;">
                    <img src="<?= e($awayLogo) ?>" alt="<?= e($broadcast['away_team']) ?>" style="width: 100%; height: 100%; object-fit: contain;">
                </div>
                <?php else: ?>
                <div class="team-logo">
                    <i class="bi bi-shield-fill"></i>
                </div>
                <?php endif; ?>
                <h4 class="mb-1"><?= e($broadcast['away_team']) ?></h4>
                <small class="text-muted"><?= e($broadcast['away_city']) ?></small>
            </div>
        </div>
        
        <?php if ($broadcast['venue']): ?>
        <div class="text-center">
            <small class="text-muted"><i class="bi bi-geo-alt me-1"></i><?= e($broadcast['venue']) ?></small>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <!-- События матча -->
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-list-ul me-2"></i>Ход матча</span>
                <?php if ($broadcast['status'] === 'live'): ?>
                <span class="badge bg-danger">Обновляется автоматически</span>
                <?php endif; ?>
            </div>
            <div class="card-body broadcast-events" id="events-container" data-broadcast-id="<?= $id ?>">
                <?php if (empty($eventsList)): ?>
                <div class="text-center text-muted py-5">
                    <i class="bi bi-clock fs-1 d-block mb-3"></i>
                    <?php if ($broadcast['status'] === 'upcoming'): ?>
                    <p>Трансляция ещё не началась</p>
                    <p class="small">Начало: <?= formatDateTime($broadcast['match_date']) ?></p>
                    <?php else: ?>
                    <p>Событий пока нет</p>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                    <?php foreach ($eventsList as $event): ?>
                    <div class="event-item <?= e($event['event_type']) ?>">
                        <?php if ($event['minute'] !== null): ?>
                        <span class="event-minute"><?= $event['minute'] ?>'</span>
                        <?php endif; ?>
                        <?= e($event['message']) ?>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Комментарии -->
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-chat-dots me-2"></i>Комментарии</span>
                <span class="badge bg-primary"><?= $totalComments ?></span>
            </div>
            <div class="card-body">
                <?php if (isLoggedIn()): ?>
                <form id="comment-form" class="mb-4">
                    <input type="hidden" name="broadcast_id" value="<?= $id ?>">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <div class="mb-2">
                        <textarea name="content" class="form-control" rows="2" placeholder="Напишите комментарий..." required maxlength="500"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-send me-1"></i>Отправить
                    </button>
                </form>
                <?php else: ?>
                <div class="alert alert-info mb-4">
                    <a href="login.php">Войдите</a> или <a href="register.php">зарегистрируйтесь</a>, чтобы комментировать
                </div>
                <?php endif; ?>
                
                <div id="comments-container" data-broadcast-id="<?= $id ?>" style="max-height: 400px; overflow-y: auto;">
                    <?php if (empty($commentsList)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-chat fs-2 d-block mb-2"></i>
                        <p class="small mb-0">Пока нет комментариев</p>
                    </div>
                    <?php else: ?>
                        <?php foreach ($commentsList as $comment): ?>
                        <div class="comment-item">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="comment-author"><?= e($comment['username']) ?></span>
                                <span class="comment-date"><?= formatDateTime($comment['created_at'], 'd.m H:i') ?></span>
                            </div>
                            <p class="mb-1"><?= nl2br(e($comment['content'])) ?></p>
                            <?php if ($comment['likes_count'] > 0): ?>
                            <div class="comment-likes">
                                <i class="bi bi-heart-fill"></i> <?= $comment['likes_count'] ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Информация о матче -->
        <div class="card mt-4">
            <div class="card-header">
                <i class="bi bi-info-circle me-2"></i>Информация
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-6">
                        <small class="text-muted d-block">Турнир</small>
                        <span class="fw-medium"><?= e($broadcast['competition_name']) ?></span>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Дата</small>
                        <span class="fw-medium"><?= formatDate($broadcast['match_date']) ?></span>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Время</small>
                        <span class="fw-medium"><?= formatDateTime($broadcast['match_date'], 'H:i') ?></span>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Просмотры</small>
                        <span class="fw-medium"><i class="bi bi-eye me-1"></i><?= number_format($broadcast['views_count']) ?></span>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <a href="team.php?id=<?= $broadcast['home_team_id'] ?>" class="btn btn-outline-primary btn-sm me-1"><?= e($broadcast['home_team']) ?></a>
                <a href="team.php?id=<?= $broadcast['away_team_id'] ?>" class="btn btn-outline-primary btn-sm"><?= e($broadcast['away_team']) ?></a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
