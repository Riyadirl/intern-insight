<?php
require __DIR__ . '/includes/layout.php';
$u = user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $me = require_role('intern');
    $courseId = (int)($_POST['course_id'] ?? 0);
    if (($_POST['action'] ?? '') === 'progress') {
        $pct = max(0, min(100, (int)($_POST['progress'] ?? 0)));
        run('UPDATE enrollments SET progress=? WHERE user_id=? AND course_id=?',
            [$pct, $me['id'], $courseId]);
        flash($pct >= 100 ? 'Course complete — certificate energy 🎓' : 'Progress saved at ' . $pct . '%.');
    } else {
        run('INSERT OR IGNORE INTO enrollments (user_id,course_id) VALUES (?,?)',
            [$me['id'], $courseId]);
        flash('Enrolled 🎓 Track progress from your dashboard.');
    }
    redirect('/courses.php');
}
$cat = trim($_GET['category'] ?? '');
$courses = $cat
    ? q('SELECT * FROM courses WHERE category=? ORDER BY rating DESC', [$cat])
    : q('SELECT * FROM courses ORDER BY rating DESC');
$cats = array_column(q('SELECT DISTINCT category FROM courses ORDER BY category'), 'category');
$mine = [];
if ($u) foreach (q('SELECT * FROM enrollments WHERE user_id=?', [$u['id']]) as $e)
    $mine[(int)$e['course_id']] = (int)$e['progress'];
$icons = ['Engineering'=>'💻','Data'=>'📊','Design'=>'🎨','Marketing'=>'📣','Career'=>'🚀'];
layout('Courses');
?>
<section class="section-tight"><div class="wrap">
  <span class="eyebrow">Learn &amp; level up</span>
  <h1 style="font-size:2.4rem">Courses that end in <span class="grad-text">portfolio pieces</span></h1>
  <p class="muted" style="max-width:640px">Short, practical, mentor-led. Enroll free,
    track progress, and walk into interviews with proof of work.</p>
  <div class="tabs" style="margin-top:22px">
    <a href="/courses.php" class="<?= $cat === '' ? 'active' : '' ?>">All</a>
    <?php foreach ($cats as $c): ?>
      <a href="/courses.php?category=<?= urlencode($c) ?>" class="<?= $cat === $c ? 'active' : '' ?>"><?= e($c) ?></a>
    <?php endforeach; ?>
  </div>
  <div class="grid grid-3">
    <?php foreach ($courses as $c): $enrolled = array_key_exists((int)$c['id'], $mine); ?>
    <div class="card reveal">
      <span class="feature-icon"><?= $icons[$c['category']] ?? '🎓' ?></span>
      <h3><?= e($c['title']) ?></h3>
      <p class="muted small"><?= e($c['category']) ?> · <?= e($c['level']) ?> ·
        <?= (int)$c['lessons'] ?> lessons · <?= e($c['duration']) ?> · ★ <?= e($c['rating']) ?></p>
      <p class="muted"><?= e($c['description']) ?></p>
      <p class="small">👩‍🏫 <?= e($c['instructor']) ?></p>
      <?php if ($enrolled): ?>
        <div class="progress" style="margin:12px 0"><i style="width:<?= $mine[(int)$c['id']] ?>%"></i></div>
        <form method="post" style="display:flex;gap:9px;align-items:center">
          <?= csrf_field() ?><input type="hidden" name="action" value="progress">
          <input type="hidden" name="course_id" value="<?= (int)$c['id'] ?>">
          <input class="input" type="range" name="progress" min="0" max="100" step="5"
                 value="<?= $mine[(int)$c['id']] ?>" style="flex:1;padding:0">
          <button class="btn btn-ghost btn-sm" type="submit">Save <?= $mine[(int)$c['id']] ?>%</button>
        </form>
      <?php elseif ($u && $u['role'] === 'intern'): ?>
        <form method="post"><?= csrf_field() ?>
          <input type="hidden" name="course_id" value="<?= (int)$c['id'] ?>">
          <button class="btn btn-primary btn-block" type="submit">Enroll free →</button></form>
      <?php elseif (!$u): ?>
        <a class="btn btn-primary btn-block" href="/register.php">Sign up to enroll</a>
        <?php if (DEMO_MODE): ?><a class="btn btn-ghost btn-block" style="margin-top:9px" href="/demo.php?role=intern">▶ Explore as demo intern</a><?php endif; ?>
      <?php else: ?>
        <span class="muted small">Enrollment is for intern accounts.</span>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
</div></section>
<?php layout_end(); ?>
