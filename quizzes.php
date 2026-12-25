<?php
require __DIR__ . '/includes/layout.php';
$u = user();
$quizzes = q('SELECT qz.*, (SELECT COUNT(*) FROM questions qq WHERE qq.quiz_id=qz.id) qcount,
    (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.quiz_id=qz.id) attempts FROM quizzes qz ORDER BY qz.id');
$myBest = [];
$history = [];
if ($u) {
    foreach (q('SELECT quiz_id, MAX(CAST(score AS REAL)/total) r, COUNT(*) n
                FROM quiz_attempts WHERE user_id=? GROUP BY quiz_id', [$u['id']]) as $r) {
        $myBest[(int)$r['quiz_id']] = ['pct' => (int)round($r['r'] * 100), 'n' => (int)$r['n']];
    }
    $history = q('SELECT qa.*, qz.title, qz.category FROM quiz_attempts qa
        JOIN quizzes qz ON qz.id=qa.quiz_id WHERE qa.user_id=? ORDER BY qa.id DESC LIMIT 8', [$u['id']]);
}
$icons = ['Engineering' => '💻', 'Data' => '📊', 'Design' => '🎨', 'Marketing' => '📣'];
layout('Skill quizzes');
?>
<section class="section-tight"><div class="wrap">
  <span class="eyebrow">Verified skills</span>
  <h1 style="font-size:2.4rem">Prove it. <span class="grad-text">Don't just claim it.</span></h1>
  <p class="muted" style="max-width:660px">Timed quizzes with instant feedback. Your best
    score in a category is attached to applications in that category as a
    pre-application assessment — employers shortlist with confidence.</p>

  <div class="grid grid-2" style="margin-top:26px">
    <?php foreach ($quizzes as $quiz): $best = $myBest[(int)$quiz['id']] ?? null; ?>
    <div class="card reveal">
      <div style="display:flex;gap:16px;align-items:flex-start">
        <span class="feature-icon" style="margin:0"><?= $icons[$quiz['category']] ?? '⚡' ?></span>
        <div style="flex:1">
          <h3 style="margin-bottom:3px"><?= e($quiz['title']) ?></h3>
          <p class="muted small" style="margin:0"><?= e($quiz['category']) ?> ·
            <?= (int)$quiz['qcount'] ?> questions · ⏱ <?= (int)$quiz['duration_min'] ?> min ·
            <?= (int)$quiz['attempts'] ?> attempts</p>
        </div>
        <?php if ($best): ?>
          <span class="pill pill-violet">Best <?= $best['pct'] ?>%</span>
        <?php endif; ?>
      </div>
      <p class="muted" style="margin-top:14px"><?= e($quiz['description']) ?></p>
      <?php if ($best): ?>
        <div class="progress" style="margin-bottom:16px"><i style="width:<?= $best['pct'] ?>%"></i></div>
      <?php endif; ?>
      <?php if ($u && $u['role'] === 'intern'): ?>
        <a class="btn btn-primary" href="/quiz.php?id=<?= (int)$quiz['id'] ?>">
          <?= $best ? 'Retake to improve' : 'Start quiz' ?> →</a>
      <?php elseif (!$u): ?>
        <a class="btn btn-primary" href="/register.php">Sign up to take quiz</a>
        <?php if (DEMO_MODE): ?><a class="btn btn-ghost" href="/demo.php?role=intern">▶ Try as demo intern</a><?php endif; ?>
      <?php else: ?>
        <span class="muted small">Quizzes are for intern accounts — your applicants' scores
          appear in the <a href="/applications.php">pipeline</a>.</span>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>

  <?php if ($history): ?>
  <div class="card" style="margin-top:26px">
    <h3>Your quiz dashboard</h3>
    <?php
    $byCat = [];
    foreach ($history as $h) {
        $pct = (int)round($h['score'] / max(1, $h['total']) * 100);
        $byCat[$h['category']] = max($byCat[$h['category']] ?? 0, $pct);
    }
    foreach ($byCat as $cat => $pct): ?>
      <div class="bar-row"><span><?= e($cat) ?></span>
        <div class="progress"><i style="width:<?= $pct ?>%"></i></div><b><?= $pct ?>%</b></div>
    <?php endforeach; ?>
    <table class="table" style="margin-top:18px;box-shadow:none">
      <thead><tr><th>Quiz</th><th>Score</th><th>When</th></tr></thead><tbody>
      <?php foreach ($history as $h): ?>
        <tr><td><?= e($h['title']) ?></td>
          <td><strong><?= (int)$h['score'] ?>/<?= (int)$h['total'] ?></strong>
            (<?= (int)round($h['score'] / max(1, $h['total']) * 100) ?>%)</td>
          <td class="muted"><?= e(ago($h['created'])) ?></td></tr>
      <?php endforeach; ?>
      </tbody></table>
  </div>
  <?php endif; ?>
</div></section>
<?php layout_end(); ?>
