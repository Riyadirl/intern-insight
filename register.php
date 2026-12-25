<?php
require __DIR__ . '/includes/layout.php';
if (user()) redirect('/dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass = $_POST['password'] ?? '';
    $role = in_array($_POST['role'] ?? '', ['intern', 'employer'], true) ? $_POST['role'] : 'intern';
    $company = trim($_POST['company'] ?? '');
    if (strlen($name) < 2) $error = 'Please enter your full name.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Please enter a valid email.';
    elseif (strlen($pass) < 8) $error = 'Password must be at least 8 characters.';
    elseif ($role === 'employer' && $company === '') $error = 'Employers: please enter your company name.';
    elseif (q1('SELECT id FROM users WHERE email=?', [$email])) $error = 'An account with this email already exists. Try logging in.';
    else {
        $companyId = null;
        if ($role === 'employer') {
            $existing = q1('SELECT id FROM companies WHERE lower(name)=lower(?)', [$company]);
            if ($existing) $companyId = (int)$existing['id'];
            else {
                run('INSERT INTO companies (name, industry, location, about, color) VALUES (?,?,?,?,?)',
                    [$company, trim($_POST['industry'] ?? 'General'), trim($_POST['location'] ?? 'Dhaka'),
                     'Hiring interns through Intern Insight.', '#6d28d9']);
                $companyId = (int)db()->lastInsertId();
            }
        }
        run('INSERT INTO users (name,email,pass_hash,role,headline,location,skills,company_id)
             VALUES (?,?,?,?,?,?,?,?)',
            [$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role,
             trim($_POST['headline'] ?? ''), trim($_POST['location'] ?? ''),
             trim($_POST['skills'] ?? ''), $companyId]);
        $u = q1('SELECT * FROM users WHERE id=?', [db()->lastInsertId()]);
        login_as($u);
        flash('Account created — welcome to Intern Insight 🎉');
        redirect('/dashboard.php');
    }
}
layout('Create account');
?>
<section class="auth-wrap"><div class="wrap">
  <div class="card form-card wide reveal">
    <span class="eyebrow">Free forever for students</span>
    <h2>Create your account</h2>
    <p class="muted">Real account, real applications. Takes under a minute.</p>
    <?php if ($error): ?><p class="pill pill-red" style="display:block;padding:11px 14px;border-radius:12px"><?= e($error) ?></p><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="field"><label>I am joining as…</label>
        <div class="role-pick">
          <label><input type="radio" name="role" value="intern" checked>🎓 Intern / Student
            <small>Find roles, take quizzes, apply</small></label>
          <label><input type="radio" name="role" value="employer">🏢 Employer
            <small>Post circulars, hire interns</small></label>
        </div></div>
      <div class="form-row">
        <div class="field"><label>Full name</label>
          <input class="input" name="name" required value="<?= e($_POST['name'] ?? '') ?>" placeholder="Your name"></div>
        <div class="field"><label>Email</label>
          <input class="input" type="email" name="email" required autocomplete="email"
                 value="<?= e($_POST['email'] ?? '') ?>" placeholder="you@example.com"></div>
      </div>
      <div class="form-row">
        <div class="field"><label>Password (8+ characters)</label>
          <input class="input" type="password" name="password" required autocomplete="new-password" placeholder="••••••••"></div>
        <div class="field"><label>Location</label>
          <input class="input" name="location" value="<?= e($_POST['location'] ?? '') ?>" placeholder="Dhaka / Remote"></div>
      </div>
      <div class="form-row">
        <div class="field"><label>Headline</label>
          <input class="input" name="headline" value="<?= e($_POST['headline'] ?? '') ?>"
                 placeholder="CSE student · aspiring developer"></div>
        <div class="field"><label>Skills (comma separated)</label>
          <input class="input" name="skills" value="<?= e($_POST['skills'] ?? '') ?>"
                 placeholder="PHP, JavaScript, SQL"></div>
      </div>
      <div class="form-row">
        <div class="field"><label>Company name <span class="muted">(employers)</span></label>
          <input class="input" name="company" value="<?= e($_POST['company'] ?? '') ?>" placeholder="Your company"></div>
        <div class="field"><label>Industry <span class="muted">(employers)</span></label>
          <input class="input" name="industry" value="<?= e($_POST['industry'] ?? '') ?>" placeholder="Software / Fintech / …"></div>
      </div>
      <button class="btn btn-primary btn-block btn-lg" type="submit">Create account →</button>
    </form>
    <p class="muted small" style="text-align:center;margin-top:16px">Already have an account?
      <a href="/login.php"><strong>Log in</strong></a></p>
    <?php if (DEMO_MODE): ?>
    <div class="demo-login"><strong>Just exploring?</strong>
      <div class="row">
        <a class="btn btn-ghost btn-sm" href="/demo.php?role=intern">▶ Demo Intern</a>
        <a class="btn btn-ghost btn-sm" href="/demo.php?role=employer">▶ Demo Employer</a>
        <a class="btn btn-ghost btn-sm" href="/demo.php?role=admin">▶ Demo Admin</a>
      </div></div>
    <?php endif; ?>
  </div>
</div></section>
<?php layout_end(); ?>
