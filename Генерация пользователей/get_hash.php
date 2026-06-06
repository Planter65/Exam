<?php
// Этот файл нужно открыть в браузере один раз
echo "Хеш для 'admin123': " . password_hash('admin123', PASSWORD_BCRYPT) . "<br>";
echo "Хеш для 'user123': " . password_hash('user123', PASSWORD_BCRYPT);
?>