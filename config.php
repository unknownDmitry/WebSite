<?php
/**
 * Конфигурация спортивного сайта
 * Вариант 9
 */

// Настройки базы данных
define('DB_HOST', 'localhost');
define('DB_NAME', 'sport_site');
define('DB_USER', 'root');
define('DB_PASS', '');

// Настройки сайта
define('SITE_NAME', 'СпортЛайв');
define('SITE_URL', 'http://localhost/1website');

// Подключение к базе данных
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            die("Ошибка подключения к БД: " . $e->getMessage());
        }
    }
    return $pdo;
}

// Запуск сессии
session_start();

// Функции аутентификации
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'role' => $_SESSION['user_role']
    ];
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }
}

function requireAdmin() {
    if (!isAdmin()) {
        header('Location: ' . SITE_URL . '/index.php');
        exit;
    }
}

// Безопасный вывод
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Форматирование даты
function formatDate($date, $format = 'd.m.Y') {
    return date($format, strtotime($date));
}

function formatDateTime($datetime, $format = 'd.m.Y H:i') {
    return date($format, strtotime($datetime));
}

// CSRF защита
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Flash сообщения
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Редирект
function redirect($url) {
    if (strpos($url, 'http') !== 0) {
        $url = SITE_URL . '/' . ltrim($url, '/');
    }
    header('Location: ' . $url);
    exit;
}

// Загрузка изображений
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

/**
 * Загрузка изображения
 * @param array $file - $_FILES['field']
 * @param string $uploadDir - папка для загрузки (относительно корня сайта)
 * @param string|null $customName - кастомное имя файла (без расширения)
 * @return array ['success' => bool, 'path' => string|null, 'error' => string|null]
 */
function uploadImage($file, $uploadDir = 'uploads', $customName = null) {
    // Проверка на ошибки загрузки
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors = [
            UPLOAD_ERR_INI_SIZE => 'Файл слишком большой (превышен лимит сервера)',
            UPLOAD_ERR_FORM_SIZE => 'Файл слишком большой (превышен лимит формы)',
            UPLOAD_ERR_PARTIAL => 'Файл загружен частично',
            UPLOAD_ERR_NO_FILE => 'Файл не выбран',
            UPLOAD_ERR_NO_TMP_DIR => 'Нет временной папки',
            UPLOAD_ERR_CANT_WRITE => 'Ошибка записи',
            UPLOAD_ERR_EXTENSION => 'Загрузка остановлена расширением PHP'
        ];
        return [
            'success' => false,
            'path' => null,
            'error' => $errors[$file['error']] ?? 'Неизвестная ошибка'
        ];
    }
    
    // Проверка размера
    if ($file['size'] > UPLOAD_MAX_SIZE) {
        return [
            'success' => false,
            'path' => null,
            'error' => 'Файл слишком большой (максимум ' . (UPLOAD_MAX_SIZE / 1024 / 1024) . 'MB)'
        ];
    }
    
    // Проверка MIME типа
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, ALLOWED_IMAGE_TYPES)) {
        return [
            'success' => false,
            'path' => null,
            'error' => 'Недопустимый тип файла. Разрешены: JPG, PNG, GIF, WebP'
        ];
    }
    
    // Расширение файла
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp'
    ];
    $ext = $extensions[$mimeType];
    
    // Создание папки если не существует
    $fullUploadDir = __DIR__ . '/' . trim($uploadDir, '/');
    if (!is_dir($fullUploadDir)) {
        mkdir($fullUploadDir, 0755, true);
    }
    
    // Генерация имени файла
    if ($customName) {
        $filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $customName) . '.' . $ext;
    } else {
        $filename = uniqid() . '_' . time() . '.' . $ext;
    }
    
    $relativePath = trim($uploadDir, '/') . '/' . $filename;
    $fullPath = __DIR__ . '/' . $relativePath;
    
    // Перемещение файла
    if (move_uploaded_file($file['tmp_name'], $fullPath)) {
        return [
            'success' => true,
            'path' => $relativePath,
            'error' => null
        ];
    }
    
    return [
        'success' => false,
        'path' => null,
        'error' => 'Ошибка сохранения файла'
    ];
}

/**
 * Удаление изображения
 * @param string $path - относительный путь к файлу
 * @return bool
 */
function deleteImage($path) {
    if (empty($path)) return false;
    
    $fullPath = __DIR__ . '/' . $path;
    if (file_exists($fullPath) && is_file($fullPath)) {
        return unlink($fullPath);
    }
    return false;
}
