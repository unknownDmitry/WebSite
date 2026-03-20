<?php
/**
 * Админ-панель: Управление турнирными таблицами
 * Вариант 9
 */

$pageTitle = 'Турнирные таблицы';
include 'includes/header.php';

$db = getDB();
$competitionId = isset($_GET['competition_id']) ? (int)$_GET['competition_id'] : 0;

// Получаем список соревнований
$competitions = $db->query("SELECT * FROM competitions ORDER BY start_date DESC")->fetchAll();

// Если не выбрано соревнование, берем первое
if (!$competitionId && $competitions) {
    $competitionId = $competitions[0]['id'];
}

// Обработка сохранения
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    $csrf = $_POST['csrf_token'] ?? '';
    
    if (!validateCSRFToken($csrf)) {
        setFlash('error', 'Ошибка безопасности');
    } else {
        $standings = $_POST['standings'] ?? [];
        
        foreach ($standings as $teamId => $data) {
            $stmt = $db->prepare("
                INSERT INTO standings (competition_id, team_id, played, wins, draws, losses, goals_for, goals_against, points)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    played = VALUES(played),
                    wins = VALUES(wins),
                    draws = VALUES(draws),
                    losses = VALUES(losses),
                    goals_for = VALUES(goals_for),
                    goals_against = VALUES(goals_against),
                    points = VALUES(points)
            ");
            
            $stmt->execute([
                $competitionId,
                (int)$teamId,
                (int)($data['played'] ?? 0),
                (int)($data['wins'] ?? 0),
                (int)($data['draws'] ?? 0),
                (int)($data['losses'] ?? 0),
                (int)($data['goals_for'] ?? 0),
                (int)($data['goals_against'] ?? 0),
                (int)($data['points'] ?? 0)
            ]);
        }
        
        setFlash('success', 'Таблица сохранена');
        header("Location: standings.php?competition_id=$competitionId");
        exit;
    }
}

// Получаем команды соревнования и их статистику
$teams = [];
if ($competitionId) {
    $teams = $db->prepare("
        SELECT t.*, 
               COALESCE(s.played, 0) as played,
               COALESCE(s.wins, 0) as wins,
               COALESCE(s.draws, 0) as draws,
               COALESCE(s.losses, 0) as losses,
               COALESCE(s.goals_for, 0) as goals_for,
               COALESCE(s.goals_against, 0) as goals_against,
               COALESCE(s.points, 0) as points
        FROM teams t
        JOIN competition_teams ct ON t.id = ct.team_id
        LEFT JOIN standings s ON t.id = s.team_id AND s.competition_id = ?
        WHERE ct.competition_id = ?
        ORDER BY s.points DESC, (s.goals_for - s.goals_against) DESC
    ");
    $teams->execute([$competitionId, $competitionId]);
    $teams = $teams->fetchAll();
}
?>

<h1 class="mb-4"><i class="bi bi-table"></i> Турнирные таблицы</h1>

<!-- Выбор соревнования -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-8">
                <label class="form-label">Соревнование</label>
                <select name="competition_id" class="form-select" onchange="this.form.submit()">
                    <?php foreach ($competitions as $comp): ?>
                    <option value="<?= $comp['id'] ?>" <?= $competitionId == $comp['id'] ? 'selected' : '' ?>>
                        <?= e($comp['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <a href="competitions.php?action=teams&id=<?= $competitionId ?>" class="btn btn-outline-primary">
                    <i class="bi bi-people"></i> Управление командами
                </a>
            </div>
        </form>
    </div>
</div>

<?php if ($teams): ?>
<!-- Редактирование таблицы -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Редактирование турнирной таблицы</h5>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            
            <style>
                .standings-edit-table input[type="number"] {
                    width: 100%;
                    padding: 0.375rem 0.5rem;
                    text-align: center;
                    border-radius: 6px;
                }
                .standings-edit-table input[type="number"]::-webkit-inner-spin-button,
                .standings-edit-table input[type="number"]::-webkit-outer-spin-button {
                    opacity: 1;
                }
                .standings-edit-table td {
                    vertical-align: middle;
                    padding: 0.5rem;
                }
            </style>
            <div class="table-responsive">
                <table class="table table-bordered standings-edit-table">
                    <thead class="table-dark">
                        <tr>
                            <th style="min-width: 200px;">Команда</th>
                            <th style="width: 90px; text-align: center;">Игры</th>
                            <th style="width: 90px; text-align: center;">Победы</th>
                            <th style="width: 90px; text-align: center;">Ничьи</th>
                            <th style="width: 90px; text-align: center;">Пораж.</th>
                            <th style="width: 90px; text-align: center;">Забито</th>
                            <th style="width: 90px; text-align: center;">Пропущ.</th>
                            <th style="width: 90px; text-align: center;">Очки</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($teams as $team): ?>
                        <tr>
                            <td><strong><?= e($team['name']) ?></strong></td>
                            <td>
                                <input type="number" name="standings[<?= $team['id'] ?>][played]" 
                                       class="form-control form-control-sm" min="0"
                                       value="<?= $team['played'] ?>">
                            </td>
                            <td>
                                <input type="number" name="standings[<?= $team['id'] ?>][wins]" 
                                       class="form-control form-control-sm" min="0"
                                       value="<?= $team['wins'] ?>">
                            </td>
                            <td>
                                <input type="number" name="standings[<?= $team['id'] ?>][draws]" 
                                       class="form-control form-control-sm" min="0"
                                       value="<?= $team['draws'] ?>">
                            </td>
                            <td>
                                <input type="number" name="standings[<?= $team['id'] ?>][losses]" 
                                       class="form-control form-control-sm" min="0"
                                       value="<?= $team['losses'] ?>">
                            </td>
                            <td>
                                <input type="number" name="standings[<?= $team['id'] ?>][goals_for]" 
                                       class="form-control form-control-sm" min="0"
                                       value="<?= $team['goals_for'] ?>">
                            </td>
                            <td>
                                <input type="number" name="standings[<?= $team['id'] ?>][goals_against]" 
                                       class="form-control form-control-sm" min="0"
                                       value="<?= $team['goals_against'] ?>">
                            </td>
                            <td>
                                <input type="number" name="standings[<?= $team['id'] ?>][points]" 
                                       class="form-control form-control-sm" min="0"
                                       value="<?= $team['points'] ?>">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <button type="submit" name="save" class="btn btn-success">
                <i class="bi bi-check"></i> Сохранить таблицу
            </button>
        </form>
    </div>
</div>
<?php else: ?>
<div class="alert alert-info">
    <i class="bi bi-info-circle"></i> 
    Добавьте команды в это соревнование через 
    <a href="competitions.php?action=teams&id=<?= $competitionId ?>">управление командами</a>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
