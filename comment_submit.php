<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/helpers.php';
require_once __DIR__ . '/lib/auth.php';

if (!defined('COMMENTS_ENABLED') || !COMMENTS_ENABLED) {
    http_response_code(404);
    die('Comments disabled');
}

$u = current_user();
if ((defined('COMMENTS_REQUIRE_LOGIN') && COMMENTS_REQUIRE_LOGIN) && !$u) {
    redirect('/login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/courses.php');
}

csrf_check();

$lesson_id = (int)($_POST['lesson_id'] ?? 0);
$body = trim((string)($_POST['body'] ?? ''));

if ($lesson_id <= 0 || $body === '') {
    redirect('/courses.php');
}

$maxLen = defined('COMMENTS_MAX_LEN') ? (int)COMMENTS_MAX_LEN : 800;
if (mb_strlen($body, 'UTF-8') > $maxLen) {
    $body = mb_substr($body, 0, $maxLen, 'UTF-8');
}

$user_id = $u ? (int)$u['id'] : null;
if (!$user_id) redirect('/login.php');

// Rate-limit: one comment per user per lesson per N seconds
$rate = defined('COMMENTS_RATE_LIMIT_SECONDS') ? (int)COMMENTS_RATE_LIMIT_SECONDS : 30;
if ($rate > 0) {
    $st = db()->prepare("SELECT created_at FROM lesson_comments WHERE lesson_id = ? AND user_id = ? ORDER BY id DESC LIMIT 1");
    $st->execute([$lesson_id, $user_id]);
    $last = $st->fetchColumn();
    if ($last) {
        $lastTs = strtotime($last . ' UTC');
        if ($lastTs && (time() - $lastTs) < $rate) {
            redirect('/lesson.php?id=' . $lesson_id . '&msg=comment_error');
        }
    }
}

try {
    $ip = client_ip();
    $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

    $ins = db()->prepare("INSERT INTO lesson_comments (lesson_id, user_id, body, status, ip, user_agent, created_at) VALUES (?,?,?,?,?,?,?)");
    $ins->execute([$lesson_id, $user_id, $body, 'pending', $ip, $ua, now_utc()]);
    redirect('/lesson.php?id=' . $lesson_id . '&msg=comment_pending');
} catch (Throwable $e) {
    redirect('/lesson.php?id=' . $lesson_id . '&msg=comment_error');
}
