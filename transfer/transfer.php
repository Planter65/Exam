<?php
// Адрес запущенного Java-симулятора
define('SIMULATOR_URL', 'http://localhost:4444/TransferSimulator/');
$result = null;
$generatedValue = null;
$type = null;
$isValid = false;
$errorMessage = "";

// Список всех доступных тестов для удобного вывода в форму
$testTypes = [
    'fullName'     => ['label' => 'Проверка ФИО', 'param' => 'fullName', 'mock' => 'Тестовый+Запрос+Иванович'],
    'snils'        => ['label' => 'Проверка СНИЛС', 'param' => 'snils', 'mock' => '112-233-445+95'],
    'inn'          => ['label' => 'Проверка ИНН', 'param' => 'inn', 'mock' => '770101001'],
    'mobilePhone'  => ['label' => 'Проверка Телефона', 'param' => 'mobilePhone', 'mock' => '%2B79991112233'],
    'identityCard' => ['label' => 'Проверка Паспорта', 'param' => 'identityCard', 'mock' => '4508+123456'],
    'email'        => ['label' => 'Проверка Email', 'param' => 'email', 'mock' => 'test@example.com']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? '';
    if (array_key_exists($type, $testTypes)) {
        // 1. Строим URL динамически на основе выбранного типа
        $config = $testTypes[$type];
        $url = SIMULATOR_URL . $type . "?" . $config['param'] . "=" . $config['mock'];
        
        // 2. Делаем запрос к симулятору
        $response = @file_get_contents($url);
        if ($response !== false) {
            $data = json_decode($response, true);
            $generatedValue = $data['value'] ?? 'Неизвестно';
            
            // 3. Логика валидации (Регулярные выражения против "искажений" симулятора)
            switch ($type) {
                case 'fullName':
                    $isValid = preg_match('/^[А-Яа-яЁё\s-]+$/u', $generatedValue);
                    $errorMessage = "ФИО содержит запрещенные символы (цифры, знаки '=', '+', '(' и т.д.).";
                    break;
                case 'snils':
                    $isValid = preg_match('/^\d{3}-\d{3}-\d{3}\s\d{2}$/', $generatedValue);
                    $errorMessage = "Формат СНИЛС нарушен или содержит недопустимые знаки на конце.";
                    break;
                case 'inn':
                    $isValid = preg_match('/^(\d{10}|\d{12})$/', $generatedValue);
                    $errorMessage = "ИНН должен содержать только 10 или 12 цифр без пробелов и спецсимволов.";
                    break;
                case 'mobilePhone':
                    $isValid = preg_match('/^(\+7|8)\d{10}$/', $generatedValue);
                    $errorMessage = "Неверный формат мобильного телефона. Ожидается +7XXXXXXXXXX без лишних знаков.";
                    break;
                case 'identityCard':
                    $isValid = preg_match('/^\d{4}\s\d{6}$/', $generatedValue);
                    $errorMessage = "Формат паспорта нарушен. Должно быть: 4 цифры серии, пробел, 6 цифр номера.";
                    break;
                case 'email':
                    $isValid = filter_var($generatedValue, FILTER_VALIDATE_EMAIL) !== false;
                    $errorMessage = "Строка не является валидным email-адресом.";
                    break;
            }
            $result = true;
        } else {
            $result = false; // Симулятор недоступен
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Комплексный Валидатор Данных | ДЭ</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="background-shapes">
        <div class="shape shape-1"></div>
        <div class="shape shape-2"></div>
    </div>

    <div class="container d-flex align-items-center justify-content-center min-vh-100 py-5">
        <div class="col-md-7 col-lg-6">
            <div class="glass-card">
                <div class="card-header-custom">
                    <h3 class="mb-0">Панель Валидации Данных</h3>
                    <p class="subtitle mb-0">Модуль интеграции и тестирования API</p>
                </div>
                
                <div class="card-body-custom p-4">
                    <form method="POST">
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Выберите тип данных для проверки:</label>
                            <div class="select-wrapper">
                                <select name="type" class="form-select custom-select">
                                    <?php foreach ($testTypes as $key => $values): ?>
                                        <option value="<?= $key ?>" <?= $type === $key ? 'selected' : '' ?>>
                                            <?= $values['label'] ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="select-arrow">▼</div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-validate w-100 fw-bold">
                            <span>Сгенерировать и Проверить</span>
                        </button>
                    </form>

                    <hr class="divider">

                    <?php if ($result === true): ?>
                        <div class="result-box mb-4">
                            <span class="result-label">Получено от TransferSimulator:</span>
                            <span class="result-value"><?= htmlspecialchars($generatedValue) ?></span>
                        </div>

                        <?php if ($isValid): ?>
                            <div class="alert-custom alert-success-custom">
                                <div class="alert-icon">✔</div>
                                <div class="alert-content">
                                    <h5 class="alert-title">Данные корректны!</h5>
                                    <p class="alert-text">Строка успешно прошла валидацию и соответствует стандартам.</p>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="alert-custom alert-danger-custom">
                                <div class="alert-icon">❌</div>
                                <div class="alert-content">
                                    <h5 class="alert-title">Ошибка Валидации!</h5>
                                    <p class="alert-text"><?= $errorMessage ?></p>
                </div>
                            </div>
                        <?php endif; ?>

                    <?php elseif ($result === false): ?>
                        <div class="alert-custom alert-warning-custom">
                            <div class="alert-icon">⚠️</div>
                            <div class="alert-content">
                                <h5 class="alert-title">Симулятор недоступен</h5>
                                <p class="alert-text">Проверьте, запущена ли Java-программа в фоне на порту 4444.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="card-footer-custom">
                    <small>Работает в связке с Ktor API (порт 4444)</small>
                </div>
            </div>
        </div>
    </div>
</body>
</html>