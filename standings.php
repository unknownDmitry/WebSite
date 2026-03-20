<?php
/**
 * Страница турнирных таблиц
 */

require_once 'config.php';
$db = getDB();
$pageTitle = 'Турнирные таблицы';

$competitionId = (int)($_GET['competition_id'] ?? 0);

// Соревнования с таблицами
$competitions = $db->query("
    SELECT DISTINCT c.* 
    FROM competitions c
    INNER JOIN standings s ON c.id = s.competition_id
    ORDER BY c.status = 'active' DESC, c.sport_type, c.name
")->fetchAll();

// Если не выбрано соревнование, берём первое активное
if (!$competitionId && !empty($competitions)) {
    $competitionId = $competitions[0]['id'];
}

// Таблица выбранного соревнования
$standings = [];
$selectedCompetition = null;
if ($competitionId) {
    $stmt = $db->prepare("SELECT * FROM competitions WHERE id = ?");
    $stmt->execute([$competitionId]);
    $selectedCompetition = $stmt->fetch();
    
    $stmt = $db->prepare("
        SELECT s.*, t.name as team_name, t.city, t.logo
        FROM standings s
        JOIN teams t ON s.team_id = t.id
        WHERE s.competition_id = ?
        ORDER BY s.points DESC, (s.goals_for - s.goals_against) DESC, s.goals_for DESC
    ");
    $stmt->execute([$competitionId]);
    $standings = $stmt->fetchAll();
    
    // Обновляем позиции
    foreach ($standings as $i => $row) {
        $standings[$i]['position'] = $i + 1;
    }
}

include 'includes/header.php';
?>

<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Главная</a></li>
        <li class="breadcrumb-item active">Турнирные таблицы</li>
    </ol>
</nav>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0"><i class="bi bi-table text-gradient me-2"></i>Турнирные таблицы</h2>
</div>

<div class="row g-4">
    <!-- Выбор турнира -->
    <div class="col-lg-3">
        <div class="card mb-4">
            <div class="card-header">
                <i class="bi bi-trophy me-2"></i>Выберите турнир
            </div>
            <div class="list-group list-group-flush">
                <?php foreach ($competitions as $comp): ?>
                <a href="?competition_id=<?= $comp['id'] ?>" 
                   class="list-group-item list-group-item-action <?= $comp['id'] == $competitionId ? 'active' : '' ?>">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-medium small"><?= e($comp['name']) ?></div>
                            <small class="<?= $comp['id'] == $competitionId ? 'text-white-50' : 'text-muted' ?>">
                                <?= e($comp['sport_type']) ?>
                            </small>
                        </div>
                        <?php if ($comp['status'] === 'active'): ?>
                        <span class="badge bg-success">●</span>
                        <?php endif; ?>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Легенда -->
        <div class="card">
            <div class="card-header">
                <i class="bi bi-info-circle me-2"></i>Легенда
            </div>
            <div class="card-body small">
                <div class="d-flex align-items-center mb-2">
                    <span class="d-inline-block me-2" style="width: 16px; height: 16px; background: var(--green); border-radius: 4px;"></span>
                    Лига чемпионов / Первое место
                </div>
                <div class="d-flex align-items-center mb-2">
                    <span class="d-inline-block me-2" style="width: 16px; height: 16px; background: var(--primary); border-radius: 4px;"></span>
                    Лига Европы / Второе место
                </div>
                <div class="d-flex align-items-center">
                    <span class="d-inline-block me-2" style="width: 16px; height: 16px; background: var(--yellow); border-radius: 4px;"></span>
                    Третье место
                </div>
            </div>
        </div>
    </div>
    
    <!-- Таблица -->
    <div class="col-lg-9">
        <?php if ($selectedCompetition): ?>
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <span class="sport-badge <?= strtolower($selectedCompetition['sport_type']) === 'футбол' ? 'football' : (strtolower($selectedCompetition['sport_type']) === 'хоккей' ? 'hockey' : (strtolower($selectedCompetition['sport_type']) === 'баскетбол' ? 'basketball' : 'volleyball')) ?> me-2">
                        <?= e($selectedCompetition['sport_type']) ?>
                    </span>
                    <strong><?= e($selectedCompetition['name']) ?></strong>
                </div>
                <a href="competition.php?id=<?= $selectedCompetition['id'] ?>" class="btn btn-outline-primary btn-sm">
                    О турнире
                </a>
            </div>
        </div>
        
        <?php if (empty($standings)): ?>
        <div class="alert alert-info">
            <i class="bi bi-info-circle me-2"></i>Таблица ещё не сформирована
        </div>
        <?php else: ?>
        <div class="standings-table">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th class="team-name">Команда</th>
                        <th>И</th>
                        <th>В</th>
                        <th>Н</th>
                        <th>П</th>
                        <th>ЗМ</th>
                        <th>ПМ</th>
                        <th>РМ</th>
                        <th>О</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($standings as $row): ?>
                    <tr class="position-<?= $row['position'] ?>">
                        <td>
                            <strong class="<?= $row['position'] <= 3 ? 'text-gradient' : '' ?>"><?= $row['position'] ?></strong>
                        </td>
                        <td class="team-name">
                            <a href="team.php?id=<?= $row['team_id'] ?>" class="text-decoration-none text-dark d-flex align-items-center">
                                <?php 
                                $teamLogo = $row['logo'] ?? null;
                                if ($teamLogo && file_exists(__DIR__ . '/' . $teamLogo)): 
                                ?>
                                <img src="<?= e($teamLogo) ?>" alt="<?= e($row['team_name']) ?>" style="width: 32px; height: 32px; object-fit: contain; margin-right: 10px; flex-shrink: 0;">
                                <?php endif; ?>
                                <div>
                                    <span class="fw-medium"><?= e($row['team_name']) ?></span>
                                    <small class="text-muted d-block"><?= e($row['city']) ?></small>
                                </div>
                            </a>
                        </td>
                        <td><?= $row['played'] ?></td>
                        <td class="text-success fw-medium"><?= $row['wins'] ?></td>
                        <td><?= $row['draws'] ?></td>
                        <td class="text-danger"><?= $row['losses'] ?></td>
                        <td><?= $row['goals_for'] ?></td>
                        <td><?= $row['goals_against'] ?></td>
                        <td>
                            <?php 
                            $diff = $row['goals_for'] - $row['goals_against'];
                            $class = $diff > 0 ? 'text-success' : ($diff < 0 ? 'text-danger' : '');
                            ?>
                            <span class="<?= $class ?>"><?= $diff > 0 ? '+' : '' ?><?= $diff ?></span>
                        </td>
                        <td><strong class="fs-5"><?= $row['points'] ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        
        <?php else: ?>
        <div class="alert alert-info">
            <i class="bi bi-info-circle me-2"></i>Выберите турнир для просмотра таблицы
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
