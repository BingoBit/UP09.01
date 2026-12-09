<?php
require __DIR__ . '/config.php';
start_app_session();
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . home_for(require_user()));
    exit;
}

$groups = $mysqli->query('SELECT id, number FROM groups ORDER BY number');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim((string)($_POST['login'] ?? ''));
    $last = trim((string)($_POST['last_name'] ?? ''));
    $first = trim((string)($_POST['first_name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $groupId = (int)($_POST['group_id'] ?? 0);
    $pass = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['password2'] ?? '');

    if ($login === '' || $pass === '' || $last === '' || $first === '' || $groupId <= 0) {
        $error = 'Заполни все обязательные поля';
    } elseif (strlen($login) < 3) {
        $error = 'Логин минимум 3 символа';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Некорректный email';
    } elseif ($pass !== $pass2) {
        $error = 'Пароли не совпадают';
    } else {
        $g = $mysqli->query('SELECT id FROM groups WHERE id=' . $groupId)->fetch_assoc();
        if (!$g) {
            $error = 'Группа не найдена';
        } else {
            $check = $mysqli->prepare('SELECT id FROM users WHERE login=? LIMIT 1');
            $check->bind_param('s', $login);
            $check->execute();
            if ($check->get_result()->fetch_assoc()) {
                $error = 'Такой логин уже есть';
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $role = 'student';
                $ins = $mysqli->prepare('INSERT INTO users (login,password,role,last_name,first_name,email,group_id) VALUES (?,?,?,?,?,?,?)');
                $ins->bind_param('ssssssi', $login, $hash, $role, $last, $first, $email, $groupId);
                if ($ins->execute()) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int)$mysqli->insert_id;
                    header('Location: cabinet.php');
                    exit;
                }
                $error = 'Не удалось зарегистрировать';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Регистрация студента</title>
  <link rel="stylesheet" href="style.css?v=3">
</head>
<body class="auth">
  <h1>Регистрация студента</h1>
  <?php if ($error): ?><p class="err" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
  <form method="post" autocomplete="off">
    <label for="reg-login">Логин</label>
    <input id="reg-login" name="login" value="<?= htmlspecialchars($login ?? '') ?>" required>
    <label for="reg-last-name">Фамилия</label>
    <input id="reg-last-name" name="last_name" value="<?= htmlspecialchars($last ?? '') ?>" required>
    <label for="reg-first-name">Имя</label>
    <input id="reg-first-name" name="first_name" value="<?= htmlspecialchars($first ?? '') ?>" required>
    <label for="reg-email">Email (необязательно)</label>
    <input id="reg-email" name="email" type="email" value="<?= htmlspecialchars($email ?? '') ?>">
    <label for="reg-group">Учебная группа</label>
    <select id="reg-group" name="group_id" required>
      <option value="">Выберите группу</option>
      <?php while ($g = $groups->fetch_assoc()): ?>
        <option value="<?= (int)$g['id'] ?>" <?= (int)($groupId ?? 0) === (int)$g['id'] ? 'selected' : '' ?>><?= htmlspecialchars($g['number']) ?></option>
      <?php endwhile; ?>
    </select>
    <label for="reg-password">Пароль</label>
    <input id="reg-password" name="password" type="password" autocomplete="new-password" required>
    <label for="reg-password2">Повторите пароль</label>
    <input id="reg-password2" name="password2" type="password" autocomplete="new-password" required>
    <button type="submit">Зарегистрироваться</button>
  </form>
  <p><a href="index.php">Вход</a></p>
  <script src="forms.js?v=1" defer></script>
</body>
</html>
