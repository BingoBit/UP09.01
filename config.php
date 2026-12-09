<?php
if (!extension_loaded('mysqli')) {
    http_response_code(503);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="ru"><meta charset="utf-8"><title>Сервис недоступен</title>'
       . '<body><h1>Сервис временно недоступен</h1><p>Проверьте, что в настройках PHP включено расширение mysqli, затем перезапустите веб-сервер.</p></body></html>';
    exit;
}

mysqli_report(MYSQLI_REPORT_OFF);

$hosts = ['127.0.1.14', 'MariaDB-10.4', '127.0.0.1', 'localhost'];
$mysqli = null;
$lastError = '';
foreach ($hosts as $host) {
    $m = @new mysqli($host, 'root', '');
    if (!$m->connect_error) {
        $mysqli = $m;
        break;
    }
    $lastError = $m->connect_error;
}
if (!$mysqli) {
    // Технические подробности остаются в журнале сервера и не показываются посетителю.
    error_log('Database connection failed: ' . $lastError);
    http_response_code(503);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="ru"><meta charset="utf-8"><title>Сервис недоступен</title>'
       . '<body><h1>Не удалось загрузить данные</h1><p>Сервис временно недоступен. Проверьте запуск MariaDB в Open Server и повторите попытку.</p></body></html>';
    exit;
}

$mysqli->set_charset('utf8mb4');
$mysqli->query('CREATE DATABASE IF NOT EXISTS up_web CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$mysqli->select_db('up_web');

$schemaFile = __DIR__ . '/schema.sql';
if (is_readable($schemaFile)) {
    $sql = file_get_contents($schemaFile);
    if ($sql !== false && trim($sql) !== '') {
        $mysqli->multi_query($sql);
        while ($mysqli->more_results() && $mysqli->next_result()) {
        }
    }
}

$hasName = $mysqli->query("SHOW COLUMNS FROM users LIKE 'name'");
if ($hasName && $hasName->num_rows > 0) {
    $mysqli->query("UPDATE users SET last_name = name WHERE last_name = '' AND name <> ''");
}

// При каждом подключении гарантируем наличие учебных групп.
// Учётные записи создаются через одноразовую настройку setup.php,
// регистрацию студента или импорт учебного seed.sql.
$mysqli->query("INSERT IGNORE INTO groups (number) VALUES ('4ИСИП-1023'), ('4ИСИП-1024')");

function start_app_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        session_start();
    }
}

function role_of(?array $u): string
{
    $r = $u['role'] ?? '';
    return $r === 'user' ? 'student' : $r;
}

function display_name(array $u): string
{
    $n = trim(($u['last_name'] ?? '') . ' ' . ($u['first_name'] ?? ''));
    return $n !== '' ? $n : ($u['login'] ?? '');
}

function status_label(string $s): string
{
    return match ($s) {
        'P' => 'П (присутствовал)',
        'N' => 'Н (отсутствовал)',
        'U' => 'У (уважительная)',
        default => $s,
    };
}

function require_user(): array
{
    start_app_session();
    if (empty($_SESSION['user_id'])) {
        header('Location: index.php');
        exit;
    }
    global $mysqli;
    $id = (int)$_SESSION['user_id'];
    $st = $mysqli->prepare('SELECT * FROM users WHERE id=? LIMIT 1');
    $st->bind_param('i', $id);
    $st->execute();
    $u = $st->get_result()->fetch_assoc();
    if (!$u) {
        header('Location: logout.php');
        exit;
    }
    $u['role'] = role_of($u);
    return $u;
}

function home_for(array $u): string
{
    return match (role_of($u)) {
        'admin' => 'admin.php',
        'teacher' => 'lessons.php',
        default => 'cabinet.php',
    };
}

function render_nav(array $u): void
{
    $r = role_of($u);
    echo '<p class="top">';
    echo htmlspecialchars(display_name($u)) . ' (' . htmlspecialchars($r) . ') · ';
    if ($r === 'admin') {
        echo '<a href="admin.php">Группы и пользователи</a> · <a href="students.php">Студенты</a> · <a href="lessons.php">Занятия</a> · ';
    } elseif ($r === 'teacher') {
        echo '<a href="lessons.php">Занятия</a> · <a href="students.php">Студенты</a> · ';
    } else {
        echo '<a href="cabinet.php">Личный кабинет</a> · <a href="lessons.php">Занятия</a> · ';
    }
    echo '<a href="logout.php">Выйти</a></p>';
    echo '<script src="sort.js?v=2" defer></script>';
    echo '<script src="forms.js?v=2" defer></script>';
}