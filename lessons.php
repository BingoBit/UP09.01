<?php
require __DIR__ . '/config.php';
$u = require_user();
$role = role_of($u);

$error = '';
$ok = '';
$formGroupId = 0;
$formDay = '';
$formTopic = '';
$formTeacherId = 0;

function lesson_date_is_valid(string $day): bool {
    $d = DateTime::createFromFormat('!Y-m-d', $day);
    return $d instanceof DateTime && $d->format('Y-m-d') === $day;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? 'create');

    if ($action === 'delete') {
        $id = (int)($_POST['lesson_id'] ?? 0);
        if (!in_array($role, ['admin', 'teacher'], true) || $id <= 0) {
            http_response_code(403);
            $error = 'Недостаточно прав для удаления занятия';
        } else {
            $check = $mysqli->prepare('SELECT id, teacher_id, topic FROM lessons WHERE id=? LIMIT 1');
            $check->bind_param('i', $id);
            $check->execute();
            $target = $check->get_result()->fetch_assoc();
            if (!$target) {
                $error = 'Занятие уже удалено или не найдено';
            } elseif ($role === 'teacher' && (int)$target['teacher_id'] !== (int)$u['id']) {
                http_response_code(403);
                $error = 'Нельзя удалить чужое занятие';
            } else {
                $del = $mysqli->prepare('DELETE FROM lessons WHERE id=?');
                $del->bind_param('i', $id);
                if ($del->execute() && $del->affected_rows === 1) {
                    $ok = 'Занятие удалено. Связанные отметки удалены вместе с ним.';
                } else {
                    $error = 'Не удалось удалить занятие';
                }
            }
        }
    } elseif ($action === 'create' && in_array($role, ['admin', 'teacher'], true)) {
        $groupId = (int)($_POST['group_id'] ?? 0);
        $day = trim((string)($_POST['day'] ?? ''));
        $topic = trim((string)($_POST['topic'] ?? ''));
        $teacherId = $role === 'teacher' ? (int)$u['id'] : (int)($_POST['teacher_id'] ?? 0);
        $formGroupId = $groupId;
        $formDay = $day;
        $formTopic = $topic;
        $formTeacherId = $teacherId;

        if ($groupId <= 0 || $day === '' || $topic === '' || $teacherId <= 0) {
            $error = 'Заполни группу, дату, тему и преподавателя';
        } elseif (!lesson_date_is_valid($day)) {
            $error = 'Укажи существующую дату в формате ГГГГ-ММ-ДД';
        } elseif (mb_strlen($topic, 'UTF-8') < 3 || mb_strlen($topic, 'UTF-8') > 200) {
            $error = 'Тема должна содержать от 3 до 200 символов';
        } else {
            // ID уже приведены к целым числам. Проверяем связанные записи
            // обычными запросами, чтобы не вызывать bind_param() у неудачного prepare().
            $groupResult = $mysqli->query(
                'SELECT id FROM `groups` WHERE id=' . $groupId . ' LIMIT 1'
            );
            if (!$groupResult) {
                error_log('lessons.php: group lookup failed: ' . $mysqli->error);
                $error = 'Не удалось проверить выбранную группу. Проверьте таблицу групп в базе данных.';
            } elseif (!$groupResult->fetch_assoc()) {
                $error = 'Выбранная группа не найдена';
            }

            if ($error === '') {
                // Проверяем, что выбранная учётная запись действительно преподаватель.
                // В запрос попадает только числовой ID, полученный через приведение к int.
                $teacherResult = $mysqli->query(
                    "SELECT id FROM users WHERE id=" . $teacherId . " AND `role`='teacher' LIMIT 1"
                );
                if (!$teacherResult) {
                    error_log('lessons.php: teacher lookup failed: ' . $mysqli->error);
                    $error = 'Не удалось проверить преподавателя. Проверьте таблицу пользователей в базе данных.';
                } elseif (!$teacherResult->fetch_assoc()) {
                    $error = 'Выбранный пользователь не является преподавателем';
                }
            }

            if ($error === '') {
                $insert = $mysqli->prepare('INSERT INTO lessons (group_id, teacher_id, day, topic) VALUES (?,?,?,?)');
                if (!$insert) {
                    error_log('lessons.php: insert prepare failed: ' . $mysqli->error);
                    $error = 'Не удалось подготовить сохранение занятия. Проверьте базу данных.';
                } else {
                    $insert->bind_param('iiss', $groupId, $teacherId, $day, $topic);
                    if ($insert->execute()) {
                        $ok = 'Занятие создано';
                    } else {
                        error_log('lessons.php: insert execute failed: ' . $insert->error);
                        $error = 'Не удалось сохранить занятие. Проверьте введённые данные.';
                    }
                    $insert->close();
                }
            }
        }
    } elseif ($action !== 'delete') {
        http_response_code(403);
        $error = 'Недостаточно прав для этого действия';
    }
}

$dateFilter = trim((string)($_GET['day'] ?? ''));
$sql = 'SELECT l.*, g.number gnum, u.last_name, u.first_name, u.login
        FROM lessons l
        JOIN groups g ON g.id=l.group_id
        JOIN users u ON u.id=l.teacher_id';
