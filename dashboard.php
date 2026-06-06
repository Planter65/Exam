<?php
session_start();
require 'bd.php';

// Проверка авторизации и роли
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'master_receiver') {
    header('Location: index.php');
    exit;
}

$message = '';
$msg_type = '';

// ==========================================
// ОБРАБОТКА POST-ЗАПРОСОВ
// ==========================================

// 1. Добавление нового сотрудника
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_user') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $fio = trim($_POST['fio'] ?? '');
    $role = $_POST['role'] ?? '';
    $allowed_roles = ['master_receiver', 'Auto_mechanic', 'Autodiagnostic'];

    if (empty($login) || empty($password) || empty($fio) || !in_array($role, $allowed_roles)) {
        $message = "Заполните все поля корректно";
        $msg_type = 'error';
    } elseif (!preg_match('/^[А-ЯЁ][а-яё]+\s[А-ЯЁ][а-яё]+\s[А-ЯЁ][а-яё]+$/u', $fio)) {
        $message = "ФИО должно быть в формате: Фамилия Имя Отчество";
        $msg_type = 'error';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE login = ?");
            $stmt->execute([$login]);
            if ($stmt->fetch()) {
                $message = "Пользователь с таким логином уже существует";
                $msg_type = 'error';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("INSERT INTO users (login, password, role, fio, is_blocked, fail_attempts) VALUES (?, ?, ?, ?, 0, 0)");
                $stmt->execute([$login, $hash, $role, $fio]);
                $message = "Сотрудник успешно зарегистрирован";
                $msg_type = 'success';
            }
        } catch (PDOException $e) {
            $message = "Ошибка: " . $e->getMessage();
            $msg_type = 'error';
        }
    }
}

// 2. Удаление сотрудника (замена блока "Уволить/Восстановить")
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_user') {
    $user_id = (int)($_POST['user_id'] ?? 0);
    // Запрещаем удалять самого себя
    if ($user_id > 0 && $user_id != $_SESSION['user_id']) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $message = "Сотрудник удалён из системы";
        $msg_type = 'success';
    } else {
        $message = "Невозможно удалить текущего пользователя";
        $msg_type = 'error';
    }
}

// 3. Редактирование данных сотрудника
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_user') {
    $user_id = (int)($_POST['user_id'] ?? 0);
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $fio = trim($_POST['fio'] ?? '');
    $role = $_POST['role'] ?? '';
    $allowed_roles = ['master_receiver', 'Auto_mechanic', 'Autodiagnostic'];

    if ($user_id > 0 && !empty($login) && !empty($fio) && in_array($role, $allowed_roles)) {
        if (!preg_match('/^[А-ЯЁ][а-яё]+\s[А-ЯЁ][а-яё]+\s[А-ЯЁ][а-яё]+$/u', $fio)) {
            $message = "ФИО должно быть в формате: Фамилия Имя Отчество";
            $msg_type = 'error';
        } else {
            try {
                // Проверка на дубликат логина (исключая текущего редактируемого пользователя)
                $stmt_check = $pdo->prepare("SELECT id FROM users WHERE login = ? AND id != ?");
                $stmt_check->execute([$login, $user_id]);
                if ($stmt_check->fetch()) {
                    $message = "Логин уже занят другим сотрудником";
                    $msg_type = 'error';
                } else {
                    // Если пароль пустой - не меняем его, иначе хешируем новый
                    if (empty($password)) {
                        $stmt = $pdo->prepare("UPDATE users SET login = ?, fio = ?, role = ? WHERE id = ?");
                        $stmt->execute([$login, $fio, $role, $user_id]);
                    } else {
                        $hash = password_hash($password, PASSWORD_BCRYPT);
                        $stmt = $pdo->prepare("UPDATE users SET login = ?, password = ?, fio = ?, role = ? WHERE id = ?");
                        $stmt->execute([$login, $hash, $fio, $role, $user_id]);
                    }
                    $message = "Данные сотрудника успешно обновлены";
                    $msg_type = 'success';
                }
            } catch (PDOException $e) {
                $message = "Ошибка БД: " . $e->getMessage();
                $msg_type = 'error';
            }
        }
    } else {
        $message = "Заполните все обязательные поля корректно";
        $msg_type = 'error';
    }
}

