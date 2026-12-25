<?php
require __DIR__ . '/includes/layout.php';
$u = user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $me = require_role('intern');
    $lid = (int)($_POST['lecture_id'] ?? 0);
    if (q1('SELECT 1 x FROM lecture_enrollments WHERE user_id=? AND lecture_id=?', [$me['id'], $lid])) {
        run('DELETE FROM lecture_enrollments WHERE user_id=? AND lecture_id=?', [$me['id'], $lid]);
        flash('Seat released.');
    } else {
        run('INSERT OR IGNORE INTO lecture_enrollments (user_id,lecture_id) VALUES (?,?)', [$me['id'], $lid]);
        flash('Seat reserved 🎙 See you at the session.');
    }
    redirect('/lectures.php');
}
$lectures = q('SELECT l.*, (SELECT COUNT(*) FROM lecture_enrollments le WHERE le.lecture_id=l.id) booked
    FROM lectures l ORDER BY l.starts_at');
$mine = $u ? array_column(q('SELECT lecture_id FROM lecture_enrollments WHERE user_id=?', [$u['id']]), 'lecture_id') : [];
layout('Lectures & webinars');
?>
<section class="section-tight"><div class="wrap">
  <span class="eyebrow">Live learning</span>
  <h1 style="font-size:2.4rem">Lectures &amp; webinars with <span class="grad-text">people who hire</span></h1>
  <p class="muted" style="max-width:640px">Free sessions from engineering managers, HR heads
    and designers. Reserve a seat, bring questions.</p>
  <div class="grid grid-2" style="margin-top:26px">
    <?php foreach ($lectures as $l):
      $booked = in_array((int)$l['id'], array_map('intval', $mine), true);
      $left = max(0, (int)$l['seats'] - (int)$l['booked']); ?>
    <div class="card reveal">
      <div style="display:flex;gap:16px">
        <div style="text-align:center;background:var(--grad-soft);border-radius:16px;padding:14px 16px;flex:none;height:fit-content">
          <strong style="font-size:1.5rem;display:block;line-height:1"><?= e(date('d', strtotime($l['starts_at']))) ?></strong>
          <span class="muted small"><?= e(date('M Y', strtotime($l['starts_at']))) ?></span>
        </div>
        <div>
          <span class="pill pill-violet"><?= e($l['topic']) ?></span>
          <h3 style="margin-top:8px"><?= e($l['title']) ?></h3>
          <p class="muted small">🎙 <?= e($l['speaker']) ?><br>
            🕕 <?= e(date('l, h:i A', strtotime($l['starts_at']))) ?> · 🎟 <?= $left ?> seats left</p>
        </div>
      </div>
      <p class="muted" style="margin-top:14px"><?= e($l['description']) ?></p>
      <?php if ($u && $u['role'] === 'intern'): ?>
        <form method="post"><?= csrf_field() ?>
          <input type="hidden" name="lecture_id" value="<?= (int)$l['id'] ?>">
          <button class="btn <?= $booked ? 'btn-ghost' : 'btn-primary' ?>" type="submit">
            <?= $booked ? '✓ Seat reserved — tap to release' : 'Reserve my seat →' ?></button></form>
      <?php elseif (!$u): ?>
        <a class="btn btn-primary" href="/register.php">Sign up to reserve</a>
        <?php if (DEMO_MODE): ?><a class="btn btn-ghost" href="/demo.php?role=intern">▶ Demo intern</a><?php endif; ?>
      <?php else: ?>
        <span class="muted small">Seat reservation is for intern accounts.</span>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
</div></section>
<?php layout_end(); ?>
