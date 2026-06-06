<?php
session_start();
require 'bd.php';

$message = '';
$is_blocked = false;

// Обработка отправки формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $captcha_valid = isset($_POST['captcha_valid']) && $_POST['captcha_valid'] == 1;

    if (empty($login) || empty($password)) {
        $message = "Поля Логин и Пароль обязательны для заполнения.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE login = ?");
        $stmt->execute([$login]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $message = "Вы ввели неверный логин или пароль. Пожалуйста проверьте ещё раз введенные данные";
        } elseif ($user['is_blocked'] == 1) {
            $message = "Вы заблокированы. Обратитесь к администратору";
            $is_blocked = true;
        } else {
            $password_correct = password_verify($password, $user['password']);
            
            // Проверяем пароль И капчу
            if ($password_correct && $captcha_valid) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_login'] = $user['login'];
    
    // ✅ ДОБАВИТЬ ЭТУ СТРОКУ:
    $_SESSION['auth_message'] = "Вы успешно авторизовались";
    
    // Сбрасываем счетчик неудачных попыток
    $stmt = $pdo->prepare("UPDATE users SET fail_attempts = 0 WHERE id = ?");
    $stmt->execute([$user['id']]);
    
    // Редирект в зависимости от роли
    if ($user['role'] === 'master_receiver') {
        header('Location: dashboard.php');
    } elseif ($user['role'] === 'Auto_mechanic') {
        header('Location: mechanic.php');
    } elseif ($user['role'] === 'Autodiagnostic') {
        header('Location: diagnostic.php');
    } else {
        $message = "Роль пользователя не определена. Обратитесь к администратору.";
    }
    exit;
            } else {
                // Неудача (неверный пароль или капча)
                $new_fails = $user['fail_attempts'] + 1;
                if ($new_fails >= 3) {
                    // Блокируем учетную запись
                    $stmt = $pdo->prepare("UPDATE users SET is_blocked = 1, fail_attempts = ? WHERE id = ?");
                    $stmt->execute([$new_fails, $user['id']]);
                    $message = "Вы заблокированы. Обратитесь к администратору";
                    $is_blocked = true;
                } else {
                    // Увеличиваем счетчик попыток
                    $stmt = $pdo->prepare("UPDATE users SET fail_attempts = ? WHERE id = ?");
                    $stmt->execute([$new_fails, $user['id']]);
                    $message = "Вы ввели неверный логин или пароль. Пожалуйста проверьте ещё раз введенные данные";
                }
            }
        }
    }
}

// Перемешиваем картинки для капчи, чтобы они были в случайном порядке
$captcha_images = [1, 2, 3, 4];
shuffle($captcha_images);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Авторизация</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="login-container">
        <h2>Вход в систему</h2>
        
        <?php if ($message): ?>
            <div class="message <?= $is_blocked ? 'blocked' : 'error' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if (!$is_blocked): ?>
        <form method="POST" action="">
            <div class="form-group">
                <label for="login">Логин:</label>
                <input type="text" id="login" name="login" required>
            </div>
            <div class="form-group">
                <label for="password">Пароль:</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <div class="captcha-container">
                <h3>Капча: Соберите изображение, перетащив фрагменты в правильном порядке (1, 2, 3, 4)</h3>
                <!-- Целевые слоты (2x2 сетка) -->
                <div id="captcha-target">
                    <div class="captcha-row">
                        <div class="captcha-slot" data-slot="1"></div>
                        <div class="captcha-slot" data-slot="2"></div>
                    </div>
                    <div class="captcha-row">
                        <div class="captcha-slot" data-slot="3"></div>
                        <div class="captcha-slot" data-slot="4"></div>
                    </div>
                </div>
                <!-- Исходные картинки (снизу, в рандомном порядке) -->
                <div id="captcha-source">
                    <?php foreach ($captcha_images as $img): ?>
                        <img src="<?= $img ?>.png" class="captcha-piece" draggable="true" data-id="<?= $img ?>" alt="Fragment <?= $img ?>">
                    <?php endforeach; ?>
                </div>
                <input type="hidden" name="captcha_valid" id="captcha_valid" value="0">
            </div>

            <button type="submit" class="btn-login">Войти</button>
        </form>
        <?php endif; ?>
    </div>

    <script>
        let draggedItem = null;

        // События для перетаскиваемых картинок
        document.querySelectorAll('.captcha-piece').forEach(item => {
            item.addEventListener('dragstart', function(e) {
                draggedItem = this;
                setTimeout(() => this.classList.add('hide'), 0);
            });
            item.addEventListener('dragend', function(e) {
                setTimeout(() => this.classList.remove('hide'), 0);
                draggedItem = null;
                checkCaptcha();
            });
        });

        // События для целевых слотов
        document.querySelectorAll('.captcha-slot').forEach(slot => {
            slot.addEventListener('dragover', function(e) {
                e.preventDefault();
                this.classList.add('hovered');
            });
            slot.addEventListener('dragleave', function(e) {
                this.classList.remove('hovered');
            });
            slot.addEventListener('drop', function(e) {
                e.preventDefault();
                this.classList.remove('hovered');
                // Если слот уже занят, возвращаем старую картинку вниз
                if(this.children.length > 0) {
                    document.getElementById('captcha-source').appendChild(this.children[0]);
                }
                this.appendChild(draggedItem);
                checkCaptcha();
            });
        });

        // Возврат картинок в исходную область
        const sourceContainer = document.getElementById('captcha-source');
        sourceContainer.addEventListener('dragover', e => e.preventDefault());
        sourceContainer.addEventListener('drop', function(e) {
            e.preventDefault();
            if(draggedItem) {
                this.appendChild(draggedItem);
                checkCaptcha();
            }
        });

        // Проверка правильности сборки капчи
        function checkCaptcha() {
            let slots = document.querySelectorAll('.captcha-slot');
            let passed = true;
            let filled = 0;
            
            slots.forEach((slot, index) => {
                if(slot.children.length > 0) {
                    filled++;
                    let imgId = slot.children[0].getAttribute('data-id');
                    // Проверяем, что в слоте 1 лежит картинка 1, в слоте 2 - картинка 2 и т.д.
                    if(imgId != (index + 1)) {
                        passed = false;
                    }
                } else {
                    passed = false;
                }
            });
            
            // Если все 4 слота заполнены и порядок верный, капча пройдена
            document.getElementById('captcha_valid').value = (filled === 4 && passed) ? 1 : 0;
        }
    </script>
</body>
</html>