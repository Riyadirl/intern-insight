<?php
require __DIR__ . '/includes/layout.php';
$u = require_role('intern', 'admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if ($u['role'] === 'admin' && ($_POST['action'] ?? '') === 'resolve') {
        run("UPDATE counseling SET status='completed' WHERE id=?", [(int)$_POST['id']]);
        flash('Counseling request marked completed.');
    } else {
        $topic = trim($_POST['topic'] ?? '');
        $message = trim($_POST['message'] ?? '');
        if ($topic === '' || $message === '') flash('Topic and message are required.', 'error');
        else {
            run('INSERT INTO counseling (user_id,topic,message) VALUES (?,?,?)',
                [$u['id'], $topic, $message]);
            flash('Request sent 🧭 An advisor will pick it up — track status below.');
        }
    }
    redirect('/counseling.php');
}
$mine = $u['role'] === 'admin'
    ? q('SELECT c.*, u.name FROM counseling c JOIN users u ON u.id=c.user_id ORDER BY c.id DESC')
    : q('SELECT c.*, ? name FROM counseling c WHERE c.user_id=? ORDER BY c.id DESC', [$u['name'], $u['id']]);
layout('Career counseling');
?>
<section class="section-tight"><div class="wrap">
  <span class="eyebrow">Career counseling</span>
  <h1 style="font-size:2.3rem">Stuck between two paths? <span class="grad-text">Ask an advisor.</span></h1>
  <p class="muted" style="max-width:640px">Choosing a specialization, comparing offers,
    planning a semester around an internship — send a request and track it here.</p>
  <div class="grid grid-2" style="margin-top:24px;align-items:start">
    <?php if ($u['role'] === 'intern'): ?>
    <form class="card" method="post">
      <?= csrf_field() ?>
      <h3>New counseling request</h3>
      <div class="field"><label>Topic</label>
        <select class="input" name="topic">
          <option>Choosing my specialization</option>
          <option>Comparing internship offers</option>
          <option>CV &amp; interview preparation</option>
          <option>Switching career direction</option>
          <option>Stipend &amp; negotiation advice</option>
          <option>Something else</option>
        </select></div>
      <div class="field"><label>Your situation</label>
        <textarea class="input" name="message" required
          placeholder="Context helps: your year, skills, options on the table, deadline…"></textarea></div>
      <button class="btn btn-primary btn-block btn-lg" type="submit">Send request →</button>
    </form>
    <?php endif; ?>
    <div>
      <h3 style="margin-bottom:14px"><?= $u['role'] === 'admin' ? 'All requests' : 'My requests' ?></h3>
      <?php if (!$mine): ?>
        <div class="empty"><span class="big">🧭</span><p>No requests yet.</p></div>
      <?php endif; ?>
      <?php foreach ($mine as $c): ?>
        <div class="card" style="margin-bottom:14px">
          <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
            <strong><?= e($c['topic']) ?></strong><?= status_pill($c['status']) ?></div>
          <p class="muted" style="margin-top:8px"><?= nl2br(e($c['message'])) ?></p>
          <p class="muted small"><?= e($c['name']) ?> · <?= e(ago($c['created'])) ?></p>
          <?php if ($u['role'] === 'admin' && $c['status'] === 'pending'): ?>
            <form method="post"><?= csrf_field() ?>
              <input type="hidden" name="action" value="resolve">
              <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
              <button class="btn btn-primary btn-sm" type="submit">Mark completed</button></form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div></section>
<?php layout_end(); ?>