$where = [];
$types = '';
$params = [];
if ($role === 'student') {
    $where[] = 'l.group_id=?';
    $types .= 'i';
    $params[] = (int)($u['group_id'] ?? 0);
}
if ($dateFilter !== '') {
    if (!lesson_date_is_valid($dateFilter)) {
        $error = $error ?: 'Некорректная дата фильтра';
        $dateFilter = '';
    } else {
        $where[] = 'l.day=?';
        $types .= 's';
        $params[] = $dateFilter;
    }
}
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY l.day DESC, l.id DESC';
$st = $mysqli->prepare($sql);
if ($types !== '') $st->bind_param($types, ...$params);
$st->execute();
$lessons = $st->get_result();
$groups = $mysqli->query('SELECT * FROM groups ORDER BY number');
$teachers = $mysqli->query("SELECT id, last_name, first_name, login FROM users WHERE `role`='teacher' ORDER BY last_name");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Занятия</title>
  <link rel="stylesheet" href="style.css?v=4">
</head>
<body>
<?php render_nav($u); ?>
<h1>Занятия</h1>
<?php if ($role === 'student'): ?>
<p class="muted">Только занятия своей группы. Можно отфильтровать по дате.</p>
<?php endif; ?>
<?php if ($error): ?><p class="err" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<?php if ($ok): ?><p class="ok" role="status"><?= htmlspecialchars($ok) ?></p><?php endif; ?>

<form method="get" aria-label="Фильтр занятий по дате">
  <label for="filter-day">Дата</label>
  <input id="filter-day" type="date" name="day" value="<?= htmlspecialchars($dateFilter) ?>">
  <button type="submit">Показать</button>
  <?php if ($dateFilter !== ''): ?><a href="lessons.php">Сбросить дату</a><?php endif; ?>
</form>

<?php if (in_array($role, ['admin', 'teacher'], true)): ?>
<div class="card">
  <h2>Новое занятие</h2>
  <form method="post" aria-label="Создание занятия">
    <input type="hidden" name="action" value="create">
    <label for="new-group">Группа</label>
    <select id="new-group" name="group_id" required>
      <option value="">Выберите группу</option>
      <?php while ($g = $groups->fetch_assoc()): ?>
        <option value="<?= (int)$g['id'] ?>" <?= $formGroupId === (int)$g['id'] ? 'selected' : '' ?>><?= htmlspecialchars($g['number']) ?></option>
      <?php endwhile; ?>
    </select>
    <label for="new-day">Дата занятия</label>
    <input id="new-day" type="date" name="day" value="<?= htmlspecialchars($formDay) ?>" required>
    <label for="new-topic">Тема занятия (от 3 до 200 символов)</label>
    <input id="new-topic" name="topic" value="<?= htmlspecialchars($formTopic) ?>" minlength="3" maxlength="200" required>
    <?php if ($role === 'admin'): ?>
      <label for="new-teacher">Преподаватель</label>
      <select id="new-teacher" name="teacher_id" required>
        <option value="">Выберите преподавателя</option>
        <?php while ($t = $teachers->fetch_assoc()): ?>
          <option value="<?= (int)$t['id'] ?>" <?= $formTeacherId === (int)$t['id'] ? 'selected' : '' ?>><?= htmlspecialchars(display_name($t)) ?></option>
        <?php endwhile; ?>
      </select>
    <?php endif; ?>
    <button type="submit">Создать</button>
  </form>
</div>
<?php endif; ?>

<?php if ($lessons->num_rows === 0): ?>
<div class="card empty-state"><p>Занятий на эту дату нет</p><p class="muted">Можно сбросить дату или создать занятие, если у тебя есть права.</p></div>
<?php else: ?>
<table>
  <tr><th scope="col">Дата</th><th scope="col">Группа</th><th scope="col">Тема</th><th scope="col">Преподаватель</th><th scope="col">Действия</th></tr>
  <?php while ($row = $lessons->fetch_assoc()): ?>
  <?php $canManage = $role === 'admin' || ($role === 'teacher' && (int)$row['teacher_id'] === (int)$u['id']); ?>
  <tr>
    <td><?= htmlspecialchars($row['day']) ?></td>
    <td><?= htmlspecialchars($row['gnum']) ?></td>
    <td><?= htmlspecialchars($row['topic']) ?></td>
    <td><?= htmlspecialchars(display_name($row)) ?></td>
    <td>
      <a href="lesson.php?id=<?= (int)$row['id'] ?>">Открыть</a>
      <?php if ($canManage): ?>
        · <a href="edit_lesson.php?id=<?= (int)$row['id'] ?>">Изменить</a>
        · <form method="post" class="inline" onsubmit="return confirm('Удалить занятие и связанные отметки?');">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="lesson_id" value="<?= (int)$row['id'] ?>">
            <button type="submit">Удалить</button>
          </form>
      <?php endif; ?>
    </td>
  </tr>
  <?php endwhile; ?>
</table>
<?php endif; ?>
</body>
</html>
