<?php
require __DIR__ . '/config.php';
$u = require_user();
$role = role_of($u);
$id = (int)($_GET['id'] ?? $_POST['lesson_id'] ?? 0);

$st = $mysqli->prepare('SELECT l.*, g.number gnum FROM lessons l JOIN groups g ON g.id=l.group_id WHERE l.id=? LIMIT 1');
$st->bind_param('i', $id);
$st->execute();
$lesson = $st->get_result()->fetch_assoc();
if (!$lesson) {
    http_response_code(404);
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8"><title>Не найдено</title><link rel="stylesheet" href="style.css?v=3"></head><body>';
    echo '<p>Занятие не найдено</p><p><a href="lessons.php">К списку занятий</a></p></body></html>';
    exit;
}

if ($role === 'student' && (int)$lesson['group_id'] !== (int)($u['group_id'] ?? 0)) {
    http_response_code(403);
    echo 'Нет доступа к этому занятию. <a href="lessons.php">Назад</a>';
    exit;
}

$canEdit = ($role === 'teacher' && (int)$lesson['teacher_id'] === (int)$u['id']) || $role === 'admin';
$error = '';
$ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canEdit) {
        http_response_code(403);
        $error = 'Нельзя менять чужое занятие';
    } else {
        $statuses = $_POST['status'] ?? [];
        $grades = $_POST['grade'] ?? [];
        if (!is_array($statuses) || !is_array($grades)) {
            $error = 'Некорректные данные формы';
        } else {
            $gidForCheck = (int)$lesson['group_id'];
            // Сначала проверяем весь набор данных. При одной ошибке ничего не записываем.
            $validRows = [];
            $checkStudent = $mysqli->prepare(
                "SELECT id FROM users WHERE id=? AND `role`='student' AND group_id=? LIMIT 1"
            );
            foreach ($statuses as $sid => $status) {
                $sid = filter_var($sid, FILTER_VALIDATE_INT);
                $grade = trim((string)($grades[$sid] ?? ''));
                if (!$sid || !in_array($status, ['P', 'N', 'U'], true)) {
                    $error = 'Некорректный студент или статус отметки';
                    break;
                }
                if ($grade !== '' && !in_array($grade, ['2', '3', '4', '5'], true)) {
                    $error = 'Оценка только 2, 3, 4 или 5';
                    break;
                }
                $checkStudent->bind_param('ii', $sid, $gidForCheck);
                $checkStudent->execute();
                if (!$checkStudent->get_result()->fetch_assoc()) {
                    $error = 'Нельзя поставить отметку студенту из другой группы';
                    break;
                }
                $validRows[] = [(int)$sid, $status, $grade];
            }

            if ($error === '' && count($validRows) === 0) {
                $error = 'Нет отметок для сохранения';
            }

            if ($error === '') {
                $mysqli->begin_transaction();
                try {
                    $up = $mysqli->prepare(
                        'INSERT INTO attendance (lesson_id, student_id, status, grade)
                         VALUES (?,?,?,?)
                         ON DUPLICATE KEY UPDATE status=VALUES(status), grade=VALUES(grade)'
                    );
                    foreach ($validRows as [$sid, $status, $grade]) {
                        $up->bind_param('iiss', $id, $sid, $status, $grade);
                        if (!$up->execute()) {
                            throw new RuntimeException('Не удалось сохранить отметку');
                        }
                    }
                    $mysqli->commit();
                    $ok = 'Отметки сохранены. У каждого студента одна запись на это занятие.';
                } catch (Throwable $e) {
                    $mysqli->rollback();
                    $error = 'Не удалось сохранить отметки. Проверь данные и повтори попытку.';
                }
            }
        }
    }
}

