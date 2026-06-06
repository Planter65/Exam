<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "Шаг 1: PHP работает<br>";

echo "Шаг 2: Пробуем session_start... ";
session_start();
echo "ОК<br>";

echo "Шаг 3: Пробуем подключить bd.php... ";
try {
    require 'bd.php';
    echo "ОК<br>";
} catch (Exception $e) {
    echo "ОШИБКА: " . $e->getMessage() . "<br>";
}

echo "Шаг 4: Проверяем PDO... ";
if (isset($pdo)) {
    echo "PDO объект есть<br>";
} else {
    echo "PDO объекта НЕТ<br>";
}

echo "Шаг 5: Session user_id = ";
var_dump($_SESSION['user_id'] ?? null);
echo "<br>";

echo "ГОТОВО. Всё работает.";
?>