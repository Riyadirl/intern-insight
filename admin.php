<?php
require __DIR__ . '/includes/layout.php';
$u = require_role('admin');
$tab = $_GET['tab'] ?? 'users';
if (!in_array($tab, ['users','jobs','quizzes','courses','articles','counseling'], true)) $tab = 'users';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    switch ($action) {
        case 'user_role':
            $role = $_POST['role'] ?? '';
            if ($id !== (int)$u['id'] && in_array($role, ['intern','employer','admin'], true)) {
                run('UPDATE users SET role=? WHERE id=?', [$role, $id]);
                flash('User role updated.');
            } else flash('Cannot change your own role.', 'error');
            break;
        case 'user_delete':
            if ($id !== (int)$u['id']) {
                run('DELETE FROM applications WHERE user_id=?', [$id]);
                run('DELETE FROM users WHERE id=? AND is_demo=0', [$id]);
                flash('User deleted (demo accounts are protected).');
            }
            break;
        case 'job_toggle':
            run("UPDATE jobs SET status=CASE status WHEN 'open' THEN 'closed' ELSE 'open' END WHERE id=?", [$id]);
            flash('Circular status toggled.');
            break;
        case 'job_delete':
            run('DELETE FROM applications WHERE job_id=?', [$id]);
            run('DELETE FROM saved_jobs WHERE job_id=?', [$id]);
            run('DELETE FROM jobs WHERE id=?', [$id]);
            flash('Circular deleted.');
            break;
        case 'quiz_add':
            run('INSERT INTO quizzes (title,category,description,duration_min) VALUES (?,?,?,?)',
                [trim($_POST['title']), trim($_POST['category']), trim($_POST['description']),
                 max(1, (int)$_POST['duration_min'])]);
            flash('Quiz created — add questions below it in the list via seed/admin tools.');
            break;
        case 'question_add':
            $opts = array_values(array_filter(array_map('trim', [
                $_POST['opt1'] ?? '', $_POST['opt2'] ?? '', $_POST['opt3'] ?? '', $_POST['opt4'] ?? ''])));
            if (count($opts) >= 2 && trim($_POST['question'] ?? '') !== '') {
                run('INSERT INTO questions (quiz_id,question,options,correct) VALUES (?,?,?,?)',
                    [(int)$_POST['quiz_id'], trim($_POST['question']), json_encode($opts),
                     max(0, min(count($opts) - 1, (int)$_POST['correct']))]);
                flash('Question added ⚡');
            } else flash('Question needs text and at least 2 options.', 'error');
            break;
        case 'quiz_delete':
            run('DELETE FROM questions WHERE quiz_id=?', [$id]);
            run('DELETE FROM quiz_attempts WHERE quiz_id=?', [$id]);
            run('DELETE FROM quizzes WHERE id=?', [$id]);
            flash('Quiz deleted.');
            break;
        case 'course_add':
            run('INSERT INTO courses (title,category,level,lessons,duration,description,instructor)
                 VALUES (?,?,?,?,?,?,?)',
                [trim($_POST['title']), trim($_POST['category']), trim($_POST['level'] ?: 'Beginner'),
                 max(1, (int)$_POST['lessons']), trim($_POST['duration']),
                 trim($_POST['description']), trim($_POST['instructor'])]);
            flash('Course added to catalog 🎓');
            break;
        case 'course_delete':
            run('DELETE FROM enrollments WHERE course_id=?', [$id]);
            run('DELETE FROM courses WHERE id=?', [$id]);
            flash('Course deleted.');
            break;
        case 'article_add':
            run('INSERT INTO articles (title,category,body,author) VALUES (?,?,?,?)',
                [trim($_POST['title']), trim($_POST['category']), trim($_POST['body']),
                 trim($_POST['author'] ?: 'Intern Insight Editorial')]);
            flash('Article published 📰');
            break;
        case 'article_delete':
            run('DELETE FROM articles WHERE id=?', [$id]);
            flash('Article deleted.');
            break;
        case 'counseling_done':
            run("UPDATE counseling SET status='completed' WHERE id=?", [$id]);
            flash('Counseling request completed.');
            break;
    }
    redirect('/admin.php?tab=' . $tab);
}
layout('Admin panel');
?>
<section class="section-tight"><div class="wrap">
  <span class="eyebrow">Admin panel</span>
  <h1 style="font-size:2.2rem">Run the platform</h1>
  <div class="tabs">
    <?php foreach (['users'=>'👥 Users','jobs'=>'📢 Jobs','quizzes'=>'⚡ Quizzes',
                    'courses'=>'🎓 Courses','articles'=>'📰 Articles','counseling'=>'🧭 Counseling'] as $k => $label): ?>
      <a href="/admin.php?tab=<?= $k ?>" class="<?= $tab === $k ? 'active' : '' ?>"><?= $label ?></a>
    <?php endforeach; ?>
  </div>

