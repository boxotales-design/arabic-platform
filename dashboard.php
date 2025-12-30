<?php
require_once __DIR__ . '/config.php';
$page_title = "Dashboard — " . APP_NAME;
require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/lib/db.php';

$u = require_login();
$uid = (int)$u['id'];
$member = is_member($u);

$totalCourses = (int)db()->query("SELECT COUNT(*) c FROM courses")->fetch()['c'];

$completedStmt = db()->prepare("SELECT COUNT(*) c FROM progress WHERE user_id=? AND completed_at IS NOT NULL");
$completedStmt->execute([$uid]);
$completed = (int)$completedStmt->fetch()['c'];

$recent = db()->prepare("
SELECT p.updated_at, l.id AS lesson_id, l.title AS lesson_title, c.title AS course_title, c.slug AS course_slug, p.completed_at
FROM progress p
JOIN lessons l ON l.id = p.lesson_id
JOIN units u2 ON u2.id = l.unit_id
JOIN courses c ON c.id = u2.course_id
WHERE p.user_id = ?
ORDER BY p.updated_at DESC
LIMIT 8
");
$recent->execute([$uid]);
$recent = $recent->fetchAll();
?>
<div class="section">
  <div class="container">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap: 14px; flex-wrap:wrap;">
      <div>
        <div class="kicker">Student</div>
        <h1 class="h2" style="font-size:34px;">Dashboard</h1>
        <p class="muted">Your courses, progress, and next steps.</p>
      </div>
      <div style="display:flex; gap:10px;">
        <a class="btn secondary" href="<?php echo e($BASE); ?>/courses.php">Browse courses</a>
        <a class="btn" href="<?php echo e($BASE); ?>/redeem.php"><?php echo $member ? "Member active" : "Redeem code →"; ?></a>
      </div>
    </div>

    <div class="grid-3" style="margin-top:14px;">
      <div class="stat"><b><?php echo (int)$totalCourses; ?></b><span>Courses available</span></div>
      <div class="stat"><b><?php echo (int)$completed; ?></b><span>Lessons completed</span></div>
      <div class="stat"><b><?php echo $member ? "Yes" : "No"; ?></b><span>Membership active</span></div>
    </div>

    <div class="split" style="margin-top:14px;">
      <div class="card pad" style="box-shadow:none;">
        <div class="kicker">Membership</div>
        <h2 class="h2">Access status</h2>
        <?php if ($member): ?>
          <p class="muted">You have member access. Enjoy your studies.</p>
          <?php if (!empty($u['membership_until'])): ?><div class="notice">Valid until: <b><?php echo e($u['membership_until']); ?></b></div><?php endif; ?>
        <?php else: ?>
          <p class="muted">Member courses are locked. Redeem a code to unlock them.</p>
          <a class="btn" href="<?php echo e($BASE); ?>/redeem.php">Redeem membership code →</a>
        <?php endif; ?>
      </div>

      <div class="card pad" style="box-shadow:none;">
        <div class="kicker">Recent activity</div>
        <table class="table" style="margin-top:10px;">
          <thead><tr><th>When</th><th>Lesson</th><th>Status</th></tr></thead>
          <tbody>
            <?php if (!$recent): ?>
              <tr><td colspan="3" class="muted">No activity yet. Open a lesson to start.</td></tr>
            <?php else: foreach ($recent as $r): ?>
              <tr>
                <td><?php echo e(date('Y-m-d', strtotime($r['updated_at']))); ?></td>
                <td><a href="<?php echo e($BASE); ?>/lesson.php?id=<?php echo (int)$r['lesson_id']; ?>" style="text-decoration:underline;"><?php echo e($r['course_title'] . " · " . $r['lesson_title']); ?></a></td>
                <td><?php echo $r['completed_at'] ? "Completed" : "In progress"; ?></td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
