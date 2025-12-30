<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/helpers.php';
require_once __DIR__ . '/lib/auth.php';

$slug = trim($_GET['slug'] ?? '');
if ($slug === '') redirect('/courses.php');

$stmt = db()->prepare("SELECT * FROM courses WHERE slug = ?");
$stmt->execute([$slug]);
$course = $stmt->fetch();
if (!$course) redirect('/courses.php');

$u = current_user();
$member = is_member($u);
$courseIsFree = ($course['access_type'] === 'free');

$unitsStmt = db()->prepare("SELECT id FROM units WHERE course_id = ? ORDER BY sort_order, id");
$unitsStmt->execute([(int)$course['id']]);
$unitIds = array_map(fn($r)=> (int)$r['id'], $unitsStmt->fetchAll());

if (!$unitIds) redirect('/course.php?slug=' . urlencode($slug));

$in = implode(',', array_fill(0, count($unitIds), '?'));
$ls = db()->prepare("SELECT id, is_preview, access_override FROM lessons WHERE unit_id IN ($in) ORDER BY unit_id, sort_order, id");
$ls->execute($unitIds);
$lessons = $ls->fetchAll();
if (!$lessons) redirect('/course.php?slug=' . urlencode($slug));

function lesson_access_ok(array $lesson, bool $courseIsFree, bool $member, string $courseAccess): bool {
    $access = $lesson['access_override'] ?? 'inherit';
    if ($access === 'inherit') $access = $courseAccess;
    $needsMember = ($access === 'member');
    if ($courseIsFree) return true;
    if (!$needsMember) return true;
    if ($member) return true;
    return ((int)($lesson['is_preview'] ?? 0) === 1);
}

// If logged in, try to continue: go to first incomplete accessible lesson
if ($u) {
    $uid = (int)$u['id'];
    $ids = array_map(fn($l)=> (int)$l['id'], $lessons);
    $in2 = implode(',', array_fill(0, count($ids), '?'));
    $p = db()->prepare("SELECT lesson_id, completed_at FROM progress WHERE user_id = ? AND lesson_id IN ($in2)");
    $p->execute(array_merge([$uid], $ids));
    $done = [];
    foreach ($p->fetchAll() as $row) {
        if (!empty($row['completed_at'])) $done[(int)$row['lesson_id']] = true;
    }
    foreach ($lessons as $l) {
        if (!lesson_access_ok($l, $courseIsFree, $member, $course['access_type'])) continue;
        if (empty($done[(int)$l['id']])) {
            redirect('/lesson.php?id=' . (int)$l['id']);
        }
    }
}

// Otherwise: open the first accessible lesson (preview if locked)
foreach ($lessons as $l) {
    if (lesson_access_ok($l, $courseIsFree, $member, $course['access_type'])) {
        redirect('/lesson.php?id=' . (int)$l['id']);
    }
}

// No accessible lessons => go to course start area (shows redeem)
redirect('/course.php?slug=' . urlencode($slug) . '#start');