<?php if ($tab === 'users'):
  $users = q('SELECT u.*, c.name company FROM users u LEFT JOIN companies c ON c.id=u.company_id ORDER BY u.id'); ?>
  <table class="table"><thead><tr><th>User</th><th>Role</th><th>Company</th><th>Joined</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($users as $usr): ?>
    <tr><td><strong><?= e($usr['name']) ?></strong><?= $usr['is_demo'] ? ' <span class="pill pill-violet">demo</span>' : '' ?>
        <br><span class="muted small"><?= e($usr['email']) ?> · <?= e($usr['headline']) ?></span></td>
      <td><?= status_pill($usr['role'] === 'admin' ? 'offered' : ($usr['role'] === 'employer' ? 'interview' : 'applied')) ?>
        <span class="small"><?= e($usr['role']) ?></span></td>
      <td><?= e($usr['company'] ?? '—') ?></td>
      <td class="muted small"><?= e(date('d M Y', strtotime($usr['created']))) ?></td>
      <td><div style="display:flex;gap:7px;flex-wrap:wrap">
        <form method="post" style="display:flex;gap:7px"><?= csrf_field() ?>
          <input type="hidden" name="action" value="user_role">
          <input type="hidden" name="id" value="<?= (int)$usr['id'] ?>">
          <select class="input" name="role" style="width:auto;padding:7px 9px">
            <?php foreach (['intern','employer','admin'] as $r): ?>
              <option<?= $usr['role'] === $r ? ' selected' : '' ?>><?= $r ?></option><?php endforeach; ?>
          </select>
          <button class="btn btn-ghost btn-sm" type="submit">Set role</button></form>
        <?php if (!$usr['is_demo'] && (int)$usr['id'] !== (int)$u['id']): ?>
        <form method="post" data-confirm="Delete this user?"><?= csrf_field() ?>
          <input type="hidden" name="action" value="user_delete">
          <input type="hidden" name="id" value="<?= (int)$usr['id'] ?>">
          <button class="btn btn-danger btn-sm" type="submit">Delete</button></form>
        <?php endif; ?>
      </div></td></tr>
  <?php endforeach; ?></tbody></table>

