<?php
require __DIR__ . '/includes/layout.php';
$u = require_role('intern');
$resume = q1('SELECT * FROM resumes WHERE user_id=?', [$u['id']]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $fields = [trim($_POST['title']), trim($_POST['summary']), trim($_POST['education']),
               trim($_POST['experience']), trim($_POST['skills']), trim($_POST['projects'])];
    if ($resume) {
        run('UPDATE resumes SET title=?,summary=?,education=?,experience=?,skills=?,
             projects=?,updated=CURRENT_TIMESTAMP WHERE user_id=?', [...$fields, $u['id']]);
    } else {
        run('INSERT INTO resumes (user_id,title,summary,education,experience,skills,projects)
             VALUES (?,?,?,?,?,?,?)', [$u['id'], ...$fields]);
    }
    flash('Resume saved 📄 Preview it below, print or save as PDF.');
    redirect('/resume.php');
}
// prefill from profile on first use
$r = $resume ?: ['title' => $u['headline'] ?: 'Aspiring Intern', 'summary' => $u['bio'] ?? '',
    'education' => $u['education'] ?? '', 'experience' => $u['experience'] ?? '',
    'skills' => $u['skills'] ?? '', 'projects' => ''];
$best = q1('SELECT MAX(CAST(score AS REAL)/total) r FROM quiz_attempts WHERE user_id=?', [$u['id']]);
$bestPct = ($best && $best['r'] !== null) ? (int)round($best['r'] * 100) : null;

layout('Resume builder');
?>
<section class="section-tight"><div class="wrap">
  <div class="head-row">
    <div><span class="eyebrow">Resume builder</span>
      <h1 style="font-size:2.2rem;margin:0">A CV that survives the 6-second scan</h1>
      <p class="muted">Edit on the left, preview live. Print or save as PDF when it sings.</p></div>
    <button class="btn btn-primary btn-lg no-print" onclick="window.print()">🖨 Print / Save PDF</button>
  </div>

  <div class="grid grid-2" style="margin-top:22px;align-items:start">
    <form class="card no-print" method="post">
      <?= csrf_field() ?>
      <h3>Resume content</h3>
      <div class="field"><label>Target title</label>
        <input class="input" name="title" value="<?= e($r['title']) ?>"
               placeholder="Full-Stack Developer Intern"></div>
      <div class="field"><label>Summary</label>
        <textarea class="input" name="summary"
          placeholder="2–3 lines: who you are, strongest skills, what you're looking for."><?= e($r['summary']) ?></textarea></div>
      <div class="field"><label>Education</label>
        <textarea class="input" name="education" style="min-height:64px"><?= e($r['education']) ?></textarea></div>
      <div class="field"><label>Experience</label>
        <textarea class="input" name="experience"
          placeholder="One role per line. Lead with impact and numbers."><?= e($r['experience']) ?></textarea></div>
      <div class="field"><label>Skills (comma separated)</label>
        <input class="input" name="skills" value="<?= e($r['skills']) ?>"></div>
      <div class="field"><label>Projects</label>
        <textarea class="input" name="projects"
          placeholder="One project per line — name, stack, outcome."><?= e($r['projects']) ?></textarea></div>
      <button class="btn btn-primary btn-block btn-lg" type="submit">Save resume</button>
      <p class="muted small" style="margin-top:10px">Tip: mirror keywords from the job
        circular honestly, quantify impact, keep it one page.</p>
    </form>

    <div class="resume-sheet reveal">
      <h1><?= e($u['name']) ?></h1>
      <p style="color:var(--violet-2);font-weight:700;margin-bottom:4px"><?= e($r['title']) ?></p>
      <p class="muted small"><?= e($u['email']) ?><?= $u['location'] ? ' · ' . e($u['location']) : '' ?>
        <?php if ($bestPct !== null): ?> · Verified skill score: <strong><?= $bestPct ?>%</strong> (Intern Insight)<?php endif; ?></p>
      <?php if ($r['summary']): ?><h2>Summary</h2><p><?= nl2br(e($r['summary'])) ?></p><?php endif; ?>
      <?php if ($r['education']): ?><h2>Education</h2><p class="pre"><?= e($r['education']) ?></p><?php endif; ?>
      <?php if ($r['experience']): ?><h2>Experience</h2><p class="pre"><?= e($r['experience']) ?></p><?php endif; ?>
      <?php if ($r['projects']): ?><h2>Projects</h2><p class="pre"><?= e($r['projects']) ?></p><?php endif; ?>
      <?php if ($r['skills']): ?><h2>Skills</h2><div class="tags"><?= skill_tags($r['skills']) ?></div><?php endif; ?>
    </div>
  </div>
</div></section>
<?php layout_end(); ?>
