<?php
require __DIR__ . '/includes/layout.php';
if (user()) redirect('/dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $u = q1('SELECT * FROM users WHERE email=?', [$email]);
    if ($u && !DEMO_MODE && $u['is_demo']) {
        $error = 'Demo accounts are disabled on this deployment. Please register a real account.';
    } elseif ($u && password_verify($_POST['password'] ?? '', $u['pass_hash'])) {
        login_as($u);
        flash('Welcome back, ' . explode(' ', $u['name'])[0] . ' 👋');
        redirect('/dashboard.php');
    } else {
        $error = 'Email or password is incorrect.';
    }
}
layout('Log in');
?>
<section class="auth-wrap"><div class="wrap">
  <div class="card form-card reveal">
    <span class="eyebrow">Welcome back</span>
    <h2>Log in to Intern Insight</h2>
    <p class="muted">Your applications, quiz scores and courses are waiting.</p>
    <?php if ($error): ?><p class="pill pill-red" style="display:block;padding:11px 14px;border-radius:12px"><?= e($error) ?></p><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="field"><label>Email</label>
        <input class="input" type="email" name="email" required autocomplete="email"
               value="<?= e($_POST['email'] ?? '') ?>" placeholder="you@example.com"></div>
      <div class="field"><label>Password</label>
        <input class="input" type="password" name="password" required autocomplete="current-password"
               placeholder="••••••••"></div>
      <button class="btn btn-primary btn-block btn-lg" type="submit">Log in →</button>
    </form>
    <p class="muted small" style="text-align:center;margin-top:16px">New here?
      <a href="/register.php"><strong>Create a free account</strong></a></p>
    <?php if (DEMO_MODE): ?>
    <div class="demo-login">
      <strong>Just exploring?</strong>
      <p class="muted small">One click into a fully loaded demo — no sign-up.</p>
      <div class="row">
        <a class="btn btn-ghost btn-sm" href="/demo.php?role=intern">▶ Demo Intern</a>
        <a class="btn btn-ghost btn-sm" href="/demo.php?role=employer">▶ Demo Employer</a>
        <a class="btn btn-ghost btn-sm" href="/demo.php?role=admin">▶ Demo Admin</a>
      </div>
      <p class="muted small" style="margin-top:12px">Demo logins: intern@ / employer@ / admin@demo.interninsight.app · password <code>demo1234</code></p>
    </div>
    <?php endif; ?>
  </div>
</div></section>
<?php layout_end(); ?>
