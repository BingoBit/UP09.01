<?php
require __DIR__ . '/config.php';
$u = require_user();
if (role_of($u) !== 'student') {
    header('Location: ' . home_for($u));
    exit;
}

$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $last = trim((string)($_POST['last_name'] ?? ''));
    $first = trim((string)($_POST['first_name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['password2'] ?? '');
    if ($last === '' || $first === '') {
        $error = 'Укажи фамилию и имя';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Некорректный email';
    } elseif ($pass !== '' && $pass !== $pass2) {
        $error = 'Пароли не совпадают';
    } else {
        $id = (int)$u['id'];
        if ($pass !== '') {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $st = $mysqli->prepare('UPDATE users SET last_name=?, first_name=?, email=?, password=? WHERE id=?');
            $st->bind_param('ssssi', $last, $first, $email, $hash, $id);
        } else {
            $st = $mysqli->prepare('UPDATE users SET last_name=?, first_name=?, email=? WHERE id=?');
            $st->bind_param('sssi', $last, $first, $email, $id);
        }
        $message = $st->execute() ? 'Данные сохранены' : 'Не удалось сохранить';
        $u = require_user();
    }
}

$gid = (int)($u['group_id'] ?? 0);
$g = $gid ? $mysqli->query('SELECT number FROM groups WHERE id=' . $gid)->fetch_assoc() : null;

$st = $mysqli->prepare(
    "SELECT l.id, l.day, l.topic, a.status, a.grade
     FROM lessons l
     LEFT JOIN attendance a ON a.lesson_id=l.id AND a.student_id=?
     WHERE l.group_id=?
     ORDER BY l.day DESC"
);
$st->bind_param('ii', $u['id'], $gid);
$st->execute();
$lessons = $st->get_result();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Личный кабинет</title>
  <link rel="stylesheet" href="style.css?v=3">
</head>
<body>
<?php render_nav($u); ?>
<h1>Личный кабинет студента</h1>
<p class="muted">Группа: <?= htmlspecialchars($g['number'] ?? 'не указана') ?>. Отметки только просмотр.</p>

<div class="card">
  <h2>Профиль</h2>
  <?php if ($message): ?><p class="ok"><?= htmlspecialchars($message) ?></p><?php endif; ?>
  <?php if ($error): ?><p class="err"><?= htmlspecialchars($error) ?></p><?php endif; ?>
  <form method="post" autocomplete="off">
    <label for="profile-last-name">Фамилия</label>
    <input id="profile-last-name" name="last_name" value="<?= htmlspecialchars($u['last_name']) ?>" required>
    <label for="profile-first-name">Имя</label>
    <input id="profile-first-name" name="first_name" value="<?= htmlspecialchars($u['first_name']) ?>" required>
    <label for="profile-email">Email (необязательно)</label>
    <input id="profile-email" name="email" type="email" value="<?= htmlspecialchars($u['email']) ?>">
    <label for="profile-password">Новый пароль (необязательно)</label>
    <input id="profile-password" name="password" type="password" autocomplete="new-password">
    <label for="profile-password2">Повторите новый пароль</label>
    <input id="profile-password2" name="password2" type="password" autocomplete="new-password">
    <button>Сохранить</button>
  </form>
</div>

<h2>Мои занятия и пропуски</h2>
<table>
  <tr><th scope="col">Дата</th><th scope="col">Тема</th><th scope="col">Статус</th><th scope="col">Оценка</th><th></th></tr>
  <?php while ($row = $lessons->fetch_assoc()): ?>
  <tr>
    <td><?= htmlspecialchars($row['day']) ?></td>
    <td><?= htmlspecialchars($row['topic']) ?></td>
    <td class="<?= htmlspecialchars((string)$row['status']) ?>"><?= $row['status'] ? htmlspecialchars(status_label($row['status'])) : 'нет отметки' ?></td>
    <td><?= htmlspecialchars((string)$row['grade']) ?></td>
    <td><a href="lesson.php?id=<?= (int)$row['id'] ?>">Карточка</a></td>
  </tr>
  <?php endwhile; ?>
</table>
</body>
</html>
