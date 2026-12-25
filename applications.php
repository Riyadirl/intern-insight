<?php
require __DIR__ . '/includes/layout.php';
$u = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $appId = (int)($_POST['app_id'] ?? 0);
    if ($action === 'status' && in_array($u['role'], ['employer', 'admin'], true)) {
        $status = $_POST['status'] ?? '';
        if (!in_array($status, ['applied','shortlisted','interview','offered','rejected'], true))
            { flash('Invalid status.', 'error'); redirect('/applications.php'); }
        // employer may only move applicants of own circulars
        $app = q1('SELECT a.*, j.employer_id FROM applications a JOIN jobs j ON j.id=a.job_id WHERE a.id=?', [$appId]);
        if (!$app || ($u['role'] === 'employer' && (int)$app['employer_id'] !== (int)$u['id'])) {
            http_response_code(403); exit('Not your applicant.');
        }
        run('UPDATE applications SET status=? WHERE id=?', [$status, $appId]);
        flash('Applicant moved to ' . $status . '.');
    } elseif ($action === 'withdraw' && $u['role'] === 'intern') {
        run('DELETE FROM applications WHERE id=? AND user_id=?', [$appId, $u['id']]);
        flash('Application withdrawn.');
    } elseif ($action === 'feedback' && $u['role'] === 'intern') {
        $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        run('INSERT INTO feedback (user_id,target_type,target_id,rating,comment) VALUES (?,?,?,?,?)',
            [$u['id'], 'company', (int)$_POST['company_id'], $rating, trim($_POST['comment'] ?? '')]);
        flash('Thanks — your feedback helps other interns ⭐');
    }
    redirect('/applications.php');
}

