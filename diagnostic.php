<?php
session_start();
require 'bd.php';

// Проверка роли
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Autodiagnostic') {
    header('Location: index.php');
    exit;
}

$message = '';
$msg_type = '';

// ============ СОЗДАНИЕ НОВОГО ЗАКАЗА ============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_order') {
    $car_id = (int)($_POST['car_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $parts = $_POST['parts'] ?? [];      // массив id запчастей
    $quantities = $_POST['quantity'] ?? []; // массив количеств

    if ($car_id <= 0 || empty($description)) {
        $message = "Выберите автомобиль и опишите повреждения";
        $msg_type = 'error';
    } else {
        try {
            $pdo->beginTransaction();

            // Находим текущую активную смену диагноста
            $stmt = $pdo->prepare("
                SELECT sa.shift_id 
                FROM shift_assignments sa
                JOIN shifts s ON s.id = sa.shift_id
                WHERE sa.user_id = ? AND s.status IN ('planned','active')
                ORDER BY s.shift_date DESC, s.start_time DESC
                LIMIT 1
            ");
            $stmt->execute([$_SESSION['user_id']]);
            $shift = $stmt->fetch(PDO::FETCH_ASSOC);
            $shift_id = $shift ? $shift['shift_id'] : null;

            // Создаём заказ (статус "new" = только что создан)
            $stmt = $pdo->prepare("
                INSERT INTO orders (car_id, user_id, shift_id, description, status, created_at)
                VALUES (?, ?, ?, ?, 'new', NOW())
            ");
            $stmt->execute([$car_id, $_SESSION['user_id'], $shift_id, $description]);
            $order_id = $pdo->lastInsertId();

            // Добавляем запчасти
            if (!empty($parts) && is_array($parts)) {
                $stmt_part = $pdo->prepare("INSERT INTO order_parts (order_id, part_id, quantity) VALUES (?, ?, ?)");
                foreach ($parts as $i => $part_id) {
                    $qty = max(1, (int)($quantities[$i] ?? 1));
                    $stmt_part->execute([$order_id, (int)$part_id, $qty]);
                }
            }

            $pdo->commit();
            $message = "Заказ №$order_id успешно создан";
            $msg_type = 'success';
        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = "Ошибка: " . $e->getMessage();
            $msg_type = 'error';
        }
    }
}

// ============ СМЕНА СТАТУСА ЗАКАЗА ============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $order_id = (int)($_POST['order_id'] ?? 0);
    $new_status = $_POST['new_status'] ?? '';

    // Разрешённые переходы для диагноста: new → accepted, accepted → paid
    $allowed = [
        'new'      => 'accepted',
        'accepted' => 'paid'
    ];

    if ($order_id > 0 && isset($allowed[$new_status])) {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$new_status, $order_id, $_SESSION['user_id']]);
        $status_name = $new_status === 'accepted' ? 'Принят' : 'Оплачен';
        $message = "Статус заказа №$order_id изменён на «$status_name»";
        $msg_type = 'success';
    } else {
        $message = "Недопустимое действие";
        $msg_type = 'error';
    }
}

