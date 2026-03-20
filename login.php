<?php
/**
 * Страница входа
 */

require_once 'config.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($login) || empty($password)) {
        $error = 'Заполните все поля';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            
            setFlash('success', 'Добро пожаловать, ' . $user['username'] . '!');
            redirect('index.php');
        } else {
            $error = 'Неверный логин или пароль';
        }
    }
}

$pageTitle = 'Вход';
include 'includes/header.php';
?>

<div class="row justify-content-center py-5">
    <div class="col-md-5 col-lg-4">
        <div class="card">
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <div class="team-logo mx-auto mb-3" style="width: 70px; height: 70px; font-size: 1.75rem;">
                        <i class="bi bi-person"></i>
                    </div>
                    <h4 class="mb-1">Вход в аккаунт</h4>
                    <p class="text-muted small">Войдите, чтобы комментировать матчи</p>
                </div>
                
                <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle me-2"></i><?= e($error) ?>
                </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Логин или Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" name="login" class="form-control" placeholder="Введите логин или email" required autofocus>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">Пароль</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" name="password" class="form-control" placeholder="Введите пароль" required>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 mb-3">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Войти
                    </button>
                </form>
                
                <div class="text-center">
                    <p class="text-muted small mb-0">
                        Нет аккаунта? <a href="register.php" class="fw-medium">Зарегистрируйтесь</a>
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
