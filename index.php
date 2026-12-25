<?php
require __DIR__ . '/includes/layout.php';
$u = user();
$stats = [
    'jobs' => q1("SELECT COUNT(*) c FROM jobs WHERE status='open'")['c'],
    'companies' => q1('SELECT COUNT(*) c FROM companies')['c'],
    'quizzes' => q1('SELECT COUNT(*) c FROM quiz_attempts')['c'],
];
$featured = q("SELECT j.*, c.name company, c.color, c.rating FROM jobs j
    JOIN companies c ON c.id=j.company_id WHERE j.status='open'
    ORDER BY j.stipend DESC LIMIT 6");
$companies = q("SELECT c.*, (SELECT COUNT(*) FROM jobs j WHERE j.company_id=c.id AND j.status='open') open_roles
    FROM companies c ORDER BY c.rating DESC LIMIT 8");
$savedIds = $u ? array_column(q('SELECT job_id FROM saved_jobs WHERE user_id=?', [$u['id']]), 'job_id') : [];
layout('Land your first internship');
?>
<section class="hero"><div class="wrap hero-in">
  <div class="reveal">
    <span class="eyebrow">✦ Bangladesh's internship launchpad</span>
    <h1>Your first role is closer than your <span class="grad-text">CV pile</span> suggests.</h1>
    <p class="lead">Discover internships at top companies, prove your skills with timed
      quizzes employers actually see, and grow with courses, lectures and mentors —
      all in one place.</p>
    <div class="hero-cta">
      <a class="btn btn-primary btn-lg" href="/jobs.php">Browse internships →</a>
      <?php if (DEMO_MODE && !$u): ?>
        <a class="btn btn-ghost btn-lg" href="/demo.php?role=intern">▶ Explore live demo</a>
      <?php elseif (!$u): ?>
        <a class="btn btn-ghost btn-lg" href="/register.php">Create free account</a>
      <?php else: ?>
        <a class="btn btn-ghost btn-lg" href="/dashboard.php">Open my dashboard</a>
      <?php endif; ?>
    </div>
    <div class="hero-stats">
      <div><strong><?= (int)$stats['jobs'] ?>+</strong><span>Open internships</span></div>
      <div><strong><?= (int)$stats['companies'] ?></strong><span>Hiring companies</span></div>
      <div><strong><?= (int)$stats['quizzes'] ?></strong><span>Quizzes taken</span></div>
      <div><strong>4.8★</strong><span>Intern rating</span></div>
    </div>
  </div>
  <div class="hero-card reveal reveal-2">
    <h3>🔥 Highest-stipend roles right now</h3>
    <?php foreach (array_slice($featured, 0, 4) as $j): ?>
      <div class="mini-row">
        <span class="company-logo" style="background:<?= e($j['color']) ?>"><?= e(initials($j['company'])) ?></span>
        <div><a href="/job.php?id=<?= (int)$j['id'] ?>"><?= e($j['title']) ?></a>
          <small><?= e($j['company']) ?> · <?= e($j['location']) ?></small></div>
        <span class="stipend"><?= e(money((int)$j['stipend'])) ?></span>
      </div>
    <?php endforeach; ?>
    <a class="btn btn-primary btn-block" href="/jobs.php">See all internships</a>
  </div>
</div></section>

<section class="section"><div class="wrap">
  <div class="section-head"><span class="eyebrow">Why Intern Insight</span>
    <h2>More than a job board.<br>A launchpad.</h2>
    <p>Applications disappear into piles. Here, verified skill scores, a living profile
       and structured growth travel with every application you send.</p></div>
  <div class="grid grid-4">
    <div class="card reveal"><div class="feature-icon">🧭</div><h3>Smart discovery</h3>
      <p class="muted">Filter by category, location, stipend and skills. Save jobs and
      searches, get matched to roles that fit your profile.</p></div>
    <div class="card reveal reveal-1"><div class="feature-icon">⚡</div><h3>Skill quizzes</h3>
      <p class="muted">Timed assessments with instant feedback. Your best score is attached
      to applications — proof, not promises.</p></div>
    <div class="card reveal reveal-2"><div class="feature-icon">🎓</div><h3>Courses &amp; lectures</h3>
      <p class="muted">Portfolio-ready courses and live webinars from industry mentors,
      with progress tracking built in.</p></div>
    <div class="card reveal reveal-3"><div class="feature-icon">📄</div><h3>Resume + counseling</h3>
      <p class="muted">A clean resume builder with printable view, plus career counseling
      requests answered by real advisors.</p></div>
  </div>
</div></section>

<section class="section" style="background:#fff;border-block:1px solid var(--line)"><div class="wrap">
  <div class="head-row"><div class="section-head" style="margin:0">
    <span class="eyebrow">Featured internships</span><h2>Roles worth applying to</h2></div>
    <a class="btn btn-ghost" href="/jobs.php">View all →</a></div>
  <div class="grid grid-3" style="margin-top:28px">
    <?php foreach ($featured as $j) echo job_card($j, $u, $savedIds); ?>
  </div>
</div></section>

<section class="section"><div class="wrap">
  <div class="section-head"><span class="eyebrow">How it works</span>
    <h2>From sign-up to offer letter</h2></div>
  <div class="steps">
    <div class="card step"><h3>Build your profile</h3>
      <p class="muted">Education, skills, experience and preferences — plus a resume
      generated from the same data. Two minutes, done.</p></div>
    <div class="card step"><h3>Prove your skills</h3>
      <p class="muted">Take a timed quiz in your category. Instant feedback shows your
      strengths; your best score rides along with applications.</p></div>
    <div class="card step"><h3>Apply &amp; track</h3>
      <p class="muted">One-click apply with a cover note. Watch your pipeline move:
      applied → shortlisted → interview → offered.</p></div>
  </div>

  <div class="section-head" style="margin-top:64px"><span class="eyebrow">Hiring partners</span>
    <h2>Companies interns love</h2></div>
  <div class="grid grid-4">
    <?php foreach ($companies as $c): ?>
      <div class="card" style="text-align:center">
        <span class="company-logo" style="background:<?= e($c['color']) ?>;margin:0 auto 12px;width:58px;height:58px;font-size:1.2rem"><?= e(initials($c['name'])) ?></span>
        <h3><?= e($c['name']) ?></h3>
        <p class="muted small"><?= e($c['industry']) ?> · <?= e($c['location']) ?><br>
        ★ <?= e($c['rating']) ?> · <?= (int)$c['open_roles'] ?> open role<?= $c['open_roles'] == 1 ? '' : 's' ?></p>
        <a class="btn btn-ghost btn-sm" href="/jobs.php?q=<?= urlencode($c['name']) ?>">See roles</a>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="grid grid-3" style="margin-top:64px">
    <div class="card"><p class="quote">“My quiz score got me shortlisted over 300 applicants.
      The pipeline tracker meant I never wondered where I stood.”</p>
      <div class="quote-who"><span class="company-logo" style="background:#7c3aed">NJ</span>
      <div><strong>Nusrat Jahan</strong><small>Data Intern, Pathao</small></div></div></div>
    <div class="card"><p class="quote">“We stopped screening CVs blind. Skill scores + structured
      profiles cut our shortlisting time in half.”</p>
      <div class="quote-who"><span class="company-logo" style="background:#0f766e">RK</span>
      <div><strong>Rashedul Karim</strong><small>HR Business Partner</small></div></div></div>
    <div class="card"><p class="quote">“The resume builder and mock-interview course turned my
      student projects into a story employers understood.”</p>
      <div class="quote-who"><span class="company-logo" style="background:#ea580c">AC</span>
      <div><strong>Arif Chowdhury</strong><small>UI/UX Intern, ShopUp</small></div></div></div>
  </div>

  <div class="cta-band" style="margin-top:64px">
    <h2>Your internship era starts here.</h2>
    <p>Join free, take your first skill quiz in ten minutes, and apply to roles
       that actually see your potential.</p>
    <?php if (!$u): ?>
      <a class="btn btn-primary btn-lg" href="/register.php">Create free account</a>
      <?php if (DEMO_MODE): ?><a class="btn btn-ghost btn-lg" href="/demo.php?role=employer">I'm hiring — explore as employer</a><?php endif; ?>
    <?php else: ?>
      <a class="btn btn-primary btn-lg" href="/dashboard.php">Go to my dashboard</a>
    <?php endif; ?>
  </div>
</div></section>
<?php layout_end(); ?>
