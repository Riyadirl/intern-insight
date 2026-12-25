<?php
require __DIR__ . '/includes/layout.php';
$u = require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'password') {
        if (!password_verify($_POST['current'] ?? '', $u['pass_hash']))
            flash('Current password is incorrect.', 'error');
        elseif (strlen($_POST['new'] ?? '') < 8)
            flash('New password must be at least 8 characters.', 'error');
        else {
            run('UPDATE users SET pass_hash=? WHERE id=?',
                [password_hash($_POST['new'], PASSWORD_DEFAULT), $u['id']]);
            flash('Password updated 🔒');
        }
        redirect('/profile.php');
    }
    run('UPDATE users SET name=?, headline=?, location=?, bio=?, education=?,
         skills=?, experience=?, preferences=? WHERE id=?',
        [trim($_POST['name']) ?: $u['name'], trim($_POST['headline']), trim($_POST['location']),
         trim($_POST['bio']), trim($_POST['education']), trim($_POST['skills']),
         trim($_POST['experience']), trim($_POST['preferences']), $u['id']]);
    flash('Profile saved ✨ Employers see this with your applications.');
    redirect('/profile.php');
}
$company = $u['company_id'] ? q1('SELECT * FROM companies WHERE id=?', [$u['company_id']]) : null;
layout('My profile');
?>
<section class="section-tight"><div class="wrap">
  <div class="card reveal" style="margin-bottom:22px">
    <div style="display:flex;gap:18px;align-items:center;flex-wrap:wrap">
      <span class="company-logo" style="background:var(--grad);width:72px;height:72px;border-radius:50%;font-size:1.5rem"><?= e(initials($u['name'])) ?></span>
      <div style="flex:1;min-width:220px">
        <h1 style="font-size:1.8rem;margin-bottom:2px"><?= e($u['name']) ?></h1>
        <p class="muted" style="margin:0"><?= e($u['headline'] ?: ucfirst($u['role'])) ?>
          <?php if ($company): ?> · <?= e($company['name']) ?><?php endif; ?>
          <?php if ($u['location']): ?> · 📍 <?= e($u['location']) ?><?php endif; ?></p>
        <div class="tags" style="margin-top:10px"><?= skill_tags($u['skills']) ?></div>
      </div>
      <?= status_pill($u['role'] === 'intern' ? 'open' : 'applied') ?>
      <span class="muted small"><?= e(ucfirst($u['role'])) ?> account · <?= e($u['email']) ?></span>
    </div>
    <?php if ($u['bio']): ?><p style="margin-top:18px"><?= nl2br(e($u['bio'])) ?></p><?php endif; ?>
  </div>

  <div class="grid grid-2">
    <form class="card" method="post">
      <?= csrf_field() ?>
      <h3>Edit profile</h3>
      <div class="form-row">
        <div class="field"><label>Full name</label>
          <input class="input" name="name" required value="<?= e($u['name']) ?>"></div>
        <div class="field"><label>Location</label>
          <input class="input" name="location" value="<?= e($u['location']) ?>"></div>
      </div>
      <div class="field"><label>Headline</label>
        <input class="input" name="headline" value="<?= e($u['headline']) ?>"
               placeholder="CSE final-year · aspiring full-stack developer"></div>
      <div class="field"><label>About me</label>
        <textarea class="input" name="bio" placeholder="What you build, what you love, where you're headed…"><?= e($u['bio']) ?></textarea></div>
      <div class="field"><label>Education</label>
        <textarea class="input" name="education" style="min-height:64px"
          placeholder="BSc in CSE, Your University (2022–2026)"><?= e($u['education']) ?></textarea></div>
      <div class="field"><label>Skills (comma separated)</label>
        <input class="input" name="skills" value="<?= e($u['skills']) ?>"
               placeholder="PHP, JavaScript, SQL, Git"></div>
      <div class="field"><label>Experience</label>
        <textarea class="input" name="experience" style="min-height:64px"
          placeholder="Clubs, freelance, projects, previous internships…"><?= e($u['experience']) ?></textarea></div>
      <div class="field"><label>Internship preferences</label>
        <input class="input" name="preferences" value="<?= e($u['preferences']) ?>"
               placeholder="Software roles in Dhaka or remote, stipend preferred"></div>
      <button class="btn btn-primary" type="submit">Save profile</button>
      <?php if ($u['role'] === 'intern'): ?>
        <a class="btn btn-ghost" href="/resume.php">📄 Resume builder</a>
      <?php endif; ?>
    </form>

    <div>
      <form class="card" method="post" style="margin-bottom:22px">
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <h3>Change password</h3>
        <div class="field"><label>Current password</label>
          <input class="input" type="password" name="current" required autocomplete="current-password"></div>
        <div class="field"><label>New password (8+ characters)</label>
          <input class="input" type="password" name="new" required autocomplete="new-password"></div>
        <button class="btn btn-dark" type="submit">Update password</button>
      </form>
      <div class="card">
        <h3>Shortcuts</h3>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
          <a class="btn btn-ghost btn-sm" href="/dashboard.php">Dashboard</a>
          <?php if ($u['role'] === 'intern'): ?>
            <a class="btn btn-ghost btn-sm" href="/applications.php">My applications</a>
            <a class="btn btn-ghost btn-sm" href="/saved.php">Saved jobs</a>
            <a class="btn btn-ghost btn-sm" href="/quizzes.php">Skill quizzes</a>
            <a class="btn btn-ghost btn-sm" href="/counseling.php">Counseling</a>
          <?php elseif ($u['role'] === 'employer'): ?>
            <a class="btn btn-ghost btn-sm" href="/post-job.php">Post circular</a>
            <a class="btn btn-ghost btn-sm" href="/applications.php">Applicants</a>
          <?php else: ?>
            <a class="btn btn-ghost btn-sm" href="/admin.php">Admin panel</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div></section>
<?php layout_end(); ?>