// 4. Создание смены и назначение сотрудников
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_shift') {
    $shift_date = $_POST['shift_date'] ?? '';
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $assigned_users = $_POST['assigned_users'] ?? [];

    if (empty($shift_date) || empty($start_time) || empty($end_time)) {
        $message = "Заполните дату и время смены";
        $msg_type = 'error';
    } elseif (empty($assigned_users) || !is_array($assigned_users)) {
        $message = "Назначьте хотя бы одного сотрудника";
        $msg_type = 'error';
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO shifts (shift_date, start_time, end_time, status) VALUES (?, ?, ?, 'planned')");
            $stmt->execute([$shift_date, $start_time, $end_time]);
            $shift_id = $pdo->lastInsertId();
            
            $stmt_ins = $pdo->prepare("INSERT INTO shift_assignments (shift_id, user_id) VALUES (?, ?)");
            foreach ($assigned_users as $uid) {
                $stmt_ins->execute([$shift_id, (int)$uid]);
            }
            $pdo->commit();
            $message = "Смена №$shift_id успешно создана";
            $msg_type = 'success';
        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = "Ошибка создания смены: " . $e->getMessage();
            $msg_type = 'error';
        }
    }
}

// ==========================================
// ПОЛУЧЕНИЕ ДАННЫХ
// ==========================================

