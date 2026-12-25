<?php
require __DIR__ . '/includes/layout.php';
$u = user();
$id = (int)($_GET['id'] ?? 0);
$job = q1('SELECT j.*, c.name company, c.color, c.rating, c.industry, c.about company_about,
        c.website FROM jobs j JOIN companies c ON c.id=j.company_id WHERE j.id=?', [$id]);
if (!$job) { http_response_code(404); layout('Not found');
    echo '<section class="wrap section"><div class="empty"><span class="big">🔍</span>'
       . '<h2>That circular is gone</h2><p>It may have closed or been removed.</p>'
       . '<a class="btn btn-primary" href="/jobs.php">Browse open roles</a></div></section>';
    layout_end(); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $me = require_role('intern');
    if (q1('SELECT id FROM applications WHERE job_id=? AND user_id=?', [$id, $me['id']])) {
        flash('You already applied to this role — track it on your dashboard.', 'error');
        redirect('/job.php?id=' . $id);
    }
    // attach best quiz score in this job's category as pre-application assessment signal
    $best = q1('SELECT MAX(CAST(score AS REAL)/total) r FROM quiz_attempts qa
        JOIN quizzes qz ON qz.id=qa.quiz_id WHERE qa.user_id=? AND qz.category=?',
        [$me['id'], $job['category']]);
    $score = ($best && $best['r'] !== null) ? (int)round($best['r'] * 100) : null;
    run('INSERT INTO applications (job_id,user_id,cover,quiz_score) VALUES (?,?,?,?)',
        [$id, $me['id'], trim($_POST['cover'] ?? ''), $score]);
    flash('Application sent to ' . $job['company'] . ' 🎉' .
        ($score !== null ? " Your {$score}% skill score was attached." : ''));
    redirect('/applications.php');
}
run('UPDATE jobs SET views=views+1 WHERE id=?', [$id]);
$applied = $u ? q1('SELECT * FROM applications WHERE job_id=? AND user_id=?', [$id, $u['id']]) : null;
$saved = $u ? (bool)q1('SELECT 1 x FROM saved_jobs WHERE user_id=? AND job_id=?', [$u['id'], $id]) : false;
$reviews = q('SELECT f.*, u.name FROM feedback f JOIN users u ON u.id=f.user_id
    WHERE f.target_type=\'company\' AND f.target_id=? ORDER BY f.id DESC LIMIT 3', [$job['company_id']]);
$similar = q("SELECT j.*, c.name company, c.color, c.rating FROM jobs j
    JOIN companies c ON c.id=j.company_id
    WHERE j.status='open' AND j.category=? AND j.id<>? LIMIT 3", [$job['category'], $id]);
$savedIds = $u ? array_column(q('SELECT job_id FROM saved_jobs WHERE user_id=?', [$u['id']]), 'job_id') : [];
$quizForCat = q1('SELECT * FROM quizzes WHERE category=? LIMIT 1', [$job['category']]);

layout($job['title'] . ' at ' . $job['company']);
?>
<section class="section-tight"><div class="wrap">
  <a href="/jobs.php" class="muted small">← All internships</a>
  <div class="grid" style="grid-template-columns:1.6fr .9fr;gap:24px;margin-top:16px" id="jobGrid">
    <div>
      <div class="card reveal">
        <div class="job-top">
          <span class="company-logo" style="background:<?= e($job['color']) ?>;width:62px;height:62px;font-size:1.3rem"><?= e(initials($job['company'])) ?></span>
          <div><h1 style="font-size:1.9rem;margin-bottom:4px"><?= e($job['title']) ?></h1>
            <p class="muted"><?= e($job['company']) ?> · <?= e($job['industry']) ?> · ★ <?= e($job['rating']) ?></p></div>
          <span class="stipend" style="font-size:1.15rem"><?= e(money((int)$job['stipend'])) ?></span>
        </div>
        <div class="meta-row">
          <span>📍 <?= e($job['location']) ?></span><span>🏢 <?= e($job['type']) ?></span>
          <span>🗂 <?= e($job['category']) ?></span>
          <span>⏳ Apply by <?= e(date('d M Y', strtotime($job['deadline']))) ?></span>
          <span>👁 <?= (int)$job['views'] ?> views</span>
          <?= status_pill($job['status']) ?>
        </div>
        <div class="tags"><?= skill_tags($job['skills']) ?></div>
        <h3 style="margin-top:26px">About the role</h3>
        <p><?= nl2br(e($job['description'])) ?></p>
        <h3>What we're looking for</h3>
        <p><?= nl2br(e($job['requirements'])) ?></p>
        <h3>About <?= e($job['company']) ?></h3>
        <p class="muted"><?= e($job['company_about']) ?>
          <?php if ($job['website']): ?><br><a href="<?= e($job['website']) ?>" target="_blank" rel="noopener"><?= e($job['website']) ?> ↗</a><?php endif; ?></p>
        <?php if ($reviews): ?>
          <h3>Intern feedback</h3>
          <?php foreach ($reviews as $r): ?>
            <p>⭐ <?= (int)$r['rating'] ?>/5 — “<?= e($r['comment']) ?>”
              <span class="muted small">— <?= e($r['name']) ?></span></p>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <?php if ($similar): ?>
        <h2 style="margin:34px 0 18px">Similar roles</h2>
        <div class="grid grid-3"><?php foreach ($similar as $s) echo job_card($s, $u, $savedIds); ?></div>
      <?php endif; ?>
    </div>

    <aside>
      <div class="card reveal reveal-1" style="position:sticky;top:92px">
        <?php if ($applied): ?>
          <span class="eyebrow">Application sent</span>
          <h3>You're in the pipeline 🎉</h3>
          <p class="muted">Current status: <?= status_pill($applied['status']) ?>
            <?php if ($applied['quiz_score'] !== null): ?><br>Attached skill score:
              <strong><?= (int)$applied['quiz_score'] ?>%</strong><?php endif; ?></p>
          <a class="btn btn-primary btn-block" href="/applications.php">Track my application</a>
        <?php elseif ($u && $u['role'] === 'intern'): ?>
          <h3>Apply for this role</h3>
          <?php if ($quizForCat): ?>
            <p class="muted small">💡 Tip: take the
              <a href="/quiz.php?id=<?= (int)$quizForCat['id'] ?>"><?= e($quizForCat['title']) ?></a>
              quiz first — your best score is attached automatically as a
              pre-application assessment.</p>
          <?php endif; ?>
          <form method="post">
            <?= csrf_field() ?>
            <div class="field"><label>Cover note</label>
              <textarea class="input" name="cover" required maxlength="1200"
                placeholder="Why you, why this company, what you'll bring in week one…"></textarea></div>
            <button class="btn btn-primary btn-block btn-lg" type="submit">Send application →</button>
          </form>
          <form method="post" action="/saved.php" style="margin-top:10px">
            <?= csrf_field() ?><input type="hidden" name="job_id" value="<?= $id ?>">
            <button class="btn btn-ghost btn-block" type="submit"><?= $saved ? '♥ Saved for later' : '♡ Save for later' ?></button>
          </form>
        <?php elseif ($u): ?>
          <h3>You're signed in as <?= e($u['role']) ?></h3>
          <p class="muted">Applications are for intern accounts.
            <?php if (DEMO_MODE): ?>Try the <a href="/demo.php?role=intern">demo intern</a> to see the flow.<?php endif; ?></p>
          <a class="btn btn-primary btn-block" href="/dashboard.php">My dashboard</a>
        <?php else: ?>
          <h3>Ready to apply?</h3>
          <p class="muted">Create a free account — your profile, resume and quiz
            scores travel with every application.</p>
          <a class="btn btn-primary btn-block btn-lg" href="/register.php">Create free account</a>
          <a class="btn btn-ghost btn-block" href="/login.php" style="margin-top:10px">Log in</a>
          <?php if (DEMO_MODE): ?>
            <a class="btn btn-ghost btn-block" href="/demo.php?role=intern" style="margin-top:10px">▶ Apply as demo intern</a>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </aside>
  </div>
</div></section>
<style>@media(max-width:900px){#jobGrid{grid-template-columns:1fr!important}}</style>
<?php layout_end(); ?>