$students = $mysqli->prepare(
    "SELECT u.id, u.login, u.last_name, u.first_name, a.status, a.grade
     FROM users u
     LEFT JOIN attendance a ON a.student_id=u.id AND a.lesson_id=?
     WHERE u.role='student' AND u.group_id=?
     ORDER BY u.last_name, u.first_name"
);
$gid = (int)$lesson['group_id'];
$students->bind_param('ii', $id, $gid);
$students->execute();
$rows = $students->get_result()->fetch_all(MYSQLI_ASSOC);
$teacher = $mysqli->query('SELECT * FROM users WHERE id=' . (int)$lesson['teacher_id'])->fetch_assoc();
$absent = array_values(array_filter($rows, static fn($s) => ($s['status'] ?? '') === 'N'));
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Занятие</title>
  <link rel="stylesheet" href="style.css?v=3">
</head>
<body>
<?php render_nav($u); ?>
<p><a href="lessons.php">← К занятиям</a></p>
<h1><?= htmlspecialchars($lesson['topic']) ?></h1>
<p class="muted">
  Группа <?= htmlspecialchars($lesson['gnum']) ?> ·
  <?= htmlspecialchars($lesson['day']) ?> ·
  преподаватель <?= htmlspecialchars(display_name($teacher ?: [])) ?>
</p>
<?php if ($error): ?><p class="err" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<?php if ($ok): ?><p class="ok" role="status"><?= htmlspecialchars($ok) ?></p><?php endif; ?>

<?php if ($absent): ?>
<div class="card">
  <h2>Отсутствовали</h2>
  <ul>
    <?php foreach ($absent as $s): ?>
      <li class="N"><?= htmlspecialchars(display_name($s)) ?></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<?php if ($canEdit): ?>
<form method="post">
  <input type="hidden" name="lesson_id" value="<?= $id ?>">
  <table>
    <tr><th scope="col">Студент</th><th scope="col">Статус</th><th scope="col">Оценка</th></tr>
    <?php foreach ($rows as $s): ?>
    <tr>
      <td><?= htmlspecialchars(display_name($s)) ?></td>
      <td>
        <label class="visually-hidden" for="status-<?= (int)$s['id'] ?>">Статус для <?= htmlspecialchars(display_name($s)) ?></label>
        <select id="status-<?= (int)$s['id'] ?>" name="status[<?= (int)$s['id'] ?>]">
          <?php $cur = $s['status'] ?: 'P'; ?>
          <option value="P" <?= $cur === 'P' ? 'selected' : '' ?>>П — присутствовал</option>
          <option value="N" <?= $cur === 'N' ? 'selected' : '' ?>>Н — отсутствовал</option>
          <option value="U" <?= $cur === 'U' ? 'selected' : '' ?>>У — уважительная</option>
        </select>
      </td>
      <td>
        <label class="visually-hidden" for="grade-<?= (int)$s['id'] ?>">Оценка от 2 до 5 для <?= htmlspecialchars(display_name($s)) ?></label>
        <input id="grade-<?= (int)$s['id'] ?>" name="grade[<?= (int)$s['id'] ?>]" value="<?= htmlspecialchars((string)$s['grade']) ?>" size="4" inputmode="numeric">
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <button>Сохранить отметки</button>
</form>
<?php else: ?>
<?php if ($role === 'teacher'): ?><p class="err">Это чужое занятие: менять отметки нельзя.</p><?php endif; ?>
<?php if ($role === 'student'): ?><p class="muted">Просмотр. Статусы менять нельзя.</p><?php endif; ?>
<table>
  <tr><th scope="col">Студент</th><th scope="col">Статус</th><th scope="col">Оценка</th></tr>
  <?php foreach ($rows as $s): ?>
  <tr>
    <td><?= htmlspecialchars(display_name($s)) ?></td>
    <td class="<?= htmlspecialchars((string)$s['status']) ?>"><?= $s['status'] ? htmlspecialchars(status_label($s['status'])) : 'нет отметки' ?></td>
    <td><?= htmlspecialchars((string)$s['grade']) ?></td>
  </tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
</body>
</html>