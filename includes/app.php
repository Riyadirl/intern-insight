<?php
// Intern Insight — core bootstrap: config, database, session, auth, helpers.
declare(strict_types=1);

define('APP_NAME', 'Intern Insight');
define('DEMO_MODE', filter_var(getenv('DEMO_MODE') ?: 'true', FILTER_VALIDATE_BOOLEAN));

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                      || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'),
    ]);
    session_start();
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $dsn = getenv('DB_DSN') ?: '';
    if ($dsn !== '') {
        $pdo = new PDO($dsn, getenv('DB_USER') ?: null, getenv('DB_PASS') ?: null);
    } else {
        $path = getenv('DB_PATH') ?: (__DIR__ . '/../data/intern_insight.sqlite');
        if (!is_dir(dirname($path))) mkdir(dirname($path), 0775, true);
        $pdo = new PDO('sqlite:' . $path);
        $pdo->exec('PRAGMA journal_mode=WAL; PRAGMA foreign_keys=ON;');
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    migrate($pdo);
    return $pdo;
}

function migrate(PDO $pdo): void
{
    $sql = [
        "CREATE TABLE IF NOT EXISTS companies (
            id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, industry TEXT,
            location TEXT, website TEXT, about TEXT, color TEXT DEFAULT '#6d28d9',
            rating REAL DEFAULT 4.5)",
        "CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, email TEXT UNIQUE NOT NULL,
            pass_hash TEXT NOT NULL, role TEXT NOT NULL DEFAULT 'intern',
            headline TEXT, location TEXT, bio TEXT, education TEXT, skills TEXT,
            experience TEXT, preferences TEXT, company_id INTEGER REFERENCES companies(id),
            is_demo INTEGER DEFAULT 0, created TEXT DEFAULT CURRENT_TIMESTAMP)",
        "CREATE TABLE IF NOT EXISTS jobs (
            id INTEGER PRIMARY KEY AUTOINCREMENT, company_id INTEGER REFERENCES companies(id),
            employer_id INTEGER REFERENCES users(id), title TEXT NOT NULL, category TEXT,
            location TEXT, type TEXT DEFAULT 'On-site', stipend INTEGER DEFAULT 0,
            skills TEXT, description TEXT, requirements TEXT, deadline TEXT,
            status TEXT DEFAULT 'open', views INTEGER DEFAULT 0,
            created TEXT DEFAULT CURRENT_TIMESTAMP)",
        "CREATE TABLE IF NOT EXISTS applications (
            id INTEGER PRIMARY KEY AUTOINCREMENT, job_id INTEGER REFERENCES jobs(id),
            user_id INTEGER REFERENCES users(id), cover TEXT, status TEXT DEFAULT 'applied',
            quiz_score INTEGER, created TEXT DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(job_id, user_id))",
        "CREATE TABLE IF NOT EXISTS saved_jobs (
            user_id INTEGER, job_id INTEGER, PRIMARY KEY(user_id, job_id))",
        "CREATE TABLE IF NOT EXISTS saved_searches (
            id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, label TEXT, query TEXT)",
        "CREATE TABLE IF NOT EXISTS quizzes (
            id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL, category TEXT,
            description TEXT, duration_min INTEGER DEFAULT 10)",
        "CREATE TABLE IF NOT EXISTS questions (
            id INTEGER PRIMARY KEY AUTOINCREMENT, quiz_id INTEGER REFERENCES quizzes(id),
            question TEXT NOT NULL, options TEXT NOT NULL, correct INTEGER NOT NULL)",
        "CREATE TABLE IF NOT EXISTS quiz_attempts (
            id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, quiz_id INTEGER,
            score INTEGER, total INTEGER, created TEXT DEFAULT CURRENT_TIMESTAMP)",
        "CREATE TABLE IF NOT EXISTS courses (
            id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL, category TEXT,
            level TEXT, lessons INTEGER, duration TEXT, description TEXT,
            instructor TEXT, rating REAL DEFAULT 4.7)",
        "CREATE TABLE IF NOT EXISTS enrollments (
            id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, course_id INTEGER,
            progress INTEGER DEFAULT 0, UNIQUE(user_id, course_id))",
        "CREATE TABLE IF NOT EXISTS lectures (
            id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL, speaker TEXT,
            topic TEXT, starts_at TEXT, description TEXT, seats INTEGER DEFAULT 100)",
        "CREATE TABLE IF NOT EXISTS lecture_enrollments (
            user_id INTEGER, lecture_id INTEGER, PRIMARY KEY(user_id, lecture_id))",
        "CREATE TABLE IF NOT EXISTS articles (
            id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL, category TEXT,
            body TEXT, author TEXT, created TEXT DEFAULT CURRENT_TIMESTAMP)",
        "CREATE TABLE IF NOT EXISTS counseling (
            id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, topic TEXT,
            message TEXT, status TEXT DEFAULT 'pending',
            created TEXT DEFAULT CURRENT_TIMESTAMP)",
        "CREATE TABLE IF NOT EXISTS feedback (
            id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, target_type TEXT,
            target_id INTEGER, rating INTEGER, comment TEXT,
            created TEXT DEFAULT CURRENT_TIMESTAMP)",
        "CREATE TABLE IF NOT EXISTS resumes (
            id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER UNIQUE, title TEXT,
            summary TEXT, education TEXT, experience TEXT, skills TEXT, projects TEXT,
            updated TEXT DEFAULT CURRENT_TIMESTAMP)",
    ];
    foreach ($sql as $s) $pdo->exec($s);

    $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count === 0) {
        require __DIR__ . '/seed.php';
        seed($pdo);
    }
}

