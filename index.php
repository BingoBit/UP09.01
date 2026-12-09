<?php
require __DIR__ . '/config.php';
start_app_session();

if (!empty($_SESSION['user_id']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $u = require_user();
    header('Location: ' . home_for($u));
    exit;
}

$error = '';
$login = '';
$adminCount = (int)($mysqli->query("SELECT COUNT(*) c FROM users WHERE `role`='admin'")->fetch_assoc()['c'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim((string)($_POST['login'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $stmt = $mysqli->prepare('SELECT id, login, password, role FROM users WHERE login = ? LIMIT 1');
    $stmt->bind_param('s', $login);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if ($user && password_verify($pass, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['login'] = $user['login'];
        $_SESSION['role'] = role_of($user);
        header('Location: ' . home_for($user));
        exit;
    }
    $error = 'Неверный логин или пароль';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Учёт посещаемости — вход</title>
  <link rel="stylesheet" href="style.css?v=3">
</head>
<body class="auth">
  <h1>Учёт посещаемости</h1>
  <p class="muted">Вход</p>
  <?php if ($error): ?><p class="err" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
  <form method="post" autocomplete="off">
    <label for="login">Логин</label>
    <input id="login" name="login" value="<?= htmlspecialchars($login) ?>" autocomplete="username" required>
    <label for="password">Пароль</label>
    <input id="password" name="password" type="password" autocomplete="current-password" required>
    <button type="submit">Войти</button>
  </form>
  <p><a href="register.php">Регистрация студента</a></p>
  <?php if ($adminCount === 0): ?><p><a href="setup.php">Первичная настройка администратора</a></p><?php endif; ?>
  <p class="muted">Для проверки используй учебные учётные записи, созданные в локальной базе данных.</p>
  <script src="forms.js?v=2" defer></script>
</body>
</html>
