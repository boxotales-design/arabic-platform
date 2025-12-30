<?php
// install.php — RUN ONCE, then delete this file.
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/helpers.php';

try {
    $pdo = db();

    $pdo->exec("
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(190) NOT NULL,
  role ENUM('student','admin') NOT NULL DEFAULT 'student',
  membership_active TINYINT(1) NOT NULL DEFAULT 0,
  membership_until DATETIME NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

    $pdo->exec("
CREATE TABLE IF NOT EXISTS courses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(190) NOT NULL UNIQUE,
  title VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  level VARCHAR(64) NOT NULL DEFAULT 'Beginner',
  category VARCHAR(64) NOT NULL DEFAULT 'Arabic',
  tag VARCHAR(64) NOT NULL DEFAULT '',
  access_type ENUM('free','member') NOT NULL DEFAULT 'member',
  lessons_count INT NOT NULL DEFAULT 0,
  duration_label VARCHAR(32) NOT NULL DEFAULT '',
  rating DECIMAL(2,1) NOT NULL DEFAULT 4.7,
  reviews_count INT NOT NULL DEFAULT 0,
  students_count INT NOT NULL DEFAULT 0,
  updated_label VARCHAR(16) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

    $pdo->exec("
CREATE TABLE IF NOT EXISTS units (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  title VARCHAR(255) NOT NULL,
  sort_order INT NOT NULL DEFAULT 1,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

    $pdo->exec("
CREATE TABLE IF NOT EXISTS lessons (
  id INT AUTO_INCREMENT PRIMARY KEY,
  unit_id INT NOT NULL,
  title VARCHAR(255) NOT NULL,
  sort_order INT NOT NULL DEFAULT 1,
  video_url TEXT NOT NULL,
  notes TEXT NULL,
  is_preview TINYINT(1) NOT NULL DEFAULT 0,
  access_override ENUM('inherit','free','member') NOT NULL DEFAULT 'inherit',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

    $pdo->exec("
CREATE TABLE IF NOT EXISTS progress (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  lesson_id INT NOT NULL,
  completed_at DATETIME NULL,
  last_position_seconds INT NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uniq_user_lesson (user_id, lesson_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

    $pdo->exec("


// Lesson comments (moderated)
db()->exec("
CREATE TABLE IF NOT EXISTS lesson_comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lesson_id INT NOT NULL,
  user_id INT NOT NULL,
  body TEXT NOT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  ip VARCHAR(64) DEFAULT NULL,
  user_agent VARCHAR(255) DEFAULT NULL,
  created_at DATETIME NOT NULL,
  INDEX (lesson_id),
  INDEX (status),
  INDEX (user_id),
  FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");
CREATE TABLE IF NOT EXISTS membership_codes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  duration_days INT NOT NULL DEFAULT 30,
  max_uses INT NOT NULL DEFAULT 1,
  uses INT NOT NULL DEFAULT 0,
  expires_at DATETIME NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

    // Seed admin if not exists
    $adminEmail = 'admin@example.com';
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$adminEmail]);
    $exists = $stmt->fetch();

    if (!$exists) {
        $pass = 'ChangeMe123!';
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $ins = $pdo->prepare("INSERT INTO users (email, password_hash, full_name, role, created_at) VALUES (?,?,?,?,?)");
        $ins->execute([$adminEmail, $hash, 'Admin', 'admin', now_utc()]);
        echo "<h2>✅ Installed</h2>";
        echo "<p>Admin created:</p>";
        echo "<ul><li>Email: <b>{$adminEmail}</b></li><li>Password: <b>{$pass}</b></li></ul>";
        echo "<p><b>IMPORTANT:</b> Log in and change the password. Then delete <code>install.php</code>.</p>";
    } else {
        echo "<h2>✅ Tables already exist</h2>";
        echo "<p>If you already ran this, delete <code>install.php</code>.</p>";
    }

    // Seed sample courses if none
    $count = (int)$pdo->query("SELECT COUNT(*) c FROM courses")->fetch()['c'];
    if ($count === 0) {
        $now = now_utc();
        $samples = [
            ['arabic-foundations','Arabic Foundations (Quran + Conversation)','Start from the basics with short lessons, daily practice, and clear progress.','Beginner','Arabic','Step-by-step','free',40,'16h',4.8,312,12450,'2025-11'],
            ['tajweed-basics','Tajweed Basics','Improve pronunciation and rules step-by-step with practice and listening drills.','Beginner','Islamic Studies','Quran recitation','member',24,'8h',4.9,410,15800,'2025-12'],
            ['quran-arabic-vocab','Quran Arabic Vocabulary (Most Common Words)','Build Quran understanding by learning common words through short quizzes.','Beginner','Islamic Studies','Vocabulary','member',30,'10h',4.8,260,9800,'2025-08'],
        ];
        $ins = $pdo->prepare("INSERT INTO courses (slug,title,description,level,category,tag,access_type,lessons_count,duration_label,rating,reviews_count,students_count,updated_label,created_at,updated_at)
                              VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        foreach ($samples as $s) {
            $ins->execute([$s[0],$s[1],$s[2],$s[3],$s[4],$s[5],$s[6],$s[7],$s[8],$s[9],$s[10],$s[11],$s[12],$now,$now]);
        }

    // Seed sample units + lessons for each course if empty (so "Start" works immediately)
    $courseRows = $pdo->query("SELECT id, slug, access_type FROM courses ORDER BY id")->fetchAll();
    foreach ($courseRows as $c) {
        $cid = (int)$c['id'];
        $hasUnits = (int)$pdo->query("SELECT COUNT(*) c FROM units WHERE course_id = " . $cid)->fetch()['c'];
        if ($hasUnits > 0) continue;

        $now = now_utc();

        // Units
        $uIns = $pdo->prepare("INSERT INTO units (course_id, title, sort_order, created_at, updated_at) VALUES (?,?,?,?,?)");
        $uIns->execute([$cid, "Unit 1 — Getting started", 1, $now, $now]);
        $unit1 = (int)$pdo->lastInsertId();
        $uIns->execute([$cid, "Unit 2 — Practice & review", 2, $now, $now]);
        $unit2 = (int)$pdo->lastInsertId();

        // Lessons
        $lIns = $pdo->prepare("INSERT INTO lessons (unit_id, title, sort_order, video_url, notes, is_preview, access_override, created_at, updated_at)
                               VALUES (?,?,?,?,?,?,?,?,?)");

        // Public sample video (replace later in Admin)
        $sampleVideo = "https://www.youtube.com/watch?v=ysz5S6PUM-U";

        $isMemberCourse = ($c['access_type'] === 'member');

        // Unit 1
        $lIns->execute([$unit1, "Lesson 1 — Intro", 1, $sampleVideo, "Welcome. Watch the video, then mark complete.", $isMemberCourse ? 1 : 0, "inherit", $now, $now]);
        $lIns->execute([$unit1, "Lesson 2 — Key goals", 2, "", "Add your own lesson video URL in Admin.", 0, "inherit", $now, $now]);

        // Unit 2
        $lIns->execute([$unit2, "Lesson 3 — Practice", 1, "", "Template lesson. Add content later.", 0, "inherit", $now, $now]);
        $lIns->execute([$unit2, "Lesson 4 — Review", 2, "", "Template lesson. Add content later.", 0, "inherit", $now, $now]);

        // Update lessons_count
        $n = (int)$pdo->query("SELECT COUNT(*) c FROM lessons WHERE unit_id IN ($unit1,$unit2)")->fetch()['c'];
        $pdo->prepare("UPDATE courses SET lessons_count=?, updated_at=? WHERE id=?")->execute([$n, $now, $cid]);
    }

    }

} catch (Throwable $e) {
    http_response_code(500);
    echo "<h2>❌ Install error</h2>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
}
