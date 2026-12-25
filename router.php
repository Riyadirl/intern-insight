<?php
// Router for PHP's built-in server (local + Docker/Render).
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$file = __DIR__ . $path;
if ($path !== '/' && is_file($file)) {
    // never serve includes, data or dotfiles directly
    if (preg_match('#^/(includes|data)/#', $path) || str_contains($path, '/.')) {
        http_response_code(404); exit('Not found');
    }
    return false; // let the built-in server serve it (php files execute)
}
if ($path === '/' || $path === '') { require __DIR__ . '/index.php'; return true; }
http_response_code(404);
require __DIR__ . '/includes/layout.php';
layout('Page not found');
echo '<section class="wrap section"><div class="empty"><span class="big">🧭</span>'
   . '<h2>That page wandered off</h2><p>The link may be old or mistyped.</p>'
   . '<a class="btn btn-primary" href="/">Back to home</a> '
   . '<a class="btn btn-ghost" href="/jobs.php">Browse internships</a></div></section>';
layout_end();
return true;
