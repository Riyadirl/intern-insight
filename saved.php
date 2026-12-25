<?php
require __DIR__ . '/includes/layout.php';
$me = require_role('intern');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $jobId = (int)($_POST['job_id'] ?? 0);
    if (q1('SELECT 1 x FROM saved_jobs WHERE user_id=? AND job_id=?', [$me['id'], $jobId])) {
        run('DELETE FROM saved_jobs WHERE user_id=? AND job_id=?', [$me['id'], $jobId]);
        flash('Removed from saved jobs.');
    } else {
        run('INSERT OR IGNORE INTO saved_jobs (user_id,job_id) VALUES (?,?)', [$me['id'], $jobId]);
        flash('Saved ♥ Find it under Saved jobs.');
    }
    $back = $_SERVER['HTTP_REFERER'] ?? '/saved.php';
    $host = parse_url($back, PHP_URL_HOST);
    redirect($host && $host !== ($_SERVER['HTTP_HOST'] ?? '') ? '/saved.php' : $back);
}
$jobs = q('SELECT j.*, c.name company, c.color, c.rating FROM saved_jobs s
    JOIN jobs j ON j.id=s.job_id JOIN companies c ON c.id=j.company_id
    WHERE s.user_id=? ORDER BY j.deadline', [$me['id']]);
$searches = q('SELECT * FROM saved_searches WHERE user_id=? ORDER BY id DESC', [$me['id']]);
layout('Saved jobs');
?>
<section class="section-tight"><div class="wrap">
  <span class="eyebrow">Your shortlist</span><h1 style="font-size:2.2rem">Saved jobs &amp; searches</h1>
  <?php if ($searches): ?>
    <div class="tabs">
      <?php foreach ($searches as $s): ?>
        <a href="/jobs.php?<?= e($s['query']) ?>">🔖 <?= e($s['label']) ?></a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <?php if (!$jobs): ?>
    <div class="empty"><span class="big">♡</span><h3>Nothing saved yet</h3>
      <p>Tap “Save” on any internship and it will wait for you here.</p>
      <a class="btn btn-primary" href="/jobs.php">Browse internships</a></div>
  <?php else: ?>
    <div class="grid grid-3">
      <?php foreach ($jobs as $j) echo job_card($j, $me, [(int)$j['id']]); ?>
    </div>
  <?php endif; ?>
</div></section>
<?php layout_end(); ?>
