<?php
require __DIR__ . '/includes/layout.php';
$u = require_role('employer', 'admin');
$editId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$job = null;
if ($editId) {
    $job = q1('SELECT * FROM jobs WHERE id=?', [$editId]);
    if (!$job || ($u['role'] === 'employer' && (int)$job['employer_id'] !== (int)$u['id'])) {
        http_response_code(403); exit('Not your circular.');
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'delete' && $job) {
        run('DELETE FROM applications WHERE job_id=?', [$editId]);
        run('DELETE FROM saved_jobs WHERE job_id=?', [$editId]);
        run('DELETE FROM jobs WHERE id=?', [$editId]);
        flash('Circular deleted.');
        redirect('/dashboard.php');
    }
    $data = [
        trim($_POST['title'] ?? ''), trim($_POST['category'] ?? 'Engineering'),
        trim($_POST['location'] ?? 'Dhaka'), trim($_POST['type'] ?? 'On-site'),
        max(0, (int)($_POST['stipend'] ?? 0)), trim($_POST['skills'] ?? ''),
        trim($_POST['description'] ?? ''), trim($_POST['requirements'] ?? ''),
        $_POST['deadline'] ?: date('Y-m-d', strtotime('+30 days')),
        in_array($_POST['status'] ?? '', ['open', 'closed'], true) ? $_POST['status'] : 'open',
    ];
    if ($data[0] === '' || $data[6] === '') {
        flash('Title and description are required.', 'error');
        redirect('/post-job.php' . ($editId ? '?id=' . $editId : ''));
    }
    if ($job) {
        run('UPDATE jobs SET title=?,category=?,location=?,type=?,stipend=?,skills=?,
             description=?,requirements=?,deadline=?,status=? WHERE id=?',
            [...$data, $editId]);
        flash('Circular updated 📢');
    } else {
        run('INSERT INTO jobs (company_id,employer_id,title,category,location,type,
             stipend,skills,description,requirements,deadline,status)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
            [$u['company_id'], $u['id'], ...$data]);
        flash('Circular published — interns can apply now 🎉');
    }
    redirect('/dashboard.php');
}
$v = fn($k, $d = '') => e($job[$k] ?? $d);
$categories = ['Engineering','Data','Design','Product','Marketing','Business',
               'Human Resources','Operations','Finance','Content'];
layout($job ? 'Edit circular' : 'Post internship circular');
?>
<section class="section-tight"><div class="wrap">
  <span class="eyebrow">Employer tools</span>
  <h1 style="font-size:2.2rem"><?= $job ? 'Edit circular' : 'Post an internship circular' ?></h1>
  <p class="muted">Clear circulars with a stipend get 3× more qualified applicants —
    and every applicant arrives with a verified skill score.</p>
  <form class="card form-card wide" method="post" style="margin:24px 0">
    <?= csrf_field() ?><?php if ($job): ?><input type="hidden" name="id" value="<?= $editId ?>"><?php endif; ?>
    <div class="field"><label>Role title</label>
      <input class="input" name="title" required value="<?= $v('title') ?>"
             placeholder="Software Engineering Intern"></div>
    <div class="form-row">
      <div class="field"><label>Category</label>
        <select class="input" name="category">
          <?php foreach ($categories as $c): ?>
            <option<?= ($job['category'] ?? '') === $c ? ' selected' : '' ?>><?= e($c) ?></option>
          <?php endforeach; ?></select></div>
      <div class="field"><label>Location</label>
        <input class="input" name="location" value="<?= $v('location', 'Dhaka') ?>"></div>
    </div>
    <div class="form-row">
      <div class="field"><label>Type</label>
        <select class="input" name="type">
          <?php foreach (['On-site','Hybrid','Remote'] as $t): ?>
            <option<?= ($job['type'] ?? '') === $t ? ' selected' : '' ?>><?= $t ?></option>
          <?php endforeach; ?></select></div>
      <div class="field"><label>Monthly stipend (৳, 0 = unpaid)</label>
        <input class="input" type="number" name="stipend" min="0" step="500" value="<?= $v('stipend', '10000') ?>"></div>
    </div>
    <div class="form-row">
      <div class="field"><label>Skills (comma separated)</label>
        <input class="input" name="skills" value="<?= $v('skills') ?>" placeholder="PHP, JavaScript, Git"></div>
      <div class="field"><label>Application deadline</label>
        <input class="input" type="date" name="deadline"
               value="<?= $v('deadline', date('Y-m-d', strtotime('+30 days'))) ?>"></div>
    </div>
    <div class="field"><label>About the role</label>
      <textarea class="input" name="description" required
        placeholder="What will the intern build, learn and own? Who mentors them?"><?= $v('description') ?></textarea></div>
    <div class="field"><label>Requirements</label>
      <textarea class="input" name="requirements"
        placeholder="Year of study, must-have skills, portfolio expectations…"><?= $v('requirements') ?></textarea></div>
    <div class="field"><label>Status</label>
      <select class="input" name="status" style="max-width:220px">
        <option value="open"<?= ($job['status'] ?? 'open') === 'open' ? ' selected' : '' ?>>Open — accepting applications</option>
        <option value="closed"<?= ($job['status'] ?? '') === 'closed' ? ' selected' : '' ?>>Closed</option>
      </select></div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <button class="btn btn-primary btn-lg" type="submit"><?= $job ? 'Save changes' : 'Publish circular →' ?></button>
      <a class="btn btn-ghost btn-lg" href="/dashboard.php">Cancel</a>
    </div>
  </form>
  <?php if ($job): ?>
  <form method="post" data-confirm="Delete this circular and its applications?">
    <?= csrf_field() ?><input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" value="<?= $editId ?>">
    <button class="btn btn-danger" type="submit">Delete circular</button>
  </form>
  <?php endif; ?>
</div></section>
<?php layout_end(); ?>
