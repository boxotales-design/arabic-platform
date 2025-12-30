<?php
require_once __DIR__ . '/config.php';
$page_title = "Course — " . APP_NAME;
require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/lib/db.php';

$slug = trim($_GET['slug'] ?? '');
if ($slug === '') redirect('/courses.php');

$stmt = db()->prepare("SELECT * FROM courses WHERE slug = ?");
$stmt->execute([$slug]);
$course = $stmt->fetch();
if (!$course) { http_response_code(404); die('Course not found'); }

$courseId = (int)$course['id'];

$unitsStmt = db()->prepare("SELECT * FROM units WHERE course_id = ? ORDER BY sort_order, id");
$unitsStmt->execute([$courseId]);
$units = $unitsStmt->fetchAll();

$lessonsByUnit = [];
$allLessons = [];
if ($units) {
  $ids = array_map(fn($u)=> (int)$u['id'], $units);
  $in = implode(',', array_fill(0, count($ids), '?'));
  $ls = db()->prepare("SELECT * FROM lessons WHERE unit_id IN ($in) ORDER BY unit_id, sort_order, id");
  $ls->execute($ids);
  foreach ($ls->fetchAll() as $l) {
    $lessonsByUnit[(int)$l['unit_id']][] = $l;
    $allLessons[] = $l;
  }
}

$isFreeCourse = ($course['access_type'] === 'free');
$member = is_member($u);
$locked = (!$isFreeCourse && !$member);

$progressDone = [];
if (!empty($u) && $allLessons) {
  $uid = (int)$u['id'];
  $lessonIds = array_map(fn($l)=> (int)$l['id'], $allLessons);
  $in3 = implode(',', array_fill(0, count($lessonIds), '?'));
  $p = db()->prepare("SELECT lesson_id, completed_at FROM progress WHERE user_id=? AND lesson_id IN ($in3)");
  $p->execute(array_merge([$uid], $lessonIds));
  foreach ($p->fetchAll() as $row) {
    if (!empty($row['completed_at'])) $progressDone[(int)$row['lesson_id']] = true;
  }
}

function stars_html(float $rating): string {
  $full = (int)floor($rating);
  $out = '';
  for ($i=0;$i<5;$i++) $out .= ($i<$full ? '★' : '☆');
  return $out;
}

function lesson_access_ok(array $lesson, bool $courseIsFree, bool $member, string $courseAccess): bool {
  $access = $lesson['access_override'] ?? 'inherit';
  if ($access === 'inherit') $access = $courseAccess;
  $needsMember = ($access === 'member');
  if ($courseIsFree) return true;
  if (!$needsMember) return true;
  if ($member) return true;
  return ((int)($lesson['is_preview'] ?? 0) === 1);
}

// Helpful CTAs
$firstAccessibleLessonId = null;
$firstPreviewLessonId = null;
foreach ($allLessons as $l) {
  if ($firstPreviewLessonId === null && (int)$l['is_preview'] === 1) $firstPreviewLessonId = (int)$l['id'];
  if ($firstAccessibleLessonId === null && lesson_access_ok($l, $isFreeCourse, $member, $course['access_type'])) {
    $firstAccessibleLessonId = (int)$l['id'];
  }
}
?>
<div class="section sm">
  <div class="container">
    <div class="kicker">Course</div>
    <h1 class="h2" style="font-size:36px; margin-bottom:6px;"><?php echo e($course['title']); ?></h1>
    <p class="muted" style="max-width:920px; margin-top:0;"><?php echo e($course['description']); ?></p>

    <div class="kv">
      <span class="chip"><?php echo e($course['category']); ?></span>
      <span class="chip"><?php echo e($course['level']); ?></span>
      <span class="chip"><?php echo count($allLessons); ?> lessons</span>
      <?php if ($course['duration_label']): ?><span class="chip"><?php echo e($course['duration_label']); ?></span><?php endif; ?>
      <?php if ($course['tag']): ?><span class="chip"><?php echo e($course['tag']); ?></span><?php endif; ?>
    </div>

    <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin-top:12px;">
      <span class="pstars"><?php echo stars_html((float)$course['rating']); ?></span>
      <span class="small"><?php echo number_format((float)$course['rating'], 1); ?> (<?php echo (int)$course['reviews_count']; ?> reviews)</span>
      <span class="small">•</span>
      <span class="small"><?php echo number_format((int)$course['students_count']); ?> students</span>
      <?php if ($course['updated_label']): ?><span class="small">• Updated <?php echo e($course['updated_label']); ?></span><?php endif; ?>
    </div>
  </div>
</div>

