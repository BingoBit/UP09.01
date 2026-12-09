<?php
require __DIR__ . '/config.php';
$u = require_user();
if (role_of($u) !== 'admin') {
    http_response_code(403);
    echo 'Только администратор. <a href="' . htmlspecialchars(home_for($u)) . '">Назад</a>';
    exit;
}

$error = '';
$ok = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'add_group') {
        $number = trim((string)($_POST['number'] ?? ''));
        if ($number === '') {
            $error = 'Номер группы не может быть пустым';
        } else {
            $st = $mysqli->prepare('INSERT INTO groups (number) VALUES (?)');
            $st->bind_param('s', $number);
            if (!$st->execute()) {
                $error = 'Такая группа уже есть';
            } else {
                $ok = 'Группа создана';
            }
        }
    } elseif ($action === 'del_group') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            $error = 'Не выбрана группа';
        } else {
            $st = $mysqli->prepare('DELETE FROM groups WHERE id=?');
            $st->bind_param('i', $id);
            if (!$st->execute()) {
                if ($mysqli->errno === 1451) {
                    $error = 'Нельзя удалить группу: в ней есть студенты или занятия';
                } else {
                    $error = 'Не удалось удалить группу';
                }
            } elseif ($st->affected_rows === 0) {
                $error = 'Группа уже удалена';
            } else {
                $ok = 'Группа удалена';
            }
        }
    } elseif ($action === 'add_user') {
        $login = trim((string)($_POST['login'] ?? ''));
        $last = trim((string)($_POST['last_name'] ?? ''));
        $first = trim((string)($_POST['first_name'] ?? ''));
        $role = (string)($_POST['role'] ?? 'student');
        $groupId = (int)($_POST['group_id'] ?? 0);
        $pass = (string)($_POST['password'] ?? '');
        if ($login === '' || $last === '' || $first === '' || $pass === '') {
            $error = 'Пустая форма не сохраняется';
        } elseif (!in_array($role, ['admin', 'teacher', 'student'], true)) {
            $error = 'Некорректная роль';
        } elseif ($role === 'student' && $groupId <= 0) {
            $error = 'Для студента укажи группу';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            if ($role === 'student') {
                $st = $mysqli->prepare('INSERT INTO users (login,password,role,last_name,first_name,group_id) VALUES (?,?,?,?,?,?)');
                $st->bind_param('sssssi', $login, $hash, $role, $last, $first, $groupId);
            } else {
                $st = $mysqli->prepare('INSERT INTO users (login,password,role,last_name,first_name) VALUES (?,?,?,?,?)');
                $st->bind_param('sssss', $login, $hash, $role, $last, $first);
            }
            if (!$st->execute()) {
                $error = 'Логин уже занят';
            } else {
                $ok = 'Пользователь создан';
            }
        }
    } elseif ($action === 'del_user') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            $error = 'Не выбран пользователь';
        } elseif ($id === (int)$u['id']) {
            $error = 'Нельзя удалить самого себя';
        } else {
            $st = $mysqli->prepare('SELECT id, login, role FROM users WHERE id=? LIMIT 1');
            $st->bind_param('i', $id);
            $st->execute();
            $victim = $st->get_result()->fetch_assoc();
            if (!$victim) {
                $error = 'Пользователь уже удалён';
            } else {
                if ($victim['role'] === 'teacher') {
                    $cnt = $mysqli->prepare('SELECT COUNT(*) c FROM lessons WHERE teacher_id=?');
                    $cnt->bind_param('i', $id);
                    $cnt->execute();
                    if ((int)$cnt->get_result()->fetch_assoc()['c'] > 0) {
                        $error = 'Нельзя удалить преподавателя: за ним закреплены занятия';
                    }
                }
                if ($error === '') {
                    $delA = $mysqli->prepare('DELETE FROM attendance WHERE student_id=?');
                    $delA->bind_param('i', $id);
                    $delA->execute();
                    $delU = $mysqli->prepare('DELETE FROM users WHERE id=?');
                    $delU->bind_param('i', $id);
                    if (!$delU->execute()) {
                        $error = 'Не удалось удалить пользователя';
                    } elseif ($delU->affected_rows > 0) {
                        $ok = 'Пользователь «' . $victim['login'] . '» удалён, войти под ним больше нельзя';
                    } else {
                        $error = 'Пользователь уже удалён';
                    }
                }
            }
        }
    }
}