<?php elseif ($tab === 'jobs'):
  $jobs = q('SELECT j.*, c.name company, (SELECT COUNT(*) FROM applications a WHERE a.job_id=j.id) apps
             FROM jobs j JOIN companies c ON c.id=j.company_id ORDER BY j.id DESC'); ?>
  <div style="margin-bottom:16px"><a class="btn btn-primary" href="/post-job.php">＋ Post circular</a></div>
  <table class="table"><thead><tr><th>Circular</th><th>Stipend</th><th>Applicants</th><th>Status</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($jobs as $j): ?>
    <tr><td><a href="/job.php?id=<?= (int)$j['id'] ?>"><strong><?= e($j['title']) ?></strong></a>
        <br><span class="muted small"><?= e($j['company']) ?> · <?= e($j['category']) ?> · <?= e($j['location']) ?></span></td>
      <td><?= e(money((int)$j['stipend'])) ?></td><td><?= (int)$j['apps'] ?></td>
      <td><?= status_pill($j['status']) ?></td>
      <td><div style="display:flex;gap:7px;flex-wrap:wrap">
        <a class="btn btn-ghost btn-sm" href="/post-job.php?id=<?= (int)$j['id'] ?>">Edit</a>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="job_toggle">
          <input type="hidden" name="id" value="<?= (int)$j['id'] ?>">
          <button class="btn btn-ghost btn-sm" type="submit"><?= $j['status'] === 'open' ? 'Close' : 'Reopen' ?></button></form>
        <form method="post" data-confirm="Delete this circular?"><?= csrf_field() ?>
          <input type="hidden" name="action" value="job_delete">
          <input type="hidden" name="id" value="<?= (int)$j['id'] ?>">
          <button class="btn btn-danger btn-sm" type="submit">Delete</button></form>
      </div></td></tr>
  <?php endforeach; ?></tbody></table>

<?php elseif ($tab === 'quizzes'):
  $quizzes = q('SELECT qz.*, (SELECT COUNT(*) FROM questions qq WHERE qq.quiz_id=qz.id) qcount,
                (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.quiz_id=qz.id) attempts
                FROM quizzes qz ORDER BY qz.id'); ?>
  <div class="grid grid-2" style="align-items:start">
    <div>
      <?php foreach ($quizzes as $quiz): ?>
      <div class="card" style="margin-bottom:14px">
        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
          <div><strong><?= e($quiz['title']) ?></strong>
            <div class="muted small"><?= e($quiz['category']) ?> · <?= (int)$quiz['qcount'] ?> questions ·
              <?= (int)$quiz['attempts'] ?> attempts · <?= (int)$quiz['duration_min'] ?> min</div></div>
          <form method="post" data-confirm="Delete this quiz?"><?= csrf_field() ?>
            <input type="hidden" name="action" value="quiz_delete">
            <input type="hidden" name="id" value="<?= (int)$quiz['id'] ?>">
            <button class="btn btn-danger btn-sm" type="submit">Delete</button></form>
        </div>
        <form method="post" style="margin-top:14px;border-top:1px dashed var(--line);padding-top:14px">
          <?= csrf_field() ?><input type="hidden" name="action" value="question_add">
          <input type="hidden" name="quiz_id" value="<?= (int)$quiz['id'] ?>">
          <div class="field"><label>Add question</label>
            <input class="input" name="question" placeholder="Question text…" required></div>
          <div class="form-row">
            <input class="input" name="opt1" placeholder="Option 1" required>
            <input class="input" name="opt2" placeholder="Option 2" required>
            <input class="input" name="opt3" placeholder="Option 3">
            <input class="input" name="opt4" placeholder="Option 4">
          </div>
          <div style="display:flex;gap:9px;margin-top:12px;align-items:center">
            <label class="small"><strong>Correct option #</strong></label>
            <select class="input" name="correct" style="width:auto">
              <option value="0">1</option><option value="1">2</option>
              <option value="2">3</option><option value="3">4</option></select>
            <button class="btn btn-primary btn-sm" type="submit">Add question</button>
          </div>
        </form>
      </div>
      <?php endforeach; ?>
    </div>
    <form class="card" method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="quiz_add">
      <h3>New quiz</h3>
      <div class="field"><label>Title</label><input class="input" name="title" required></div>
      <div class="form-row">
        <div class="field"><label>Category</label>
          <select class="input" name="category">
            <?php foreach (['Engineering','Data','Design','Marketing','Business','Product'] as $c): ?>
              <option><?= $c ?></option><?php endforeach; ?></select></div>
        <div class="field"><label>Duration (minutes)</label>
          <input class="input" type="number" name="duration_min" value="10" min="1"></div>
      </div>
      <div class="field"><label>Description</label>
        <textarea class="input" name="description" style="min-height:70px"></textarea></div>
      <button class="btn btn-primary btn-block" type="submit">Create quiz</button>
    </form>
  </div>

<?php elseif ($tab === 'courses'):
  $courses = q('SELECT c.*, (SELECT COUNT(*) FROM enrollments e WHERE e.course_id=c.id) enrolled
                FROM courses c ORDER BY c.id'); ?>
  <div class="grid grid-2" style="align-items:start">
    <div>
      <?php foreach ($courses as $c): ?>
      <div class="card" style="margin-bottom:14px">
        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
          <div><strong><?= e($c['title']) ?></strong>
            <div class="muted small"><?= e($c['category']) ?> · <?= e($c['level']) ?> ·
              <?= (int)$c['lessons'] ?> lessons · <?= (int)$c['enrolled'] ?> enrolled · ★ <?= e($c['rating']) ?></div></div>
          <form method="post" data-confirm="Delete this course?"><?= csrf_field() ?>
            <input type="hidden" name="action" value="course_delete">
            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
            <button class="btn btn-danger btn-sm" type="submit">Delete</button></form>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <form class="card" method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="course_add">
      <h3>New course</h3>
      <div class="field"><label>Title</label><input class="input" name="title" required></div>
      <div class="form-row">
        <div class="field"><label>Category</label>
          <select class="input" name="category">
            <?php foreach (['Engineering','Data','Design','Marketing','Career','Business'] as $c): ?>
              <option><?= $c ?></option><?php endforeach; ?></select></div>
        <div class="field"><label>Level</label>
          <select class="input" name="level">
            <option>Beginner</option><option>Intermediate</option>
            <option>Advanced</option><option>All levels</option></select></div>
      </div>
      <div class="form-row">
        <div class="field"><label>Lessons</label>
          <input class="input" type="number" name="lessons" value="24" min="1"></div>
        <div class="field"><label>Duration</label>
          <input class="input" name="duration" placeholder="4 weeks"></div>
      </div>
      <div class="field"><label>Instructor</label><input class="input" name="instructor"></div>
      <div class="field"><label>Description</label>
        <textarea class="input" name="description" style="min-height:70px"></textarea></div>
      <button class="btn btn-primary btn-block" type="submit">Add course</button>
    </form>
  </div>

<?php elseif ($tab === 'articles'):
  $articles = q('SELECT * FROM articles ORDER BY id DESC'); ?>
  <div class="grid grid-2" style="align-items:start">
    <div>
      <?php foreach ($articles as $a): ?>
      <div class="card" style="margin-bottom:14px">
        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
          <div><a href="/articles.php?id=<?= (int)$a['id'] ?>"><strong><?= e($a['title']) ?></strong></a>
            <div class="muted small"><?= e($a['category']) ?> · <?= e($a['author']) ?> · <?= e(ago($a['created'])) ?></div></div>
          <form method="post" data-confirm="Delete this article?"><?= csrf_field() ?>
            <input type="hidden" name="action" value="article_delete">
            <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
            <button class="btn btn-danger btn-sm" type="submit">Delete</button></form>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <form class="card" method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="article_add">
      <h3>Publish article</h3>
      <div class="field"><label>Title</label><input class="input" name="title" required></div>
      <div class="form-row">
        <div class="field"><label>Category</label>
          <select class="input" name="category">
            <option>Career</option><option>Guides</option><option>Insights</option></select></div>
        <div class="field"><label>Author</label>
          <input class="input" name="author" placeholder="Intern Insight Editorial"></div>
      </div>
      <div class="field"><label>Body</label>
        <textarea class="input" name="body" required style="min-height:160px"></textarea></div>
      <button class="btn btn-primary btn-block" type="submit">Publish 📰</button>
    </form>
  </div>

<?php else:
  $rows = q('SELECT c.*, u.name, u.email FROM counseling c JOIN users u ON u.id=c.user_id ORDER BY c.id DESC'); ?>
  <?php if (!$rows): ?><div class="empty"><span class="big">🧭</span><p>No counseling requests.</p></div><?php endif; ?>
  <?php foreach ($rows as $c): ?>
    <div class="card" style="margin-bottom:14px">
      <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
        <strong><?= e($c['topic']) ?></strong><?= status_pill($c['status']) ?></div>
      <p class="muted" style="margin-top:8px"><?= nl2br(e($c['message'])) ?></p>
      <p class="muted small"><?= e($c['name']) ?> · <?= e($c['email']) ?> · <?= e(ago($c['created'])) ?></p>
      <?php if ($c['status'] === 'pending'): ?>
        <form method="post"><?= csrf_field() ?>
          <input type="hidden" name="action" value="counseling_done">
          <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
          <button class="btn btn-primary btn-sm" type="submit">Mark completed</button></form>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
<?php endif; ?>
</div></section>
<?php layout_end(); ?>
