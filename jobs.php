<?php
require __DIR__ . '/includes/layout.php';
$u = user();

// save this search
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_search') {
    csrf_check();
    $me = require_role('intern');
    $qs = http_build_query(array_filter([
        'q' => $_POST['q'] ?? '', 'category' => $_POST['category'] ?? '',
        'location' => $_POST['location'] ?? '', 'min_stipend' => $_POST['min_stipend'] ?? '',
    ]));
    run('INSERT INTO saved_searches (user_id,label,query) VALUES (?,?,?)',
        [$me['id'], trim($_POST['label'] ?? 'My search') ?: 'My search', $qs]);
    flash('Search saved — find it on your dashboard.');
    redirect('/jobs.php' . ($qs ? '?' . $qs : ''));
}

$q = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$location = trim($_GET['location'] ?? '');
$type = trim($_GET['type'] ?? '');
$minStipend = (int)($_GET['min_stipend'] ?? 0);
$sort = $_GET['sort'] ?? 'new';

$where = ["j.status='open'"]; $params = [];
if ($q !== '') {
    $where[] = '(j.title LIKE ? OR j.skills LIKE ? OR c.name LIKE ? OR j.description LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
}
if ($category !== '') { $where[] = 'j.category=?'; $params[] = $category; }
if ($location !== '') { $where[] = 'j.location=?'; $params[] = $location; }
if ($type !== '') { $where[] = 'j.type=?'; $params[] = $type; }
if ($minStipend > 0) { $where[] = 'j.stipend>=?'; $params[] = $minStipend; }
$order = ['new' => 'j.created DESC, j.id DESC', 'stipend' => 'j.stipend DESC',
          'deadline' => 'j.deadline ASC', 'popular' => 'j.views DESC'][$sort] ?? 'j.id DESC';

$jobs = q("SELECT j.*, c.name company, c.color, c.rating FROM jobs j
    JOIN companies c ON c.id=j.company_id WHERE " . implode(' AND ', $where) .
    " ORDER BY $order", $params);
$categories = array_column(q('SELECT DISTINCT category FROM jobs ORDER BY category'), 'category');
$locations = array_column(q('SELECT DISTINCT location FROM jobs ORDER BY location'), 'location');
$savedIds = $u ? array_column(q('SELECT job_id FROM saved_jobs WHERE user_id=?', [$u['id']]), 'job_id') : [];
$sel = fn($a, $b) => $a === $b ? ' selected' : '';

layout('Internships');
?>
<section class="section-tight"><div class="wrap">
  <span class="eyebrow">Internship circulars</span>
  <h1 style="font-size:clamp(1.9rem,3.6vw,2.7rem)">Find the role that <span class="grad-text">fits your future</span></h1>
  <p class="muted" style="max-width:640px"><?= count($jobs) ?> open role<?= count($jobs) === 1 ? '' : 's' ?>
    from verified companies. Take a skill quiz first — your score travels with your application.</p>

  <form class="filter-bar" method="get">
    <input class="input" id="liveSearch" name="q" value="<?= e($q) ?>"
           placeholder="🔍 Search title, skill or company…">
    <select class="input" name="category">
      <option value="">All categories</option>
      <?php foreach ($categories as $c): ?>
        <option<?= $sel($category, $c) ?>><?= e($c) ?></option><?php endforeach; ?>
    </select>
    <select class="input" name="location">
      <option value="">All locations</option>
      <?php foreach ($locations as $l): ?>
        <option<?= $sel($location, $l) ?>><?= e($l) ?></option><?php endforeach; ?>
    </select>
    <select class="input" name="type">
      <option value="">Any type</option>
      <?php foreach (['On-site', 'Hybrid', 'Remote'] as $t): ?>
        <option<?= $sel($type, $t) ?>><?= e($t) ?></option><?php endforeach; ?>
    </select>
    <select class="input" name="min_stipend">
      <option value="0">Any stipend</option>
      <?php foreach ([10000, 15000, 20000] as $s): ?>
        <option value="<?= $s ?>"<?= $minStipend === $s ? ' selected' : '' ?>>৳<?= number_format($s) ?>+</option>
      <?php endforeach; ?>
    </select>
    <select class="input" name="sort">
      <option value="new"<?= $sel($sort, 'new') ?>>Newest</option>
      <option value="stipend"<?= $sel($sort, 'stipend') ?>>Highest stipend</option>
      <option value="deadline"<?= $sel($sort, 'deadline') ?>>Deadline soon</option>
      <option value="popular"<?= $sel($sort, 'popular') ?>>Most viewed</option>
    </select>
    <button class="btn btn-primary" type="submit">Search</button>
    <?php if ($q || $category || $location || $type || $minStipend): ?>
      <a class="btn btn-ghost" href="/jobs.php">Clear</a>
    <?php endif; ?>
  </form>

  <?php if ($u && $u['role'] === 'intern' && ($q || $category || $location)): ?>
  <form method="post" style="margin:-8px 0 22px;display:flex;gap:10px;flex-wrap:wrap">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_search">
    <input type="hidden" name="q" value="<?= e($q) ?>">
    <input type="hidden" name="category" value="<?= e($category) ?>">
    <input type="hidden" name="location" value="<?= e($location) ?>">
    <input type="hidden" name="min_stipend" value="<?= $minStipend ?>">
    <input class="input" name="label" style="max-width:280px" placeholder="Name this search…"
           value="<?= e(trim("$category $location $q")) ?>">
    <button class="btn btn-ghost btn-sm" type="submit">🔖 Save this search</button>
  </form>
  <?php endif; ?>

  <?php if (!$jobs): ?>
    <div class="empty"><span class="big">🧭</span><h3>No roles match that search</h3>
      <p>Try a broader category, or clear the stipend filter.</p>
      <a class="btn btn-primary" href="/jobs.php">Show all internships</a></div>
  <?php else: ?>
    <div class="grid grid-3">
      <?php foreach ($jobs as $j): ?>
        <div data-searchable><?= job_card($j, $u, $savedIds) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div></section>
<?php layout_end(); ?>
