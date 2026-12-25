<?php
// Shared layout: premium shell, navigation, demo banner, toasts.
declare(strict_types=1);
require_once __DIR__ . '/app.php';

function logo_svg(): string
{
    return '<svg width="34" height="34" viewBox="0 0 40 40" fill="none" aria-hidden="true">'
        . '<defs><linearGradient id="lg" x1="0" y1="0" x2="40" y2="40">'
        . '<stop stop-color="#7c3aed"/><stop offset="1" stop-color="#06b6d4"/></linearGradient></defs>'
        . '<rect width="40" height="40" rx="11" fill="url(#lg)"/>'
        . '<path d="M13 27V13h4.4v14H13zm8.2 0V17.6c0-1.5 1-2.6 2.6-2.6s2.8 1.1 2.8 2.9V27h-4.4v-8.2c0-.8-.4-1.3-1.1-1.3-.8 0-1.3.6-1.3 1.5V27h-4.4V13h4.4v1.7c.8-1.2 2.1-2 3.8-2 3 0 5 2 5 5.4V27h-7.4z" fill="#fff" transform="scale(.92) translate(1.6,1.6)"/>'
        . '</svg>';
}

function layout(string $title, string $desc = ''): void
{
    $u = user();
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $nav = function (string $href, string $label) use ($path) {
        $active = ($path === $href) ? ' class="active"' : '';
        return '<a href="' . $href . '"' . $active . '>' . $label . '</a>';
    };
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($title) . ' · ' . APP_NAME . '</title>'
        . '<meta name="description" content="' . e($desc ?: 'Intern Insight — discover internships, prove your skills with quizzes, learn with courses and land your first role.') . '">'
        . '<link rel="icon" href="data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><rect width="40" height="40" rx="11" fill="#7c3aed"/><text x="20" y="27" font-size="19" font-family="Arial" font-weight="bold" fill="white" text-anchor="middle">i</text></svg>') . '">'
        . '<link rel="stylesheet" href="/assets/app.css"></head><body>';

    if (DEMO_MODE) {
        echo '<div class="demo-bar"><span>Live demo — explore instantly, no sign-up needed</span>'
            . '<span class="demo-actions">'
            . '<a href="/demo.php?role=intern">Demo Intern</a>'
            . '<a href="/demo.php?role=employer">Demo Employer</a>'
            . '<a href="/demo.php?role=admin">Demo Admin</a>'
            . '</span></div>';
    }

    echo '<header class="site-header"><div class="wrap header-in">'
        . '<a class="brand" href="/">' . logo_svg()
        . '<span>Intern<strong>Insight</strong></span></a>'
        . '<nav class="main-nav" id="mainNav">'
        . $nav('/jobs.php', 'Internships')
        . $nav('/quizzes.php', 'Skill Quizzes')
        . $nav('/courses.php', 'Courses')
        . $nav('/lectures.php', 'Lectures')
        . $nav('/articles.php', 'Insights')
        . '</nav><div class="header-cta">';
    if ($u) {
        echo '<a class="btn btn-ghost btn-sm" href="/dashboard.php">Dashboard</a>'
            . '<a class="avatar-chip" href="/profile.php" title="' . e($u['name']) . ' ('
            . e($u['role']) . ')">' . e(initials($u['name'])) . '</a>'
            . '<form method="post" action="/logout.php" class="inline">' . csrf_field()
            . '<button class="btn btn-ghost btn-sm" type="submit">Log out</button></form>';
    } else {
        echo '<a class="btn btn-ghost btn-sm" href="/login.php">Log in</a>'
            . '<a class="btn btn-primary btn-sm" href="/register.php">Get started</a>';
    }
    echo '<button class="burger" id="burger" aria-label="Menu">☰</button>'
        . '</div></div></header><main>';

    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash']; unset($_SESSION['flash']);
        echo '<div class="toast toast-' . e($f['type']) . '" role="status">' . e($f['msg']) . '</div>';
    }
}

function layout_end(): void
{
    echo '</main><footer class="site-footer"><div class="wrap footer-grid">'
        . '<div><a class="brand brand-light" href="/">' . logo_svg()
        . '<span>Intern<strong>Insight</strong></span></a>'
        . '<p>Discover internships, prove your skills, and grow into your first role — '
        . 'built for students and the teams who hire them.</p></div>'
        . '<div><h4>Explore</h4><a href="/jobs.php">Internships</a><a href="/quizzes.php">Skill quizzes</a>'
        . '<a href="/courses.php">Courses</a><a href="/lectures.php">Lectures & webinars</a></div>'
        . '<div><h4>For you</h4><a href="/register.php">Create account</a><a href="/login.php">Log in</a>'
        . '<a href="/resume.php">Resume builder</a><a href="/counseling.php">Career counseling</a></div>'
        . '<div><h4>Company</h4><a href="/articles.php">Insights & guides</a>'
        . '<a href="/jobs.php?category=Engineering">Engineering roles</a>'
        . '<a href="/jobs.php?category=Data">Data roles</a></div>'
        . '</div><div class="wrap footer-base"><span>© ' . date('Y') . ' Intern Insight</span>'
        . (DEMO_MODE ? '<span>Demo data resets on redeploy</span>' : '')
        . '</div></footer><script src="/assets/app.js"></script></body></html>';
}

function job_card(array $j, ?array $u = null, array $savedIds = []): string
{
    $saved = in_array((int)$j['id'], $savedIds, true);
    $html = '<article class="card job-card">'
        . '<div class="job-top"><span class="company-logo" style="background:'
        . e($j['color'] ?? '#6d28d9') . '">' . e(initials($j['company'] ?? 'C')) . '</span>'
        . '<div><h3><a href="/job.php?id=' . (int)$j['id'] . '">' . e($j['title']) . '</a></h3>'
        . '<p class="muted">' . e($j['company']) . ' · ★ ' . e($j['rating']) . '</p></div>'
        . '<span class="stipend">' . e(money((int)$j['stipend'])) . '</span></div>'
        . '<div class="meta-row"><span>📍 ' . e($j['location']) . '</span><span>🏢 ' . e($j['type'])
        . '</span><span>🗂 ' . e($j['category']) . '</span><span>⏳ Apply by '
        . e(date('d M', strtotime($j['deadline']))) . '</span></div>'
        . '<div class="tags">' . skill_tags($j['skills']) . '</div>'
        . '<div class="card-actions"><a class="btn btn-primary btn-sm" href="/job.php?id='
        . (int)$j['id'] . '">View & apply</a>';
    if ($u && $u['role'] === 'intern') {
        $html .= '<form method="post" action="/saved.php" class="inline">' . csrf_field()
            . '<input type="hidden" name="job_id" value="' . (int)$j['id'] . '">'
            . '<button class="btn btn-ghost btn-sm" type="submit">'
            . ($saved ? '♥ Saved' : '♡ Save') . '</button></form>';
    }
    return $html . '</div></article>';
}

function stat_card(string $label, $value, string $sub = '', string $icon = '◆'): string
{
    return '<div class="card stat-card"><span class="stat-icon">' . $icon . '</span>'
        . '<div><strong>' . e((string)$value) . '</strong><span>' . e($label) . '</span>'
        . ($sub ? '<small>' . e($sub) . '</small>' : '') . '</div></div>';
}
