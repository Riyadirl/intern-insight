<?php
require __DIR__ . '/includes/layout.php';
$u = require_login();
layout('Dashboard');
$first = explode(' ', $u['name'])[0];
?>
<section class="section-tight"><div class="wrap">
<?php if ($u['role'] === 'intern'):
    $apps = q('SELECT a.*, j.title, c.name company, c.color FROM applications a
        JOIN jobs j ON j.id=a.job_id JOIN companies c ON c.id=j.company_id
        WHERE a.user_id=? ORDER BY a.id DESC', [$u['id']]);
    $attempts = q('SELECT qa.*, qz.title, qz.category FROM quiz_attempts qa
        JOIN quizzes qz ON qz.id=qa.quiz_id WHERE qa.user_id=? ORDER BY qa.id DESC', [$u['id']]);
    $enrolled = q('SELECT e.progress, c.* FROM enrollments e JOIN courses c ON c.id=e.course_id
        WHERE e.user_id=?', [$u['id']]);
    $saved = q1('SELECT COUNT(*) c FROM saved_jobs WHERE user_id=?', [$u['id']])['c'];
    $searches = q('SELECT * FROM saved_searches WHERE user_id=? ORDER BY id DESC LIMIT 5', [$u['id']]);
    $bestByCat = [];
    foreach ($attempts as $a) {
        $pct = (int)round($a['score'] / max(1, $a['total']) * 100);
        $bestByCat[$a['category']] = max($bestByCat[$a['category']] ?? 0, $pct);
    }
    $profileDone = 0;
    foreach (['headline','bio','education','skills','experience','preferences'] as $f)
        if (!empty($u[$f])) $profileDone++;
    $profilePct = (int)round($profileDone / 6 * 100);
?>
  <div class="dash-head">
    <div><span class="eyebrow">Intern dashboard</span>
      <h1 style="font-size:2.2rem;margin:0">Assalamu alaikum, <?= e($first) ?> 👋</h1>
      <p class="muted"><?= e($u['headline'] ?: 'Complete your profile to stand out.') ?></p></div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <a class="btn btn-ghost" href="/saved.php">♡ Saved (<?= (int)$saved ?>)</a>
      <a class="btn btn-ghost" href="/resume.php">📄 Resume</a>
      <a class="btn btn-primary" href="/jobs.php">Find internships →</a>
    </div>
  </div>
  <div class="grid grid-4">
    <?= stat_card('Applications sent', count($apps), '', '📨') ?>
    <?= stat_card('Interviews', count(array_filter($apps, fn($a) => $a['status'] === 'interview')), 'keep going!', '🎤') ?>
    <?= stat_card('Quizzes taken', count($attempts), $bestByCat ? 'best ' . max($bestByCat) . '%' : 'take your first', '⚡') ?>
    <?= stat_card('Profile strength', $profilePct . '%', $profilePct < 100 ? 'finish it to rank higher' : 'looking sharp', '✨') ?>
  </div>

  <div class="grid grid-2" style="margin-top:22px">
    <div class="card">
      <div class="head-row"><h3>Application pipeline</h3>
        <a href="/applications.php" class="small"><strong>View all →</strong></a></div>
      <?php if (!$apps): ?><p class="muted">No applications yet.
        <a href="/jobs.php">Browse roles</a> and send your first.</p><?php endif; ?>
      <?php foreach (array_slice($apps, 0, 5) as $a):
        $stage = ['applied'=>1,'shortlisted'=>2,'interview'=>3,'offered'=>4,'rejected'=>1][$a['status']] ?? 1; ?>
        <div style="display:flex;gap:12px;align-items:center;padding:11px 0;border-bottom:1px solid var(--line)">
          <span class="company-logo" style="background:<?= e($a['color']) ?>;width:42px;height:42px"><?= e(initials($a['company'])) ?></span>
          <div style="flex:1;min-width:0"><strong><?= e($a['title']) ?></strong>
            <div class="muted small"><?= e($a['company']) ?> · <?= e(ago($a['created'])) ?></div>
            <div class="pipeline" style="margin-top:5px">
              <?php for ($i = 1; $i <= 4; $i++): ?><i class="<?= $i <= $stage && $a['status'] !== 'rejected' ? 'on' : '' ?>"></i><?php endfor; ?>
            </div></div>
          <?= status_pill($a['status']) ?>
        </div>
      <?php endforeach; ?>
      <?php if ($searches): ?>
        <h3 style="margin-top:20px">Saved searches</h3>
        <div class="tabs" style="margin:0">
          <?php foreach ($searches as $s): ?><a href="/jobs.php?<?= e($s['query']) ?>">🔖 <?= e($s['label']) ?></a><?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div>
      <div class="card" style="margin-bottom:22px">
        <div class="head-row"><h3>Skill strengths</h3>
          <a href="/quizzes.php" class="small"><strong>Take a quiz →</strong></a></div>
        <?php if (!$bestByCat): ?><p class="muted">No quiz scores yet — employers see your
          best score on every application. Ten minutes can change your shortlist odds.</p><?php endif; ?>
        <?php foreach ($bestByCat as $cat => $pct): ?>
          <div class="bar-row"><span><?= e($cat) ?></span>
            <div class="progress"><i style="width:<?= $pct ?>%"></i></div><b><?= $pct ?>%</b></div>
        <?php endforeach; ?>
      </div>
      <div class="card">
        <div class="head-row"><h3>My courses</h3>
          <a href="/courses.php" class="small"><strong>Catalog →</strong></a></div>
        <?php if (!$enrolled): ?><p class="muted">Not enrolled in anything yet.</p><?php endif; ?>
        <?php foreach ($enrolled as $c): ?>
          <div style="margin-bottom:14px"><strong><?= e($c['title']) ?></strong>
            <span class="muted small">· <?= (int)$c['progress'] ?>% complete</span>
            <div class="progress" style="margin-top:6px"><i style="width:<?= (int)$c['progress'] ?>%"></i></div></div>
        <?php endforeach; ?>
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:8px">
          <a class="btn btn-ghost btn-sm" href="/lectures.php">🎙 Lectures</a>
          <a class="btn btn-ghost btn-sm" href="/counseling.php">🧭 Career counseling</a>
          <a class="btn btn-ghost btn-sm" href="/profile.php">✏️ Edit profile</a>
        </div>
      </div>
    </div>
  </div>

<?php elseif ($u['role'] === 'employer'):
    $company = $u['company_id'] ? q1('SELECT * FROM companies WHERE id=?', [$u['company_id']]) : null;
    $myJobs = q('SELECT j.*, (SELECT COUNT(*) FROM applications a WHERE a.job_id=j.id) apps
        FROM jobs j WHERE j.employer_id=? ORDER BY j.id DESC', [$u['id']]);
    $totalApps = array_sum(array_column($myJobs, 'apps'));
    $pipeline = q('SELECT a.status, COUNT(*) c FROM applications a JOIN jobs j ON j.id=a.job_id
        WHERE j.employer_id=? GROUP BY a.status', [$u['id']]);
    $recent = q('SELECT a.*, j.title, u.name intern, u.headline FROM applications a
        JOIN jobs j ON j.id=a.job_id JOIN users u ON u.id=a.user_id
        WHERE j.employer_id=? ORDER BY a.id DESC LIMIT 6', [$u['id']]);
?>
  <div class="dash-head">
    <div><span class="eyebrow">Employer dashboard</span>
      <h1 style="font-size:2.2rem;margin:0"><?= e($company['name'] ?? $u['name']) ?></h1>
      <p class="muted">Hiring pipeline, circulars and applicant quality — at a glance.</p></div>
    <a class="btn btn-primary btn-lg" href="/post-job.php">＋ Post internship circular</a>
  </div>
  <div class="grid grid-4">
    <?= stat_card('Live circulars', count(array_filter($myJobs, fn($j) => $j['status'] === 'open')), '', '📢') ?>
    <?= stat_card('Total applications', $totalApps, '', '📨') ?>
    <?= stat_card('Circular views', array_sum(array_column($myJobs, 'views')), '', '👁') ?>
    <?= stat_card('Conversion', $totalApps ? round(count(array_filter($pipeline, fn($p) => $p['status'] === 'offered')) / max(1, $totalApps) * 100) . '%' : '—', 'applications → offers', '🎯') ?>
  </div>
  <div class="grid grid-2" style="margin-top:22px">
    <div class="card">
      <div class="head-row"><h3>Pipeline analytics</h3>
        <a href="/applications.php" class="small"><strong>Review applicants →</strong></a></div>
      <?php if (!$pipeline): ?><p class="muted">No applications yet. Post a circular to start receiving candidates with verified skill scores.</p><?php endif; ?>
      <?php foreach ($pipeline as $p): $pct = $totalApps ? (int)round($p['c'] / $totalApps * 100) : 0; ?>
        <div class="bar-row"><span><?= e(ucfirst($p['status'])) ?></span>
          <div class="progress"><i style="width:<?= $pct ?>%"></i></div><b><?= (int)$p['c'] ?></b></div>
      <?php endforeach; ?>
      <h3 style="margin-top:22px">Recent applicants</h3>
      <?php foreach ($recent as $r): ?>
        <div style="display:flex;gap:12px;align-items:center;padding:10px 0;border-bottom:1px solid var(--line)">
          <span class="company-logo" style="background:var(--grad);width:40px;height:40px;border-radius:50%"><?= e(initials($r['intern'])) ?></span>
          <div style="flex:1;min-width:0"><strong><?= e($r['intern']) ?></strong>
            <div class="muted small"><?= e($r['title']) ?><?= $r['quiz_score'] !== null ? ' · skill score ' . (int)$r['quiz_score'] . '%' : '' ?></div></div>
          <?= status_pill($r['status']) ?>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="card">
      <h3>My circulars</h3>
      <?php if (!$myJobs): ?><p class="muted">Nothing posted yet.</p>
        <a class="btn btn-primary" href="/post-job.php">Post your first circular</a><?php endif; ?>
      <?php foreach ($myJobs as $j): ?>
        <div style="display:flex;gap:12px;align-items:center;padding:12px 0;border-bottom:1px solid var(--line)">
          <div style="flex:1;min-width:0"><a href="/job.php?id=<?= (int)$j['id'] ?>"><strong><?= e($j['title']) ?></strong></a>
            <div class="muted small"><?= e($j['location']) ?> · <?= e(money((int)$j['stipend'])) ?> ·
              <?= (int)$j['apps'] ?> applicants · <?= (int)$j['views'] ?> views</div></div>
          <?= status_pill($j['status']) ?>
          <a class="btn btn-ghost btn-sm" href="/post-job.php?id=<?= (int)$j['id'] ?>">Edit</a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

<?php else: // admin
    $counts = [
        'users' => q1('SELECT COUNT(*) c FROM users')['c'],
        'jobs' => q1("SELECT COUNT(*) c FROM jobs WHERE status='open'")['c'],
        'apps' => q1('SELECT COUNT(*) c FROM applications')['c'],
        'quizzes' => q1('SELECT COUNT(*) c FROM quiz_attempts')['c'],
        'courses' => q1('SELECT COUNT(*) c FROM courses')['c'],
        'counseling' => q1("SELECT COUNT(*) c FROM counseling WHERE status='pending'")['c'],
    ];
    $byCat = q('SELECT category, COUNT(*) c FROM jobs GROUP BY category ORDER BY c DESC');
    $maxCat = max(1, ...array_column($byCat, 'c') ?: [1]);
?>
  <div class="dash-head">
    <div><span class="eyebrow">Admin dashboard</span>
      <h1 style="font-size:2.2rem;margin:0">Platform overview</h1>
      <p class="muted">Users, circulars, quizzes, courses and counseling — full control.</p></div>
    <a class="btn btn-primary btn-lg" href="/admin.php">Open admin panel →</a>
  </div>
  <div class="grid grid-4">
    <?= stat_card('Registered users', $counts['users'], '', '👥') ?>
    <?= stat_card('Open internships', $counts['jobs'], '', '📢') ?>
    <?= stat_card('Applications', $counts['apps'], '', '📨') ?>
    <?= stat_card('Pending counseling', $counts['counseling'], 'needs advisor reply', '🧭') ?>
  </div>
  <div class="grid grid-2" style="margin-top:22px">
    <div class="card"><h3>Circulars by category</h3>
      <?php foreach ($byCat as $c): ?>
        <div class="bar-row"><span><?= e($c['category']) ?></span>
          <div class="progress"><i style="width:<?= (int)round($c['c'] / $maxCat * 100) ?>%"></i></div>
          <b><?= (int)$c['c'] ?></b></div>
      <?php endforeach; ?>
    </div>
    <div class="card"><h3>Quick actions</h3>
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a class="btn btn-ghost" href="/admin.php?tab=users">👥 Users</a>
        <a class="btn btn-ghost" href="/admin.php?tab=jobs">📢 Jobs</a>
        <a class="btn btn-ghost" href="/admin.php?tab=quizzes">⚡ Quizzes</a>
        <a class="btn btn-ghost" href="/admin.php?tab=courses">🎓 Courses</a>
        <a class="btn btn-ghost" href="/admin.php?tab=articles">📰 Articles</a>
        <a class="btn btn-ghost" href="/admin.php?tab=counseling">🧭 Counseling</a>
      </div>
      <p class="muted" style="margin-top:18px"><?= (int)$counts['quizzes'] ?> quiz attempts ·
        <?= (int)$counts['courses'] ?> courses in catalog.</p>
    </div>
  </div>
<?php endif; ?>
</div></section>
<?php layout_end(); ?>
