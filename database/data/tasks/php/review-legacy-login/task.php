<?php

return [
    'title' => 'Код-ревью: вход в старом проекте',
    'level' => 'middle',
    'type' => 'review',
    'minutes' => 25,
    'source' => 'https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html',
    'lesson' => 'security/01-attacks#Пароли',
    'q' => <<<'MD'
Найдите проблемы, расставьте их по важности и предложите исправления.

```php
<?php
session_start();
$db = new PDO('mysql:host=localhost;dbname=shop', 'root', 'root');

$login = $_POST['login'];
$user = $db->query("SELECT * FROM users WHERE login = '$login'")->fetch();

if (!$user) {
    die("Пользователь $login не найден");
}
if ($user['password'] == md5($_POST['password'])) {
    $_SESSION['user'] = $user;
    header('Location: ' . $_GET['back']);
} else {
    echo 'Неверный пароль';
}
```
MD,
    'hints' => ['Какие данные пришли от пользователя и куда они попали?', 'Что будет с хешами вида `0e123…` при сравнении через `==`?', 'Что происходит с id сессии после входа?'],
    'rubric' => [
        ['critical', 'SQL-инъекция: нужен подготовленный запрос'],
        ['critical', '`md5` для паролей: нужны `password_hash` и `password_verify`'],
        ['critical', 'XSS: логин выводится без экранирования'],
        ['middle', 'Открытый редирект через `back`'],
        ['middle', 'Нет `session_regenerate_id(true)` после входа: фиксация сессии'],
        ['middle', 'Разные ответы раскрывают, есть ли такой логин'],
        ['middle', 'Сравнение `==` приводит типы'],
        ['plus', 'Нет ограничения попыток, нет `exit` после редиректа, доступ к базе под root, в сессии лежит вся запись вместе с хешем'],
    ],
    'a' => <<<'MD'
По важности:

1. **Инъекция.** `login = "' OR 1=1 -- "` вернёт чужую запись. `$db->prepare('… WHERE login = ?')`.
2. **Хеширование.** `md5` перебирают миллиардами в секунду, соли нет. `password_hash()` сам добавляет соль и медленный по замыслу. Старые хеши обновляют при следующем удачном входе.
3. **XSS** в тексте ошибки: `htmlspecialchars($login)`, а лучше общий ответ «Неверный логин или пароль».
4. **Открытый редирект.** Разрешать только свои пути.
5. **Фиксация сессии.** После входа — новый id.
6. `==` считает равными строки `0e1…` и `0e2…`: обе похожи на число ноль. Для хешей — `hash_equals()`.

После `header()` скрипт продолжает работать, поэтому нужен `exit`.
MD,
];
