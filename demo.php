<?php
require __DIR__ . '/includes/app.php';
if (!DEMO_MODE) { http_response_code(403); exit('Demo mode is disabled on this deployment.'); }
$role = $_GET['role'] ?? 'intern';
if (!in_array($role, ['intern', 'employer', 'admin'], true)) $role = 'intern';
$u = q1('SELECT * FROM users WHERE email=?', [$role . '@demo.interninsight.app']);
if (!$u) { http_response_code(500); exit('Demo account missing.'); }
login_as($u);
flash('You are exploring as Demo ' . ucfirst($role) . ' — everything is clickable. Register for a real account anytime.');
redirect('/dashboard.php');