$users = $pdo->query("SELECT id, login, fio, role, is_blocked, fail_attempts FROM users ORDER BY id")->fetchAll();
$workers = $pdo->query("SELECT id, login, fio, role FROM users WHERE role IN ('Auto_mechanic', 'Autodiagnostic') AND is_blocked = 0 ORDER BY fio")->fetchAll();
$shifts = $pdo->query("SELECT s.*,
    (SELECT GROUP_CONCAT(u.fio SEPARATOR ', ') FROM shift_assignments sa JOIN users u ON u.id = sa.user_id WHERE sa.shift_id = s.id) AS assigned_names
    FROM shifts s ORDER BY s.shift_date DESC, s.start_time DESC")->fetchAll();

// Фильтрация заказов
$filter_status = $_GET['status'] ?? '';
$filter_user   = $_GET['user'] ?? '';
$filter_date   = $_GET['date'] ?? '';

$sql = "SELECT o.id, o.description, o.status, o.created_at, c.full_name AS client_name, car.model, car.number_plate, u.fio AS diag_name
        FROM orders o
        JOIN cars car ON o.car_id = car.id
        JOIN clients c ON car.client_id = c.id
        LEFT JOIN users u ON o.user_id = u.id
        WHERE 1=1";
$params = [];
if (!empty($filter_status)) { $sql .= " AND o.status = ?"; $params[] = $filter_status; }
if (!empty($filter_user))   { $sql .= " AND o.user_id = ?"; $params[] = $filter_user; }
if (!empty($filter_date))   { $sql .= " AND DATE(o.created_at) = ?"; $params[] = $filter_date; }
$sql .= " ORDER BY o.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$diagnosts = $pdo->query("SELECT id, fio FROM users WHERE role = 'Autodiagnostic' ORDER BY fio")->fetchAll();

$role_names = [
    'master_receiver' => 'Мастер-приёмщик',
    'Auto_mechanic'   => 'Автомеханик',
    'Autodiagnostic'  => 'Автодиагност',
    'n'               => 'Не указана'
];
$status_names = ['new' => 'Новый', 'process' => 'В работе', 'done' => 'Завершён'];

// Данные для формы редактирования (если открыта)
$edit_user = null;
if (isset($_GET['edit_id'])) {
    $stmt_edit = $pdo->prepare("SELECT id, login, fio, role FROM users WHERE id = ?");
    $stmt_edit->execute([$_GET['edit_id']]);
    $edit_user = $stmt_edit->fetch();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Панель мастера-приёмщика</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dashboard-body">
<header class="topbar">
    <div class="topbar-logo">Автосервис · Мастер-приёмщик</div>
    <div class="topbar-user">
        <span><?= htmlspecialchars($_SESSION['user_login']) ?></span>
        <a href="logout.php" class="btn-logout">Выйти</a>
    </div>
</header>

<main class="dashboard">
    <!-- Уведомления -->
    <?php if ($message): ?>
        <div class="alert <?= $msg_type ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <!-- Форма редактирования (появляется только при ?edit_id=X) -->
    <?php if ($edit_user): ?>
    <section class="card" id="edit_employee" style="border: 2px solid #3b82f6; background: #f8fafc;">
        <h2>✏️ Редактирование: <?= htmlspecialchars($edit_user['login']) ?></h2>
        <form method="POST" class="form-inline">
            <input type="hidden" name="action" value="edit_user">
            <input type="hidden" name="user_id" value="<?= $edit_user['id'] ?>">
            <div class="form-row">
                <input type="text" name="login" value="<?= htmlspecialchars($edit_user['login']) ?>" placeholder="Логин" required>
                <input type="password" name="password" placeholder="Новый пароль (оставьте пустым, если не меняете)">
                <input type="text" name="fio" value="<?= htmlspecialchars($edit_user['fio'] ?? '') ?>" placeholder="ФИО" required>
                <select name="role" required>
                    <option value="">— Роль —</option>
                    <option value="master_receiver" <?= $edit_user['role'] === 'master_receiver' ? 'selected' : '' ?>>Мастер-приёмщик</option>
                    <option value="Auto_mechanic" <?= $edit_user['role'] === 'Auto_mechanic' ? 'selected' : '' ?>>Автомеханик</option>
                    <option value="Autodiagnostic" <?= $edit_user['role'] === 'Autodiagnostic' ? 'selected' : '' ?>>Автодиагност</option>
                </select>
                <button type="submit" class="btn btn-primary">💾 Сохранить</button>
                <a href="dashboard.php" class="btn btn-secondary">❌ Отмена</a>
            </div>
        </form>
    </section>
    <?php endif; ?>

    <!-- ============ ВКЛАДКА: СОТРУДНИКИ ============ -->
    <section class="card" id="employees">
        <h2>👥 Сотрудники</h2>
        <form method="POST" class="form-inline">
            <input type="hidden" name="action" value="add_user">
            <div class="form-row">
                <input type="text" name="login" placeholder="Логин" required>
                <input type="password" name="password" placeholder="Пароль" required>
                <input type="text" name="fio" placeholder="ФИО (Иванов Иван Иванович)" required>
                <select name="role" required>
                    <option value="">— Роль —</option>
                    <option value="master_receiver">Мастер-приёмщик</option>
                    <option value="Auto_mechanic">Автомеханик</option>
                    <option value="Autodiagnostic">Автодиагност</option>
                </select>
                <button type="submit" class="btn btn-primary">➕ Добавить</button>
            </div>
        </form>
        <table class="data-table">
            <thead>
                <tr><th>ID</th><th>Логин</th><th>ФИО</th><th>Роль</th><th>Статус</th><th>Действие</th></tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= $u['id'] ?></td>
                    <td><?= htmlspecialchars($u['login']) ?></td>
                    <td><?= htmlspecialchars($u['fio'] ?? '—') ?></td>
                    <td><?= $role_names[$u['role']] ?? $u['role'] ?></td>
                    <td>
                        <span class="badge <?= $u['is_blocked'] ? 'badge-danger' : 'badge-ok' ?>">
                            <?= $u['is_blocked'] ? 'Заблокирован' : 'Активен' ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                            <a href="?edit_id=<?= $u['id'] ?>" class="btn btn-small btn-primary">✏️ Изменить</a>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Вы уверены, что хотите удалить этого сотрудника? Данные будут утеряны.');">
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn btn-small btn-danger" style="margin-left:5px;">🗑 Удалить</button>
                            </form>
                        <?php else: ?>
                            <span class="muted">— это вы —</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <!-- ============ ВКЛАДКА: СМЕНЫ ============ -->
    <section class="card" id="shifts">
        <h2>📅 Смены</h2>
        <form method="POST" class="form-inline">
            <input type="hidden" name="action" value="create_shift">
            <div class="form-row">
                <input type="date" name="shift_date" required>
                <input type="time" name="start_time" required>
                <input type="time" name="end_time" required>
                <select name="assigned_users[]" multiple required size="1" style="min-width:220px">
                    <?php foreach ($workers as $w): ?>
                        <option value="<?= $w['id'] ?>">
                            <?= htmlspecialchars($w['fio'] ?? $w['login']) ?> (<?= $role_names[$w['role']] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">➕ Создать смену</button>
            </div>
            <small class="hint">Для выбора нескольких сотрудников удерживайте Ctrl (Cmd на Mac)</small>
        </form>
        <table class="data-table">
            <thead>
                <tr><th>ID</th><th>Дата</th><th>Начало</th><th>Конец</th><th>Статус</th><th>Сотрудники</th></tr>
            </thead>
            <tbody>
                <?php foreach ($shifts as $s): ?>
                <tr>
                    <td><?= $s['id'] ?></td>
                    <td><?= date('d.m.Y', strtotime($s['shift_date'])) ?></td>
                    <td><?= substr($s['start_time'],0,5) ?></td>
                    <td><?= substr($s['end_time'],0,5) ?></td>
                    <td><span class="badge badge-info"><?= $s['status'] ?></span></td>
                    <td><?= htmlspecialchars($s['assigned_names'] ?? '—') ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($shifts)): ?>
                    <tr><td colspan="6" class="muted text-center">Смен пока нет</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>

    <a href="orders_cost.php" class="btn btn-primary" style="margin-left:10px;">📊 Посмотреть стоимость заказов</a>

    <!-- ============ ВКЛАДКА: ЗАКАЗЫ ============ -->
    <section class="card" id="orders">
        <h2>📦 Все заказы</h2>
        <form method="GET" class="form-inline filter-form">
            <div class="form-row">
                <select name="status">
                    <option value="">Все статусы</option>
                    <?php foreach ($status_names as $k => $v): ?>
                        <option value="<?= $k ?>" <?= $filter_status===$k?'selected':'' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="user">
                    <option value="">Все диагносты</option>
                    <?php foreach ($diagnosts as $d): ?>
                        <option value="<?= $d['id'] ?>" <?= $filter_user==$d['id']?'selected':'' ?>>
                            <?= htmlspecialchars($d['fio'] ?? $d['id']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="date" name="date" value="<?= htmlspecialchars($filter_date) ?>">
                <button type="submit" class="btn btn-primary">🔍 Фильтр</button>
                <a href="dashboard.php#orders" class="btn btn-secondary">🔄 Сбросить</a>
            </div>
        </form>
        <table class="data-table">
            <thead>
                <tr><th>№</th><th>Дата</th><th>Клиент</th><th>Авто</th><th>Диагност</th><th>Описание</th><th>Статус</th></tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                <tr>
                    <td><?= $o['id'] ?></td>
                    <td><?= date('d.m.Y H:i', strtotime($o['created_at'])) ?></td>
                    <td><?= htmlspecialchars($o['client_name']) ?></td>
                    <td><?= htmlspecialchars($o['model'] . ' ' . $o['number_plate']) ?></td>
                    <td><?= htmlspecialchars($o['diag_name'] ?? '—') ?></td>
                    <td><?= htmlspecialchars(mb_strimwidth($o['description'], 0, 60, '...')) ?></td>
                    <td><span class="badge badge-status-<?= $o['status'] ?>"><?= $status_names[$o['status']] ?? $o['status'] ?></span></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="7" class="muted text-center">Заказы не найдены</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</main>
</body>
</html>