<?php
/**
 * Страница регистрации
 */

require_once 'config.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';
    
    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Заполните все поля';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
        $error = 'Логин должен содержать 3-50 символов (буквы, цифры, подчёркивание)';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Введите корректный email';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен содержать минимум 6 символов';
    } elseif ($password !== $password2) {
        $error = 'Пароли не совпадают';
    } else {
        $db = getDB();
        
        // Проверка уникальности
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        
        if ($stmt->fetch()) {
            $error = 'Пользователь с таким логином или email уже существует';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $stmt->execute([$username, $email, $hash]);
            
            setFlash('success', 'Регистрация успешна! Теперь вы можете войти.');
            redirect('login.php');
        }
    }
}

$pageTitle = 'Регистрация';
include 'includes/header.php';
?>

<div class="row justify-content-center py-5">
    <div class="col-md-5 col-lg-4">
        <div class="card">
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <div class="team-logo mx-auto mb-3" style="width: 70px; height: 70px; font-size: 1.75rem;">
                        <i class="bi bi-person-plus"></i>
                    </div>
                    <h4 class="mb-1">Регистрация</h4>
                    <p class="text-muted small">Создайте аккаунт, чтобы участвовать в обсуждениях</p>
                </div>
                
                <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle me-2"></i><?= e($error) ?>
                </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Логин</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" name="username" class="form-control" placeholder="Придумайте логин" 
                                   value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
                        </div>
                        <small class="text-muted">3-50 символов: буквы, цифры, подчёркивание</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" name="email" class="form-control" placeholder="Введите email"
                                   value="<?= e($_POST['email'] ?? '') ?>" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Пароль</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" name="password" class="form-control" placeholder="Придумайте пароль" required>
                        </div>
                        <small class="text-muted">Минимум 6 символов</small>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">Повторите пароль</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                            <input type="password" name="password2" class="form-control" placeholder="Повторите пароль" required>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 mb-3">
                        <i class="bi bi-person-plus me-2"></i>Зарегистрироваться
                    </button>
                </form>
                
                <div class="text-center">
                    <p class="text-muted small mb-0">
                        Уже есть аккаунт? <a href="login.php" class="fw-medium">Войдите</a>
                    </p>
                </div>
            </div>
        </div>
        
        <div class="text-center mt-4">
            <a href="index.php" class="text-muted small">
                <i class="bi bi-arrow-left me-1"></i>Вернуться на главную
            </a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
