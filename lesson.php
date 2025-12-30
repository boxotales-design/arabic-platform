<?php
require_once __DIR__ . '/config.php';
$page_title = "Lesson — " . APP_NAME;
require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/lib/db.php';

$u = $u ?? current_user();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) redirect('/courses.php');

$stmt = db()->prepare("
SELECT l.*, u.course_id, u.title AS unit_title, c.title AS course_title, c.slug AS course_slug, c.access_type AS course_access
FROM lessons l
JOIN units u ON u.id = l.unit_id
JOIN courses c ON c.id = u.course_id
WHERE l.id = ?
");
$stmt->execute([$id]);
$lesson = $stmt->fetch();
if (!$lesson) { http_response_code(404); die('Lesson not found'); }

$courseIsFree = ($lesson['course_access'] === 'free');

// Access resolution
$access = $lesson['access_override'];
if ($access === 'inherit') $access = $lesson['course_access'];
$needsMember = ($access === 'member');

$member = is_member($u);
if (!$courseIsFree && $needsMember && !$member) {
    if ((int)$lesson['is_preview'] !== 1) redirect('/course.php?slug=' . urlencode($lesson['course_slug']) . '#start');
}

// Ensure progress row exists
$uid = null;
if ($u) {
  $uid = (int)$u['id'];
  $up = db()->prepare("INSERT INTO progress (user_id, lesson_id, updated_at) VALUES (?,?,?) ON DUPLICATE KEY UPDATE updated_at=VALUES(updated_at)");
  $up->execute([$uid, $id, now_utc()]);
}

// Load curriculum for sidebar
$courseId = (int)$lesson['course_id'];
$unitsStmt = db()->prepare("SELECT * FROM units WHERE course_id = ? ORDER BY sort_order, id");
$unitsStmt->execute([$courseId]);
$units = $unitsStmt->fetchAll();

$lessonsByUnit = [];
$flatLessons = [];
if ($units) {
  $unitIds = array_map(fn($u)=> (int)$u['id'], $units);
  $in = implode(',', array_fill(0, count($unitIds), '?'));
  $ls = db()->prepare("SELECT * FROM lessons WHERE unit_id IN ($in) ORDER BY unit_id, sort_order, id");
  $ls->execute($unitIds);
  foreach ($ls->fetchAll() as $l) {
    $lessonsByUnit[(int)$l['unit_id']][] = $l;
    $flatLessons[] = $l;
  }
}

function lesson_access_ok(array $lessonRow, bool $courseIsFree, bool $member, string $courseAccess): bool {
  $access = $lessonRow['access_override'] ?? 'inherit';
  if ($access === 'inherit') $access = $courseAccess;
  $needsMember = ($access === 'member');
  if ($courseIsFree) return true;
  if (!$needsMember) return true;
  if ($member) return true;
  return ((int)($lessonRow['is_preview'] ?? 0) === 1);
}

// Progress map
$done = [];
if ($uid && $flatLessons) {
  $ids = array_map(fn($l)=> (int)$l['id'], $flatLessons);
  $in2 = implode(',', array_fill(0, count($ids), '?'));
  $p = db()->prepare("SELECT lesson_id, completed_at FROM progress WHERE user_id=? AND lesson_id IN ($in2)");
  $p->execute(array_merge([$uid], $ids));
  foreach ($p->fetchAll() as $row) {
    if (!empty($row['completed_at'])) $done[(int)$row['lesson_id']] = true;
  }
}

$courseAccess = $lesson['course_access'];

// Prev/Next navigation (skip locked lessons)
$prevId = null; $nextId = null;
$pos = -1;
for ($i=0; $i<count($flatLessons); $i++) {
  if ((int)$flatLessons[$i]['id'] === (int)$id) { $pos = $i; break; }
}
if ($pos >= 0) {
  for ($i=$pos-1; $i>=0; $i--) {
    if (lesson_access_ok($flatLessons[$i], $courseIsFree, $member, $courseAccess)) { $prevId = (int)$flatLessons[$i]['id']; break; }
  }
  for ($i=$pos+1; $i<count($flatLessons); $i++) {
    if (lesson_access_ok($flatLessons[$i], $courseIsFree, $member, $courseAccess)) { $nextId = (int)$flatLessons[$i]['id']; break; }
  }
}


// Comments (approved only)
$commentMsg = $_GET['msg'] ?? '';
$comments = [];
if (defined('COMMENTS_ENABLED') && COMMENTS_ENABLED) {
  $cs = db()->prepare("
    SELECT lc.id, lc.body, lc.created_at, u.full_name
    FROM lesson_comments lc
    JOIN users u ON u.id = lc.user_id
    WHERE lc.lesson_id = ? AND lc.status = 'approved'
    ORDER BY lc.created_at DESC
    LIMIT 50
  ");
  $cs->execute([$id]);
  $comments = $cs->fetchAll();
}

$isDone = !empty($done[(int)$id]);
?>
<div class="section sm">
  <div class="container">
    <div class="kicker">Lesson</div>
    <h1 class="h2" style="font-size:34px; margin-bottom:6px;"><?php echo e($lesson['course_title']); ?> · <?php echo e($lesson['title']); ?></h1>
    <p class="muted" style="margin-top:0;">
      <?php if ($courseIsFree): ?>Free course<?php else: ?><?php echo $member ? "Member access unlocked" : ((int)$lesson['is_preview']===1 ? "Preview lesson" : "Members-only lesson"); ?><?php endif; ?>
      <?php if ($isDone): ?> · <b>Complete</b><?php endif; ?>
    </p>
  </div>
</div>

<div class="section sm" style="padding-top:0;">
  <div class="container">
    <div class="lesson-layout">

      <!-- Sidebar -->
      <div class="card sidebar" style="box-shadow:none;">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:10px;">
          <div>
            <div style="font-weight:800;">Course</div>
            <div class="small"><?php echo e($lesson['course_title']); ?></div>
          </div>
          <a class="btn secondary" href="<?php echo e($BASE); ?>/course.php?slug=<?php echo urlencode($lesson['course_slug']); ?>">Course</a>
        </div>

        <div class="notice" style="margin-top:12px;">
          <?php if (!$u): ?>Log in to save progress.<?php else: ?>Your progress is saved automatically.<?php endif; ?>
        </div>

        <div style="margin-top:12px; display:flex; gap:10px; flex-wrap:wrap;">
          <a class="btn secondary" href="<?php echo e($BASE); ?>/course.php?slug=<?php echo urlencode($lesson['course_slug']); ?>">← Back</a>
          <?php if ($prevId): ?><a class="btn secondary" href="<?php echo e($BASE); ?>/lesson.php?id=<?php echo $prevId; ?>">‹ Prev</a><?php endif; ?>
          <?php if ($nextId): ?><a class="btn secondary" href="<?php echo e($BASE); ?>/lesson.php?id=<?php echo $nextId; ?>">Next ›</a><?php endif; ?>
        </div>

        <div style="margin-top:12px; display:flex; gap:10px;">
          <?php if (!$u): ?>
            <a class="btn" href="<?php echo e($BASE); ?>/login.php" style="flex:1; justify-content:center;">Log in</a>
          <?php else: ?>
            <form method="post" action="<?php echo e($BASE); ?>/mark_complete.php" style="flex:1;">
              <input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>">
              <input type="hidden" name="lesson_id" value="<?php echo (int)$id; ?>">
              <?php if ($nextId): ?><input type="hidden" name="next_id" value="<?php echo (int)$nextId; ?>"><?php endif; ?>
              <button class="btn <?php echo $isDone ? 'secondary' : ''; ?>" type="submit" style="width:100%; justify-content:center;">
                <?php echo $isDone ? "Completed ✓" : "Mark complete"; ?>
              </button>
            </form>
          <?php endif; ?>
        </div>

        <div class="divider"></div>

        <div class="kicker">Curriculum</div>
        <div class="small" style="margin-top:6px;">Unit: <b><?php echo e($lesson['unit_title']); ?></b></div>

        <div class="curriculum" style="margin-top:10px;">
          <?php foreach ($units as $unit): 
            $ul = $lessonsByUnit[(int)$unit['id']] ?? [];
            $isCurrentUnit = ((int)$unit['id'] === (int)$lesson['unit_id']);
          ?>
            <div class="unit-block <?php echo $isCurrentUnit ? 'is-current' : ''; ?>">
              <div class="unit-title"><?php echo e($unit['title']); ?></div>
              <?php if ($ul): ?>
                <ul class="lesson-list compact">
                  <?php foreach ($ul as $l): 
                    $lid = (int)$l['id'];
                    $ok = lesson_access_ok($l, $courseIsFree, $member, $courseAccess);
                    $ldone = !empty($done[$lid]);
                    $isCurrentLesson = ($lid === (int)$id);
                    $preview = ((int)$l['is_preview'] === 1);
                  ?>
                    <li class="<?php echo $isCurrentLesson ? 'is-current' : ''; ?> <?php echo $ldone ? 'is-done' : ''; ?>">
                      <?php if ($ok): ?>
                        <a class="lesson-link" href="<?php echo e($BASE); ?>/lesson.php?id=<?php echo $lid; ?>">
                          <span class="dot <?php echo $ldone ? 'done' : 'todo'; ?>"></span>
                          <span class="lesson-title"><?php echo e($l['title']); ?></span>
                          <span class="lesson-meta">
                            <?php if ($preview && !$member && !$courseIsFree): ?><span class="badge preview">Preview</span><?php endif; ?>
                          </span>
                        </a>
                      <?php else: ?>
                        <div class="lesson-link locked" title="Members only">
                          <span class="dot lock"></span>
                          <span class="lesson-title"><?php echo e($l['title']); ?></span>
                          <span class="lesson-meta"><span class="badge lock">Locked</span></span>
                        </div>
                      <?php endif; ?>
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php else: ?>
                <div class="small" style="margin-top:8px;">No lessons yet.</div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>

      </div>

      <!-- Main -->
      <div>
        <div class="card pad" style="box-shadow:none;">
          <div class="kicker">Video lesson</div>
          <h2 class="h2" style="margin-bottom:6px;"><?php echo e($lesson['title']); ?></h2>

          <div class="video">
            <?php
              $raw = trim((string)($lesson['video_url'] ?? ''));
              $src = '';
              $mode = 'none';

              if ($raw === '') {
                $mode = 'none';
              } else if (($bunny = bunny_embed_url_from_raw($raw)) !== null) {
                $mode = 'iframe';
                $src = $bunny;
              } else if (preg_match('~(youtu\.be/|youtube\.com/watch\?v=)([A-Za-z0-9_-]{6,})~', $raw, $m)) {
                $mode = 'iframe';
                $src = 'https://www.youtube-nocookie.com/embed/' . $m[2];
              } else if (preg_match('~vimeo\.com/(\d+)~', $raw, $m)) {
                $mode = 'iframe';
                $src = 'https://player.vimeo.com/video/' . $m[1];
              } else {
                // Local or direct file / URL
                $src = $raw;
                if (!preg_match('~^https?://~i', $src)) {
                  // Make it work inside subfolders
                  $src = url($src);
                }
                if (preg_match('~\.(mp4|webm|ogg)(\?.*)?$~i', $src)) {
                  $mode = 'video';
                } else {
                  $mode = 'iframe';
                }
              }
            ?>

            <?php if ($mode === 'none'): ?>
              <div class="notice">
                <b>Video not added yet.</b>
                <div class="small" style="margin-top:6px;">Admin: edit this lesson and paste a YouTube/Vimeo link or a direct .mp4 URL.</div>
              </div>
            <?php elseif ($mode === 'video'): ?>
              <video controls playsinline style="width:100%; border-radius: 18px; border: 1px solid var(--stroke); background: rgba(0,0,0,0.2);">
                <source src="<?php echo e($src); ?>">
                Your browser does not support HTML5 video.
              </video>
              <div class="small" style="margin-top:8px;"><a href="<?php echo e($src); ?>" target="_blank" rel="noopener">Open video in new tab</a></div>
            <?php else: ?>
              <iframe src="<?php echo e($src); ?>" title="Lesson video" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
              <div class="small" style="margin-top:8px;"><a href="<?php echo e($src); ?>" target="_blank" rel="noopener">Open video in new tab</a></div>
            <?php endif; ?>
          </div>

          <?php if (!empty($lesson['notes'])): ?>
            <div class="card pad" style="box-shadow:none; margin-top:14px;">
              <div class="kicker">Lesson notes</div>
              <div class="muted" style="white-space: pre-wrap;"><?php echo e($lesson['notes']); ?></div>
            </div>
          <?php endif; ?>

        </div>

        <div class="card pad" style="box-shadow:none; margin-top:14px;">
          <div class="kicker">Quick quiz (MVP)</div>
          <h2 class="h2" style="margin-bottom:4px;">Self-check</h2>
          <p class="muted" style="margin-top:0;">This lesson page now supports full course navigation + completion. Quizzes can be added next (MCQ per lesson).</p>
        </div>

        <?php if (defined('COMMENTS_ENABLED') && COMMENTS_ENABLED): ?>
          <div class="card pad" style="box-shadow:none; margin-top:14px;">
            <div class="kicker">Comments</div>
            <h2 class="h2" style="margin-bottom:4px;">Lesson discussion</h2>
            <p class="muted" style="margin-top:0;">Comments are visible after admin approval.</p>

            <?php if ($commentMsg === 'comment_pending'): ?>
              <div class="notice" style="margin-top:10px; border-color: rgba(34,197,94,.25); background: rgba(34,197,94,.08);">
                <b>Jazak Allahu khayran.</b> Your comment was submitted and is pending approval.
              </div>
            <?php elseif ($commentMsg === 'comment_error'): ?>
              <div class="notice" style="margin-top:10px; border-color: rgba(251,113,133,.35); background: rgba(251,113,133,.08);">
                <b>Could not post comment.</b> Please try again in a moment.
              </div>
            <?php endif; ?>

            <?php
              $canComment = true;
              if (defined('COMMENTS_REQUIRE_LOGIN') && COMMENTS_REQUIRE_LOGIN && !$u) $canComment = false;
            ?>

            <?php if ($canComment): ?>
              <form method="post" action="<?php echo e($BASE); ?>/comment_submit.php" class="comment-form" style="margin-top:12px;">
                <input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="lesson_id" value="<?php echo (int)$id; ?>">
                <textarea class="input" name="body" rows="4" placeholder="Ask a question or leave a short note…" required></textarea>
                <div class="form-actions" style="margin-top:10px;">
                  <div class="small">Be respectful. No personal data.</div>
                  <button class="btn" type="submit">Post →</button>
                </div>
              </form>
            <?php else: ?>
              <div class="notice" style="margin-top:12px;">
                <b>Log in to comment.</b>
                <div class="small" style="margin-top:6px;"><a class="btn secondary" href="<?php echo e($BASE); ?>/login.php">Log in</a></div>
              </div>
            <?php endif; ?>

            <div class="divider"></div>

            <?php if (empty($comments)): ?>
              <div class="small muted">No approved comments yet.</div>
            <?php else: ?>
              <div class="comment-list">
                <?php foreach ($comments as $c): ?>
                  <div class="comment">
                    <div class="comment-meta">
                      <b><?php echo e($c['full_name'] ?: 'Student'); ?></b>
                      <span class="small"><?php echo e($c['created_at']); ?></span>
                    </div>
                    <div class="comment-body"><?php echo nl2br(e($c['body'])); ?></div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>


      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
