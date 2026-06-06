<?php
session_start();
require 'bd.php';

// Проверка роли: доступ только для автомеханика
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Auto_mechanic') {
    header('Location: index.php');
    exit;
}

$message = '';
$msg_type = '';

// Обработка изменения статуса заказа
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $order_id = (int)($_POST['order_id'] ?? 0);
    $new_status = $_POST['new_status'] ?? '';

    // Разрешаем переход только в process или done
    if ($order_id > 0 && in_array($new_status, ['process', 'done'])) {
        try {
            // Обновляем статус, проверяя, что заказ действительно из смены этого механика
            $stmt = $pdo->prepare("
                UPDATE orders o
                JOIN shift_assignments sa ON o.shift_id = sa.shift_id
                SET o.status = ?
                WHERE o.id = ? AND sa.user_id = ?
            ");
            $stmt->execute([$new_status, $order_id, $_SESSION['user_id']]);
            
            $status_name = $new_status === 'process' ? 'Готовится' : 'Готов';
            $message = "Статус заказа №{$order_id} изменен на «{$status_name}»";
            $msg_type = 'success';
        } catch (PDOException $e) {
            $message = "Ошибка обновления: " . $e->getMessage();
            $msg_type = 'error';
        }
    }
}

// Получение заказов для смен, в которых назначен данный механик
$stmt = $pdo->prepare("
    SELECT DISTINCT o.id, c.full_name, car.model, car.number_plate, o.description, o.status, o.created_at
    FROM orders o
    JOIN shift_assignments sa ON o.shift_id = sa.shift_id
    JOIN cars car ON o.car_id = car.id
    JOIN clients c ON car.client_id = c.id
    WHERE sa.user_id = ?
    ORDER BY 
        CASE o.status 
            WHEN 'new' THEN 1 
            WHEN 'process' THEN 2 
            WHEN 'done' THEN 3 
        END,
        o.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();

$status_map = [
    'new' => 'Новый', 
    'process' => 'Готовится', 
    'done' => 'Готов'
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Рабочее место автомеханика</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="mech-body">

    <header class="mech-header">
        <div class="mech-logo">Автосервис <span>• Механик</span></div>
        <div class="mech-user">
            <span><?= htmlspecialchars($_SESSION['user_login']) ?></span>
            <a href="logout.php" class="btn-logout">Выйти</a>
        </div>
    </header>

    <main class="mech-main">
<?php if (!empty($_SESSION['auth_message'])): ?>
<div class="mech-alert success"><?= htmlspecialchars($_SESSION['auth_message']) ?></div>
<?php unset($_SESSION['auth_message']); ?>
<?php endif; ?>
        <?php if ($message): ?>
            <div class="mech-alert <?= $msg_type ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <h1 class="mech-title">Мои задачи на смену</h1>

        <?php if (empty($orders)): ?>
            <div class="mech-empty">
                <p>На вашу смену пока не назначено заказов.</p>
            </div>
        <?php else: ?>
            <div class="mech-grid">
                <?php foreach ($orders as $o): ?>
                    <div class="mech-card status-<?= $o['status'] ?>">
                        <div class="mech-card-header">
                            <span class="mech-order-id">Заказ №<?= $o['id'] ?></span>
                            <span class="mech-badge badge-<?= $o['status'] ?>"><?= $status_map[$o['status']] ?></span>
                        </div>
                        
                        <div class="mech-card-body">
                            <h3 class="mech-client"><?= htmlspecialchars($o['full_name']) ?></h3>
                            <p class="mech-car"><?= htmlspecialchars($o['model']) ?> <span class="mech-plate"><?= htmlspecialchars($o['number_plate']) ?></span></p>
                            <p class="mech-desc"><?= htmlspecialchars($o['description']) ?></p>
                            <p class="mech-date"><?= date('d.m.Y H:i', strtotime($o['created_at'])) ?></p>
                        </div>

                        <div class="mech-card-footer">
                            <?php if ($o['status'] === 'new'): ?>
                                <form method="POST" class="mech-form">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                    <input type="hidden" name="new_status" value="process">
                                    <button type="submit" class="mech-btn btn-primary">Взять в работу</button>
                                </form>
                            <?php elseif ($o['status'] === 'process'): ?>
                                <form method="POST" class="mech-form">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                    <input type="hidden" name="new_status" value="done">
                                    <button type="submit" class="mech-btn btn-success">Заказ готов</button>
                                </form>
                            <?php else: ?>
                                <span class="mech-completed">Завершено</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

</body>
</html>