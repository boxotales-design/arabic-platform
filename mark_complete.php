<?php
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/helpers.php';

$u = require_login();
csrf_check();

$lessonId = (int)($_POST['lesson_id'] ?? 0);
if ($lessonId <= 0) redirect('/dashboard.php');

$uid = (int)$u['id'];

$stmt = db()->prepare("INSERT INTO progress (user_id, lesson_id, completed_at, updated_at) VALUES (?,?,?,?)
                       ON DUPLICATE KEY UPDATE completed_at=VALUES(completed_at), updated_at=VALUES(updated_at)");
$stmt->execute([$uid, $lessonId, now_utc(), now_utc()]);

$nextId = (int)($_POST['next_id'] ?? 0);
if ($nextId > 0) {
  redirect('/lesson.php?id=' . $nextId);
}

// Optional safe return path (must be internal)
$return = trim((string)($_POST['return'] ?? ''));
if ($return !== '' && !preg_match('~^https?://~i', $return)) {
  // normalize
  if ($return[0] !== '/') $return = '/' . $return;
  redirect($return);
}

redirect('/lesson.php?id=' . $lessonId);
