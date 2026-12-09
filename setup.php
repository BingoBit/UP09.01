<?php
require __DIR__ . '/config.php';
start_app_session();
$count = (int)($mysqli->query("SELECT COUNT(*) c FROM users WHERE `role`='admin'")->fetch_assoc()['c'] ?? 0);
if ($count > 0) {
    header('Location: index.php');
    exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim((string)($_POST['login'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['password2'] ?? '');
    if ($login === '' || strlen($login) < 3) {
        $error = 'Логин должен содержать не менее 3 символов';
    } elseif (strlen($pass) < 10) {
        $error = 'Пароль должен содержать не менее 10 символов';
    } elseif ($pass !== $pass2) {
        $error = 'Пароли не совпадают';
    } else {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $role = 'admin';
        $last = 'Администратор';
        $first = 'Системы';
        $st = $mysqli->prepare('INSERT INTO users (login,password,role,last_name,first_name) VALUES (?,?,?,?,?)');
        $st->bind_param('sssss', $login, $hash, $role, $last, $first);
        if ($st->execute()) {
            header('Location: index.php');
            exit;
        }
        $error = 'Не удалось создать администратора. Возможно, логин уже занят.';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Первичная настройка</title>
  <link rel="stylesheet" href="style.css?v=4">
</head>
<body class="auth">
  <h1>Первичная настройка</h1>
  <p class="muted">Создай первую учётную запись администратора. После её создания эта страница станет недоступна.</p>
  <?php if ($error): ?><p class="err" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
  <form method="post" autocomplete="off">
    <label for="setup-login">Логин администратора</label>
    <input id="setup-login" name="login" minlength="3" required>
    <label for="setup-password">Пароль (не менее 10 символов)</label>
    <input id="setup-password" name="password" type="password" minlength="10" autocomplete="new-password" required>
    <label for="setup-password2">Повторите пароль</label>
    <input id="setup-password2" name="password2" type="password" autocomplete="new-password" required>
    <button type="submit">Создать администратора</button>
  </form>
  <p><a href="index.php">Ко входу</a></p>
</body>
</html>
