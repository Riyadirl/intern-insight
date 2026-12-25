<?php
require __DIR__ . '/includes/layout.php';
$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $a = q1('SELECT * FROM articles WHERE id=?', [$id]);
    if (!$a) { http_response_code(404); exit('Article not found.'); }
    $more = q('SELECT * FROM articles WHERE id<>? ORDER BY id DESC LIMIT 3', [$id]);
    layout($a['title']);
    ?>
    <section class="section-tight"><div class="wrap">
      <a href="/articles.php" class="muted small">← All insights</a>
      <article class="prose reveal" style="margin-top:22px">
        <span class="eyebrow"><?= e($a['category']) ?></span>
        <h1 style="font-size:2.3rem"><?= e($a['title']) ?></h1>
        <p class="muted">By <?= e($a['author']) ?> · <?= e(date('d M Y', strtotime($a['created']))) ?></p>
        <?php foreach (preg_split('/\n+/', trim($a['body'])) as $para): ?>
          <p><?= e($para) ?></p>
        <?php endforeach; ?>
        <div class="cta-band" style="margin-top:36px;padding:32px">
          <h3 style="color:#fff">Put it into practice</h3>
          <p>Take a skill quiz, polish your resume, apply with proof.</p>
          <a class="btn btn-primary" href="/quizzes.php">Take a quiz →</a>
          <a class="btn btn-ghost" href="/jobs.php">Browse internships</a>
        </div>
      </article>
      <?php if ($more): ?>
      <h2 style="margin:48px 0 18px">Keep reading</h2>
      <div class="grid grid-3">
        <?php foreach ($more as $m): ?>
          <div class="card"><span class="pill pill-violet"><?= e($m['category']) ?></span>
            <h3 style="margin-top:12px"><a href="/articles.php?id=<?= (int)$m['id'] ?>" style="color:var(--ink)"><?= e($m['title']) ?></a></h3>
            <p class="muted small"><?= e(excerpt($m['body'], 130)) ?></p>
            <a href="/articles.php?id=<?= (int)$m['id'] ?>"><strong>Read →</strong></a></div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div></section>
    <?php layout_end(); exit;
}
$articles = q('SELECT * FROM articles ORDER BY id DESC');
layout('Insights & guides');
?>
<section class="section-tight"><div class="wrap">
  <span class="eyebrow">Insights &amp; guides</span>
  <h1 style="font-size:2.4rem">Career advice that <span class="grad-text">actually helps</span></h1>
  <p class="muted" style="max-width:620px">CVs, interviews, stipends and the unwritten rules
    of landing — and converting — your first internship.</p>
  <div class="grid grid-3" style="margin-top:26px">
    <?php foreach ($articles as $i => $a): ?>
    <article class="card reveal">
      <span class="feature-icon"><?= ['📰','💡','🚀','🎯','📈','🧭'][$i % 6] ?></span>
      <span class="pill pill-violet"><?= e($a['category']) ?></span>
      <h3 style="margin-top:12px"><a href="/articles.php?id=<?= (int)$a['id'] ?>" style="color:var(--ink)"><?= e($a['title']) ?></a></h3>
      <p class="muted"><?= e(excerpt($a['body'], 160)) ?></p>
      <p class="muted small">By <?= e($a['author']) ?> · <?= e(ago($a['created'])) ?></p>
      <a href="/articles.php?id=<?= (int)$a['id'] ?>"><strong>Read article →</strong></a>
    </article>
    <?php endforeach; ?>
  </div>
</div></section>
<?php layout_end(); ?>
