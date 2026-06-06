<?php
$host = '134.90.167.42';
$port = '10306';
$dbname = 'project_sabanov'; // Используем точное имя из твоего SQL-дампа (в нижнем регистре)
$username = 'root';
$password = ''; // Пароль по умолчанию в XAMPP/OpenServer пустой

try {
    // Создаем подключение через PDO
    $pdo = new PDO("mysql:host=$host;dport=$port;dbname=$dbname;charset=utf8mb4", $username, $password);
    
    // Настраиваем режим ошибок на исключения
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Настраиваем режим получения данных по умолчанию как ассоциативный массив
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // В случае ошибки подключения выводим сообщение и останавливаем скрипт
    die("Ошибка подключения к базе данных: " . $e->getMessage());
}
?>