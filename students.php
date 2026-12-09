<?php
require __DIR__ . '/config.php';
$u = require_user();
if (!in_array(role_of($u), ['admin', 'teacher'], true)) {
    header('Location: cabinet.php');
    exit;
}

$groupId = (int)($_GET['group_id'] ?? 0);
$q = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$per = 10;

$where = "u.role='student'";
$types = '';
$params = [];
if ($groupId > 0) {
    $where .= ' AND u.group_id=?';
    $types .= 'i';
    $params[] = $groupId;
}
if ($q !== '') {
    $where .= ' AND u.last_name LIKE ?';
    $types .= 's';
    $like = '%' . $q . '%';
    $params[] = $like;
}

$countSql = "SELECT COUNT(*) c FROM users u WHERE $where";
$cst = $mysqli->prepare($countSql);
if ($types !== '') {
    $cst->bind_param($types, ...$params);
}
$cst->execute();
$total = (int)$cst->get_result()->fetch_assoc()['c'];
$pages = max(1, (int)ceil($total / $per));
if ($page > $pages) {
    $page = $pages;
}
$offset = ($page - 1) * $per;

$sql = "SELECT u.*, g.number gnum FROM users u LEFT JOIN groups g ON g.id=u.group_id WHERE $where ORDER BY u.last_name, u.first_name LIMIT $per OFFSET $offset";
$st = $mysqli->prepare($sql);
if ($types !== '') {
    $st->bind_param($types, ...$params);
}
$st->execute();
$list = $st->get_result();
$groups = $mysqli->query('SELECT * FROM groups ORDER BY number');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Студенты</title>
  <link rel="stylesheet" href="style.css?v=3">
</head>
<body>
<?php render_nav($u); ?>
<h1>Студенты</h1>
<p class="muted">Фильтр по группе и поиск по фамилии, по 10 записей на странице</p>
<form method="get" aria-label="Поиск студентов">
  <label for="student-group">Учебная группа</label>
  <select id="student-group" name="group_id">
    <option value="0">Все группы</option>
    <?php while ($g = $groups->fetch_assoc()): ?>
      <option value="<?= (int)$g['id'] ?>" <?= $groupId === (int)$g['id'] ? 'selected' : '' ?>><?= htmlspecialchars($g['number']) ?></option>
    <?php endwhile; ?>
  </select>
  <label for="student-last-name">Фамилия</label>
  <input id="student-last-name" name="q" value="<?= htmlspecialchars($q) ?>">
  <button type="submit">Найти</button>
</form>
<?php if ($total === 0): ?>
<p class="card empty-state">Студенты по выбранным условиям не найдены.</p>
<?php else: ?>
<table>
  <tr><th scope="col">Фамилия</th><th scope="col">Имя</th><th scope="col">Логин</th><th scope="col">Группа</th></tr>
  <?php while ($row = $list->fetch_assoc()): ?>
  <tr>
    <td><?= htmlspecialchars($row['last_name']) ?></td>
    <td><?= htmlspecialchars($row['first_name']) ?></td>
    <td><?= htmlspecialchars($row['login']) ?></td>
    <td><?= htmlspecialchars($row['gnum'] ?? '—') ?></td>
  </tr>
  <?php endwhile; ?>
</table>
<?php endif; ?>
<p class="pager">
  <?php for ($i = 1; $i <= $pages; $i++): ?>
    <?php if ($i === $page): ?><b><?= $i ?></b>
    <?php else: ?><a href="?group_id=<?= $groupId ?>&q=<?= urlencode($q) ?>&page=<?= $i ?>"><?= $i ?></a><?php endif; ?>
  <?php endfor; ?>
</p>
</body>
</html>