$groups = $mysqli->query('SELECT * FROM groups ORDER BY number');
$users = $mysqli->query('SELECT u.*, g.number AS gnum FROM users u LEFT JOIN groups g ON g.id=u.group_id ORDER BY u.id');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Админ — группы и пользователи</title>
  <link rel="stylesheet" href="style.css?v=3">
</head>
<body>
<?php render_nav($u); ?>
<h1>Администратор</h1>
<p class="muted">Создание и удаление групп и пользователей</p>
<?php if ($error): ?><p class="err" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<?php if ($ok): ?><p class="ok" role="status"><?= htmlspecialchars($ok) ?></p><?php endif; ?>

<div class="card">
  <h2>Группы</h2>
  <form method="post" aria-label="Создание группы">
    <input type="hidden" name="action" value="add_group">
    <label for="group-number">Номер группы</label>
    <input id="group-number" name="number" placeholder="Например, 4ИСИП-1023" required>
    <button type="submit">Создать группу</button>
  </form>
  <table>
    <tr><th>id</th><th>Номер</th><th></th></tr>
    <?php while ($g = $groups->fetch_assoc()): ?>
    <tr>
      <td><?= (int)$g['id'] ?></td>
      <td><?= htmlspecialchars($g['number']) ?></td>
      <td>
        <form method="post" class="inline" onsubmit="return confirm('Удалить группу?');">
          <input type="hidden" name="action" value="del_group">
          <input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
          <button>Удалить</button>
        </form>
      </td>
    </tr>
    <?php endwhile; ?>
  </table>
</div>

<div class="card">
  <h2>Пользователи</h2>
  <form method="post" aria-label="Создание пользователя">
    <input type="hidden" name="action" value="add_user">
    <label for="user-login">Логин</label>
    <input id="user-login" name="login" required>
    <label for="user-last-name">Фамилия</label>
    <input id="user-last-name" name="last_name" required>
    <label for="user-first-name">Имя</label>
    <input id="user-first-name" name="first_name" required>
    <label for="user-role">Роль</label>
    <select id="user-role" name="role">
      <option value="student">Студент</option>
      <option value="teacher">Преподаватель</option>
      <option value="admin">Администратор</option>
    </select>
    <label for="user-group">Группа (для студента)</label>
    <select id="user-group" name="group_id">
      <option value="0">Не выбрана</option>
      <?php
      $gs = $mysqli->query('SELECT * FROM groups ORDER BY number');
      while ($g = $gs->fetch_assoc()):
      ?>
        <option value="<?= (int)$g['id'] ?>"><?= htmlspecialchars($g['number']) ?></option>
      <?php endwhile; ?>
    </select>
    <label for="user-password">Пароль</label>
    <input id="user-password" name="password" type="password" autocomplete="new-password" required>
    <button type="submit">Добавить</button>
  </form>
  <table>
    <tr><th>id</th><th>Логин</th><th>ФИО</th><th>Роль</th><th>Группа</th><th></th></tr>
    <?php while ($row = $users->fetch_assoc()): ?>
    <tr>
      <td><?= (int)$row['id'] ?></td>
      <td><?= htmlspecialchars($row['login']) ?></td>
      <td><?= htmlspecialchars(display_name($row)) ?></td>
      <td><?= htmlspecialchars(role_of($row)) ?></td>
      <td><?= htmlspecialchars($row['gnum'] ?? '—') ?></td>
      <td>
        <?php if ((int)$row['id'] !== (int)$u['id']): ?>
        <form method="post" class="inline" onsubmit="return confirm('Удалить пользователя?');">
          <input type="hidden" name="action" value="del_user">
          <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
          <button>Удалить</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endwhile; ?>
  </table>
</div>
</body>
</html>