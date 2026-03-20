<?php
/**
 * Страница списка команд
 */

require_once 'config.php';
$db = getDB();
$pageTitle = 'Команды';

$search = $_GET['search'] ?? '';

$sql = "SELECT * FROM teams";
$params = [];

if ($search) {
    $sql .= " WHERE name LIKE ? OR city LIKE ?";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY name ASC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$teams = $stmt->fetchAll();

// Группируем по городам для статистики
$cities = $db->query("SELECT city, COUNT(*) as count FROM teams GROUP BY city ORDER BY count DESC LIMIT 5")->fetchAll();

include 'includes/header.php';
?>

<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Главная</a></li>
        <li class="breadcrumb-item active">Команды</li>
    </ol>
</nav>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0"><i class="bi bi-shield text-gradient me-2"></i>Команды</h2>
    <span class="badge bg-primary fs-6"><?= count($teams) ?> команд</span>
</div>

<!-- Поиск -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-8">
                <label class="form-label">Поиск команды</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Название команды или город..." value="<?= e($search) ?>">
                </div>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary w-100">Найти</button>
            </div>
        </form>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-9">
        <div class="row g-4">
            <?php if (empty($teams)): ?>
            <div class="col-12">
                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-2"></i>Команды не найдены
                </div>
            </div>
            <?php else: ?>
                <?php foreach ($teams as $i => $team): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100">
                        <!-- Место для логотипа -->
                        <?php 
                        $logoPath = $team['logo'] ?? null;
                        if ($logoPath && file_exists(__DIR__ . '/' . $logoPath)): 
                        $isBelogorie = (stripos($team['name'], 'Белогорье') !== false);
                        $logoStyle = $isBelogorie ? 'padding: 20px 15px 10px 15px;' : 'padding: 15px;';
                        ?>
                        <div class="image-placeholder" style="aspect-ratio: 1; max-height: 150px; <?= $logoStyle ?> background: var(--white);">
                            <img src="<?= e($logoPath) ?>" alt="<?= e($team['name']) ?>" style="width: 100%; height: 100%; object-fit: contain;">
                        </div>
                        <?php else: ?>
                        <div class="image-placeholder" style="aspect-ratio: 1; max-height: 150px;">
                            <i class="bi bi-shield-fill"></i>
                        </div>
                        <?php endif; ?>
                        <div class="card-body text-center">
                            <h5 class="card-title mb-2"><?= e($team['name']) ?></h5>
                            <p class="text-muted small mb-2">
                                <i class="bi bi-geo-alt me-1"></i><?= e($team['city']) ?>, <?= e($team['country']) ?>
                            </p>
                            <?php if ($team['founded_year']): ?>
                            <p class="text-muted small mb-0">
                                <i class="bi bi-calendar3 me-1"></i>Основан в <?= $team['founded_year'] ?>
                            </p>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer bg-transparent border-0 text-center">
                            <a href="team.php?id=<?= $team['id'] ?>" class="btn btn-outline-primary btn-sm w-100">
                                <i class="bi bi-arrow-right me-1"></i>Подробнее
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Боковая панель -->
    <div class="col-lg-3">
        <div class="card mb-4">
            <div class="card-header">
                <i class="bi bi-geo-alt me-2"></i>По городам
            </div>
            <div class="list-group list-group-flush">
                <?php foreach ($cities as $city): ?>
                <a href="?search=<?= urlencode($city['city']) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                    <?= e($city['city']) ?>
                    <span class="badge bg-primary"><?= $city['count'] ?></span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <i class="bi bi-info-circle me-2"></i>Информация
            </div>
            <div class="card-body">
                <p class="small text-muted mb-0">
                    В базе данных собраны команды из различных видов спорта: футбол, хоккей, баскетбол, волейбол и другие.
                </p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