// ============ ПОЛУЧЕНИЕ ДАННЫХ ============
// Все автомобили (для формы создания заказа)
$cars = $pdo->query("
    SELECT c.id, c.model, c.number_plate, cl.full_name 
    FROM cars c
    JOIN clients cl ON cl.id = c.client_id
    ORDER BY cl.full_name, c.model
")->fetchAll();

// Все запчасти
$parts = $pdo->query("SELECT id, name, price FROM parts ORDER BY name")->fetchAll();

// Мои заказы (все, что создал.diagност)
$stmt = $pdo->prepare("
    SELECT o.*, c.full_name AS client_name, car.model, car.number_plate,
    (SELECT GROUP_CONCAT(CONCAT(p.name, ' x', op.quantity) SEPARATOR ', ')
     FROM order_parts op JOIN parts p ON p.id = op.part_id
     WHERE op.order_id = o.id) AS parts_list,
    (SELECT SUM(op.quantity * p.price)
     FROM order_parts op JOIN parts p ON p.id = op.part_id
     WHERE op.order_id = o.id) AS total_cost
    FROM orders o
    JOIN cars car ON car.id = o.car_id
    JOIN clients c ON c.id = car.client_id
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();

$status_names = [
    'new'      => 'Новый',
    'accepted' => 'Принят',
    'paid'     => 'Оплачен',
    'process'  => 'В работе',
    'done'     => 'Готов'
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Автодиагност</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="diag-body">

<header class="diag-header">
    <div class="diag-logo">Автосервис <span>• Диагност</span></div>
    <div class="diag-user">
        <span><?= htmlspecialchars($_SESSION['user_login']) ?></span>
        <a href="logout.php" class="diag-btn-logout">Выйти</a>
    </div>
</header>

<main class="diag-main">
    <?php if (!empty($_SESSION['auth_message'])): ?>
<div class="mech-alert success"><?= htmlspecialchars($_SESSION['auth_message']) ?></div>
<?php unset($_SESSION['auth_message']); ?>
<?php endif; ?>

    <?php if ($message): ?>
        <div class="diag-alert <?= $msg_type ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <!-- ============ ФОРМА СОЗДАНИЯ ЗАКАЗА ============ -->
    <section class="diag-section">
        <h2 class="diag-title">Новый заказ</h2>
        <form method="POST" class="diag-form">
            <input type="hidden" name="action" value="create_order">

            <div class="diag-form-grid">
                <label class="diag-label">
                    Автомобиль
                    <select name="car_id" required>
                        <option value="">— выберите —</option>
                        <?php foreach ($cars as $car): ?>
                            <option value="<?= $car['id'] ?>">
                                <?= htmlspecialchars($car['full_name']) ?> · 
                                <?= htmlspecialchars($car['model']) ?> 
                                (<?= htmlspecialchars($car['number_plate']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="diag-label diag-full">
                    Описание повреждений
                    <textarea name="description" rows="3" required placeholder="Например: стук в передней подвеске, скол на бампере..."></textarea>
                </label>
            </div>

            <h3 class="diag-subtitle">Запчасти и материалы</h3>
            <div class="diag-parts-list">
                <?php foreach ($parts as $p): ?>
                    <label class="diag-part-item">
                        <input type="checkbox" name="parts[]" value="<?= $p['id'] ?>">
                        <span class="diag-part-name"><?= htmlspecialchars($p['name']) ?></span>
                        <span class="diag-part-price"><?= number_format($p['price'], 0, '.', ' ') ?> ₽</span>
                        <input type="number" name="quantity[]" min="1" value="1" class="diag-part-qty" title="Количество">
                    </label>
                <?php endforeach; ?>
            </div>

            <button type="submit" class="diag-btn diag-btn-primary">Создать заказ</button>
        </form>
    </section>

    <!-- ============ СПИСОК МОИХ ЗАКАЗОВ ============ -->
    <section class="diag-section">
        <h2 class="diag-title">Мои заказы</h2>

        <?php if (empty($orders)): ?>
            <div class="diag-empty">Заказов пока нет</div>
        <?php else: ?>
            <div class="diag-orders">
                <?php foreach ($orders as $o): ?>
                    <article class="diag-card diag-status-<?= $o['status'] ?>">
                        <header class="diag-card-head">
                            <span class="diag-order-num">№<?= $o['id'] ?></span>
                            <span class="diag-badge diag-badge-<?= $o['status'] ?>">
                                <?= $status_names[$o['status']] ?? $o['status'] ?>
                            </span>
                        </header>

                        <div class="diag-card-body">
                            <div class="diag-client"><?= htmlspecialchars($o['client_name']) ?></div>
                            <div class="diag-car">
                                <?= htmlspecialchars($o['model']) ?> · 
                                <code><?= htmlspecialchars($o['number_plate']) ?></code>
                            </div>
                            <p class="diag-desc"><?= htmlspecialchars($o['description']) ?></p>

                            <?php if (!empty($o['parts_list'])): ?>
                                <div class="diag-parts">
                                    <strong>Запчасти:</strong> <?= htmlspecialchars($o['parts_list']) ?>
                                </div>
                                <div class="diag-cost">
                                    Итого: <strong><?= number_format($o['total_cost'], 2, '.', ' ') ?> ₽</strong>
                                </div>
                            <?php endif; ?>

                            <div class="diag-date"><?= date('d.m.Y H:i', strtotime($o['created_at'])) ?></div>
                        </div>

                        <footer class="diag-card-foot">
                            <?php if ($o['status'] === 'new'): ?>
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                    <input type="hidden" name="new_status" value="accepted">
                                    <button class="diag-btn diag-btn-accept">Принять в работу</button>
                                </form>
                            <?php elseif ($o['status'] === 'accepted'): ?>
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                    <input type="hidden" name="new_status" value="paid">
                                    <button class="diag-btn diag-btn-pay">Отметить оплату</button>
                                </form>
                            <?php else: ?>
                                <span class="diag-finished">Обработан</span>
                            <?php endif; ?>
                        </footer>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

</main>
</body>
</html>