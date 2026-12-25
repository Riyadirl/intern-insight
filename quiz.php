<?php
require __DIR__ . '/includes/layout.php';
$u = require_role('intern');
$id = (int)($_GET['id'] ?? $_POST['quiz_id'] ?? 0);
$quiz = q1('SELECT * FROM quizzes WHERE id=?', [$id]);
if (!$quiz) { http_response_code(404); exit('Quiz not found.'); }
$questions = q('SELECT * FROM questions WHERE quiz_id=? ORDER BY id', [$id]);

$result = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $answers = $_POST['answer'] ?? [];
    $score = 0; $review = [];
    foreach ($questions as $qq) {
        $picked = isset($answers[$qq['id']]) ? (int)$answers[$qq['id']] : -1;
        $ok = $picked === (int)$qq['correct'];
        if ($ok) $score++;
        $review[] = ['q' => $qq, 'picked' => $picked, 'ok' => $ok];
    }
    run('INSERT INTO quiz_attempts (user_id,quiz_id,score,total) VALUES (?,?,?,?)',
        [$u['id'], $id, $score, count($questions)]);
    $result = ['score' => $score, 'total' => count($questions), 'review' => $review];
}
layout($quiz['title']);
?>
<section class="section-tight"><div class="wrap" style="max-width:840px">
  <a href="/quizzes.php" class="muted small">← All quizzes</a>
  <?php if ($result):
    $pct = (int)round($result['score'] / max(1, $result['total']) * 100);
    $msg = $pct >= 85 ? 'Outstanding — employers will notice this score. 🏆'
        : ($pct >= 65 ? 'Strong work! A retake after reviewing misses could push you higher.'
        : ($pct >= 40 ? 'Good start. Review the explanations, then retake to level up.'
        : 'Every expert started somewhere. Study the review below and try again.'));
  ?>
    <div class="card reveal" style="text-align:center;margin:20px 0 24px">
      <span class="eyebrow"><?= e($quiz['title']) ?> · result</span>
      <div class="score-ring" style="--p:<?= $pct ?>"><div>
        <div><strong><?= $pct ?>%</strong><span><?= $result['score'] ?>/<?= $result['total'] ?> correct</span></div>
      </div></div>
      <h2><?= e($msg) ?></h2>
      <p class="muted">Your best <?= e($quiz['category']) ?> score now travels with
        applications in that category.</p>
      <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
        <a class="btn btn-primary" href="/jobs.php?category=<?= urlencode($quiz['category']) ?>">
          Apply to <?= e($quiz['category']) ?> roles →</a>
        <a class="btn btn-ghost" href="/quiz.php?id=<?= $id ?>">Retake quiz</a>
        <a class="btn btn-ghost" href="/quizzes.php">Quiz dashboard</a>
      </div>
    </div>
    <?php foreach ($result['review'] as $i => $r):
      $opts = json_decode($r['q']['options'], true); ?>
      <div class="card quiz-q">
        <h3><?= $i + 1 ?>. <?= e($r['q']['question']) ?>
          <?= $r['ok'] ? '<span class="pill pill-green">Correct</span>'
                       : '<span class="pill pill-red">Review</span>' ?></h3>
        <?php foreach ($opts as $oi => $opt): ?>
          <div class="option <?= $oi === (int)$r['q']['correct'] ? 'correct'
              : ($oi === $r['picked'] ? 'wrong' : '') ?>">
            <?= $oi === (int)$r['q']['correct'] ? '✅' : ($oi === $r['picked'] ? '❌' : '○') ?>
            <?= e($opt) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>

  <?php else: ?>
    <div class="head-row" style="margin:14px 0 8px">
      <div><span class="eyebrow"><?= e($quiz['category']) ?> assessment</span>
        <h1 style="font-size:2.1rem;margin:0"><?= e($quiz['title']) ?></h1>
        <p class="muted"><?= e($quiz['description']) ?> · <?= count($questions) ?> questions ·
          instant feedback · best score counts.</p></div>
      <span class="timer" id="quizTimer" data-seconds="<?= (int)$quiz['duration_min'] * 60 ?>">⏱ <?= (int)$quiz['duration_min'] ?>:00</span>
    </div>
    <form method="post" id="quizForm">
      <?= csrf_field() ?><input type="hidden" name="quiz_id" value="<?= $id ?>">
      <?php foreach ($questions as $i => $qq):
        $opts = json_decode($qq['options'], true); ?>
        <div class="card quiz-q reveal">
          <h3><?= $i + 1 ?>. <?= e($qq['question']) ?></h3>
          <?php foreach ($opts as $oi => $opt): ?>
            <label class="option">
              <input type="radio" name="answer[<?= (int)$qq['id'] ?>]" value="<?= $oi ?>">
              <?= e($opt) ?></label>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
      <button class="btn btn-primary btn-lg btn-block" type="submit">Submit answers →</button>
      <p class="muted small" style="text-align:center;margin-top:10px">
        Timer auto-submits at zero. Unanswered questions count as incorrect.</p>
    </form>
  <?php endif; ?>
</div></section>
<?php layout_end(); ?>
