<?php
/**
 * Выход из системы
 * Вариант 9
 */

require_once 'config.php';

// Уничтожаем сессию
session_destroy();

// Перенаправляем на главную
header('Location: index.php');
exit;
