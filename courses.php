<?php
require_once __DIR__ . '/config.php';
$page_title = "Courses — " . APP_NAME;
require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/lib/db.php';

$q = trim($_GET['q'] ?? '');
$cat = trim($_GET['cat'] ?? '');

$sql = "SELECT * FROM courses WHERE 1=1";
$params = [];
if ($q !== '') { $sql .= " AND (title LIKE ? OR description LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($cat !== '') { $sql .= " AND category = ?"; $params[] = $cat; }
$sql .= " ORDER BY category ASC, title ASC";

$stmt = db()->prepare($sql);
$stmt->execute($params);
$courses = $stmt->fetchAll();

$cats = db()->query("SELECT DISTINCT category FROM courses ORDER BY category")->fetchAll();
?>
<div class="section">
  <div class="container">
    <div class="kicker">Courses</div>
    <h1 class="h2" style="font-size:34px;">Browse courses</h1>
    <p class="muted" style="max-width:820px;">Pick a course, follow the lessons, and practice with quick quizzes.</p>

    <div class="card pad" style="box-shadow:none; margin-top:14px;">
      <form method="get" class="form-row">
        <input class="input" name="q" value="<?php echo e($q); ?>" placeholder="Search courses" />
        <select name="cat">
          <option value="">All categories</option>
          <?php foreach ($cats as $row): $c = $row['category']; ?>
            <option value="<?php echo e($c); ?>" <?php echo ($cat===$c?'selected':''); ?>><?php echo e($c); ?></option>
          <?php endforeach; ?>
        </select>
        <div style="grid-column: 1 / -1; display:flex; gap:10px; justify-content:flex-end;">
          <a class="btn secondary" href="<?php echo e($BASE); ?>/courses.php">Reset</a>
          <button class="btn" type="submit">Search</button>
        </div>
      </form>
    </div>

    <div class="course-grid" style="margin-top:14px;">
      <?php foreach ($courses as $c): 
        $free = ($c['access_type'] === 'free');
        $badgeClass = $free ? 'free' : 'paid';
        $badgeText = $free ? 'Free' : 'Members';
      ?>
        <div class="course">
          <div class="top">
            <div>
              <h3><?php echo e($c['title']); ?></h3>
              <div class="meta" style="margin-top:8px;">
                <span><?php echo e($c['level']); ?></span>
                <span><?php echo (int)$c['lessons_count']; ?> lessons</span>
                <span><?php echo e($c['duration_label']); ?></span>
                <?php if ($c['tag']): ?><span><?php echo e($c['tag']); ?></span><?php endif; ?>
              </div>
            </div>
            <span class="badge <?php echo $badgeClass; ?>"><?php echo e($badgeText); ?></span>
          </div>
          <p><?php echo e($c['description']); ?></p>
          <div class="actions">
            <a class="btn secondary" href="<?php echo e($BASE); ?>/course.php?slug=<?php echo urlencode($c['slug']); ?>">View</a>
            <a class="btn" href="<?php echo e($BASE); ?>/start.php?slug=<?php echo urlencode($c['slug']); ?>">Start</a>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (count($courses)===0): ?>
        <div class="card pad" style="box-shadow:none;"><p class="muted">No courses found.</p></div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
