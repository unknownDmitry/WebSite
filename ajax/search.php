<?php
/**
 * AJAX: Поиск
 */

require_once dirname(__DIR__) . '/config.php';

header('Content-Type: application/json');

$q = trim($_GET['q'] ?? '');

if (strlen($q) < 2) {
    echo json_encode(['results' => []]);
    exit;
}

$db = getDB();
$results = [];

// Поиск команд
$stmt = $db->prepare("SELECT id, name, city FROM teams WHERE name LIKE ? LIMIT 5");
$stmt->execute(["%$q%"]);
foreach ($stmt->fetchAll() as $row) {
    $results[] = [
        'type' => 'team',
        'id' => $row['id'],
        'name' => $row['name'],
        'subtitle' => $row['city']
    ];
}

// Поиск соревнований
$stmt = $db->prepare("SELECT id, name, sport_type FROM competitions WHERE name LIKE ? LIMIT 5");
$stmt->execute(["%$q%"]);
foreach ($stmt->fetchAll() as $row) {
    $results[] = [
        'type' => 'competition',
        'id' => $row['id'],
        'name' => $row['name'],
        'subtitle' => $row['sport_type']
    ];
}

// Поиск трансляций
$stmt = $db->prepare("
    SELECT b.id, b.title, c.name as competition_name
    FROM broadcasts b 
    JOIN competitions c ON b.competition_id = c.id
    WHERE b.title LIKE ? 
    LIMIT 5
");
$stmt->execute(["%$q%"]);
foreach ($stmt->fetchAll() as $row) {
    $results[] = [
        'type' => 'broadcast',
        'id' => $row['id'],
        'name' => $row['title'],
        'subtitle' => $row['competition_name']
    ];
}

echo json_encode(['results' => $results]);
