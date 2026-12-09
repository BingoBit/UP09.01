<?php
require __DIR__ . '/config.php';
$u = require_user();
$role = role_of($u);
$id = (int)($_GET['id'] ?? $_POST['lesson_id'] ?? 0);

if (!in_array($role, ['admin', 'teacher'], true) || $id <= 0) {
    http_response_code(403);
    echo 'Нет доступа к редактированию занятия. <a href="lessons.php">К занятиям</a>';
    exit;
}

$load = $mysqli->prepare('SELECT * FROM lessons WHERE id=? LIMIT 1');
$load->bind_param('i', $id);
$load->execute();
$lesson = $load->get_result()->fetch_assoc();
if (!$lesson) {
    http_response_code(404);
    echo 'Занятие не найдено. <a href="lessons.php">К занятиям</a>';
    exit;
}
if ($role === 'teacher' && (int)$lesson['teacher_id'] !== (int)$u['id']) {
    http_response_code(403);
    echo 'Нельзя редактировать чужое занятие. <a href="lessons.php">К занятиям</a>';
    exit;
}

$groupId = (int)$lesson['group_id'];
$day = (string)$lesson['day'];
$topic = (string)$lesson['topic'];
$teacherId = (int)$lesson['teacher_id'];
$error = '';
$ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $groupId = (int)($_POST['group_id'] ?? 0);
    $day = trim((string)($_POST['day'] ?? ''));
    $topic = trim((string)($_POST['topic'] ?? ''));
    if ($role === 'admin') $teacherId = (int)($_POST['teacher_id'] ?? 0);

    $date = DateTime::createFromFormat('!Y-m-d', $day);
    $validDate = $date instanceof DateTime && $date->format('Y-m-d') === $day;

    if ($groupId <= 0 || $day === '' || $topic === '' || $teacherId <= 0) {
        $error = 'Заполни все обязательные поля';
    } elseif (!$validDate) {
        $error = 'Укажи существующую дату в формате ГГГГ-ММ-ДД';
    } elseif (mb_strlen($topic, 'UTF-8') < 3 || mb_strlen($topic, 'UTF-8') > 200) {
        $error = 'Тема должна содержать от 3 до 200 символов';
    } else {
        $g = $mysqli->prepare('SELECT id FROM groups WHERE id=?');
        $g->bind_param('i', $groupId);
        $g->execute();
        $t = $mysqli->prepare("SELECT id FROM users WHERE id=? AND `role`='teacher'");
        $t->bind_param('i', $teacherId);
        $t->execute();
        if (!$g->get_result()->fetch_assoc()) {
            $error = 'Выбранная группа не найдена';
        } elseif (!$t->get_result()->fetch_assoc()) {
            $error = 'Выбранный преподаватель не найден';
        } else {
            $up = $mysqli->prepare('UPDATE lessons SET group_id=?, teacher_id=?, day=?, topic=? WHERE id=?');
            $up->bind_param('iissi', $groupId, $teacherId, $day, $topic, $id);
            if ($up->execute()) {
                $ok = 'Изменения сохранены';
                $load->execute();
                $lesson = $load->get_result()->fetch_assoc();
                $groupId = (int)$lesson['group_id'];
                $day = (string)$lesson['day'];
                $topic = (string)$lesson['topic'];
                $teacherId = (int)$lesson['teacher_id'];
            } else {
                $error = 'Не удалось сохранить изменения';
            }
        }
    }
}

$groups = $mysqli->query('SELECT id, number FROM groups ORDER BY number');
$teachers = $mysqli->query("SELECT id, last_name, first_name FROM users WHERE `role`='teacher' ORDER BY last_name");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Изменение занятия</title>
  <link rel="stylesheet" href="style.css?v=4">
</head>
<body>
<?php render_nav($u); ?>
<h1>Изменение занятия</h1>
<?php if ($error): ?><p class="err"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<?php if ($ok): ?><p class="ok"><?= htmlspecialchars($ok) ?></p><?php endif; ?>
<div class="card">
  <form method="post">
    <input type="hidden" name="lesson_id" value="<?= $id ?>">
    <label>Группа
      <select name="group_id" required>
        <option value="">Выбери группу</option>
        <?php while ($g = $groups->fetch_assoc()): ?>
          <option value="<?= (int)$g['id'] ?>" <?= $groupId === (int)$g['id'] ? 'selected' : '' ?>><?= htmlspecialchars($g['number']) ?></option>
        <?php endwhile; ?>
      </select>
    </label>
    <label>Дата
      <input type="date" name="day" value="<?= htmlspecialchars($day) ?>" required>
    </label>
    <label>Тема занятия
      <input name="topic" value="<?= htmlspecialchars($topic) ?>" minlength="3" maxlength="200" required>
    </label>
    <?php if ($role === 'admin'): ?>
    <label>Преподаватель
      <select name="teacher_id" required>
        <?php while ($t = $teachers->fetch_assoc()): ?>
          <option value="<?= (int)$t['id'] ?>" <?= $teacherId === (int)$t['id'] ? 'selected' : '' ?>><?= htmlspecialchars(display_name($t)) ?></option>
        <?php endwhile; ?>
      </select>
    </label>
    <?php else: ?>
      <p class="muted">Преподаватель: <?= htmlspecialchars(display_name($u)) ?>. Назначение изменить нельзя.</p>
    <?php endif; ?>
    <button type="submit">Сохранить</button>
    <a href="lessons.php">Отмена</a>
  </form>
</div>
</body>
</html>