// ---------- helpers ----------
function e($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function q(string $sql, array $p = []): array
{
    $st = db()->prepare($sql); $st->execute($p); return $st->fetchAll();
}
function q1(string $sql, array $p = [])
{
    $st = db()->prepare($sql); $st->execute($p);
    $r = $st->fetch(); return $r === false ? null : $r;
}
function run(string $sql, array $p = []): void
{
    $st = db()->prepare($sql); $st->execute($p);
}
function csrf(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf()) . '">';
}
function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(403); exit('Invalid CSRF token.');
    }
}
function flash(string $msg, string $type = 'success'): void
{
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}
function redirect(string $to): void { header('Location: ' . $to); exit; }
function user(): ?array
{
    if (empty($_SESSION['uid'])) return null;
    static $u = false;
    if ($u === false) $u = q1('SELECT * FROM users WHERE id=?', [$_SESSION['uid']]);
    return $u ?: null;
}
function require_login(): array
{
    $u = user();
    if (!$u) { flash('Please log in to continue.', 'error'); redirect('/login.php'); }
    return $u;
}
function require_role(string ...$roles): array
{
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        layout('Access denied');
        echo '<section class="wrap section"><div class="empty"><h2>403 — wrong dashboard</h2>'
           . '<p>This area is for ' . e(implode(' / ', $roles)) . ' accounts. You are signed in as '
           . e($u['role']) . '.</p><a class="btn" href="/dashboard.php">Go to my dashboard</a></div></section>';
        layout_end(); exit;
    }
    return $u;
}
function login_as(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
function initials(string $name): string
{
    $p = preg_split('/\s+/', trim($name));
    return strtoupper(substr($p[0] ?? 'I', 0, 1) . substr($p[1] ?? '', 0, 1));
}
function money(int $n): string { return $n > 0 ? '৳' . number_format($n) . '/mo' : 'Unpaid'; }
function ago(string $ts): string
{
    $d = time() - strtotime($ts);
    if ($d < 3600) return max(1, intdiv($d, 60)) . 'm ago';
    if ($d < 86400) return intdiv($d, 3600) . 'h ago';
    if ($d < 86400 * 30) return intdiv($d, 86400) . 'd ago';
    return date('d M Y', strtotime($ts));
}
function status_pill(string $s): string
{
    $map = ['applied'=>'blue','shortlisted'=>'violet','interview'=>'amber','offered'=>'green',
            'rejected'=>'red','open'=>'green','closed'=>'gray','pending'=>'amber',
            'approved'=>'green','completed'=>'green'];
    return '<span class="pill pill-' . ($map[$s] ?? 'gray') . '">' . e(ucfirst($s)) . '</span>';
}
function excerpt(?string $text, int $len = 160): string
{
    $text = trim((string)$text);
    return strlen($text) > $len ? rtrim(substr($text, 0, $len)) . '…' : $text;
}
function skill_tags(?string $skills): string
{
    if (!$skills) return '';
    $out = '';
    foreach (array_filter(array_map('trim', explode(',', $skills))) as $s)
        $out .= '<span class="tag">' . e($s) . '</span>';
    return $out;
}