layout($u['role'] === 'intern' ? 'My applications' : 'Applicants');
?>
<section class="section-tight"><div class="wrap">
<?php if ($u['role'] === 'intern'):
    $apps = q('SELECT a.*, j.title, j.category, j.location, j.stipend, j.company_id,
        c.name company, c.color FROM applications a JOIN jobs j ON j.id=a.job_id
        JOIN companies c ON c.id=j.company_id WHERE a.user_id=? ORDER BY a.id DESC', [$u['id']]);
?>
  <span class="eyebrow">Application pipeline</span>
  <h1 style="font-size:2.2rem">My applications</h1>
  <p class="muted">Applied → shortlisted → interview → offered. No more guessing.</p>
  <?php if (!$apps): ?>
    <div class="empty"><span class="big">📨</span><h3>No applications yet</h3>
      <p>Your first application takes one click after a cover note.</p>
      <a class="btn btn-primary" href="/jobs.php">Browse internships</a></div>
  <?php else: ?>
    <div class="grid grid-2">
    <?php foreach ($apps as $a):
      $stage = ['applied'=>1,'shortlisted'=>2,'interview'=>3,'offered'=>4,'rejected'=>0][$a['status']] ?? 1; ?>
      <div class="card">
        <div class="job-top">
          <span class="company-logo" style="background:<?= e($a['color']) ?>"><?= e(initials($a['company'])) ?></span>
          <div><h3><a href="/job.php?id=<?= (int)$a['job_id'] ?>" style="color:var(--ink)"><?= e($a['title']) ?></a></h3>
            <p class="muted"><?= e($a['company']) ?> · <?= e($a['location']) ?> · <?= e(money((int)$a['stipend'])) ?></p></div>
          <?= status_pill($a['status']) ?>
        </div>
        <div class="pipeline" style="margin:16px 0 6px">
          <?php for ($i = 1; $i <= 4; $i++): ?><i class="<?= $i <= $stage ? 'on' : '' ?>" style="flex:1"></i><?php endfor; ?>
        </div>
        <p class="muted small">Applied <?= e(ago($a['created'])) ?>
          <?php if ($a['quiz_score'] !== null): ?>· skill score attached: <strong><?= (int)$a['quiz_score'] ?>%</strong><?php endif; ?></p>
        <?php if ($a['cover']): ?><p class="small">“<?= e(excerpt($a['cover'], 180)) ?>”</p><?php endif; ?>
        <div class="card-actions">
          <?php if (!in_array($a['status'], ['offered', 'rejected'], true)): ?>
          <form method="post" data-confirm="Withdraw this application?">
            <?= csrf_field() ?><input type="hidden" name="action" value="withdraw">
            <input type="hidden" name="app_id" value="<?= (int)$a['id'] ?>">
            <button class="btn btn-danger btn-sm" type="submit">Withdraw</button></form>
          <?php endif; ?>
        </div>
        <?php if ($a['status'] === 'offered'): ?>
        <form method="post" style="margin-top:14px;border-top:1px dashed var(--line);padding-top:14px">
          <?= csrf_field() ?><input type="hidden" name="action" value="feedback">
          <input type="hidden" name="company_id" value="<?= (int)$a['company_id'] ?>">
          <label class="small"><strong>Rate your experience at <?= e($a['company']) ?></strong></label>
          <div style="display:flex;gap:9px;margin-top:8px;flex-wrap:wrap">
            <select class="input" name="rating" style="width:auto">
              <?php for ($r = 5; $r >= 1; $r--): ?><option value="<?= $r ?>"><?= str_repeat('⭐', $r) ?></option><?php endfor; ?>
            </select>
            <input class="input" name="comment" style="flex:1;min-width:180px" placeholder="One line for future interns…">
            <button class="btn btn-primary btn-sm" type="submit">Send</button>
          </div>
        </form>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    </div>
  <?php endif; ?>

<?php else:
    $filter = $_GET['status'] ?? '';
    $sql = 'SELECT a.*, j.title, u.name intern, u.headline, u.skills, u.education
        FROM applications a JOIN jobs j ON j.id=a.job_id JOIN users u ON u.id=a.user_id
        WHERE ' . ($u['role'] === 'admin' ? '1=1' : 'j.employer_id=?');
    $params = $u['role'] === 'admin' ? [] : [$u['id']];
    if (in_array($filter, ['applied','shortlisted','interview','offered','rejected'], true)) {
        $sql .= ' AND a.status=?'; $params[] = $filter;
    }
    $apps = q($sql . ' ORDER BY (a.quiz_score IS NULL), a.quiz_score DESC, a.id DESC', $params);
?>
  <span class="eyebrow">Hiring pipeline</span>
  <h1 style="font-size:2.2rem">Applicants</h1>
  <p class="muted">Sorted by verified skill score. Move candidates through the pipeline.</p>
  <div class="tabs">
    <a href="/applications.php" class="<?= $filter === '' ? 'active' : '' ?>">All</a>
    <?php foreach (['applied','shortlisted','interview','offered','rejected'] as $s): ?>
      <a href="/applications.php?status=<?= $s ?>" class="<?= $filter === $s ? 'active' : '' ?>"><?= ucfirst($s) ?></a>
    <?php endforeach; ?>
  </div>
  <?php if (!$apps): ?>
    <div class="empty"><span class="big">📨</span><h3>No applicants here yet</h3>
      <p>Post a circular and candidates with skill scores will appear.</p>
      <a class="btn btn-primary" href="/post-job.php">Post a circular</a></div>
  <?php else: ?>
  <table class="table"><thead><tr>
    <th>Candidate</th><th>Role</th><th>Skill score</th><th>Cover note</th><th>Status</th><th>Move to</th>
  </tr></thead><tbody>
  <?php foreach ($apps as $a): ?>
    <tr>
      <td><strong><?= e($a['intern']) ?></strong><br>
        <span class="muted small"><?= e($a['headline']) ?><br><?= e($a['education']) ?></span>
        <div class="tags" style="margin-top:6px"><?= skill_tags($a['skills']) ?></div></td>
      <td><?= e($a['title']) ?><br><span class="muted small"><?= e(ago($a['created'])) ?></span></td>
      <td><?php if ($a['quiz_score'] !== null): ?>
          <strong style="font-size:1.15rem;color:var(--violet-2)"><?= (int)$a['quiz_score'] ?>%</strong>
          <div class="progress" style="width:90px;margin-top:5px"><i style="width:<?= (int)$a['quiz_score'] ?>%"></i></div>
        <?php else: ?><span class="muted small">no quiz yet</span><?php endif; ?></td>
      <td class="small" style="max-width:280px"><?= e(excerpt($a['cover'] ?? '', 160)) ?></td>
      <td><?= status_pill($a['status']) ?></td>
      <td><form method="post" style="display:flex;gap:7px">
        <?= csrf_field() ?><input type="hidden" name="action" value="status">
        <input type="hidden" name="app_id" value="<?= (int)$a['id'] ?>">
        <select class="input" name="status" style="width:auto;padding:8px 10px">
          <?php foreach (['applied','shortlisted','interview','offered','rejected'] as $s): ?>
            <option value="<?= $s ?>"<?= $a['status'] === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-primary btn-sm" type="submit">Save</button>
      </form></td>
    </tr>
  <?php endforeach; ?>
  </tbody></table>
  <?php endif; ?>
<?php endif; ?>
</div></section>
<?php layout_end(); ?>
