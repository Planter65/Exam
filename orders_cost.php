<?php
session_start();
require 'bd.php';

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Запрос к VIEW (вместо сложного JOIN)
$orders = $pdo->query("SELECT * FROM order_costs ORDER BY order_id")->fetchAll();
$total_sum = array_sum(array_column($orders, 'total_cost'));
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Стоимость заказов</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .cost-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .cost-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #007bff;
        }
        .cost-header h2 { margin: 0; color: #333; }
        .total-sum {
            font-size: 18px;
            font-weight: bold;
            color: #28a745;
            background: #d4edda;
            padding: 10px 20px;
            border-radius: 6px;
        }
        .cost-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        .cost-table th, .cost-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        .cost-table th {
            background: #f8f9fa;
            color: #495057;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 12px;
        }
        .cost-value {
            font-weight: bold;
            color: #007bff;
            font-size: 16px;
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background: #6c757d;
            color: #fff;
            text-decoration: none;
            border-radius: 4px;
        }
        .back-link:hover { background: #5a6268; }
    </style>
</head>
<body>
    <div class="cost-container">
        <div class="cost-header">
            <h2> Стоимость заказов</h2>
            <div class="total-sum">
                Итого: <?= number_format($total_sum, 2, '.', ' ') ?> ₽
            </div>
        </div>

        <?php if (empty($orders)): ?>
            <p style="text-align:center; color:#6c757d;">Заказы не найдены</p>
        <?php else: ?>
            <table class="cost-table">
                <thead>
                    <tr>
                        <th>№ Заказа</th>
                        <th>Клиент</th>
                        <th>Автомобиль</th>
                        <th>Гос. номер</th>
                        <th>Кол-во позиций</th>
                        <th>Стоимость</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><strong>#<?= $order['order_id'] ?></strong></td>
                            <td><?= htmlspecialchars($order['client_name']) ?></td>
                            <td><?= htmlspecialchars($order['car_model']) ?></td>
                            <td><code><?= htmlspecialchars($order['car_number']) ?></code></td>
                            <td><?= $order['parts_count'] ?> шт.</td>
                            <td class="cost-value">
                                <?= number_format($order['total_cost'], 2, '.', ' ') ?> ₽
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <a href="dashboard.php" class="back-link">← Вернуться в панель</a>
    </div>
</body>
</html>