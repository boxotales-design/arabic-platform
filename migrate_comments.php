<?php
// migrate_comments.php — run once if you already installed earlier (adds lesson_comments table).
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/db.php';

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

echo "OK: lesson_comments table exists. Now DELETE this file.";