<div class="section sm" style="padding-top:0;">
  <div class="container">
    <div class="layout-2">

      <div>
        <div class="card pad" style="box-shadow:none;">
          <div class="kicker">Syllabus</div>
          <h2 class="h2" style="margin-bottom:4px;">Units & lessons</h2>
          <p class="muted" style="margin-top:0;">
            <?php if (!$u): ?>Log in to mark lessons complete.<?php else: ?>Progress is saved automatically.<?php endif; ?>
          </p>

          <div class="accordion" style="margin-top:12px;">
            <?php if (!$units): ?>
              <div class="notice">No units yet. Admin can add units and lessons.</div>
            <?php endif; ?>

            <?php foreach ($units as $idx=>$unit): 
              $open = ($idx===0) ? ' acc-open' : '';
              $uless = $lessonsByUnit[(int)$unit['id']] ?? [];
            ?>
              <div class="acc-item<?php echo $open; ?>">
                <button class="acc-head" type="button">
                  <div><?php echo e($unit['title']); ?> <span><?php echo count($uless); ?> lessons</span></div>
                  <div class="chev">⌄</div>
                </button>

                <div class="acc-body">
                  <?php if (!$uless): ?>
                    <div class="small">No lessons in this unit yet.</div>
                  <?php else: ?>
                    <ul class="lesson-list">
                      <?php foreach ($uless as $l):
                        $ok = lesson_access_ok($l, $isFreeCourse, $member, $course['access_type']);
                        $done = !empty($progressDone[(int)$l['id']]);
                        $preview = ((int)$l['is_preview'] === 1);
                      ?>
                        <li class="<?php echo $done ? 'is-done' : ''; ?>">
                          <?php if ($ok): ?>
                            <a href="<?php echo e($BASE); ?>/lesson.php?id=<?php echo (int)$l['id']; ?>" class="lesson-link">
                              <span class="lesson-title"><?php echo e($l['title']); ?></span>
                              <span class="lesson-meta">
                                <?php if ($done): ?><span class="badge done">✓ Complete</span><?php endif; ?>
                                <?php if ($preview && !$member && !$isFreeCourse): ?><span class="badge preview">Preview</span><?php endif; ?>
                              </span>
                            </a>
                          <?php else: ?>
                            <div class="lesson-link locked" title="Members only">
                              <span class="lesson-title"><?php echo e($l['title']); ?></span>
                              <span class="lesson-meta">
                                <span class="badge lock">Locked</span>
                              </span>
                            </div>
                          <?php endif; ?>
                        </li>
                      <?php endforeach; ?>
                    </ul>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="card pad" style="box-shadow:none; margin-top:14px;" id="start">
          <div class="kicker">Next</div>
          <h2 class="h2">Start learning</h2>
          <p class="muted" style="margin-top:0;">
            <?php if ($locked): ?>
              This course is for members. If there are preview lessons, you can start with those — otherwise redeem a membership code.
            <?php else: ?>
              You're ready. Start the course and continue from where you left off.
            <?php endif; ?>
          </p>

          <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:10px;">
            <?php if ($firstAccessibleLessonId): ?>
              <a class="btn" href="<?php echo e($BASE); ?>/start.php?slug=<?php echo urlencode($course['slug']); ?>">Continue →</a>
            <?php else: ?>
              <a class="btn secondary" href="<?php echo e($BASE); ?>/courses.php">Back to courses</a>
            <?php endif; ?>

            <?php if ($locked): ?>
              <?php if ($firstPreviewLessonId): ?>
                <a class="btn secondary" href="<?php echo e($BASE); ?>/lesson.php?id=<?php echo (int)$firstPreviewLessonId; ?>">Preview first lesson</a>
              <?php endif; ?>
              <a class="btn secondary" href="<?php echo e($BASE); ?>/redeem.php">Redeem membership code</a>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <aside class="card pad sticky" style="box-shadow:none;">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
          <div>
            <div class="kicker">Access</div>
            <div class="price"><?php echo $isFreeCourse ? "€0 <small>free</small>" : "Members <small>code</small>"; ?></div>
            <div class="muted" style="margin-top:8px;">
              <?php if ($isFreeCourse): ?>
                Everyone can access this course.
              <?php else: ?>
                Members can access all lessons. Preview lessons may be available.
              <?php endif; ?>
            </div>
          </div>
        </div>

        <div class="divider"></div>

        <ul class="checklist">
          <li>Short lessons with clear outcomes</li>
          <li>Progress saved automatically</li>
          <li>Clean Arabic-friendly typography</li>
        </ul>

        <div class="divider"></div>

        <div style="display:flex; gap:10px; flex-wrap:wrap;">
          <a class="btn secondary" href="<?php echo e($BASE); ?>/courses.php">Browse all courses</a>
          <?php if (!$u): ?><a class="btn" href="<?php echo e($BASE); ?>/signup.php">Create account</a><?php endif; ?>
        </div>
      </aside>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
